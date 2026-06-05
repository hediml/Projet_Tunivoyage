# Configuration du Système d'Email - TuniVoyage

## Problem
Les codes de vérification pour la création de compte n'étaient pas envoyés par email. Ils étaient seulement sauvegardés localement dans le dossier `data/mailbox/`.

## Solution
Le système supporte deux modes d'envoi d'email:
1. **Mode LOCAL** (actuellement actif) - Les emails sont sauvegardés dans des fichiers texte
2. **Mode SMTP** - Les emails sont envoyés via un serveur SMTP (Gmail, Mailtrap, etc.)

---
    
## Option 1: Utiliser Gmail (Recommandé)

### Étapes:

#### 1. Créer un compte Gmail dédié (ou utiliser un existant)
- Accédez à [mail.google.com](https://mail.google.com)
- Créez un compte ou connectez-vous

#### 2. Activer l'authentification à deux facteurs
- Allez à [myaccount.google.com/security](https://myaccount.google.com/security)
- Activez "Vérification en deux étapes"

#### 3. Générer un mot de passe d'application
- Allez à [myaccount.google.com/app-passwords](https://myaccount.google.com/app-passwords)
- Sélectionnez: Mail / Windows
- Générez un mot de passe (16 caractères)
- Copiez le mot de passe généré

#### 4. Configurer le fichier `config/application.properties`
```properties
# Email configuration - SMTP settings
mail.mode=smtp
mail.smtp.host=smtp.gmail.com
mail.smtp.port=587
mail.smtp.starttls=true
mail.smtp.username=votre-email@gmail.com
mail.smtp.password=xxxx xxxx xxxx xxxx
mail.from.email=votre-email@gmail.com
mail.from.name=TuniVoyage
```

Remplacez:
- `votre-email@gmail.com` par votre adresse Gmail
- `xxxx xxxx xxxx xxxx` par le mot de passe généré à l'étape 3

#### 5. Redémarrer l'application
```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"
cd C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject
& "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" javafx:run
```

#### 6. Tester
- Créez un nouveau compte avec une adresse email
- Vous devriez recevoir l'email de vérification immédiatement

---

## Option 2: Utiliser Mailtrap (Pour les tests)

### Étapes:

#### 1. Créer un compte Mailtrap
- Accédez à [mailtrap.io](https://mailtrap.io)
- Créez un compte gratuit

#### 2. Obtenir les credentials SMTP
- Accédez à **Settings > SMTP Settings**
- Copie ces paramètres

#### 3. Configurer `config/application.properties`
```properties
mail.mode=smtp
mail.smtp.host=smtp.mailtrap.io
mail.smtp.port=2525
mail.smtp.starttls=true
mail.smtp.username=votre-username-mailtrap
mail.smtp.password=votre-password-mailtrap
mail.from.email=hello@demomailtrap.com
mail.from.name=TuniVoyage
```

#### 4. Redémarrer l'application
(Même que l'Option 1, étape 5)

#### 5. Vérifier les emails
- Accédez à votre dashboard Mailtrap
- Les emails de test apparaîtront dans l'interface web

---

## Mode LOCAL (Actuellement en production)

Si vous n'avez pas configuré SMTP, les emails sont sauvegardés dans:
```
AllProject/data/mailbox/
```

**Format des fichiers:**
```
TO: user@example.com
SUBJECT: Votre code de verification - TuniVoyage
DATE: 2026-04-28T15:45:44

Bonjour,

Voici votre code de verification : 504275

Ce code expire dans 10 minutes.
...
```

Vous pouvez afficher les codes de vérification manuellement en ouvrant ces fichiers.

---

## Dépannage

### Les emails ne s'envoient toujours pas
1. Vérifiez que `mail.mode=smtp` est configuré
2. Vérifiez que les credentials SMTP sont corrects
3. Vérifiez la connexion Internet
4. Vérifiez les logs de l'application

### Erreur: "No compiler is provided"
Utilisez le JAVA_HOME de IntelliJ:
```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"
```

### Les fichiers locaux s'accumulent
Vous pouvez nettoyer le dossier `data/mailbox/` de temps en temps

---

## Informations de support

Pour plus de détails sur les fournisseurs d'email:
- **Gmail**: [support.google.com/mail](https://support.google.com/mail)
- **Mailtrap**: [mailtrap.io/docs](https://mailtrap.io/docs)
