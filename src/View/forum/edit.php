<?php
    $postId = (int) ($post['post_id'] ?? 0);
    $currentImageUrl = mediaUrl($post['image_path'] ?? '');
    $currentSentiment = strtolower((string) ($post['sentiment'] ?? 'neutral'));
?>

<div class="forum-page-shell">
    <section class="forum-page-hero forum-page-hero-compact">
        <h1 class="forum-page-title">Modifier le post</h1>
        <p class="forum-page-subtitle">Mettez a jour le texte, le sentiment ou l image de votre publication.</p>
    </section>

    <div class="card forum-thread-card">
        <form action="<?= htmlspecialchars(appUrl('index.php?action=posts_edit&id=' . $postId)) ?>" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo ?? appUrl('forum/')) ?>">

            <div class="form-group">
                <label for="content">Description du post</label>
                <textarea name="content" id="content" rows="6" placeholder="Modifiez votre experience..."><?= htmlspecialchars((string) ($post['content'] ?? '')) ?></textarea>
            </div>

            <div class="form-group">
                <label for="sentiment">Sentiment</label>
                <select name="sentiment" id="sentiment" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 8px;">
                    <option value="neutral" <?= $currentSentiment === 'neutral' ? 'selected' : '' ?>>Neutre</option>
                    <option value="positive" <?= $currentSentiment === 'positive' ? 'selected' : '' ?>>Heureux</option>
                    <option value="negative" <?= $currentSentiment === 'negative' ? 'selected' : '' ?>>Triste</option>
                </select>
            </div>

            <?php if($currentImageUrl !== ''): ?>
                <div class="form-group">
                    <label>Image actuelle</label>
                    <div style="margin-top: 0.75rem;">
                        <img src="<?= htmlspecialchars($currentImageUrl) ?>" alt="Image actuelle du post" style="max-width: 100%; width: 420px; border-radius: 16px; object-fit: cover;">
                    </div>
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                    <input type="checkbox" name="remove_image" id="remove_image" value="1">
                    <label for="remove_image" style="margin:0;">Supprimer l image actuelle</label>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="image">Remplacer l image (optionnel)</label>
                <input type="file" name="image" id="image" accept="image/*">
            </div>

            <div style="margin-top: 1.5rem; display: flex; flex-wrap: wrap; gap: 10px;">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="<?= htmlspecialchars($returnTo ?? appUrl('forum/')) ?>" class="btn btn-soft">Annuler</a>
            </div>
        </form>
    </div>
</div>
