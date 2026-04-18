<?php
    $postId = (int) ($post['post_id'] ?? 0);
    $currentImageUrl = mediaUrl($post['image_path'] ?? '');
    $currentSentiment = strtolower((string) ($post['sentiment'] ?? 'neutral'));
?>

<div class="legacy-forum-shell">
    <section class="section-head legacy-section-head">
        <div>
            <span class="eyebrow">Publication</span>
            <h1>Modifier le post</h1>
            <p>Mettez a jour le texte, le sentiment ou l image de votre publication.</p>
        </div>
        <div class="action-row">
            <a href="<?= htmlspecialchars($returnTo ?? appUrl('forum/')) ?>" class="btn btn-secondary">Retour</a>
        </div>
    </section>

    <div class="panel forum-thread-card">
        <form class="entity-form" action="<?= htmlspecialchars(appUrl('index.php?action=posts_edit&id=' . $postId)) ?>" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo ?? appUrl('forum/')) ?>">

            <div class="form-grid one-col">
                <div>
                    <label for="content">Description du post</label>
                    <textarea name="content" id="content" rows="6" placeholder="Modifiez votre experience..."><?= htmlspecialchars((string) ($post['content'] ?? '')) ?></textarea>
                </div>

                <div>
                    <label for="sentiment">Sentiment</label>
                    <select name="sentiment" id="sentiment">
                        <option value="neutral" <?= $currentSentiment === 'neutral' ? 'selected' : '' ?>>Neutre</option>
                        <option value="positive" <?= $currentSentiment === 'positive' ? 'selected' : '' ?>>Heureux</option>
                        <option value="negative" <?= $currentSentiment === 'negative' ? 'selected' : '' ?>>Triste</option>
                    </select>
                </div>

                <?php if($currentImageUrl !== ''): ?>
                    <div>
                        <label>Image actuelle</label>
                        <div class="forum-post-media">
                            <img src="<?= htmlspecialchars($currentImageUrl) ?>" alt="Image actuelle du post" class="forum-post-preview">
                        </div>
                    </div>
                    <div class="forum-inline-option">
                        <input type="checkbox" name="remove_image" id="remove_image" value="1">
                        <label for="remove_image">Supprimer l image actuelle</label>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="image">Remplacer l image (optionnel)</label>
                    <input type="file" name="image" id="image" accept="image/*">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="<?= htmlspecialchars($returnTo ?? appUrl('forum/')) ?>" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
