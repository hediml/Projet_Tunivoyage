<div class="admin-header">
    <h1>Messaging Management</h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn">Back to Dashboard</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Sender</th>
                <th>Receiver</th>
                <th>Message</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($messages) === 0): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No messages found.</td>
                </tr>
            <?php else: ?>
                <?php foreach($messages as $message): ?>
                    <tr>
                        <td><?= (int) $message['id_message'] ?></td>
                        <td><?= htmlspecialchars($message['sender_name'] ?? 'Unknown') ?></td>
                        <td><?= htmlspecialchars($message['receiver_name'] ?? 'Unknown') ?></td>
                        <td class="admin-content-cell"><?= nl2br(htmlspecialchars($message['content'])) ?></td>
                        <td><?= htmlspecialchars($message['created_at']) ?></td>
                        <td>
                            <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_message_delete')) ?>" method="POST" onsubmit="return confirm('Delete this message?');">
                                <input type="hidden" name="message_id" value="<?= (int) $message['id_message'] ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
