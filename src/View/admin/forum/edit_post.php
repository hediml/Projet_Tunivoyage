<div class="admin-header">
    <h1>Edit Post #<?= (int) $post['post_id'] ?></h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_posts')) ?>" class="btn">Back to Posts</a>
    </div>
</div>

<div class="card">
    <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_post_edit&id=' . (int) $post['post_id'])) ?>" method="POST" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="content">Content</label>
            <textarea id="content" name="content" rows="6"><?= htmlspecialchars($post['content']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="sentiment">Sentiment</label>
            <?php $sentiment = strtolower((string) ($post['sentiment'] ?? 'neutral')); ?>
            <select name="sentiment" id="sentiment" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 8px;">
                <option value="neutral" <?= $sentiment === 'neutral' ? 'selected' : '' ?>>Neutral</option>
                <option value="positive" <?= $sentiment === 'positive' ? 'selected' : '' ?>>Positive</option>
                <option value="negative" <?= $sentiment === 'negative' ? 'selected' : '' ?>>Negative</option>
            </select>
        </div>

        <div class="form-group">
            <label for="image">Replace image (optional)</label>
            <input type="file" id="image" name="image" accept="image/*">
        </div>

        <?php $postImageUrl = mediaUrl($post['image_path'] ?? ''); ?>
        <?php if($postImageUrl !== ''): ?>
            <div class="form-group">
                <label>Current image</label>
                <div>
                    <img src="<?= htmlspecialchars($postImageUrl) ?>" alt="Current image" style="max-width: 300px; border-radius: 8px;">
                </div>
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>
