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
        raise RuntimeError("Modele introuvable. Lancez: python ml/train_model.py")

    with MODEL_PATH.open("rb") as file:
        return pickle.load(file)


MODEL = load_model()


class ModerationHandler(BaseHTTPRequestHandler):
    def do_POST(self):
        if self.path == "/predict":
            self._handle_predict()
        elif self.path == "/filter":
            self._handle_filter()
        else:
            self.send_json({"error": "Endpoint introuvable"}, status=404)

    def do_GET(self):
        if self.path == "/health":
            self.send_json({
                "status": "ok",
                "model": "BadWordDetector",
                "words_count": len(MODEL.words)
            })
            return

        self.send_json({"error": "Endpoint introuvable"}, status=404)

    def _handle_predict(self):
        payload = self._read_json()
        text = str(payload.get("text", "")).strip()

        if text == "":
            self.send_json({"error": "Texte vide"}, status=422)
            return

        result = MODEL.predict(text)
        self.send_json(result)

    def _handle_filter(self):
        payload = self._read_json()
        text = str(payload.get("text", "")).strip()

        if text == "":
            self.send_json({"error": "Texte vide"}, status=422)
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
    print(f"ML Bad-Word API running on http://{HOST}:{PORT}")
    print(f"Mots charges: {len(MODEL.words)}")
    print("Endpoints:")
    print("  POST /predict -> {label, score, action, detected_words}")
    print("  POST /filter  -> {original, filtered, action, detected_words}")
    print("  GET  /health  -> {status, words_count}")
    server.serve_forever()


if __name__ == "__main__":
    main()
