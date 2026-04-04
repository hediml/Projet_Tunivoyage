<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand-chip">Account Verification</div>
        <h1 class="auth-title">Verifier votre compte</h1>
        <p class="auth-subtitle">Entrez le code envoye a <strong><?= htmlspecialchars($verifyEmail) ?></strong>.</p>

        <?php if(!empty($verifyError)): ?>
            <div class="card flash flash-error">
                <?= htmlspecialchars($verifyError) ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(appUrl('index.php?action=verify')) ?>" method="POST" data-validate>
            <div class="form-group">
                <label for="code">Code de verification</label>
                <input type="text" id="code" name="code" required minlength="6" maxlength="6" placeholder="123456" class="verify-code-input">
            </div>

            <button type="submit" class="btn btn-primary auth-submit">Verifier mon compte</button>
        </form>

        <div class="auth-footer-links">
            <span>Besoin d'un autre compte ?</span>
            <a href="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>">Retour a l'inscription</a>
        </div>
    </div>
</div>
