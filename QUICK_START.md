# ⚡ Guide Rapide - TuniVoyage

## 🚀 Démarrer l'Application

Copie-colle ce command dans PowerShell:

```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"; cd C:\Users\HP\PIDEV_3A13_TUNIVOYAGE-main\AllProject; & "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" javafx:run
```

**Résultat attendu:**
```
Application TuniVoyage demarree avec succes.
Connexion a la base locale etablie avec succes.
Migration DB terminee avec succes.
```

---

## 📧 Configuration Email (Optionnel mais Recommandé)

### ❌ Actuellement: Emails sauvegardés localement
Les codes de vérification sont sauvegardés dans: `AllProject/data/mailbox/`

### ✅ À faire: Envoyer les emails via SMTP

**Pour Gmail (recommandé):**

1. Générer un mot de passe d'application:
   - Allez à: [myaccount.google.com/app-passwords](https://myaccount.google.com/app-passwords)
   - Sélectionnez: Mail / Windows
   - Copiez le mot de passe généré

2. Éditez: `config/application.properties`
   ```properties
   mail.mode=smtp
   mail.smtp.username=votre-email@gmail.com
   mail.smtp.password=xxxx xxxx xxxx xxxx
   mail.from.email=votre-email@gmail.com
   ```

3. Redémarrez l'application

📖 **Documentation complète:** Voir `CONFIGURE_EMAIL.md`

---

## ✅ Problèmes Résolus

| Problème | Solution |
|----------|----------|
| 🔴 App ne démarre pas | ✅ Mis à jour JAVA_HOME et recompilé |
| 🔴 Erreur `isBlank()` | ✅ Nettoyé target/ et utilisé Java 17 |
| 🔴 BD non connectée | ✅ Application fonctionne, BD initialisée |
| 🔴 Emails pas envoyés | ✅ Mode local activé, SMTP configurable |

---

## 🧪 Tester l'Application

### Créer un compte (USER)
1. Cliquez sur "S'inscrire"
2. Entrez: email, password
3. **Vérification email:**
   - Mode LOCAL: Consultez `data/mailbox/` pour le code
   - Mode SMTP: Vérifiez votre boîte email

### Test Admin
- Email: `admin@tunivoyage.com@gmail.com`
- Le compte admin est auto-vérifié (pas de code nécessaire)

---

## 📁 Fichiers Importants

```
AllProject/
├── config/application.properties          ← Configuration principale
├── src/main/resources/config.properties   ← Configuration par défaut
├── src/main/java/
│   ├── utils/EmailUtil.java              ← Système d'email
│   ├── services/EmailService.java        ← Service email unifiée
│   └── services/utilisateur/ServiceUser.java
├── data/
│   └── mailbox/                          ← Emails locaux stockés ici
└── target/classes/                       ← Classes compilées

Documentation:
├── CONFIGURE_EMAIL.md                    ← Guide détaillé email
├── RAPPORT_RESOLUTION.md                 ← Rapport complet
└── QUICK_START.md                        ← Ce fichier
```

---

## 🛠️ Dépannage Rapide

### Les fichiers de email ne sont pas créés
```powershell
Get-ChildItem "AllProject/data/mailbox/"
```

### Recompiler
```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"
cd AllProject
& "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" clean compile
```

### Mode de débogage
```powershell
$env:JAVA_HOME = "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\jbr"
cd AllProject
& "C:\Program Files\JetBrains\IntelliJ IDEA 2025.3.2\plugins\maven\lib\maven3\bin\mvn.cmd" javafx:run -X
```

---

## ❓ FAQ

**Q: Où sont les codes de vérification stockés?**
R: Dans `AllProject/data/mailbox/` (mode LOCAL) ou envoyés par email (mode SMTP)

**Q: Comment activer l'envoi d'emails réels?**
R: Configurez SMTP dans `config/application.properties` - Voir `CONFIGURE_EMAIL.md`

**Q: L'application démarre mais le interface ne s'affiche pas?**
R: Attendez quelques secondes, l'interface JavaFX peut prendre du temps à charger

**Q: Erreur de port déjà utilisé?**
R: C'est normal au premier démarrage. Le serveur HTTP est déjà en cours d'exécution dans l'instance précédente.

**Q: Comment arrêter l'application?**
R: Fermez la fenêtre JavaFX ou appuyez sur Ctrl+C dans le terminal

---

## 📞 Besoin d'aide?

1. Consulter `RAPPORT_RESOLUTION.md` - Rapport complet des problèmes/solutions
2. Consulter `CONFIGURE_EMAIL.md` - Guide détaillé pour l'email
3. Vérifier les logs dans la fenêtre de l'application

---

**Dernière mise à jour:** 28 Avril 2026
