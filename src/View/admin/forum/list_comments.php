<div class="admin-header">
    <h1>Comment Moderation</h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn">Back to Dashboard</a>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_posts')) ?>" class="btn btn-primary">Manage Posts</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Post ID</th>
                <th>Comment</th>
                <th>Post Excerpt</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($comments) === 0): ?>
                <tr>
                    <td colspan="7" style="text-align:center;">No comments found.</td>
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
                        <td><?= htmlspecialchars($comment['username'] ?? 'Unknown') ?></td>
                        <td><?= (int) $comment['post_id'] ?></td>
                        <td class="admin-content-cell"><?= nl2br(htmlspecialchars($comment['content'])) ?></td>
                        <td><?= htmlspecialchars($postContent) ?></td>
                        <td><?= htmlspecialchars($comment['created_at']) ?></td>
                        <td>
                            <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_comment_delete')) ?>" method="POST" onsubmit="return confirm('Delete this comment?');">
                                <input type="hidden" name="comment_id" value="<?= (int) $comment['id_comments'] ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
