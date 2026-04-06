<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand-chip">TuniVoyage User + Forum</div>
        <h1 class="auth-title">Connexion</h1>
        <p class="auth-subtitle">Accedez au forum, a la messagerie et a votre espace utilisateur.</p>

        <form action="<?= htmlspecialchars(appUrl('index.php?action=login')) ?>" method="POST" novalidate>
            <input type="hidden" name="next" value="<?= htmlspecialchars($next ?? appUrl('index.php?action=home')) ?>">

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="email@example.com">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" placeholder="Votre mot de passe">
            </div>

            <button type="submit" class="btn btn-primary auth-submit">Se connecter</button>
        </form>

        <div class="auth-footer-links">
            <span>Pas encore de compte ?</span>
            <a href="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>">Creer un compte</a>
        </div>
    </div>
</div>
