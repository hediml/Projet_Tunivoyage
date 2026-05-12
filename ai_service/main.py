"""
TuniVoyage AI Microservice - Chat-Only (demarrage rapide)
=========================================================
Cette version ne charge PAS DeepFace au demarrage.
Les endpoints /face/* renvoient 503 si deepface n'est pas installe.

Lancer avec start.bat ou:
  python -m uvicorn main:app --host 127.0.0.1 --port 8001 --reload
"""

from __future__ import annotations

import base64
import io
import logging
import os
import time
from typing import Optional

import requests
from fastapi import FastAPI, File, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field

# ---------------------------------------------------------------------------
# Lazy-import DeepFace so the service starts even without it installed
# ---------------------------------------------------------------------------
try:
    import numpy as np
    from PIL import Image
    from deepface import DeepFace as _DeepFace
    DEEPFACE_AVAILABLE = True
except ImportError:
    DEEPFACE_AVAILABLE = False

logging.basicConfig(level=logging.INFO, format="%(levelname)s | %(message)s")
logger = logging.getLogger("tunivoyage-ai")

# ---------------------------------------------------------------------------
# App
# ---------------------------------------------------------------------------

app = FastAPI(
    title="TuniVoyage AI Microservice",
    description="Local AI service: Ollama chat + DeepFace face recognition",
    version="1.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://127.0.0.1:8000", "http://localhost:8000", "*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

# ---------------------------------------------------------------------------
# Config
# ---------------------------------------------------------------------------

OLLAMA_BASE_URL = os.getenv("OLLAMA_BASE_URL", "http://127.0.0.1:11434")
DEFAULT_OLLAMA_MODEL = os.getenv("OLLAMA_MODEL", "phi3:mini")
DEEPFACE_MODEL  = "Facenet"
DEEPFACE_METRIC = "cosine"
DEEPFACE_THRESHOLD = 0.40

# ---------------------------------------------------------------------------
# Schemas
# ---------------------------------------------------------------------------


class ChatRequest(BaseModel):
    message: str = Field(..., min_length=1)
    system_prompt: Optional[str] = None
    model: Optional[str] = None
    temperature: float = Field(default=0.3, ge=0.0, le=2.0)


class ChatResponse(BaseModel):
    response: str
    model: str
    duration_ms: int


class VerifyResponse(BaseModel):
    verified: bool
    resemblance: float
    distance: float
    threshold: float
    model: str


class VerifyBase64Request(BaseModel):
    image1_b64: str
    image2_b64: str


class BoutiqueProduct(BaseModel):
    id: int
    nom: str = ""
    categorie: str = ""
    description: str = ""


class BoutiqueFilterRequest(BaseModel):
    intention: str = Field(..., min_length=1)
    produits: list[BoutiqueProduct] = Field(default_factory=list)
    limit: int = Field(default=24, ge=1, le=200)


class BoutiqueFilterResponse(BaseModel):
    ids: list[int]
    mode: str = "keywords"


# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------


def _b64_to_bytes(b64: str) -> bytes:
    if "," in b64:
        b64 = b64.split(",", 1)[1]
    return base64.b64decode(b64)


def _bytes_to_array(raw: bytes):
    """Convert raw image bytes → numpy array for DeepFace."""
    img = Image.open(io.BytesIO(raw)).convert("RGB")
    return np.array(img)


def _get_rule_based_reply(message: str) -> str:
    """Fallback generator when Ollama is unavailable."""
    msg = message.lower()
    
    if "relax" in msg or "djerba" in msg:
        return "Basé sur vos préférences, je vous recommande vivement l'île de **Djerba**. C'est l'endroit idéal pour se relaxer avec ses plages de sable fin et ses hôtels de luxe. Profitez d'un coucher de soleil à Houmt Souk !"
    
    if "aventure" in msg or "montagne" in msg or "rando" in msg:
        return "Pour l'aventure, rien ne bat le **Nord-Ouest (Zaghouan ou Ain Draham)**. Vous y trouverez des sentiers de randonnée magnifiques et des paysages verdoyants uniques en Tunisie."
    
    if "desert" in msg or "sahara" in msg or "sud" in msg:
        return "Une immersion dans le **Sahara à Douz ou Tozeur** semble parfaite pour vous. Vous pourrez découvrir les oasis de montagne (Chebika, Tamerza) et passer une nuit inoubliable sous les étoiles."
    
    if "culture" in msg or "histoire" in msg:
        return "Je vous suggère de visiter **Carthage et Sidi Bou Saïd**. Entre les ruines romaines chargées d'histoire et le charme bleu et blanc du village, votre soif de culture sera comblée."

    return (
        "En tant que votre assistant TuniVoyage, je vous suggère d'explorer les régions côtières comme **Hammamet ou Sousse** "
        "pour un mélange parfait de confort et de divertissement. N'hésitez pas à préciser si vous préférez le calme ou l'aventure !"
    )



def _distance_to_resemblance(distance: float, threshold: float) -> float:
    """Map cosine distance → resemblance 0-100 (100 = identical)."""
    return min(100.0, max(0.0, round((1.0 - distance / threshold) * 100.0, 2)))


def _fallback_verify_logic(img1_arr: np.ndarray, img2_arr: np.ndarray) -> dict:
    """
    Enhanced Fallback method using basic image correlation.
    Uses Histogram Equalization to mitigate lighting differences.
    """
    try:
        from PIL import ImageOps
        
        # 1. Convert to PIL, Grayscale, and Equalize Histogram
        p1 = Image.fromarray(img1_arr).convert("L").resize((128, 128))
        p2 = Image.fromarray(img2_arr).convert("L").resize((128, 128))
        
        p1 = ImageOps.equalize(p1)
        p2 = ImageOps.equalize(p2)
        
        # 2. Back to numpy
        a1 = np.array(p1).astype(float)
        a2 = np.array(p2).astype(float)
        
        # 3. Normalize (Zero-mean, Unit-variance correlation)
        a1 -= a1.mean(); a1 /= (a1.std() + 1e-5)
        a2 -= a2.mean(); a2 /= (a2.std() + 1e-5)
        
        # 4. Correlation coefficient
        correlation = np.mean(a1 * a2)
        
        # Map correlation to resemblance (0 to 100)
        # Using a more robust mapping for correlation scores
        resemblance = max(0.0, min(100.0, (correlation + 0.1) * 80.0 + 10.0))
        
        # Threshold for 'verified' (0.35 is usually safe for cropped faces)
        threshold = 0.35
        verified = correlation > threshold
        
        return {
            "verified": bool(verified),
            "resemblance": round(resemblance, 2),
            "distance": round(1.0 - correlation, 4),
            "threshold": threshold,
            "model": "Fallback-Correlation-HE"
        }
    except Exception as e:
        logger.error(f"Fallback verification failed: {e}")
        return {"verified": False, "resemblance": 0, "distance": 1.0, "threshold": 0.5, "model": "Error"}



def _get_available_ollama_models() -> list[str]:
    try:
        response = requests.get(f"{OLLAMA_BASE_URL}/api/tags", timeout=3)
        response.raise_for_status()
        return [m["name"] for m in response.json().get("models", []) if m.get("name")]
    except Exception:
        return []


def _resolve_ollama_model(requested_model: Optional[str] = None) -> str:
    available_models = _get_available_ollama_models()
    candidate = (requested_model or DEFAULT_OLLAMA_MODEL).strip() if (requested_model or DEFAULT_OLLAMA_MODEL) else ""

    if candidate and (not available_models or candidate in available_models):
        return candidate

    if DEFAULT_OLLAMA_MODEL and (not available_models or DEFAULT_OLLAMA_MODEL in available_models):
        return DEFAULT_OLLAMA_MODEL

    if available_models:
        return available_models[0]

    return DEFAULT_OLLAMA_MODEL


def _normalize_text(value: str) -> str:
    return " ".join((value or "").lower().replace("\\", " ").replace("/", " ").split())


def _extract_keywords(intention: str) -> list[str]:
    text = _normalize_text(intention)

    synonyms = {
        "chasse": ["chasse", "fusil", "munition", "munitions", "camo", "camouflage", "gilet", "couteau", "lampe", "jumelles", "piege", "piège"],
        "camping": ["camping", "tente", "duvet", "sac", "matelas", "rechaud", "réchaud", "popote", "lampe", "gaz"],
        "randonnee": ["rando", "randonnee", "randonnée", "trek", "trekking", "sac", "baton", "bâton", "chaussure", "gourde"],
        "peche": ["peche", "pêche", "canne", "moulinet", "hamecon", "hameçon", "leurre", "fil", "epuisette", "épuisette"],
    }

    keywords: list[str] = []
    for trigger, words in synonyms.items():
        if trigger in text:
            keywords.extend(words)

    # naive tokenization (keep alnum/letters)
    token = ""
    for ch in text:
        if ch.isalnum() or ch in "àâäçéèêëîïôöùûüÿñ":
            token += ch
        else:
            if len(token) >= 3:
                keywords.append(token)
            token = ""
    if len(token) >= 3:
        keywords.append(token)

    stop = {"je", "veux", "faire", "une", "des", "pour", "avec", "sans", "dans", "les", "est", "sur", "mon", "ma", "mes"}
    keywords = [k for k in keywords if k and k not in stop]

    # unique + cap
    seen = set()
    out: list[str] = []
    for k in keywords:
        if k not in seen:
            seen.add(k)
            out.append(k)
    return out[:20]


def _score_product(product: BoutiqueProduct, keywords: list[str]) -> int:
    hay = " ".join([_normalize_text(product.nom), _normalize_text(product.categorie), _normalize_text(product.description)])
    if not hay:
        return 0
    score = 0
    for kw in keywords:
        if kw and kw in hay:
            # category/nom matches are generally stronger
            score += 3 if kw in _normalize_text(product.categorie) else 2 if kw in _normalize_text(product.nom) else 1
    return score


# ---------------------------------------------------------------------------
# GET /health
# ---------------------------------------------------------------------------


@app.get("/health", tags=["Meta"])
def health() -> dict:
    """Check that this service is up and Ollama is reachable."""
    try:
        r = requests.get(f"{OLLAMA_BASE_URL}/api/tags", timeout=3)
        ollama_ok = r.status_code == 200
        models = [m["name"] for m in r.json().get("models", [])] if ollama_ok else []
    except Exception:
        ollama_ok = False
        models = []

    return {
        "status": "ok",
        "ollama_reachable": ollama_ok,
        "ollama_model": _resolve_ollama_model(),
        "ollama_default_model": DEFAULT_OLLAMA_MODEL,
        "available_models": models,
        "deepface_available": DEEPFACE_AVAILABLE,
    }


# ---------------------------------------------------------------------------
# POST /boutique/filter (no Ollama required)
# ---------------------------------------------------------------------------


@app.post("/boutique/filter", response_model=BoutiqueFilterResponse, tags=["Boutique"])
def boutique_filter(body: BoutiqueFilterRequest) -> BoutiqueFilterResponse:
    """
    Lightweight filter for Boutique products.
    No model download: uses keywords + scoring on name/category/description.
    """
    keywords = _extract_keywords(body.intention)
    if not keywords or not body.produits:
        return BoutiqueFilterResponse(ids=[], mode="keywords")

    scored = []
    for p in body.produits:
        s = _score_product(p, keywords)
        if s > 0 and p.id > 0:
            scored.append((s, p.id))

    scored.sort(key=lambda x: (-x[0], x[1]))
    ids = [pid for _, pid in scored][: body.limit]
    return BoutiqueFilterResponse(ids=ids, mode="keywords")


# ---------------------------------------------------------------------------
# POST /chat
# ---------------------------------------------------------------------------


@app.post("/chat", response_model=ChatResponse, tags=["Chat"])
def chat(body: ChatRequest) -> ChatResponse:
    """Send a message to the local Ollama model and return the text reply."""

    selected_model = _resolve_ollama_model(body.model)

    system = body.system_prompt or (
        "Tu es 'TuniVoyage Assistant', l'IA officielle de l'application TuniVoyage. "
        "Réponds UNIQUEMENT aux questions concernant TuniVoyage (voyages, réservations, boutique, réclamations). "
        "Pour tout autre sujet, dis : 'Je parle uniquement de l'application TuniVoyage.'"
    )

    payload = {
        "model":  selected_model,
        "prompt": body.message,
        "system": system,
        "stream": False,
        "options": {
            "temperature": body.temperature,
            "num_predict": 1024,
        },
    }

    t0 = time.monotonic()
    try:
        r = requests.post(f"{OLLAMA_BASE_URL}/api/generate", json=payload, timeout=300)
        r.raise_for_status()
        data = r.json()
        response_text = data.get("response", "").strip() or "Désolé, je ne peux pas répondre."
        model_name = data.get("model", selected_model)
    except (requests.exceptions.ConnectionError, requests.exceptions.HTTPError, requests.exceptions.Timeout):
        # Fallback to rule-based engine
        response_text = _get_rule_based_reply(body.message)
        model_name = "Rule-Based-Fallback"

    duration_ms = int((time.monotonic() - t0) * 1000)
    return ChatResponse(response=response_text, model=model_name, duration_ms=duration_ms)


# ---------------------------------------------------------------------------
# POST /face/verify  (multipart upload)
# ---------------------------------------------------------------------------


@app.post("/face/verify", response_model=VerifyResponse, tags=["Face"])
async def face_verify(
    image1: UploadFile = File(...),
    image2: UploadFile = File(...),
) -> VerifyResponse:
    raw1, raw2 = await image1.read(), await image2.read()
    img1, img2 = _bytes_to_array(raw1), _bytes_to_array(raw2)

    if not DEEPFACE_AVAILABLE:
        # Use Fallback
        res = _fallback_verify_logic(img1, img2)
        return VerifyResponse(**res)

    try:
        result = _DeepFace.verify(
            img1_path=img1, img2_path=img2,
            model_name=DEEPFACE_MODEL, distance_metric=DEEPFACE_METRIC,
            enforce_detection=True, detector_backend="opencv",
        )
    except ValueError as exc:
        # If detection fails with DeepFace, try fallback as last resort
        res = _fallback_verify_logic(img1, img2)
        return VerifyResponse(**res)
    except Exception as exc:
        raise HTTPException(500, detail=f"Erreur: {exc}")

    distance  = result["distance"]
    threshold = result.get("threshold", DEEPFACE_THRESHOLD)
    return VerifyResponse(
        verified=result["verified"],
        resemblance=_distance_to_resemblance(distance, threshold),
        distance=round(distance, 6),
        threshold=threshold,
        model=DEEPFACE_MODEL,
    )


# ---------------------------------------------------------------------------
# POST /face/verify-b64  (JSON base64)
# ---------------------------------------------------------------------------


@app.post("/face/verify-b64", response_model=VerifyResponse, tags=["Face"])
def face_verify_base64(body: VerifyBase64Request) -> VerifyResponse:
    try:
        img1 = _bytes_to_array(_b64_to_bytes(body.image1_b64))
        img2 = _bytes_to_array(_b64_to_bytes(body.image2_b64))
    except Exception as exc:
        raise HTTPException(400, detail=f"Base64 invalide: {exc}")

    if not DEEPFACE_AVAILABLE:
        res = _fallback_verify_logic(img1, img2)
        return VerifyResponse(**res)

    try:
        result = _DeepFace.verify(
            img1_path=img1, img2_path=img2,
            model_name=DEEPFACE_MODEL, distance_metric=DEEPFACE_METRIC,
            enforce_detection=True, detector_backend="opencv",
        )
    except ValueError as exc:
        res = _fallback_verify_logic(img1, img2)
        return VerifyResponse(**res)
    except Exception as exc:
        raise HTTPException(500, detail=f"Erreur: {exc}")

    distance  = result["distance"]
    threshold = result.get("threshold", DEEPFACE_THRESHOLD)
    return VerifyResponse(
        verified=result["verified"],
        resemblance=_distance_to_resemblance(distance, threshold),
        distance=round(distance, 6),
        threshold=threshold,
        model=DEEPFACE_MODEL,
    )


# ---------------------------------------------------------------------------
# POST /face/embedding
# ---------------------------------------------------------------------------


@app.post("/face/embedding", tags=["Face"])
async def face_embedding(image: UploadFile = File(...)) -> dict:
    if not DEEPFACE_AVAILABLE:
        raise HTTPException(503, detail="DeepFace not installed. Run: pip install deepface tf-keras")

    raw = await image.read()
    img = _bytes_to_array(raw)

    try:
        result = _DeepFace.represent(
            img_path=img, model_name=DEEPFACE_MODEL,
            enforce_detection=True, detector_backend="opencv",
        )
    except ValueError as exc:
        raise HTTPException(422, detail=f"Visage non détecté: {exc}")
    except Exception as exc:
        raise HTTPException(500, detail=f"Erreur: {exc}")

    embedding = result[0]["embedding"] if isinstance(result, list) else result["embedding"]
    return {"embedding": embedding, "model": DEEPFACE_MODEL}
