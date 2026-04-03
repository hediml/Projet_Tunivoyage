<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification - Tunivoyage</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="card">
            <h2 class="title">Vérification</h2>
            <p style="text-align:center; color:var(--text-muted); margin-bottom:2.5rem;">Un code de vérification a été envoyé à : <br><strong style="color:var(--text-main);"><?= htmlspecialchars($email) ?></strong></p>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/verify" method="POST">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <div class="form-group">
                    <label>Code de vérification (6 chiffres)</label>
                    <input type="text" name="code" class="form-control" placeholder="123456" maxlength="6" style="text-align:center; font-size:1.5rem; letter-spacing:0.5rem;" required>
                </div>
                <button type="submit" class="btn-primary">Vérifier mon compte</button>
                <div style="text-align:center; margin-top:2rem;">
                    <a href="<?= BASE_URL ?>/logout" style="color:var(--text-muted); text-decoration:none; font-size:0.9rem;">Retour à la connexion</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
