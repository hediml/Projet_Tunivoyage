<div class="admin-header">
    <h1>Forum Management</h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn">Back to Dashboard</a>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_comments')) ?>" class="btn btn-primary">Moderate Comments</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Author</th>
                <th>Content</th>
                <th>Sentiment</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($posts) === 0): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No posts found.</td>
                </tr>
            <?php else: ?>
                <?php foreach($posts as $post): ?>
                    <tr>
                        <td><?= (int) $post['post_id'] ?></td>
                        <td><?= htmlspecialchars($post['username'] ?? 'Unknown') ?></td>
                        <td class="admin-content-cell"><?= nl2br(htmlspecialchars($post['content'])) ?></td>
                        <td><?= htmlspecialchars($post['sentiment'] ?? 'neutral') ?></td>
                        <td><?= htmlspecialchars($post['created_at']) ?></td>
                        <td>
                            <div class="admin-actions">
                                <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_post_edit&id=' . (int) $post['post_id'])) ?>" class="btn btn-primary">Edit</a>
                                <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_post_delete')) ?>" method="POST" onsubmit="return confirm('Delete this post and all related comments?');">
                                    <input type="hidden" name="post_id" value="<?= (int) $post['post_id'] ?>">
                                    <button type="submit" class="btn btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
