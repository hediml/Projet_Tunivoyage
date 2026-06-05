<?php
$content = <<<'EOT'
<?php $pageTitle = 'Forum'; ?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>📝 Forum TuniVoyage</h1>
        <?php if (User::isLoggedIn()): ?>
            <a href="index.php?action=post_create" class="btn btn-primary">✏️ Nouveau Post</a>
        <?php endif; ?>
    </div>

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <h3>Aucun post pour le moment</h3>
            <p>Soyez le premier à partager votre expérience !</p>
            <?php if (User::isLoggedIn()): ?>
                <a href="index.php?action=post_create" class="btn btn-primary mt-2">✏️ Créer un post</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
        <div class="card fade-in" id="post-<?= $post['post_id'] ?>">
            <div class="card-header">
                <div class="user-info">
                    <div class="avatar"><?= strtoupper(mb_substr($post['username'], 0, 1)) ?></div>
                    <div>
                        <div class="name"><?= htmlspecialchars($post['username']) ?></div>
                        <div class="date"><?= date('d/m/Y à H:i', strtotime($post['created_at'])) ?></div>
                    </div>
                </div>
                <?php if (User::isLoggedIn() && $post['user_id'] == User::getCurrentUserId()): ?>
                    <div class="post-actions">
                        <a href="index.php?action=post_edit&id=<?= $post['post_id'] ?>" class="btn btn-icon btn-sm" title="Modifier">✏️</a>
                        <a href="index.php?action=post_delete&id=<?= $post['post_id'] ?>" class="btn btn-danger btn-sm" title="Supprimer">🗑️</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-body">
                <p class="post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></p>
                <?php if (!empty($post['image_path'])): ?>
                    <img src="<?= htmlspecialchars($post['image_path']) ?>" alt="Image" class="post-image">
                <?php endif; ?>
                <?php if (!empty($post['sentiment']) && $post['sentiment'] !== 'neutral'): ?>
                    <span class="btn btn-sm btn-secondary" style="cursor: default; margin-top: 8px;">
                        <?php
                            $sentimentEmojis = ['joy' => '😊', 'sadness' => '😢', 'anger' => '😠', 'fear' => '😰'];
                            echo ($sentimentEmojis[$post['sentiment']] ?? '😐') . ' ' . ucfirst($post['sentiment']);
                        ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="card-footer">
                <span class="text-muted" style="font-size: 0.85rem; font-weight: 600;">
                    💬 <?= $post['comment_count'] ?> commentaire<?= $post['comment_count'] > 1 ? 's' : '' ?>
                </span>
            </div>

            <div class="comments-section">
                <?php if (!empty($post['comments'])): ?>
                    <?php foreach ($post['comments'] as $comment): ?>
                        <div class="comment">
                            <div class="avatar avatar-sm"><?= strtoupper(mb_substr($comment['username'], 0, 1)) ?></div>
                            <div class="comment-body">
                                <span class="comment-username"><?= htmlspecialchars($comment['username']) ?></span>
                                <p class="comment-text"><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
                                <div class="comment-meta">
                                    <span><?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?></span>
                                    <?php if (User::isLoggedIn() && $comment['user_id'] == User::getCurrentUserId()): ?>
                                        <a href="index.php?action=comment_delete&id=<?= $comment['id_comments'] ?>&post_id=<?= $post['post_id'] ?>" 
                                           class="btn btn-ghost btn-sm" style="padding:2px 8px; font-size:0.75rem; color:var(--error);">🗑️</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (User::isLoggedIn()): ?>
                    <form method="POST" action="index.php?action=comment_add" class="comment-form">
                        <input type="hidden" name="post_id" value="<?= $post['post_id'] ?>">
                        <div class="avatar avatar-sm"><?= strtoupper(mb_substr(User::getCurrentUsername(), 0, 1)) ?></div>
                        <input type="text" name="content" placeholder="Écrire un commentaire..." required>
                        <button type="submit" class="btn btn-primary btn-sm">💬</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
EOT;
file_put_contents('C:/Users/HP/hedi_web/views/posts/index.php', $content);
echo "Done.\n";
