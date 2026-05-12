# Module ML Destination Recommender

Ce dossier contient un second moteur d'IA base sur du machine learning local.

## Fichiers

- `data/destination_training.csv` : jeu d'apprentissage
- `train_model.py` : script d'entrainement
- `model/recommender_model.json` : modele entraine
- `recommender_api.py` : mini API HTTP locale pour Symfony

## Entrainer le modele

Depuis la racine du projet :

```powershell
py ml\train_model.py
```

## Lancer l'API

```powershell
py ml\recommender_api.py
```

L'API repond ensuite sur :

- `GET http://127.0.0.1:8010/health`
- `POST http://127.0.0.1:8010/predict`
