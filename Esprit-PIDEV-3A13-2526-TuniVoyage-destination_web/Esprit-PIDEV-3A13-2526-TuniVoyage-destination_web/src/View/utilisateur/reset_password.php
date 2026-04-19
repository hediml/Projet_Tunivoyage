<section class="auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Réinitialisation</span>
        <h1>Nouveau mot de passe</h1>
        <p>Un email contenant un code de réinitialisation a été envoyé à <strong><?= htmlspecialchars($resetEmail) ?></strong>. Entrez ce code ainsi que votre nouveau mot de passe ci-dessous.</p>

        <?php if (!empty($resetError)): ?>
            <div class="alert alert-error" style="margin-bottom: 1.5rem; text-align: left;">
                <?= htmlspecialchars($resetError) ?>
            </div>
        <?php endif; ?>

        <!-- Affichage des messages flash de session gérés globales dans le layout si présents -->

        <form class="entity-form" action="<?= htmlspecialchars(appUrl('index.php?action=reset_password')) ?>" method="POST" novalidate>
            <div class="form-grid one-col">
                <div>
                    <label for="code">Code de réinitialisation (6 chiffres)</label>
                    <input type="text" id="code" name="code" placeholder="123456" pattern="\d{6}" maxlength="6" autocomplete="off" required style="font-size: 1.25rem; letter-spacing: 0.25rem; text-align: center;">
                </div>

                <div>
                    <label for="new_password">Nouveau mot de passe</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Votre nouveau mot de passe" autocomplete="new-password" required>
                </div>

                <div>
                    <label for="confirm_password">Confirmer le mot de passe</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmez le mot de passe" autocomplete="new-password" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Réinitialiser le mot de passe</button>
            </div>
            
            <div style="margin-top: 1rem; text-align: center;">
                <a href="<?= htmlspecialchars(appUrl('login/')) ?>" class="btn btn-soft" style="width: 100%; border-color: #dce7dd; color: #666;">Retour à la connexion</a>
            </div>
        </form>
    </div>
</section>
