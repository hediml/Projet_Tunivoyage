import re
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline


class TextModerationModel:
    """
    Real ML text moderator.
    Learns character n-gram patterns so it generalizes to misspellings
    and threats even without exact dictionary matches.
    """
    LABELS = ["clean", "insult", "sensitive", "threat", "toxic"]
    ACTION_MAP = {
        "clean": "allow",
        "insult": "replace",
        "sensitive": "moderate",
        "threat": "block",
        "toxic": "block",
    }

    def __init__(self):
        self.pipeline = None
        self.dictionary = {}
        self.dictionary_patterns = {}

    def fit(self, texts, labels, dictionary_rows=None):
        """
        Train on labeled sentences (not just a word list).
        """
        self.pipeline = Pipeline([
            ("tfidf", TfidfVectorizer(
                analyzer="char_wb",      # character n-grams with word boundaries
                ngram_range=(3, 5),      # catches subword patterns & misspellings
                max_features=15000,
                min_df=2,
                sublinear_tf=True,
            )),
            ("clf", MultinomialNB()),     # probabilistic, fast, works great with TF-IDF
        ])

        self.pipeline.fit(texts, labels)

        # Keep the old dictionary ONLY for explainability (detected_words)
        # and for the replacement filter. The ML decides the label/action.
        if dictionary_rows:
            for row in dictionary_rows:
                word = row["word"].strip().lower()
                action = row["action"].strip().lower()
                if word and action:
                    self.dictionary[word] = action
                    self.dictionary_patterns[word] = re.compile(
                        r"\b" + re.escape(word) + r"\b", re.IGNORECASE
                    )
        return self

    def predict(self, text):
        text = text.strip()
        if not text:
            return self._empty_result()

        # ── ML Prediction ──
        proba = self.pipeline.predict_proba([text])[0]
        label_idx = int(np.argmax(proba))
        label = self.pipeline.classes_[label_idx]
        score = float(proba[label_idx])

        # ── Dictionary scan (explainability only) ──
        detected = self._scan_dictionary(text)

        # Start with ML decision
        action = self.ACTION_MAP.get(label, "allow")

        # Safety override: if dictionary finds a block word, enforce block
        dict_action = self._strictest_action(detected) if detected else "allow"
        if self._action_priority(dict_action) > self._action_priority(action):
            action = dict_action
            if label == "clean":
                label = "toxic"  # conservative fallback

        return {
            "label": label,
            "score": round(score, 4),
            "action": action,
            "detected_words": detected,
            "probabilities": {
                cls: round(float(p), 4)
                for cls, p in zip(self.pipeline.classes_, proba)
            },
        }

    def filter_text(self, text):
        result = self.predict(text)

        if result["action"] == "allow":
            return {
                "original": text,
                "filtered": text,
                "action": "allow",
                "detected_words": [],
            }

        if result["action"] in ("block", "moderate"):
            return {
                "original": text,
                "filtered": text,
                "action": result["action"],
                "detected_words": result["detected_words"],
            }

        # Replace detected dictionary words with asterisks
        filtered = text
        for d in result["detected_words"]:
            word = d["word"]
            replacement = "*" * len(word)
            pattern = re.compile(
                r"\b" + re.escape(word) + r"\b", re.IGNORECASE
            )
            filtered = pattern.sub(replacement, filtered)

        return {
            "original": text,
            "filtered": filtered,
            "action": result["action"],
            "detected_words": result["detected_words"],
        }

    def _scan_dictionary(self, text):
        detected = []
        tokens = re.findall(r"[a-zA-ZÀ-ÿ0-9]+", text.lower())
        for token in tokens:
            if token in self.dictionary:
                detected.append({"word": token, "action": self.dictionary[token]})

        for word, pattern in self.dictionary_patterns.items():
            if pattern.search(text):
                if not any(d["word"] == word for d in detected):
                    detected.append({"word": word, "action": self.dictionary[word]})
        return detected

    def _strictest_action(self, detected):
        priority = {"allow": 0, "replace": 1, "moderate": 2, "block": 3}
        return max((d["action"] for d in detected), key=lambda a: priority.get(a, 0))

    def _action_priority(self, action):
        return {"allow": 0, "replace": 1, "moderate": 2, "block": 3}.get(action, 0)

    def _empty_result(self):
        return {
            "label": "clean",
            "score": 1.0,
            "action": "allow",
            "detected_words": [],
            "probabilities": {l: 1.0 if l == "clean" else 0.0 for l in self.LABELS},
        }
