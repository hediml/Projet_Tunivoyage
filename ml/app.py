import json
import pickle
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path


BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "model.pkl"
HOST = "127.0.0.1"
PORT = 5001


def load_model():
    if not MODEL_PATH.exists():
        raise RuntimeError("Model not found. Run: python train_model.py")
    with open(MODEL_PATH, "rb") as f:
        return pickle.load(f)


MODEL = load_model()


class ModerationHandler(BaseHTTPRequestHandler):
    def do_POST(self):
        if self.path == "/predict":
            self._handle_predict()
        elif self.path == "/predict/detailed":
            self._handle_predict(detailed=True)
        elif self.path == "/filter":
            self._handle_filter()
        else:
            self.send_json({"error": "Endpoint not found"}, status=404)

    def do_GET(self):
        if self.path == "/health":
            self.send_json({
                "status": "ok",
                "model": "PatternLearningTextModerator",
                "labels": MODEL.LABELS,
            })
            return
        self.send_json({"error": "Endpoint not found"}, status=404)

    def _handle_predict(self, detailed=False):
        payload = self._read_json()
        text = str(payload.get("text", "")).strip()
        if not text:
            self.send_json({"error": "Empty text"}, status=422)
            return

        result = MODEL.predict(text)
        response = {
            "label": result["label"],
            "score": result["score"],
            "action": result["action"],
            "detected_words": result["detected_words"],
        }
        if detailed and "probabilities" in result:
            response["probabilities"] = result["probabilities"]
        self.send_json(response)

    def _handle_filter(self):
        payload = self._read_json()
        text = str(payload.get("text", "")).strip()
        if not text:
            self.send_json({"error": "Empty text"}, status=422)
            return

        result = MODEL.filter_text(text)
        self.send_json(result)

    def _read_json(self):
        length = int(self.headers.get("Content-Length", "0"))
        body = self.rfile.read(length).decode("utf-8") if length > 0 else "{}"
        try:
            return json.loads(body)
        except json.JSONDecodeError:
            return {}

    def send_json(self, payload, status=200):
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, format, *args):
        return


def main():
    server = HTTPServer((HOST, PORT), ModerationHandler)
    print(f"ML Text Moderation API running on http://{HOST}:{PORT}")
    print(f"Labels: {MODEL.LABELS}")
    print("Endpoints:")
    print("  POST /predict          -> {label, score, action, detected_words}")
    print("  POST /predict/detailed -> includes probabilities")
    print("  POST /filter           -> {original, filtered, action, detected_words}")
    print("  GET  /health           -> {status, model, labels}")
    server.serve_forever()


if __name__ == "__main__":
    main()
