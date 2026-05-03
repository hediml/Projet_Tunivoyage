# ML Content Moderation — TuniVoyage

Machine Learning model for automatic content moderation on the TuniVoyage forum and messaging system.

## Architecture

```
dataset_forum_messages.csv  →  train_model.py  →  model.pkl / label_encoder.pkl
                                                          ↓
                                                       app.py (HTTP API :5001)
                                                          ↓
                                              Symfony ContentFilterService
```

## Labels & Actions

| Label       | Action     | Description                                    |
|-------------|------------|------------------------------------------------|
| `clean`     | `allow`    | Normal content — no moderation needed          |
| `toxic`     | `block`    | Severe insults, hate speech — message blocked  |
| `threat`    | `block`    | Threats of violence — message blocked          |
| `insult`    | `replace`  | Mild profanity — bad words replaced with `***` |
| `sensitive` | `moderate` | Distressing content — flagged for review       |

## Dataset

**181 examples** across 5 categories in French and English:
- 50 clean messages
- 46 toxic messages (strong insults, slurs)
- 20 threat messages
- 30 insult messages (mild profanity)
- 20 sensitive messages
- 15 borderline/neutral messages

## Quick Start

```bash
# 1. Train the model
python ml/train_model.py

# 2. Test accuracy
python ml/test_model.py

# 3. Start the API server
python ml/app.py
```

## API Endpoints

### `POST /predict`
```json
// Request
{"text": "Tu es un connard"}

// Response
{"label": "toxic", "score": 0.9244, "action": "block"}
```

### `POST /predict/detailed`
```json
// Request
{"text": "Ce service est de la merde"}

// Response
{
  "label": "insult",
  "score": 0.857,
  "action": "replace",
  "probabilities": {
    "clean": 0.0021,
    "insult": 0.857,
    "sensitive": 0.0031,
    "threat": 0.0012,
    "toxic": 0.1366
  }
}
```

### `GET /health`
```json
{"status": "ok", "model": "NaiveBayesTextModerator"}
```

## Symfony Integration

Set these in `.env`:
```env
FORUM_ML_PROVIDER=local
FORUM_ML_API_URL=http://127.0.0.1:5001
FORUM_ML_MODERATION_ENABLED=1
```

The `ContentFilterService` uses the ML model as **primary engine**:
1. ML model classifies the full message → decides label + action
2. Dictionary scan catches individual bad words → replaces or blocks
3. The strictest action wins
