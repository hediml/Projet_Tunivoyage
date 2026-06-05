# 🚀 Configuration Gmail SMTP - Guide Rapide

## Étape 1: Générer un mot de passe d'application Gmail

### 1.1 Aller sur Gmail
- Ouvrez [mail.google.com](https://mail.google.com) dans votre navigateur
- Connectez-vous à votre compte Gmail

### 1.2 Activer la vérification en 2 étapes
- Cliquez sur votre photo de profil (en haut à droite)
- Cliquez sur "Gérer votre compte Google"
- Allez dans "Sécurité" (menu de gauche)
- Sous "Connexion à Google", cliquez sur "Vérification en 2 étapes"
- Suivez les étapes pour l'activer

### 1.3 Générer le mot de passe d'application
- Toujours dans "Sécurité", faites défiler vers le bas
- Cliquez sur "Mots de passe des applications"
- Entrez votre mot de passe Google
- Sélectionnez:
  - **Application**: "Mail"
  - **Appareil**: "Windows"
- Cliquez sur "Générer"
- **COPIEZ LE CODE GÉNÉRÉ** (16 caractères, ex: `abcd efgh ijkl mnop`)

---

## Étape 2: Configurer TuniVoyage

### 2.1 Éditer le fichier de configuration
Ouvrez le fichier: `AllProject/config/application.properties`

### 2.2 Remplacer les valeurs
Trouvez cette section:
```properties
# Email configuration - SMTP settings
mail.mode=smtp
mail.smtp.username=your-email@gmail.com
mail.smtp.password=your-app-password
mail.from.email=your-email@gmail.com
```

**Remplacez par vos vraies informations:**
```properties
# Email configuration - SMTP settings
mail.mode=smtp
mail.smtp.username=VOTRE_EMAIL@gmail.com
mail.smtp.password=abcd efgh ijkl mnop
mail.from.email=VOTRE_EMAIL@gmail.com
```

**Exemple concret:**
```properties
mail.smtp.username=moncompte@gmail.com
mail.smtp.password=xyzw abcd efgh ijkl
mail.from.email=moncompte@gmail.com
```

---

## Étape 3: Redémarrer l'application

### 3.1 Arrêter l'application actuelle
Fermez la fenêtre JavaFX de TuniVoyage

### 3.2 Redémarrer
```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"
cd C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject
& "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" javafx:run
```

---

## Étape 4: Tester

### 4.1 Créer un nouveau compte
- Dans l'application, cliquez sur "S'inscrire"
- Entrez un email réel (le vôtre ou un test)
- Soumettez le formulaire

### 4.2 Vérifier l'email
- Ouvrez votre boîte Gmail
- Cherchez l'email de TuniVoyage
- Copiez le code de vérification
- Entrez-le dans l'application

---

## 🔧 Dépannage

### Si les emails ne s'envoient pas:
1. Vérifiez que le mot de passe d'application est correct
2. Vérifiez que la vérification en 2 étapes est activée
3. Vérifiez que vous utilisez le bon email Gmail

### Si vous voulez revenir au mode local:
Changez dans `application.properties`:
```properties
mail.mode=local
```

### Pour utiliser Mailtrap (gratuit pour tests):
```properties
mail.mode=smtp
mail.smtp.host=smtp.mailtrap.io
mail.smtp.port=2525
mail.smtp.username=VOTRE_USERNAME_MAILTRAP
mail.smtp.password=VOTRE_PASSWORD_MAILTRAP
mail.from.email=hello@demomailtrap.com
```

---

## ✅ Résultat attendu

Après configuration, quand quelqu'un crée un compte:
- ✅ L'email de vérification est **envoyé automatiquement**
- ✅ Le destinataire reçoit l'email dans sa boîte Gmail
- ✅ Plus besoin de chercher dans les fichiers locaux

---

**Prêt à configurer votre Gmail? Suivez les étapes ci-dessus!** 🎯