<section class="auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Connexion</span>
        <h1>Espace TuniVoyage</h1>
        <p>Accedez au forum, a la messagerie et a votre espace client avec le meme style que les autres pages cote client.</p>

        <form class="entity-form" action="<?= htmlspecialchars(appUrl('index.php?action=login')) ?>" method="POST" novalidate>
            <input type="hidden" name="next" value="<?= htmlspecialchars($next ?? appUrl('index.php?action=home')) ?>">

            <div class="form-grid one-col">
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="email@example.com" autocomplete="email">
                </div>

                <div>
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" placeholder="Votre mot de passe" autocomplete="current-password">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Se connecter</button>
                <a href="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>" class="btn btn-secondary">Creer un compte</a>
            </div>

            <?php if (!empty($_SESSION['failed_email'])): ?>
                <div style="margin-top: 1rem; text-align: center;">
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=forgot_password_request')) ?>" class="btn btn-soft" style="width: 100%; border-color: #dce7dd; color: #1b5e20;">Mot de passe oublié ?</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</section>
