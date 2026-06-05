TuniVoyage - package bureau autonome

Utilisation
1. Extraire le dossier ou le fichier ZIP.
2. Lancer TuniVoyage.exe.

Ce package ne demande pas XAMPP, MySQL ni Apache.

Ou se trouvent les donnees
- data\tunivoyagee.mv.db : base locale de l'application
- uploads\ : images, pieces jointes et fichiers locaux
- data\mailbox\ : emails sauvegardes localement si le mode mail local est actif

Fichiers utiles
- TuniVoyage.exe : lancement normal
- LAUNCH_TUNIVOYAGE.bat : lancement alternatif
- DEBUG_TUNIVOYAGE.bat : lancement avec console de diagnostic
- RESET_LOCAL_DATABASE.bat : reinitialise la base locale a partir du script embarque au prochain lancement

Important
- Ce dossier contient l'application compilee uniquement. Le code source n'est pas inclus.
- Si vous supprimez le fichier de base locale, l'application le recreera depuis database\tunivoyagee-h2.sql.
