# TuniVoyage

Application desktop JavaFX dédiée à l'écotourisme en Tunisie: découverte de destinations, réservations, forum communautaire, gestion des réclamations, boutique d'équipements et espace administrateur.

## Sommaire
1. [Objectifs du projet](#objectifs-du-projet)
2. [Fonctionnalités détaillées](#fonctionnalités-détaillées)
3. [Architecture technique](#architecture-technique)
4. [Stack et dépendances](#stack-et-dépendances)
5. [Structure du dépôt](#structure-du-dépôt)
6. [Prérequis](#prérequis)
7. [Installation et démarrage](#installation-et-démarrage)
8. [Configuration](#configuration)
9. [Base de données](#base-de-données)
10. [Build et packaging](#build-et-packaging)
11. [Déploiement desktop](#déploiement-desktop)
12. [Sécurité et bonnes pratiques](#sécurité-et-bonnes-pratiques)
13. [Roadmap](#roadmap)

## Objectifs du projet
- Digitaliser l’expérience de voyage nature (camping, randonnée, découverte).
- Centraliser des services orientés communauté (forum, messagerie, chatbot).
- Fournir un back-office d’administration des contenus et utilisateurs.
- Intégrer des services intelligents (analyse de sentiment, suggestions IA, modération assistée).

## Fonctionnalités détaillées

### 1. Gestion des utilisateurs
Chemins principaux:
- `AllProject/src/main/java/controllers/utilisateur/`
- `AllProject/src/main/java/services/utilisateur/`
- `AllProject/src/main/resources/gui/utilisateur/`

Tâches couvertes:
- Inscription utilisateur avec vérification.
- Connexion/déconnexion et gestion de session.
- Gestion du profil utilisateur.
- Login biométrique visage (capture + reconnaissance via OpenCV).
- Tableau de bord admin des utilisateurs.

### 2. Module destinations
Chemins principaux:
- `AllProject/src/main/java/controllers/destination/`
- `AllProject/src/main/java/services/destination/`
- `AllProject/src/main/resources/gui/destination/`

Tâches couvertes:
- CRUD des destinations.
- Consultation en mode liste + fiche détaillée.
- Sélection sur carte (`map-picker-osm.html`).
- Typologie des destinations.
- Intégration météo côté service.

### 3. Module réservations
Chemins principaux:
- `AllProject/src/main/java/controllers/reservation/`
- `AllProject/src/main/java/services/reservation/`
- `AllProject/src/main/java/dao/reservation/`
- `AllProject/src/main/resources/gui/reservation/`

Tâches couvertes:
- Création de réservation.
- Consultation des réservations personnelles.
- Couche DAO + service pour la persistance.

### 4. Module réclamations
Chemins principaux:
- `AllProject/src/main/java/controllers/reclamation/`
- `AllProject/src/main/java/services/reclamation/`
- `AllProject/src/main/java/dao/reclamation/`
- `AllProject/src/main/resources/gui/reclamation/`

Tâches couvertes:
- Dépôt et suivi des réclamations utilisateur.
- Vue d’administration des déclarations.
- Enregistrement audio et speech-to-text (services dédiés).

### 5. Module forum et messagerie
Chemins principaux:
- `AllProject/src/main/java/controllers/forum/`
- `AllProject/src/main/java/services/forum/`
- `AllProject/src/main/resources/gui/forum/`

Tâches couvertes:
- Publication de posts avec média.
- Commentaires et réponses.
- Messagerie privée entre utilisateurs.
- Dashboard admin de modération des posts.
- Historique des conversations chatbot.
- Analyse émotionnelle / sentiment des contenus.

### 6. Module chatbot & services IA
Chemins principaux:
- `AllProject/src/main/java/services/ai/`
- `AllProject/src/main/java/services/forum/GroqAiService.java`
- `AllProject/src/main/java/services/SmartReplyService.java`
- `AllProject/src/main/java/services/TextCorrectorService.java`
- `AllProject/src/main/java/services/SentimentApiService.java`

Tâches couvertes:
- Assistant conversationnel dans l’interface.
- Propositions de réponses rapides.
- Correction/amélioration de texte.
- Détection de sentiment pour enrichir le forum.

### 7. Module boutique (e-commerce)
Chemins principaux:
- `AllProject/src/main/java/controllers/boutique/`
- `AllProject/src/main/java/services/boutique/`
- `AllProject/src/main/resources/gui/boutique/`

Tâches couvertes:
- Gestion catégories et matériels (admin).
- Parcours client: listing, détail, panier, checkout.
- Gestion commandes (front + back-office).
- Historique des commandes client.
- Paiement Stripe (service dédié).

### 8. Dashboard et administration transverse
Chemins principaux:
- `AllProject/src/main/java/controllers/AdminMainDashboardController.java`
- `AllProject/src/main/java/controllers/AdminStatsController.java`
- `AllProject/src/main/java/controllers/DashboardController.java`

Tâches couvertes:
- Supervision des modules.
- Statistiques globales (utilisateurs, posts, commentaires, etc.).
- Outils de modération/contenu.

## Architecture technique
Architecture en couches:
- `entities/`: modèles métier.
- `dao/`: accès base de données.
- `services/`: logique applicative et intégrations externes.
- `controllers/`: logique de présentation JavaFX.
- `resources/gui`: vues FXML.
- `resources/css`: thèmes et styles.

Point d’entrée:
- Classe de lancement: `launcher.TuniVoyageLauncher`
- Boot JavaFX: `tests.MainFX`

## Stack et dépendances
- Java 17
- JavaFX 17
- Maven
- H2 (mode local) + MariaDB Connector
- OpenCV (reconnaissance visage)
- JavaMail
- OpenPDF
- Stripe Java SDK
- JSON / Gson

Fichier Maven principal:
- `AllProject/pom.xml`

## Structure du dépôt
```text
PIDEV_3A13_TUNIVOYAGE-main/
├── AllProject/
│   ├── src/main/java/
│   ├── src/main/resources/
│   ├── config/application.properties
│   ├── deployment/
│   ├── data/
│   └── pom.xml
├── QUICK_START.md
├── CONFIGURE_EMAIL.md
└── README.md
```

## Prérequis
- JDK 17 installé.
- Maven 3.9+ installé.
- Windows recommandé pour les scripts `.bat` et `.ps1` fournis.
- Optionnel: MariaDB/MySQL si vous ne voulez pas utiliser la base locale H2.

## Installation et démarrage
Depuis la racine du projet:

```powershell
cd AllProject
mvn clean compile
mvn javafx:run
```

L’application démarre sur l’écran d’accueil (`/gui/Accueil.fxml`).

## Configuration
Fichiers de configuration:
- `AllProject/config/application.properties` (prioritaire en déploiement)
- `AllProject/src/main/resources/config.properties` (fallback interne)

Paramètres principaux:
- Base de données: `db.driver`, `db.url`, `db.user`, `db.password`
- Stockage fichiers: `storage.root`, `storage.base.url`, `storage.server.*`
- Email: `mail.mode`, `mail.smtp.*`
- IA/API: `groq.api.key`, `unsplash.access.key`, etc.
- Paiement: `stripe.secret.key`, `stripe.currency`, URLs succès/annulation

## Base de données
Le projet supporte:
- MariaDB (configuration active par défaut dans plusieurs fichiers).
- H2 locale (utile pour exécution autonome desktop).

Comportement au démarrage:
- Connexion DB via `utils.MyDatabase`.
- Vérification/migrations automatiques de schéma.
- Initialisation via script si DB H2 vide (`db.init.script`).

Script SQL utile:
- Seed forum: `AllProject/deployment/database/forum_posts_seed.sql`

## Build et packaging
Créer le JAR exécutable:

```powershell
cd AllProject
mvn clean package
```

Le plugin `maven-shade-plugin` génère un artefact exécutable avec `launcher.TuniVoyageLauncher` comme main class.

## Déploiement desktop
Le dossier `AllProject/deployment/` contient des scripts de lancement:
- `LAUNCH_TUNIVOYAGE.bat`
- `DEBUG_TUNIVOYAGE.bat`
- `RESET_LOCAL_DATABASE.bat`

Le package peut inclure:
- runtime Java embarqué
- JAR applicatif
- base locale H2
- répertoires de stockage uploads/mailbox

## Sécurité et bonnes pratiques
Avant publication GitHub, il est fortement recommandé de:
- Retirer les clés API/Stripe réelles du dépôt.
- Ajouter un `.env.example` ou `application.properties.example`.
- Ignorer les données locales sensibles (`uploads/`, `data/mailbox/`, fichiers DB).
- Régénérer les secrets si des clés ont déjà été exposées.

## Roadmap
- Renforcer les tests unitaires/integration (services + DAO).
- Ajouter CI/CD GitHub Actions pour build automatique.
- Ajouter journalisation structurée et monitoring.
- Durcir la gestion des rôles et des permissions.
- Industrialiser la configuration multi-environnements (dev/staging/prod).
