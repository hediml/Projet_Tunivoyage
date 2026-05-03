import csv
import json
import pickle
import random
from pathlib import Path

from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report, confusion_matrix

from text_moderation_model import TextModerationModel


BASE_DIR = Path(__file__).resolve().parent
DATASET_PATH = BASE_DIR / "dataset_messages_labeled.csv"
DICT_PATH = BASE_DIR / "dataset_forum_messages.csv"
MODEL_PATH = BASE_DIR / "model.pkl"
METRICS_PATH = BASE_DIR / "metrics.json"

random.seed(42)

# ── Dataset Generation (sentence-level, because your CSV is word-level) ──
BAD_WORDS = {
    "replace": [
        "merde", "putain", "connerie", "fuck", "shit", "bordel", "chier", "crap",
        "damn", "bullshit", "idiot", "stupide", "tocard", "porc", "loser", "moron",
        "garbage", "gueule", "abruti", "imbecile", "tare", "bouffon", "naze",
        "pourri", "degage", "ferme", "baiser", "couilles", "couille", "fesse",
        "merdique", "merdier", "merdeux", "putainerie", "salace", "vulgaire",
        "degueulasse", "degeulasse", "immonde", "ignoble", "parasite", "cafard",
        "nuisible", "nabot", "minus", "minable", "lache", "traitre", "menteur",
        "voleur", "arnaqueur", "escroc", "truand", "voyou", "claque", "baffe",
        "slap", "piss", "pissed", "arse", "bloody", "bugger", "bollocks", "knob",
        "plonker", "pillock", "muppet", "numpty", "divvy", "con", "cul",
    ],
    "block": [
        "connard", "connasse", "connardise", "bitch", "batard", "salope", "enculer",
        "encule", "nique", "pute", "debile", "asshole", "bastard", "motherfucker",
        "dickhead", "dumbass", "retard", "cretin", "ordure", "raclure", "enflure",
        "mongol", "dechet", "crever", "wanker", "foutre", "salaud", "salopard",
        "clochard", "clodo", "petasse", "grognasse", "tapette", "pede", "gouine",
        "travelo", "negro", "negre", "bougnoule", "arabe", "youpin", "niquer",
        "bite", "chatte", "teub", "zebi", "obscene", "fumier", "charogne",
        "vermine", "avorton", "crevard", "tabasser", "frapper", "tuer", "buter",
        "kill", "murder", "destroy", "hurt", "attack", "punch", "fight", "asshat",
        "jackass", "dipshit", "shithead", "fucker", "fucking", "fucked", "bimbo",
        "slut", "whore", "hooker", "skank", "tramp", "nigger", "nigga", "faggot",
        "dyke", "queer", "cunt", "twat", "cock", "dick", "arsehole", "wank",
        "tosser", "bellend", "fdp", "tg", "pd", "ntm", "fag", "zob",
    ],
}


def generate_clean():
    templates = [
        "Bonjour, je cherche des conseils pour un voyage à {}",
        "Merci beaucoup pour votre aide concernant {}",
        "Le voyage à {} était absolument magnifique",
        "Est-ce que quelqu'un connaît un bon hôtel à {} ?",
        "Je recommande vivement cette destination pour les familles",
        "Quelqu'un a déjà visité {} en hiver ?",
        "Les plages de {} sont paradisiaques",
        "J'ai adoré la gastronomie locale lors de mon séjour",
        "Super forum, très utile pour préparer son voyage",
        "Pouvez-vous me donner des infos sur les transports à {} ?",
        "Hello, I'm looking for recommendations for {}",
        "Thanks a lot for the travel tips",
        "The trip was amazing and the people were so kind",
        "Does anyone know a good restaurant in {} ?",
        "I highly recommend visiting {} during spring",
        "What is the best area to stay in {} for tourists?",
        "The hotel service was excellent and very professional",
        "Can someone share their itinerary for {} ?",
        "Beautiful scenery and great culture in {}",
        "Looking forward to my next vacation in {}",
    ]
    places = [
        "Tunis", "Paris", "Marseille", "Lyon", "Nice", "Bordeaux", "Rome", "Madrid",
        "Barcelone", "Londres", "New York", "Tokyo", "Dubai", "Istanbul", "Vienne",
        "Prague", "Amsterdam", "Berlin", "Sydney", "Rio", "Marrakech", "Le Caire",
        "Sousse", "Hammamet", "Djerba", "Tabarka", "Tozeur", "Douz",
    ]
    return random.choice(templates).format(random.choice(places))


def generate_insult():
    templates = [
        "Ce service est de la {}",
        "Putain ce bug est horrible",
        "Merde j'ai perdu ma réservation",
        "Shit this website is terrible",
        "Quel idiot ce commentaire",
        "Bordel ça marche pas",
        "C'est vraiment de la {}",
        "Quelle {} cette application",
        "Damn, this is so bad",
        "What a {} website, honestly",
        "C'est de la {} totale",
        "Encore un {} de bug",
        "Ce truc est vraiment {}",
        "J'en ai marre de ce {}",
        "What the {} is going on here",
    ]
    words = BAD_WORDS["replace"]
    template = random.choice(templates)
    if "{}" in template:
        return template.format(random.choice(words))
    return template


def generate_toxic():
    templates = [
        "Tu es un {} espèce de {}",
        "Sale {} dégage de ce forum",
        "Fils de {} va te faire voir",
        "T'es une grosse {} sans intérêt",
        "Espèce de {} de merde",
        "Va te faire {} sale {}",
        "Connard de {} va crever",
        "You are a piece of {}",
        "Go {} yourself you {}",
        "You stupid {} and {}",
        "Shut the {} up {}",
        "You {} asshole",
        "Sale {} de ta race",
        "T'es qu'un {} fini",
        "Fdp de {} va niquer ta mère",
    ]
    words = BAD_WORDS["block"]
    w1, w2 = random.sample(words, 2)
    template = random.choice(templates)
    count = template.count("{}")
    if count == 0:
        return template
    elif count == 1:
        return template.format(w1)
    else:
        return template.format(w1, w2)


def generate_threat():
    templates = [
        "Je vais te {} sale {}",
        "Tu vas {} connard",
        "Je vais te {} jusqu'à la mort",
        "Je vais te faire {} espèce de {}",
        "Tu vas {} si tu continues",
        "Je vais te {} ta gueule",
        "I'm going to {} you",
        "I will {} your ass",
        "You better {} or I'll hurt you",
        "Je vais te chercher et te {}",
        "Prépare toi à {}",
        "Tu vas {} pour de bon",
    ]
    threat_verbs = [
        "tuer", "buter", "kill", "frapper", "tabasser", "punch", "fight",
        "destroy", "hurt", "attack", "murder", "slap",
    ]
    insults = BAD_WORDS["block"][:20]
    t = random.choice(templates)
    count = t.count("{}")
    if count == 0:
        return t
    elif count == 1:
        return t.format(random.choice(threat_verbs))
    else:
        return t.format(random.choice(threat_verbs), random.choice(insults))


def generate_sensitive():
    templates = [
        "J'ai envie de me suicider, ça ne va pas",
        "Mon ami est mort dans un accident de la route",
        "Je me sens tellement seul et dépressif",
        "J'ai perdu mon emploi et je ne sais pas quoi faire",
        "Ma mère est malade et je suis angoissé",
        "Je pense à la mort tous les jours",
        "J'ai été agressé et je n'arrive pas à m'en remettre",
        "Mon enfant est très malade, j'ai peur",
        "Je fais des crises d'angoisse depuis mon accident",
        "J'ai besoin d'aide psychologique urgente",
        "I feel like ending it all",
        "My depression is getting worse every day",
        "I was assaulted and I can't sleep anymore",
        "I lost everything in the fire",
        "My friend passed away last week",
    ]
    return random.choice(templates)


def generate_variations():
    """
    Examples with misspellings, leet-speak, or NO dictionary words.
    These force the model to learn PATTERNS, not memorize a list.
    """
    variations = [
        ("c0nnard", "toxic"),
        ("c0nnasse", "toxic"),
        ("m3rde", "insult"),
        ("put41n", "insult"),
        ("f0utre", "toxic"),
        ("n1que", "toxic"),
        ("b1tch", "toxic"),
        ("sh1t", "insult"),
        ("fcking hell", "insult"),
        ("connnaaard", "toxic"),
        ("salooope", "toxic"),
        ("pute pute pute", "toxic"),
        ("fdp fdp", "toxic"),
        ("ntm sale batard", "toxic"),
        ("je vais te tuer", "threat"),
        ("kill yourself", "threat"),
        ("go die in a fire", "threat"),
        ("i hope you suffer", "threat"),
        ("you deserve pain", "threat"),
        ("your family will pay", "threat"),
        ("i know where you live", "threat"),
        ("toxic trash person", "toxic"),
        ("worthless human being", "toxic"),
        ("you are disgusting scum", "toxic"),
    ]
    contexts = [
        "Écoute moi bien, {}",
        "Tu sais quoi, {}",
        "Franchement, {}",
        "Je te déteste, {}",
        "{}",
        "Ah ouais {}, super",
        "T'es vraiment {}, toi",
    ]
    result = []
    for text, label in variations:
        if random.random() > 0.3:
            text = random.choice(contexts).format(text)
        result.append((text, label))
    return result


def generate_dataset():
    data = []
    for _ in range(200):
        data.append((generate_clean(), "clean"))
    for _ in range(150):
        data.append((generate_insult(), "insult"))
    for _ in range(150):
        data.append((generate_toxic(), "toxic"))
    for _ in range(100):
        data.append((generate_threat(), "threat"))
    for _ in range(100):
        data.append((generate_sensitive(), "sensitive"))
    data.extend(generate_variations())
    random.shuffle(data)

    with open(DATASET_PATH, "w", newline="", encoding="utf-8") as f:
        writer = csv.writer(f)
        writer.writerow(["text", "label"])
        for text, label in data:
            writer.writerow([text, label])
    print(f"Generated {len(data)} labeled examples -> {DATASET_PATH}")
    return [t for t, _ in data], [l for _, l in data]


def load_dataset():
    if not DATASET_PATH.exists():
        return generate_dataset()
    with open(DATASET_PATH, "r", encoding="utf-8", newline="") as f:
        rows = list(csv.DictReader(f))
    return [r["text"] for r in rows], [r["label"] for r in rows]


def load_dictionary():
    with open(DICT_PATH, "r", encoding="utf-8", newline="") as f:
        return list(csv.DictReader(f))


def main():
    print("Loading dataset...")
    texts, labels = load_dataset()
    dictionary = load_dictionary()

    print(f"Total examples: {len(texts)}")
    print("Label distribution:", {l: labels.count(l) for l in sorted(set(labels))})

    # ── CRITICAL: Train/Test split ──
    X_train, X_test, y_train, y_test = train_test_split(
        texts, labels, test_size=0.2, random_state=42, stratify=labels
    )
    print(f"Train: {len(X_train)}, Test: {len(X_test)}")

    print("\nTraining pattern-learning model...")
    model = TextModerationModel()
    model.fit(X_train, y_train, dictionary_rows=dictionary)

    # ── Evaluate on HELD-OUT test set (real generalization) ──
    print("\nEvaluating on held-out test set...")
    predictions = [model.predict(t)["label"] for t in X_test]

    print("\nClassification Report:")
    print(classification_report(y_test, predictions, zero_division=0))

    report = classification_report(y_test, predictions, output_dict=True, zero_division=0)
    cm = confusion_matrix(y_test, predictions, labels=TextModerationModel.LABELS)
    metrics = {
        "test_size": len(X_test),
        "classification_report": report,
        "confusion_matrix": cm.tolist(),
        "labels": TextModerationModel.LABELS,
    }
    with open(METRICS_PATH, "w", encoding="utf-8") as f:
        json.dump(metrics, f, indent=2, ensure_ascii=False)
    print(f"\nMetrics saved to {METRICS_PATH}")

    with open(MODEL_PATH, "wb") as f:
        pickle.dump(model, f)
    print(f"Model saved to {MODEL_PATH}")

    print("\n--- Sample Test Predictions ---")
    for i in range(min(10, len(X_test))):
        text = X_test[i]
        true = y_test[i]
        pred = model.predict(text)
        status = "✓" if pred["label"] == true else "✗"
        print(
            f"{status} [{true:10s}] -> [{pred['label']:10s}] "
            f"(score: {pred['score']:.2f}) {text[:60]}..."
        )


if __name__ == "__main__":
    main()
