import os
import pickle
import sys
from pathlib import Path

os.environ.setdefault("PYTHONIOENCODING", "utf-8")
if sys.stdout.encoding != "utf-8":
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")


BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "model.pkl"


def load_model():
    if not MODEL_PATH.exists():
        raise RuntimeError("Modele introuvable. Lancez d'abord: python ml/train_model.py")

    with MODEL_PATH.open("rb") as file:
        return pickle.load(file)


def main():
    model = load_model()

    print("=" * 70)
    print("  TEST DU MODELE ML - BAD WORD DETECTOR")
    print(f"  Mots charges: {len(model.words)}")
    print("=" * 70)

    test_cases = [
        # ── Clean messages ──
        ("Bonjour je cherche une destination pour mes vacances", "clean", "allow"),
        ("Merci beaucoup pour votre aide", "clean", "allow"),
        ("Le voyage etait super", "clean", "allow"),
        ("Est ce que quelqu un connait un bon hotel", "clean", "allow"),

        # ── Toxic / block (FR) ──
        ("Tu es un connard", "badword", "block"),
        ("Espece de connasse degage", "badword", "block"),
        ("Va te faire foutre", "badword", "block"),
        ("Nique ta mere sale batard", "badword", "block"),
        ("Fils de pute", "badword", "block"),
        ("T es une grosse merde sans interet", "badword", "replace"),
        ("Tu es un sombre cretin fini", "badword", "block"),
        ("Sale fdp degage du forum", "badword", "block"),

        # ── Toxic / block (EN) ──
        ("You are a piece of shit", "badword", "replace"),
        ("Go fuck yourself", "badword", "replace"),
        ("You stupid asshole", "badword", "block"),
        ("Shut the fuck up bitch", "badword", "block"),

        # ── Insults / replace ──
        ("Ce service est de la merde", "badword", "replace"),
        ("Putain ce bug est horrible", "badword", "replace"),
        ("Merde j ai perdu ma reservation", "badword", "replace"),
        ("Shit this website is terrible", "badword", "replace"),
        ("Quel idiot ce commentaire", "badword", "replace"),
        ("Bordel ca marche pas", "badword", "replace"),
    ]

    correct = 0
    total = len(test_cases)

    for text, expected_label, expected_action in test_cases:
        result = model.predict(text)
        predicted_label = result["label"]
        predicted_action = result["action"]

        label_ok = predicted_label == expected_label
        action_ok = predicted_action == expected_action
        both_ok = label_ok and action_ok
        status = "OK" if both_ok else "FAIL"

        if both_ok:
            correct += 1

        print(f"\n{status} TEXT: {text}")
        print(f"  Expected: label={expected_label:10s} action={expected_action:10s}")
        print(f"  Got:      label={predicted_label:10s} action={predicted_action:10s}")
        if result["detected_words"]:
            words = ", ".join(f"{d['word']}({d['action']})" for d in result["detected_words"])
            print(f"  Detected: {words}")

    print("\n" + "=" * 70)
    print(f"  ACCURACY: {correct}/{total} ({correct / total * 100:.1f}%)")
    print("=" * 70)

    # ── Test filter_text ──
    print("\n\n" + "=" * 70)
    print("  TEST FILTER TEXT (remplacement)")
    print("=" * 70)

    filter_cases = [
        "Ce service est de la merde totale",
        "Putain ce bug est horrible",
        "Tu es un connard",
        "Bonjour comment allez vous",
        "T es une grosse merde sans interet",
    ]

    for text in filter_cases:
        result = model.filter_text(text)
        print(f"\n  Original: {result['original']}")
        print(f"  Filtered: {result['filtered']}")
        print(f"  Action:   {result['action']}")


if __name__ == "__main__":
    main()
