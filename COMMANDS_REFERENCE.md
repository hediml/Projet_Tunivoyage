# 📟 Carte de Référence - Commandes TuniVoyage

## 🎯 Commandes les Plus Utilisées

### ▶️ DÉMARRER L'APPLICATION

```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"; cd C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject; & "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" javafx:run
```

**Temps d'exécution:** ~30 secondes  
**Résultat:** Interface JavaFX s'ouvre

---

### 🔨 RECOMPILER LE PROJET

```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"; cd C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject; & "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" clean compile
```

**Quand l'utiliser:** Après modification du code  
**Temps d'exécution:** ~5 secondes

---

### 🧹 NETTOYER LES FICHIERS COMPILÉS

```powershell
Remove-Item -Recurse -Force "C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject\target"
```

**Quand l'utiliser:** Si les fichiers sont corrompus ou locked  
**Puis relancer:** `mvn clean compile` ou `mvn javafx:run`

---

### 📧 VÉRIFIER LES EMAILS GÉNÉRÉS (MODE LOCAL)

```powershell
Get-ChildItem "C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject\data\mailbox"
```

**Affiche:** Tous les emails générés localement

---

### 📖 VOIR LE CONTENU D'UN EMAIL

```powershell
Get-Content "C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject\data\mailbox\[FILENAME].txt"
```

**Note:** Remplacez `[FILENAME]` par le nom du fichier

---

### 🔍 CHERCHER UN CODE DE VÉRIFICATION POUR UN EMAIL

```powershell
Get-ChildItem "C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject\data\mailbox" -Filter "*votre-email*" | Get-Content
```

**Remplacez:** `votre-email` par l'email recherché

---

## 🎯 Configuration SMTP (Optionnel)

### Éditer le Fichier de Configuration

```powershell
notepad "C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject\config\application.properties"
```

### Contenu à Modifier (Gmail):

```properties
mail.mode=smtp
mail.smtp.host=smtp.gmail.com
mail.smtp.port=587
mail.smtp.starttls=true
mail.smtp.username=votre-email@gmail.com
mail.smtp.password=xxxx xxxx xxxx xxxx
mail.from.email=votre-email@gmail.com
mail.from.name=TuniVoyage
```

**Note:** Obtenez le mot de passe à: [myaccount.google.com/app-passwords](https://myaccount.google.com/app-passwords)

---

## 🐛 Dépannage

### Erreur: "mvn: Le terme n'est pas reconnu"

```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"
```

Puis relancer la commande Maven

---

### Erreur: "Address already in use"

C'est normal au premier démarrage. Attendez quelques secondes et relancez.

---

### Erreur: "Failed to delete target/"

```powershell
Remove-Item -Recurse -Force "C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject\target" -ErrorAction SilentlyContinue
```

---

### Application lente au démarrage

Attendez 30-60 secondes. JavaFX prend du temps à initialiser.

---

## 📁 Fichiers Importants

| Fichier | Utilité |
|---------|---------|
| `config/application.properties` | Configuration SMTP |
| `data/mailbox/` | Emails stockés en local |
| `src/main/java/utils/EmailUtil.java` | Système d'email |
| `target/classes/` | Classes compilées |

---

## 🔗 Liens Utiles

- **Gmail App Passwords**: https://myaccount.google.com/app-passwords
- **Mailtrap**: https://mailtrap.io
- **Documentation Maven**: https://maven.apache.org

---

## 💾 Configuration Permanente (Optionnel)

Pour éviter de configurer JAVA_HOME à chaque fois:

### Windows (Variables d'Environnement):
1. Windows Key + Pause
2. "Variables d'environnement"
3. Ajouter:
   ```
   JAVA_HOME = C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr
   ```
4. Redémarrer PowerShell

Puis simplifiez les commandes à:
```powershell
cd C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject
mvn javafx:run
```

---

## 📝 Notes Rapides

- ✅ Application compilée avec Java 17
- ✅ Base de données: H2 embarquée
- ✅ Emails: Mode LOCAL par défaut (SMTP optionnel)
- ✅ Interface: JavaFX FXML

---

**Généré le:** 28 Avril 2026
