<?php
$views = [
    'views/posts/create.php' => <<<'EOT'
<?php $pageTitle = 'Nouveau Post'; ?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>✏️ Nouveau Post</h1>
        <a href="index.php?action=posts" class="btn btn-secondary">← Retour au forum</a>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="flash flash-error">
                    ❌ <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=post_create" enctype="multipart/form-data" class="post-form" novalidate>
                <div class="form-group">
                    <label for="content">📝 Contenu du post</label>
                    <textarea id="content" name="content" class="form-control" rows="5" 
                              placeholder="Quoi de neuf ? Partagez votre expérience de voyage..."
                              required minlength="3" maxlength="500"><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                    <div class="char-counter">0 / 500</div>
                </div>

                <div class="form-group">
                    <label for="image">📷 Image (optionnel)</label>
                    <input type="file" id="image" name="image" class="form-control" 
                           accept="image/jpeg,image/png,image/gif,image/webp">
                    <span class="form-hint">Formats acceptés : JPG, PNG, GIF, WebP. Taille max : 5 Mo</span>
                </div>

                <div class="d-flex gap-1" style="justify-content: flex-end;">
                    <a href="index.php?action=posts" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary">🚀 Publier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
EOT,

    'views/posts/edit.php' => <<<'EOT'
<?php $pageTitle = 'Modifier Post'; ?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>✏️ Modifier le Post</h1>
        <a href="index.php?action=posts" class="btn btn-secondary">← Retour au forum</a>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="flash flash-error">
                    ❌ <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=post_edit" enctype="multipart/form-data" class="post-form" novalidate>
                <input type="hidden" name="post_id" value="<?= $post['post_id'] ?>">

                <div class="form-group">
                    <label for="content">📝 Contenu du post</label>
                    <textarea id="content" name="content" class="form-control" rows="5" 
                              required minlength="3" maxlength="500"><?= htmlspecialchars($post['content']) ?></textarea>
                    <div class="char-counter"><?= mb_strlen($post['content']) ?> / 500</div>
                </div>

                <?php if (!empty($post['image_path'])): ?>
                    <div class="form-group">
                        <label>Image actuelle :</label>
                        <img src="<?= htmlspecialchars($post['image_path']) ?>" alt="Image actuelle" 
                             style="max-width: 200px; border-radius: 10px; margin-top: 8px;">
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="image">📷 Changer l'image (optionnel)</label>
                    <input type="file" id="image" name="image" class="form-control" 
                           accept="image/jpeg,image/png,image/gif,image/webp">
                    <span class="form-hint">Formats acceptés : JPG, PNG, GIF, WebP. Taille max : 5 Mo</span>
                </div>

                <div class="d-flex gap-1" style="justify-content: flex-end;">
                    <a href="index.php?action=posts" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
EOT,

    'views/messages/conversations.php' => <<<'EOT'
<?php $pageTitle = 'Messagerie'; ?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>💬 Messagerie</h1>
        <a href="index.php?action=posts" class="btn btn-secondary">← Retour au forum</a>
    </div>

    <!-- New Conversation -->
    <div class="new-convo-card">
        <h3>📨 Nouvelle conversation</h3>
        <form method="GET" action="index.php" class="d-flex gap-1 align-center">
            <input type="hidden" name="action" value="chat">
            <select name="user_id" class="form-control" required style="flex:1;">
                <option value="">— Choisir un utilisateur —</option>
                <?php foreach ($allUsers as $u): ?>
                    <option value="<?= $u['id_user'] ?>"><?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($u['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Ouvrir 💬</button>
        </form>
    </div>

    <!-- Conversations List -->
    <?php if (empty($conversations)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <h3>Aucune conversation</h3>
            <p>Commencez une nouvelle conversation avec un utilisateur !</p>
        </div>
    <?php else: ?>
        <div class="conversations-list">
            <?php foreach ($conversations as $convo): ?>
                <a href="index.php?action=chat&user_id=<?= $convo['other_id'] ?>" class="conversation-item">
                    <div class="avatar"><?= strtoupper(mb_substr($convo['other_username'], 0, 1)) ?></div>
                    <div class="convo-info">
                        <div class="convo-name"><?= htmlspecialchars($convo['other_username']) ?></div>
                        <div class="convo-last">
                            <?= !empty($convo['last_message']) ? htmlspecialchars(mb_substr($convo['last_message'], 0, 50)) . (mb_strlen($convo['last_message']) > 50 ? '...' : '') : 'Aucun message' ?>
                        </div>
                    </div>
                    <?php if (!empty($convo['last_date'])): ?>
                        <span class="convo-time"><?= date('d/m H:i', strtotime($convo['last_date'])) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($convo['unread_count']) && $convo['unread_count'] > 0): ?>
                        <span class="convo-unread"><?= $convo['unread_count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
EOT,

    'views/messages/chat.php' => <<<'EOT'
<?php $pageTitle = 'Chat — ' . htmlspecialchars($otherUser['username']); ?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="chat-container">
    <!-- Chat Header -->
    <div class="chat-header">
        <a href="index.php?action=conversations" class="btn btn-ghost" style="font-size: 1.2rem; padding: 4px 10px;">←</a>
        <div class="avatar"><?= strtoupper(mb_substr($otherUser['username'], 0, 1)) ?></div>
        <div>
            <div class="chat-name"><?= htmlspecialchars($otherUser['username']) ?></div>
            <div class="chat-status">💬 Conversation privée</div>
        </div>
    </div>

    <!-- Messages -->
    <div class="chat-messages">
        <?php if (empty($messages)): ?>
            <div class="empty-state" style="padding: 40px 20px;">
                <div class="empty-icon">👋</div>
                <h3>Début de la conversation</h3>
                <p>Envoyez un message à <?= htmlspecialchars($otherUser['username']) ?> !</p>
            </div>
        <?php else: ?>
            <?php 
                $lastDate = '';
                foreach ($messages as $msg): 
                    $msgDate = date('d/m/Y', strtotime($msg['created_at']));
                    if ($msgDate !== $lastDate):
                        $lastDate = $msgDate;
            ?>
                <div style="text-align:center; margin: 16px 0 8px;">
                    <span style="background: var(--accent); padding: 4px 16px; border-radius: 12px; font-size: 0.75rem; color: var(--text-dark); font-weight: 600;">
                        <?= $msgDate === date('d/m/Y') ? "Aujourd'hui" : ($msgDate === date('d/m/Y', strtotime('-1 day')) ? 'Hier' : $msgDate) ?>
                    </span>
                </div>
            <?php endif; ?>

                <div class="message-bubble <?= $msg['sender_id'] == User::getCurrentUserId() ? 'message-sent' : 'message-received' ?>">
                    <?php if (!empty($msg['content'])): ?>
                        <?= nl2br(htmlspecialchars($msg['content'])) ?>
                    <?php endif; ?>
                    <div class="message-time">
                        <?= date('H:i', strtotime($msg['created_at'])) ?>
                        <?php if ($msg['sender_id'] == User::getCurrentUserId() && $msg['is_read']): ?>
                            ✓✓
                        <?php endif; ?>
                    </div>
                    <?php if ($msg['sender_id'] == User::getCurrentUserId()): ?>
                        <div class="message-actions">
                            <a href="index.php?action=message_delete&id=<?= $msg['id_message'] ?>&user_id=<?= $otherUser['id_user'] ?>" 
                               class="btn-delete-confirm" style="color: rgba(255,255,255,0.6); font-size: 0.7rem; text-decoration: none;">🗑️</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Input -->
    <form method="POST" action="index.php?action=message_send" class="chat-input message-form">
        <input type="hidden" name="receiver_id" value="<?= $otherUser['id_user'] ?>">
        <input type="text" name="content" placeholder="Écrivez un message..." autocomplete="off" autofocus>
        <button type="submit" class="btn-send" title="Envoyer">➤</button>
    </form>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
EOT
];

$baseDir = 'C:/Users/HP/hedi_web/';
foreach ($views as $path => $content) {
    $fullPath = $baseDir . $path;
    $dir = dirname($fullPath);
    if (!is_dir($dir)) {
        echo "Creating dir: $dir\n";
        mkdir($dir, 0777, true);
    }
    echo "Writing to $fullPath...\n";
    file_put_contents($fullPath, $content);
}
echo "Done.\n";
