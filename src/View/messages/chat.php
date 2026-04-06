<?php
    $reactionDefinitions = \App\Model\Forum\Like::getReactionDefinitions();
    $messagesListUrl = appUrl('messages/');
    $sendAjaxUrl = appUrl('index.php?action=messages_send_ajax');
    $syncUrlBase = appUrl('index.php?action=messages_sync');
    $reactionAjaxUrl = appUrl('index.php?action=messages_reaction_toggle_ajax');
    $postViewUrlBase = appUrl('index.php?action=posts_view&id=');
?>

<div class="legacy-messages-shell">
    <section class="section-head legacy-section-head">
        <div>
            <span class="eyebrow">Messages</span>
            <h1>Chat avec <?= htmlspecialchars($other_user['username']) ?></h1>
            <p>Continuez la conversation dans le meme habillage visuel que les autres espaces client.</p>
        </div>
        <div class="action-row">
            <a href="<?= htmlspecialchars($messagesListUrl) ?>" class="btn btn-secondary">Retour</a>
        </div>
    </section>

    <div class="panel chat-card legacy-chat-card">
        <div id="chat-box" class="chat-container">
            <?php foreach ($messages as $m): ?>
                <div data-id="<?= (int) $m['id_message'] ?>" class="bubble <?= ((int) $m['sender_id'] === (int) $_SESSION['user_id']) ? 'bubble-me' : 'bubble-other' ?>">
                    <?php if(trim((string) ($m['content'] ?? '')) !== ''): ?>
                        <div><?= nl2br(htmlspecialchars($m['content'])) ?></div>
                    <?php endif; ?>

                    <?php if((int) ($m['shared_post_id'] ?? 0) > 0): ?>
                        <?php
                            $sharedPostText = trim((string) ($m['shared_post_content'] ?? ''));
                            if($sharedPostText !== '' && strlen($sharedPostText) > 160) {
                                $sharedPostText = substr($sharedPostText, 0, 157) . '...';
                            }
                            $sharedPostImage = mediaUrl($m['shared_post_image_path'] ?? '');
                            $sharedPostLink = $postViewUrlBase . (int) $m['shared_post_id'];
                        ?>
                        <a href="<?= htmlspecialchars($sharedPostLink) ?>" class="chat-shared-post">
                            <span class="chat-shared-post-kicker">Post partage</span>
                            <strong class="chat-shared-post-author"><?= htmlspecialchars($m['shared_post_username'] ?? 'Utilisateur') ?></strong>
                            <?php if($sharedPostText !== ''): ?>
                                <span class="chat-shared-post-content"><?= htmlspecialchars($sharedPostText) ?></span>
                            <?php endif; ?>
                            <?php if($sharedPostImage !== ''): ?>
                                <img src="<?= htmlspecialchars($sharedPostImage) ?>" alt="Post partage" class="chat-shared-post-image">
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <?php if(!empty($m['file_path'])): ?>
                        <?php $fileUrl = mediaUrl($m['file_path']); ?>
                        <?php if(tunivoyage_is_image_path($m['file_path'] ?? '', $m['file_type'] ?? '')): ?>
                            <div class="chat-attachment">
                                <img src="<?= htmlspecialchars($fileUrl) ?>" alt="Message attachment" class="chat-attachment-image">
                            </div>
                        <?php else: ?>
                            <div class="chat-attachment">
                                <a href="<?= htmlspecialchars($fileUrl) ?>" target="_blank" rel="noopener">Voir la piece jointe</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php
                        $messageReactions = (array) ($m['reaction_counts'] ?? []);
                        $currentReaction = (string) ($m['current_reaction'] ?? '');
                    ?>
                    <div class="message-reaction-bar" data-message-reaction-bar="<?= (int) $m['id_message'] ?>">
                        <?php foreach($reactionDefinitions as $reactionKey => $reactionDef): ?>
                            <button
                                type="button"
                                class="message-reaction-chip<?= $currentReaction === $reactionKey ? ' is-active' : '' ?>"
                                data-message-reaction-button="<?= (int) $m['id_message'] ?>"
                                data-reaction="<?= htmlspecialchars($reactionKey) ?>"
                            >
                                <span><?= htmlspecialchars($reactionDef['emoji']) ?></span>
                                <span><?= (int) ($messageReactions[$reactionKey] ?? 0) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="chat-bubble-meta"><?= htmlspecialchars($m['created_at']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <form id="chat-form" class="chat-input-area" novalidate>
            <input type="hidden" name="receiver_id" value="<?= (int) $other_user['id_user'] ?>">
            <input type="text" name="content" id="chat-input" placeholder="Ecrivez un message..." autocomplete="off">
            <input type="file" name="attachment" id="chat-attachment-input" class="visually-hidden-input" accept="image/*">
            <button type="button" class="btn btn-secondary" id="attach-btn">Image</button>
            <button type="submit" class="btn btn-primary">Envoyer</button>
        </form>
        <div id="attachment-label" class="chat-attachment-label"></div>
    </div>
</div>

<script>
    const chatBox = document.getElementById('chat-box');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const attachmentInput = document.getElementById('chat-attachment-input');
    const attachmentLabel = document.getElementById('attachment-label');
    const attachBtn = document.getElementById('attach-btn');
    let lastId = <?= (count($messages) > 0) ? (int) end($messages)['id_message'] : 0 ?>;
    const currentUserId = <?= (int) $_SESSION['user_id'] ?>;
    const otherUserId = <?= (int) $other_user['id_user'] ?>;
    const appBasePath = <?= json_encode(appBasePath()) ?>;
    const sendAjaxUrl = <?= json_encode($sendAjaxUrl) ?>;
    const syncUrlBase = <?= json_encode($syncUrlBase) ?>;
    const reactionAjaxUrl = <?= json_encode($reactionAjaxUrl) ?>;
    const postViewUrlBase = <?= json_encode($postViewUrlBase) ?>;
    const reactionDefinitions = <?= json_encode(array_map(static function($reaction) {
        return [
            'label' => $reaction['label'],
            'emoji' => $reaction['emoji'],
        ];
    }, $reactionDefinitions)) ?>;

    chatBox.scrollTop = chatBox.scrollHeight;

    function escapeHtml(value) {
        return String(value || '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function renderAttachment(message) {
        if (!message.file_path) {
            return '';
        }
        let resolvedPath = String(message.file_path).replaceAll('\\', '/');
        const uploadMatch = resolvedPath.match(/(?:^|\/)(tunivoyage_uploads\/.+)$/i);
        if (uploadMatch) {
            resolvedPath = uploadMatch[1].replace(/^\/+/, '');
        } else if (/uploads\/messages\//i.test(resolvedPath)) {
            resolvedPath = `tunivoyage_uploads/messages/${resolvedPath.split('/').pop()}`;
        } else if (/uploads\/posts\//i.test(resolvedPath)) {
            resolvedPath = `tunivoyage_uploads/posts/${resolvedPath.split('/').pop()}`;
        } else if (!resolvedPath.startsWith('http://') && !resolvedPath.startsWith('https://') && !resolvedPath.startsWith('/')) {
            resolvedPath = resolvedPath.replace(/^\/+/, '');
        }

        if (!resolvedPath.startsWith('http://') && !resolvedPath.startsWith('https://') && !resolvedPath.startsWith('/')) {
            resolvedPath = `${appBasePath ? appBasePath : ''}/${resolvedPath}`;
        }

        const safePath = escapeHtml(resolvedPath);
        const fileType = String(message.file_type || '').toLowerCase();
        const extension = resolvedPath.split('?')[0].split('.').pop().toLowerCase();
        const isImage = fileType.startsWith('image/') || fileType === 'image' || ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].includes(extension);
        if (isImage) {
            return `<div class="chat-attachment"><img src="${safePath}" alt="Message attachment" class="chat-attachment-image"></div>`;
        }
        return `<div class="chat-attachment"><a href="${safePath}" target="_blank" rel="noopener">Voir la piece jointe</a></div>`;
    }

    function renderSharedPost(message) {
        const postId = Number(message.shared_post_id || 0);
        if (!postId) {
            return '';
        }

        const safeAuthor = escapeHtml(message.shared_post_username || 'Utilisateur');
        let content = String(message.shared_post_content || '').trim();
        if (content.length > 160) {
            content = `${content.slice(0, 157)}...`;
        }
        const safeContent = escapeHtml(content);
        const safeLink = escapeHtml(`${postViewUrlBase}${postId}`);
        let imageHtml = '';

        if (message.shared_post_image_path) {
            let resolvedPath = String(message.shared_post_image_path).replaceAll('\\', '/');
            const uploadMatch = resolvedPath.match(/(?:^|\/)(tunivoyage_uploads\/.+)$/i);
            if (uploadMatch) {
                resolvedPath = uploadMatch[1].replace(/^\/+/, '');
            } else if (/uploads\/posts\//i.test(resolvedPath)) {
                resolvedPath = `tunivoyage_uploads/posts/${resolvedPath.split('/').pop()}`;
            }
            if (!resolvedPath.startsWith('http://') && !resolvedPath.startsWith('https://') && !resolvedPath.startsWith('/')) {
                resolvedPath = `${appBasePath ? appBasePath : ''}/${resolvedPath}`;
            }
            imageHtml = `<img src="${escapeHtml(resolvedPath)}" alt="Post partage" class="chat-shared-post-image">`;
        }

        return `
            <a href="${safeLink}" class="chat-shared-post">
                <span class="chat-shared-post-kicker">Post partage</span>
                <strong class="chat-shared-post-author">${safeAuthor}</strong>
                ${safeContent ? `<span class="chat-shared-post-content">${safeContent}</span>` : ''}
                ${imageHtml}
            </a>
        `;
    }

    function renderMessageReactionBar(message) {
        const counts = message.reaction_counts || {};
        const currentReaction = String(message.current_reaction || '');
        const buttons = Object.entries(reactionDefinitions).map(([reactionKey, reactionDef]) => {
            const count = Number(counts[reactionKey] || 0);
            const isActive = currentReaction === reactionKey ? ' is-active' : '';
            return `
                <button
                    type="button"
                    class="message-reaction-chip${isActive}"
                    data-message-reaction-button="${Number(message.id_message)}"
                    data-reaction="${escapeHtml(reactionKey)}"
                >
                    <span>${escapeHtml(reactionDef.emoji)}</span>
                    <span>${count}</span>
                </button>
            `;
        }).join('');

        return `<div class="message-reaction-bar" data-message-reaction-bar="${Number(message.id_message)}">${buttons}</div>`;
    }

    function updateMessageReactionBar(messageId, stats) {
        const container = chatBox.querySelector(`[data-message-reaction-bar="${messageId}"]`);
        if (!container) {
            return;
        }
        container.outerHTML = renderMessageReactionBar({
            id_message: messageId,
            reaction_counts: stats.reaction_counts || {},
            current_reaction: stats.current_reaction || null
        });
    }

    attachBtn.addEventListener('click', function() {
        attachmentInput.click();
    });

    attachmentInput.addEventListener('change', function() {
        if (attachmentInput.files.length > 0) {
            attachmentLabel.textContent = `Image selectionnee: ${attachmentInput.files[0].name}`;
        } else {
            attachmentLabel.textContent = '';
        }
    });

    chatForm.onsubmit = function(e) {
        e.preventDefault();
        const content = chatInput.value.trim();
        const hasAttachment = attachmentInput.files.length > 0;
        if(!content && !hasAttachment) {
            return;
        }

        const formData = new FormData();
        formData.append('receiver_id', otherUserId);
        formData.append('content', content);
        if (hasAttachment) {
            formData.append('attachment', attachmentInput.files[0]);
        }

        fetch(sendAjaxUrl, {
            method: 'POST',
            body: formData
        }).then(res => res.json())
          .then(data => {
            if(data.success) {
                chatInput.value = '';
                attachmentInput.value = '';
                attachmentLabel.textContent = '';
                syncMessages();
                return;
            }

            if(data.error) {
                alert(data.error);
            }
        });
    };

    function syncMessages() {
        fetch(`${syncUrlBase}&with=${otherUserId}&last_id=${lastId}`)
          .then(res => res.json())
          .then(data => {
            if(!Array.isArray(data) || data.length === 0) {
                return;
            }

            data.forEach(m => {
                const div = document.createElement('div');
                div.className = `bubble ${Number(m.sender_id) === currentUserId ? 'bubble-me' : 'bubble-other'}`;
                const safeContent = escapeHtml(m.content).replaceAll('\n', '<br>');
                const contentPart = safeContent ? `<div>${safeContent}</div>` : '';
                const sharedPostPart = renderSharedPost(m);
                const attachmentPart = renderAttachment(m);
                const reactionPart = renderMessageReactionBar(m);
                div.innerHTML = `${contentPart}${sharedPostPart}${attachmentPart}${reactionPart}<div class="chat-bubble-meta">${escapeHtml(m.created_at)}</div>`;
                chatBox.appendChild(div);
                lastId = Number(m.id_message);
            });

            chatBox.scrollTop = chatBox.scrollHeight;
        });
    }

    chatBox.addEventListener('click', function(event) {
        const button = event.target.closest('[data-message-reaction-button]');
        if (!button) {
            return;
        }

        const messageId = Number(button.dataset.messageReactionButton || 0);
        const reaction = button.dataset.reaction || '';
        if (!messageId || !reaction) {
            return;
        }

        fetch(reactionAjaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
            },
            body: new URLSearchParams({
                message_id: String(messageId),
                reaction
            })
        }).then(res => res.json())
          .then(data => {
            if (!data.success) {
                if (data.error) {
                    alert(data.error);
                }
                return;
            }
            updateMessageReactionBar(messageId, data.stats || {});
          });
    });

    setInterval(syncMessages, 3000);
</script>
