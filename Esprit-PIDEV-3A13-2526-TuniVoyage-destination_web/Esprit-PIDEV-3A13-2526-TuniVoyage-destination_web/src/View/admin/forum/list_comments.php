<div class="admin-header">
    <h1>Moderation des commentaires</h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn btn-soft">Retour au tableau de bord</a>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_posts')) ?>" class="btn btn-primary">Gerer les publications</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Utilisateur</th>
                <th>ID publication</th>
                <th>Commentaire</th>
                <th>Extrait publication</th>
                <th>Cree le</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($comments) === 0): ?>
                <tr>
                    <td colspan="7" style="text-align:center;">Aucun commentaire trouve.</td>
                </tr>
            <?php else: ?>
                <?php foreach($comments as $comment): ?>
                    <?php
                        $postContent = (string) ($comment['post_content'] ?? '');
                        if(function_exists('mb_strlen') && mb_strlen($postContent) > 80) {
                            $postContent = mb_substr($postContent, 0, 80) . '...';
                        } elseif(strlen($postContent) > 80) {
                            $postContent = substr($postContent, 0, 80) . '...';
                        }
                    ?>
                    <tr>
                        <td><?= (int) $comment['id_comments'] ?></td>
                        <td><?= htmlspecialchars($comment['username'] ?? 'Inconnu') ?></td>
                        <td><?= (int) $comment['post_id'] ?></td>
                        <td class="admin-content-cell"><?= nl2br(htmlspecialchars($comment['content'])) ?></td>
                        <td><?= htmlspecialchars($postContent) ?></td>
                        <td><?= htmlspecialchars($comment['created_at']) ?></td>
                        <td>
                            <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_comment_delete')) ?>" method="POST" onsubmit="return confirm('Supprimer ce commentaire ?');">
                                <input type="hidden" name="comment_id" value="<?= (int) $comment['id_comments'] ?>">
                                <button type="submit" class="btn btn-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
