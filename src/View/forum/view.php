<?php
    $role = strtoupper((string) ($_SESSION['role'] ?? ''));
    $isAdmin = ($role === 'ROLE_ADMIN');
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
    $postId = (int) ($post['post_id'] ?? 0);
?>

<div class="forum-page-shell">
    <section class="forum-page-hero forum-page-hero-compact">
        <h1 class="forum-page-title">Discussion TuniVoyage</h1>
        <p class="forum-page-subtitle">Consultez le detail d un post et continuez la conversation avec le meme univers visuel que le dashboard.</p>
    </section>

    <div class="card forum-thread-card">
        <div style="display: flex; gap: 15px; align-items: center;">
            <div style="font-weight: 700; color: var(--primary-dark);"><?= htmlspecialchars($post['username'] ?? 'Utilisateur inconnu') ?></div>
            <div style="color: #888; font-size: 0.85rem;"><?= htmlspecialchars($post['created_at']) ?></div>
            <div style="margin-left: auto;">
                <?php if(($post['sentiment'] ?? 'neutral') === 'positive'): ?>
                    :)
                <?php elseif(($post['sentiment'] ?? 'neutral') === 'negative'): ?>
                    :(
                <?php else: ?>
                    :|
                <?php endif; ?>
            </div>
        </div>
        <p style="margin: 1.5rem 0; font-size: 1.2rem;"><?= nl2br(htmlspecialchars($post['content'])) ?></p>

        <?php $postImageUrl = mediaUrl($post['image_path'] ?? ''); ?>
        <?php if($postImageUrl !== ''): ?>
            <div style="margin: 1rem 0;">
                <img src="<?= htmlspecialchars($postImageUrl) ?>" alt="Post image" style="max-width: 100%; border-radius: 8px;">
            </div>
        <?php endif; ?>

        <?php if($currentUserId === (int) ($post['user_id'] ?? 0) || $isAdmin): ?>
            <div style="display:flex; flex-wrap:wrap; gap:10px; margin-top: 1rem;">
                <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_edit&id=' . $postId . '&return_to=' . rawurlencode(appUrl('index.php?action=posts_view&id=' . $postId)))) ?>" class="btn btn-primary">Modifier</a>
                <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_delete&id=' . $postId)) ?>" class="btn btn-danger" onclick="return confirm('Supprimer ce post ?')">Supprimer</a>
            </div>
        <?php endif; ?>

        <div style="border-top: 1px solid #eee; padding-top: 1.5rem; margin-top: 2rem;">
            <h3>Commentaires</h3>

            <?php
                $threadIdPrefix = 'view-' . $postId;
                $threadReturnTo = appUrl('index.php?action=posts_view&id=' . $postId);
                include __DIR__ . '/_comments_thread.php';
            ?>

            <?php if($currentUserId > 0): ?>
                <div style="margin-top: 2rem; background: #f9f9f9; padding: 1rem; border-radius: 8px;">
                    <h4>Ajouter un commentaire</h4>
                    <form action="<?= htmlspecialchars(appUrl('index.php?action=comments_add')) ?>" method="POST" novalidate>
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars(appUrl('index.php?action=posts_view&id=' . $postId)) ?>">
                        <div class="form-group">
                            <textarea name="content" rows="3" placeholder="Votre commentaire..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Commenter</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <a href="<?= htmlspecialchars(appUrl('forum/')) ?>" class="btn btn-soft">Retour au Forum</a>
</div>

<script>
    function toggleReplyForm(formId, textId) {
        const form = document.getElementById(formId);
        if (!form) return;
        const isHidden = form.style.display === 'none' || form.style.display === '';
        form.style.display = isHidden ? 'flex' : 'none';
        if (isHidden && textId) {
            const txt = document.getElementById(textId);
            if (txt) txt.focus();
        }
    }
</script>
