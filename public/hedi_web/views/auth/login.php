<div class="login-wrap">
    <div class="card login-panel">
        <div class="login-brand">TuniVoyage</div>
        <h1 class="login-title">Connexion</h1>
        <p class="login-subtitle">Accedez au forum et a la messagerie.</p>

        <form action="/hedi_web/index.php?action=login" method="POST" data-validate>
        <input type="hidden" name="next" value="<?= htmlspecialchars($next ?? 'index.php?action=posts') ?>">

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="100" placeholder="email@example.com">
        </div>

        <div class="form-group">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required maxlength="100">
        </div>

        <button type="submit" class="btn btn-primary login-submit">Se connecter</button>
        </form>
    </div>
</div>
