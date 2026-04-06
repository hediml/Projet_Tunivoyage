<div class="admin-header">
    <h1>Gestion des messages</h1>
    <div class="admin-links">
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn btn-soft">Retour au tableau de bord</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Expediteur</th>
                <th>Destinataire</th>
                <th>Message</th>
                <th>Cree le</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($messages) === 0): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Aucun message trouve.</td>
                </tr>
            <?php else: ?>
                <?php foreach($messages as $message): ?>
                    <tr>
                        <td><?= (int) $message['id_message'] ?></td>
                        <td><?= htmlspecialchars($message['sender_name'] ?? 'Inconnu') ?></td>
                        <td><?= htmlspecialchars($message['receiver_name'] ?? 'Inconnu') ?></td>
                        <td class="admin-content-cell"><?= nl2br(htmlspecialchars($message['content'])) ?></td>
                        <td><?= htmlspecialchars($message['created_at']) ?></td>
                        <td>
                            <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_message_delete')) ?>" method="POST" onsubmit="return confirm('Supprimer ce message ?');">
                                <input type="hidden" name="message_id" value="<?= (int) $message['id_message'] ?>">
                                <button type="submit" class="btn btn-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
