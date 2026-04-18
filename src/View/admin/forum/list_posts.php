<div class="admin-header">
    <h1>Gestion du forum</h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn btn-soft">Retour au tableau de bord</a>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_comments')) ?>" class="btn btn-primary">Moderer les commentaires</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Auteur</th>
                <th>Contenu</th>
                <th>Sentiment</th>
                <th>Cree le</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($posts) === 0): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Aucune publication trouvee.</td>
                </tr>
            <?php else: ?>
                <?php foreach($posts as $post): ?>
                    <?php
                        $sentimentRaw = strtolower((string) ($post['sentiment'] ?? 'neutral'));
                        $sentimentLabel = match($sentimentRaw) {
                            'positive' => 'Positif',
                            'negative' => 'Negatif',
                            default => 'Neutre',
                        };
                    ?>
                    <tr>
                        <td><?= (int) $post['post_id'] ?></td>
                        <td><?= htmlspecialchars($post['username'] ?? 'Inconnu') ?></td>
                        <td class="admin-content-cell"><?= nl2br(htmlspecialchars($post['content'])) ?></td>
                        <td>
                            <span class="admin-sentiment-badge is-<?= htmlspecialchars($sentimentRaw) ?>"><?= htmlspecialchars($sentimentLabel) ?></span>
                        </td>
                        <td><?= htmlspecialchars($post['created_at']) ?></td>
                        <td>
                            <div class="admin-actions">
                                <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_post_edit&id=' . (int) $post['post_id'])) ?>" class="btn btn-primary">Modifier</a>
                                <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_post_delete')) ?>" method="POST" onsubmit="return confirm('Supprimer cette publication et tous les commentaires associes ?');">
                                    <input type="hidden" name="post_id" value="<?= (int) $post['post_id'] ?>">
                                    <button type="submit" class="btn btn-danger">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
