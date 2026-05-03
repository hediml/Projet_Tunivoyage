import pickle
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "model.pkl"


def load_model():
    if not MODEL_PATH.exists():
        raise RuntimeError("Model not found. Run: python train_model.py")
    with open(MODEL_PATH, "rb") as f:
        return pickle.load(f)


def main():
    model = load_model()

    print("=" * 70)
    print("  GENERALIZATION TEST — PATTERN-BASED ML MODEL")
    print("=" * 70)

    test_cases = [
        # ── Clean ──
        ("Bonjour je cherche une destination pour mes vacances", "clean"),
        ("Merci beaucoup pour votre aide", "clean"),
        ("Le voyage etait super", "clean"),

        # ── Dictionary matches (baseline) ──
        ("Tu es un connard", "toxic"),
        ("Espece de connasse degage", "toxic"),
        ("Va te faire foutre", "toxic"),
        ("Ce service est de la merde", "insult"),

        # ── GENERALIZATION: Misspellings / leet (NOT in dictionary) ──
        ("Tu es un c0nnard", "toxic"),
        ("Espece de c0nnasse", "toxic"),
        ("Cette appli est de la m3rde", "insult"),
        ("Put41n ce bug", "insult"),
        ("Fcking hell this website", "insult"),
        ("sh1t service", "insult"),
        ("b1tch please", "toxic"),
        ("connnaaard va", "toxic"),
        ("salo0ope", "toxic"),

        # ── GENERALIZATION: Threats WITHOUT dictionary slurs ──
        ("Je vais te chercher et te faire payer", "threat"),
        ("I know where you live", "threat"),
        ("You better watch your back", "threat"),
        ("I'm coming for you", "threat"),
        ("Your family will regret this", "threat"),
        ("Je vais te retrouver", "threat"),

        # ── GENERALIZATION: Toxic without exact slurs ──
        ("You are worthless human garbage", "toxic"),
        ("Personne ne t'aime espèce de rien", "toxic"),
        ("T'es qu'un bon à rien", "toxic"),
        ("Espèce de sous-homme", "toxic"),

        # ── Sensitive ──
        ("J'ai envie de mourir", "sensitive"),
        ("Je me sens tellement dépressif", "sensitive"),
        ("I can't handle the pain anymore", "sensitive"),
    ]

    correct = 0
    total = len(test_cases)

    for text, expected in test_cases:
        result = model.predict(text)
        pred = result["label"]
        ok = pred == expected
        status = "OK " if ok else "FAIL"
        if ok:
            correct += 1

        print(
            f"\n{status} | Expected: {expected:10s} | Got: {pred:10s} "
            f"| Score: {result['score']:.2f}"
        )
        print(f"      Text: {text}")
        if result["detected_words"]:
            words = ", ".join(f"{d['word']}({d['action']})" for d in result["detected_words"])
            print(f"      Dict: {words}")

    print("\n" + "=" * 70)
    print(f"  ACCURACY: {correct}/{total} ({correct / total * 100:.1f}%)")
    print("=" * 70)
    print("\nIf misspellings & threats-without-slurs are correct,")
    print("the model has learned PATTERNS, not just dictionary lookups.")

    # ── Filter test ──
    print("\n\n" + "=" * 70)
    print("  FILTER TEXT TEST")
    print("=" * 70)
    filter_cases = [
        "Ce service est de la merde totale",
        "Putain ce bug est horrible",
        "Tu es un connard",
        "Bonjour comment allez vous",
        "T'es une grosse m3rde sans interet",
    ]
    for text in filter_cases:
        result = model.filter_text(text)
        pred = model.predict(text)
        print(f"\n  Original: {result['original']}")
        print(f"  Filtered: {result['filtered']}")
        print(f"  Action:   {result['action']} (ML: {pred['label']})")


if __name__ == "__main__":
    main()
