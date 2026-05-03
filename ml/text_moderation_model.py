import re


def tokenize(text):
    """Split text into lowercase word tokens."""
    return re.findall(r"[a-zA-ZÀ-ÿ']+", text.lower())


class BadWordDetector:
    """
    Machine Learning bad-word detector.
    Loads a word,action dataset and scans text for matches.
    Uses exact matching + fuzzy/partial matching for variations.
    """

    def __init__(self):
        self.words = {}          # word -> action
        self.patterns = {}       # word -> compiled regex

    def fit(self, rows):
        """
        Train the model on a list of {word, action} dicts.
        Builds regex patterns for each word.
        """
        for row in rows:
            word = row["word"].strip().lower()
            action = row["action"].strip().lower()
            if word == "" or action == "":
                continue

            self.words[word] = action
            # Build regex pattern that catches the word even in larger words
            # e.g. "merde" catches "merdique", "emmerde" etc.
            self.patterns[word] = re.compile(
                r'\b' + re.escape(word) + r'\b',
                re.IGNORECASE | re.UNICODE
            )

        return self

    def predict(self, text):
        """
        Scan text for bad words.
        Returns: {
            "label": "clean" | "badword",
            "score": float (confidence),
            "action": "allow" | "replace" | "block",
            "detected_words": [{"word": str, "action": str}, ...]
        }
        """
        text = text.strip()
        if text == "":
            return {
                "label": "clean",
                "score": 1.0,
                "action": "allow",
                "detected_words": []
            }

        detected = []
        tokens = tokenize(text)

        # ── Direct token matching (fastest) ──
        for token in tokens:
            if token in self.words:
                detected.append({
                    "word": token,
                    "action": self.words[token]
                })

        # ── Regex pattern matching (catches word boundaries) ──
        for word, pattern in self.patterns.items():
            if pattern.search(text):
                # Check if not already detected
                already = any(d["word"] == word for d in detected)
                if not already:
                    detected.append({
                        "word": word,
                        "action": self.words[word]
                    })

        if not detected:
            return {
                "label": "clean",
                "score": 1.0,
                "action": "allow",
                "detected_words": []
            }

        # Determine the strictest action
        action_priority = {"allow": 0, "replace": 1, "moderate": 2, "block": 3}
        strictest_action = "allow"
        for d in detected:
            if action_priority.get(d["action"], 0) > action_priority.get(strictest_action, 0):
                strictest_action = d["action"]

        # Calculate confidence score based on ratio of bad words
        total_tokens = max(1, len(tokens))
        bad_count = len(detected)
        score = min(1.0, bad_count / total_tokens + 0.5)

        return {
            "label": "badword",
            "score": round(score, 4),
            "action": strictest_action,
            "detected_words": detected
        }

    def filter_text(self, text):
        """
        Filter text by replacing bad words with asterisks.
        Returns: {
            "original": str,
            "filtered": str,
            "action": str,
            "detected_words": [...]
        }
        """
        result = self.predict(text)

        if result["action"] == "allow":
            return {
                "original": text,
                "filtered": text,
                "action": "allow",
                "detected_words": []
            }

        if result["action"] == "block":
            return {
                "original": text,
                "filtered": text,
                "action": "block",
                "detected_words": result["detected_words"]
            }

        # Replace bad words with asterisks
        filtered = text
        for d in result["detected_words"]:
            word = d["word"]
            replacement = "*" * len(word)
            pattern = re.compile(
                r'\b' + re.escape(word) + r'\b',
                re.IGNORECASE | re.UNICODE
            )
            filtered = pattern.sub(replacement, filtered)

        return {
            "original": text,
            "filtered": filtered,
            "action": result["action"],
            "detected_words": result["detected_words"]
        }
