import csv
import pickle
from pathlib import Path

from text_moderation_model import BadWordDetector


BASE_DIR = Path(__file__).resolve().parent
DATASET_PATH = BASE_DIR / "dataset_forum_messages.csv"
MODEL_PATH = BASE_DIR / "model.pkl"


def load_dataset():
    with DATASET_PATH.open("r", encoding="utf-8", newline="") as file:
        return list(csv.DictReader(file))


def main():
    rows = load_dataset()
    if not rows:
        raise RuntimeError("Dataset vide.")

    model = BadWordDetector().fit(rows)

    with MODEL_PATH.open("wb") as file:
        pickle.dump(model, file)

    # Count actions
    actions = {}
    for row in rows:
        action = row.get("action", "").strip().lower()
        actions[action] = actions.get(action, 0) + 1

    print(f"Dataset: {len(rows)} mots charges")
    print(f"Actions: {actions}")
    print(f"Modele sauvegarde: {MODEL_PATH}")


if __name__ == "__main__":
    main()
