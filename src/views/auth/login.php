<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Tunivoyage</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="card">
            <h2 class="title">Connexion</h2>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if(isset($_SESSION['verify_success'])): ?>
                <div class="alert alert-success"><?= htmlspecialchars($_SESSION['verify_success']); unset($_SESSION['verify_success']); ?></div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/login" method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="exemple@mail.com" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-primary">Se connecter</button>
                <div style="text-align:center; margin-top:2rem;">
                    <a href="<?= BASE_URL ?>/register" style="color:var(--text-muted); text-decoration:none; font-size:0.9rem;">Pas de compte ? <span style="color:var(--primary); font-weight:600;">S'inscrire</span></a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
