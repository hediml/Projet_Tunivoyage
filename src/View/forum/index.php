<?php
    $role = strtoupper((string) ($_SESSION['role'] ?? ''));
    $isAdmin = ($role === 'ROLE_ADMIN');
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
?>

<h1 style="margin-bottom: 0.8rem;">Forum TuniVoyage</h1>

<div class="forum-page-shell">
    <section class="forum-page-hero">
        <h1 class="forum-page-title">Forum TuniVoyage</h1>
        <p class="forum-page-subtitle">Retrouvez l ambiance visuelle du dashboard et partagez vos experiences avec la communaute.</p>
    </section>

    <?php if($currentUserId > 0): ?>
        <div class="forum-shell">
            <div class="forum-shell-top">
                <span>Connecte : <?= htmlspecialchars($_SESSION['username'] ?? 'Utilisateur') ?></span>
            </div>

            <form action="<?= htmlspecialchars(appUrl('index.php?action=posts_create')) ?>" method="POST" enctype="multipart/form-data" novalidate>
                <textarea name="content" placeholder="Quoi de neuf ? Partagez votre experience..."></textarea>
                <div class="forum-shell-actions">
                    <input type="file" name="image" id="forum-image-input" accept="image/*" style="display:none;">
                    <button type="button" class="btn btn-soft" id="forum-image-btn">Image</button>
                    <span class="forum-file-label" id="forum-image-label"></span>
                    <div class="spacer"></div>
                    <button type="submit" class="btn btn-primary">Publier</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
        <?php
            $postId = (int) $post['post_id'];
            $comments = $commentsByPost[$postId] ?? [];
            $sentiment = strtolower((string) ($post['sentiment'] ?? 'neutral'));
            $sentimentLabel = 'Neutre';
            if($sentiment === 'positive') {
                $sentimentLabel = 'Positif';
            } elseif($sentiment === 'negative') {
                $sentimentLabel = 'Negatif';
            }
            $imageUrl = mediaUrl($post['image_path'] ?? '');
        ?>

        <div class="forum-post">
            <div class="forum-post-header">
                <span class="forum-post-user"><?= htmlspecialchars($post['username'] ?? 'Utilisateur inconnu') ?></span>
                <span class="forum-post-date"><?= htmlspecialchars($post['created_at']) ?></span>
                <span class="sentiment-badge"><?= htmlspecialchars($sentimentLabel) ?></span>
            </div>

            <div class="forum-post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></div>

            <?php if($imageUrl !== ''): ?>
                <img class="forum-post-image" src="<?= htmlspecialchars($imageUrl) ?>" alt="Post image">
            <?php endif; ?>

            <div class="forum-post-footer">
                <?php if($currentUserId === (int) $post['user_id'] || $isAdmin): ?>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_edit&id=' . $postId . '&return_to=' . rawurlencode(appUrl('forum/')))) ?>" style="color:#2f8f35; font-weight:700;">Modifier</a>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_delete&id=' . $postId)) ?>" style="color:#d32f2f;" onclick="return confirm('Supprimer ce post ?')">Supprimer</a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_view&id=' . $postId)) ?>" style="color:#2f8f35; font-weight:700;">Page detail</a>
            </div>

            <div class="comment-box">
                <h3 style="margin: 0 0 0.7rem; color:#1b5e20;">Commentaires</h3>
                <?php
                    $threadIdPrefix = 'idx-' . $postId;
                    $threadReturnTo = appUrl('forum/');
                    include __DIR__ . '/_comments_thread.php';
                ?>

                <?php if($currentUserId > 0): ?>
                    <form class="comment-form" action="<?= htmlspecialchars(appUrl('index.php?action=comments_add')) ?>" method="POST" novalidate>
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars(appUrl('forum/')) ?>">
                        <textarea name="content" placeholder="Ajouter un commentaire..."></textarea>
                        <button type="submit" class="btn btn-primary">Publier</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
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

    const forumImageInput = document.getElementById('forum-image-input');
    const forumImageBtn = document.getElementById('forum-image-btn');
    const forumImageLabel = document.getElementById('forum-image-label');

    if (forumImageBtn && forumImageInput && forumImageLabel) {
        forumImageBtn.addEventListener('click', function() {
            forumImageInput.click();
        });
        forumImageInput.addEventListener('change', function() {
            if (forumImageInput.files.length > 0) {
                forumImageLabel.textContent = forumImageInput.files[0].name;
            } else {
                forumImageLabel.textContent = '';
            }
        });
    }
</script>
