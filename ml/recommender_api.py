import json
import math
from collections import defaultdict
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from typing import Any


BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "model" / "recommender_model.json"


def normalize(value: str) -> str:
    value = (value or "").strip().lower()
    replacements = {
        "é": "e",
        "è": "e",
        "ê": "e",
        "ë": "e",
        "à": "a",
        "â": "a",
        "î": "i",
        "ï": "i",
        "ô": "o",
        "ö": "o",
        "ù": "u",
        "û": "u",
        "ü": "u",
        "ç": "c",
    }
    for source, target in replacements.items():
        value = value.replace(source, target)
    return value


def load_model() -> dict[str, Any]:
    if not MODEL_PATH.exists():
        raise FileNotFoundError(f"Model file not found: {MODEL_PATH}")
    with MODEL_PATH.open("r", encoding="utf-8") as handle:
        return json.load(handle)


MODEL = load_model()


def vectorize(preferences: dict[str, str], categories: dict[str, list[str]], fields: list[str]) -> list[int]:
    vector: list[int] = []
    for field in fields:
        value = normalize(preferences.get(field, ""))
        for category in categories[field]:
            vector.append(1 if category == value else 0)
    return vector


def distance(left: list[int], right: list[int]) -> float:
    return math.sqrt(sum((a - b) ** 2 for a, b in zip(left, right)))


def guess_ambiance(destination: dict[str, Any]) -> str:
    haystack = normalize(
        " ".join(
            [
                str(destination.get("nom", "")),
                str(destination.get("region", "")),
                str(destination.get("ville", "")),
                str(destination.get("description", "")),
            ]
        )
    )
    if any(keyword in haystack for keyword in ["plage", "ile", "djerba", "mer", "sousse"]):
        return "relax"
    if any(keyword in haystack for keyword in ["jebel", "randonnee", "grotte", "montagne", "trek"]):
        return "aventure"
    if any(keyword in haystack for keyword in ["oasis", "nature", "desert", "chebika", "tamerza"]):
        return "nature"
    return "relax"


def guess_type(destination: dict[str, Any]) -> str:
    haystack = normalize(
        " ".join(
            [
                str(destination.get("type", "")),
                str(destination.get("type_nom", "")),
                str(destination.get("nom", "")),
                str(destination.get("description", "")),
            ]
        )
    )
    if any(keyword in haystack for keyword in ["coti", "plage", "ile", "mer"]):
        return "cotiere"
    if any(keyword in haystack for keyword in ["desert", "oasis", "ksar", "douz", "tozeur", "matmata", "tamerza", "chebika", "tataouine"]):
        return "desert/oasis"
    if any(keyword in haystack for keyword in ["foret", "forest", "arbre"]):
        return "forestiere"
    if any(keyword in haystack for keyword in ["culture", "patrimoine", "archeo", "rome", "mosquee", "medina"]):
        return "culturelle"
    if any(keyword in haystack for keyword in ["montagne", "jebel", "alpin", "randonne", "grotte"]):
        return "montagne/alpine"
    return normalize(str(destination.get("type", "")))


def normalize_difficulty(value: str) -> str:
    value = normalize(value)
    if value.startswith("fac"):
        return "facile"
    if value.startswith("mod"):
        return "moderee"
    if value.startswith("dif"):
        return "difficile"
    return value


def normalize_duration(value: str) -> str:
    value = normalize(value)
    if any(token in value for token in ["4-7", "4", "5", "6", "7", "semaine"]):
        return "4-7 jours"
    if any(token in value for token in ["2-3", "2", "3", "nuit", "jours"]):
        return "2-3 jours"
    return "1 jour"


def neighbour_vote(preferences: dict[str, str], available_destinations: list[dict[str, Any]]) -> dict[str, Any]:
    fields = MODEL["fields"]
    categories = MODEL["categories"]
    query_vector = vectorize(preferences, categories, fields)

    scored_examples = []
    for example in MODEL["examples"]:
        current_distance = distance(query_vector, example["vector"])
        weight = 1 / (current_distance + 0.25)
        scored_examples.append(
            {
                "label": example["label"],
                "distance": current_distance,
                "weight": weight,
                "profile": example["profile"],
                "reason": example["reason"],
            }
        )

    scored_examples.sort(key=lambda item: item["distance"])
    top_examples = scored_examples[: MODEL.get("k", 5)]

    votes: dict[str, float] = defaultdict(float)
    for item in top_examples:
        votes[item["label"]] += item["weight"]

    top_label = max(votes.items(), key=lambda item: item[1])[0]
    label_profile = MODEL["label_profiles"].get(top_label, {})
    top_reason = next((item["reason"] for item in top_examples if item["label"] == top_label and item["reason"]), "")

    best_destination: dict[str, Any] | None = None
    best_score = -999.0
    pref_region = normalize(preferences.get("region", ""))
    pref_diff = normalize_difficulty(preferences.get("difficulte", preferences.get("niveau", "")))
    pref_duree = normalize_duration(preferences.get("duree", ""))
    pref_ambiance = normalize(preferences.get("ambiance", ""))
    pref_type = normalize(preferences.get("type", ""))

    for destination in available_destinations:
        score = 0.0
        destination_name = normalize(str(destination.get("nom", "")))
        if destination_name == normalize(top_label):
            score += 6.0

        for example in top_examples:
            if destination_name == normalize(example["label"]):
                score += 2.5 * example["weight"]

        if normalize(str(destination.get("region", ""))) == pref_region:
            score += 2.0
        if normalize(str(destination.get("region", ""))) == label_profile.get("region", ""):
            score += 1.5

        if normalize_difficulty(str(destination.get("difficulte", ""))) == pref_diff:
            score += 1.6
        if normalize_difficulty(str(destination.get("difficulte", ""))) == label_profile.get("difficulte", ""):
            score += 1.0

        if normalize_duration(str(destination.get("duree", ""))) == pref_duree:
            score += 1.2
        if guess_ambiance(destination) == pref_ambiance:
            score += 1.3
        destination_type = guess_type(destination)
        if pref_type and destination_type == pref_type:
            score += 2.4
        if destination_type == label_profile.get("type", ""):
            score += 1.3

        try:
            score += float(destination.get("note", 0) or 0) / 5
        except (TypeError, ValueError):
            pass

        if score > best_score:
            best_score = score
            best_destination = destination

    confidence = 0
    if top_examples:
        total_weight = sum(item["weight"] for item in top_examples)
        winning_weight = votes[top_label]
        confidence = max(55, min(98, int((winning_weight / max(total_weight, 0.001)) * 100)))

    return {
        "top_label": top_label,
        "label_profile": label_profile,
        "reason": top_reason,
        "confidence": confidence,
        "best_destination": best_destination,
        "neighbors": top_examples,
    }


class RecommenderHandler(BaseHTTPRequestHandler):
    server_version = "TuniVoyageML/1.0"

    def _send(self, status: int, payload: dict[str, Any]) -> None:
        raw = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(raw)))
        self.end_headers()
        self.wfile.write(raw)

    def do_GET(self) -> None:
        try:
            if self.path == "/health":
                self._send(
                    200,
                    {
                        "status": "ok",
                        "model": MODEL.get("algorithm", "knn"),
                        "training_rows": MODEL.get("training_rows", 0),
                        "labels": len(MODEL.get("labels", [])),
                    },
                )
                return

            self._send(404, {"status": "not_found"})
        except Exception as exception:
            self._send(500, {"status": "error", "message": str(exception)})

    def do_POST(self) -> None:
        try:
            if self.path != "/predict":
                self._send(404, {"status": "not_found"})
                return

            content_length = int(self.headers.get("Content-Length", "0"))
            payload = json.loads(self.rfile.read(content_length).decode("utf-8") or "{}")
            preferences = payload.get("preferences", {}) or {}
            available_destinations = payload.get("destinations", []) or []

            normalized_preferences = {
                "budget": preferences.get("budget", "Moyen"),
                "duree": preferences.get("duree", preferences.get("days", "2-3 jours")),
                "region": preferences.get("region", "Nord-Est"),
                "difficulte": preferences.get("difficulte", preferences.get("niveau", "Moderee")),
                "ambiance": preferences.get("ambiance", "Relax"),
                "compagnie": preferences.get("compagnie", "Entre amis"),
                "saison": preferences.get("saison", "Printemps"),
                "type": preferences.get("type", ""),
            }

            result = neighbour_vote(normalized_preferences, available_destinations)
            best_destination = result["best_destination"]
            if best_destination is None:
                self._send(200, {"available": False, "message": "Aucune destination visible n a pu etre comparee au modele ML."})
                return

            destination_name = best_destination.get("nom", result["top_label"])
            profile = result["label_profile"]
            why_lines = [
                f"Le modele KNN local rapproche votre profil de la destination \"{result['top_label']}\".",
                f"Region cible: {profile.get('region', 'n/a')}, difficulte: {profile.get('difficulte', 'n/a')}, duree: {profile.get('duree', 'n/a')}.",
            ]
            if result["reason"]:
                why_lines.append(result["reason"])

            alternatives = []
            seen = set()
            for item in result["neighbors"]:
                label = item["label"]
                key = normalize(label)
                if key in seen or key == normalize(destination_name):
                    continue
                seen.add(key)
                alternatives.append({"label": label, "distance": round(item["distance"], 3)})
                if len(alternatives) == 3:
                    break

            self._send(
                200,
                {
                    "available": True,
                    "source": "ml_knn_local",
                    "message": "Recommandation generee par le modele de machine learning local.",
                    "recommendation": {
                        "destination_id": best_destination.get("id"),
                        "destination_name": destination_name,
                        "title": f"{destination_name} est votre meilleur match ML",
                        "summary": f"Le modele recommande cette destination pour un voyage {normalized_preferences['ambiance'].lower()} avec un budget {normalized_preferences['budget'].lower()}.",
                        "why_it_matches": " ".join(why_lines),
                        "tips": f"Verification ML: confiance estimee a {result['confidence']}%. Consultez ensuite la fiche destination pour finaliser.",
                        "confidence": result["confidence"],
                        "matched_profile": profile,
                        "alternatives": alternatives,
                    },
                },
            )
        except Exception as exception:
            self._send(500, {"available": False, "status": "error", "message": str(exception)})

    def log_message(self, format: str, *args: Any) -> None:
        return


if __name__ == "__main__":
    host = "127.0.0.1"
    port = 8010
    server = ThreadingHTTPServer((host, port), RecommenderHandler)
    print(f"ML recommender API listening on http://{host}:{port}")
    server.serve_forever()
