<div style='background:yellow;color:black;padding:20px;font-size:25px;font-weight:bold;position:fixed;top:0;left:0;right:0;z-index:9999999;border:5px solid black;'>BANNIERE NUMERO 4 - CHEMIN: C:\Users\HP\Esprit-PIDEV-3A13-2526-TuniVoyage-destination_web\src\View\messages\chat.php</div>
<?php
    $reactionDefinitions = \App\Model\Forum\Like::getReactionDefinitions();
    $messagesListUrl = appUrl('messages/');
    $sendAjaxUrl = appUrl('index.php?action=messages_send_ajax');
    $syncUrlBase = appUrl('index.php?action=messages_sync');
    $reactionAjaxUrl = appUrl('index.php?action=messages_reaction_toggle_ajax');
    $postViewUrlBase = appUrl('index.php?action=messages_view&id=');
?>

    $postViewUrlBase = appUrl('index.php?action=messages_view&id=');
?>

<div style="background: black !important; color: white !important; padding: 100px !important; text-align: center !important;">
    <h1 style="font-size: 80px !important; margin: 0 !important;">BANNIERE ACTIVE 08/04</h1>
    <p style="font-size: 30px !important;">Si vous lisez ceci, nous sommes dans le bon dossier.</p>
</div>

<style>
    /* EMERGENCY FAIL-SAFE LAYOUT */
    .legacy-shell {
        padding: 0 !important;
        margin: 0 !important;
        max-width: none !important;
        width: 100% !important;
    }
    .messages-layout {
        display: grid !important;
        grid-template-columns: 360px 1fr !important;
        height: calc(100vh - 180px) !important;
        min-height: 600px !important;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(0,0,0,0.05);
        border: 1px solid #e1e8ed;
        margin-top: 20px;
    }
    .messages-sidebar {
        border-right: 1px solid #eee;
        display: flex !important;
        flex-direction: column !important;
        background: #fdfdfd;
        height: 100% !important;
        overflow: hidden !important;
    }
    .messages-thread-panel {
        display: flex !important;
        flex-direction: column !important;
        background: #fff;
        height: 100% !important;
        overflow: hidden !important;
    }
    .messages-chat-body {
        flex: 1 !important;
        overflow-y: auto !important;
        padding: 20px !important;
        background: #f8f9fa;
    }
    .messages-thread-item {
        margin-bottom: 20px !important;
        display: flex !important;
        flex-direction: column !important;
    }
    .messages-thread-item.is-me { align-items: flex-end !important; }
    .messages-thread-item.is-other { align-items: flex-start !important; }
    
    .bubble {
        max-width: 70% !important;
        padding: 12px 18px !important;
        border-radius: 18px !important;
        position: relative !important;
        font-size: 15px !important;
        line-height: 1.4 !important;
    }
    .bubble-me {
        background: #2d5f3f !important;
        color: #fff !important;
        border-bottom-right-radius: 4px !important;
    }
    .bubble-other {
        background: #fff !important;
        color: #2c3e50 !important;
        border-bottom-left-radius: 4px !important;
        border: 1px solid #e1e8ed !important;
    }
</style>

<div class="legacy-shell" style="max-width: none !important; width: 100% !important; padding: 0 !important;">
    <div class="messages-layout" style="display: grid !important; grid-template-columns: 360px 1fr !important; height: calc(100vh - 180px) !important; min-height: 600px !important; border: 1px solid #e1e8ed !important; border-radius: 12px !important; overflow: hidden !important; background: #fff !important; margin-top: 20px !important;">
        <?php /* Include the sidebar directly */ include __DIR__ . '/conversations.php'; ?>

        <section class="messages-thread-panel" style="display: flex !important; flex-direction: column !important; height: 100% !important; overflow: hidden !important; background: #fff !important;">
            <header class="messages-thread-head">
                <div class="messages-thread-profile">
                    <div class="messages-thread-avatar-wrap">
                        <div class="messages-thread-avatar"><?= htmlspecialchars(strtoupper(substr($other_user['username'], 0, 1))) ?></div>
                        <span class="status-badge is-online"></span>
                    </div>
                    <div class="messages-thread-profile-copy">
                        <h1><?= htmlspecialchars($other_user['username']) ?></h1>
                        <p class="status-text">En ligne</p>
                    </div>
                </div>
                <div class="messages-thread-actions">
                    <button type="button" class="thread-action-btn" title="Appel vidéo">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M17 10.5V7a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h12a1 1 0 001-1v-3.5l4 4v-11l-4 4z"/></svg>
                    </button>
                    <button type="button" class="thread-action-btn" title="Rechercher">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M10 2a8 8 0 105.293 14.707l4.707 4.707 1.414-1.414-4.707-4.707A8 8 0 0010 2zm0 2a6 6 0 110 12 6 6 0 010-12z"/></svg>
                    </button>
                    <button type="button" class="thread-action-btn" title="Plus d'informations">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 10a2 2 0 100 4 2 2 0 000-4zM5 10a2 2 0 100 4 2 2 0 000-4zM19 10a2 2 0 100 4 2 2 0 000-4z"/></svg>
                    </button>
                    <a href="<?= htmlspecialchars($messagesListUrl) ?>" class="btn btn-secondary btn-small messages-thread-back">Retour</a>
                </div>
            </header>

            <div class="messages-chat-body" style="flex: 1 !important; overflow-y: auto !important; padding: 20px !important; background: #f8f9fa !important;">
                <div id="chat-box" class="chat-container messages-thread-feed" style="display: flex !important; flex-direction: column !important; gap: 10px !important;">
                    <div class="date-divider"><span>Aujourd'hui</span></div>
                    <?php foreach ($messages as $m): ?>
                        <div data-id="<?= (int) $m['id_message'] ?>" class="messages-thread-item <?= ((int) $m['sender_id'] === (int) $_SESSION['user_id']) ? 'is-me' : 'is-other' ?>">
                            <article class="bubble <?= ((int) $m['sender_id'] === (int) $_SESSION['user_id']) ? 'bubble-me' : 'bubble-other' ?>">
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

                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <footer class="messages-composer">
                <form id="chat-form" class="chat-input-area" novalidate>
                    <div class="composer-actions-left">
                        <button type="button" class="composer-icon-btn" title="Émojis">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zM8.5 9.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm7 3a1.5 1.5 0 110-3 1.5 1.5 0 010 3zM12 18c-2.28 0-4.22-1.46-4.9-3.5h9.8c-.68 2.04-2.62 3.5-4.9 3.5z"/></svg>
                        </button>
                        <button type="button" id="attach-btn" class="composer-icon-btn" title="Joindre un fichier">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M16.5 6a4.5 4.5 0 00-6.364 0l-7.071 7.071a6 6 0 108.485 8.486L18.621 15a4.5 4.5 0 10-6.364-6.364l-7.071 7.071a1 1 0 001.414 1.414l7.071-7.071a2.5 2.5 0 013.536 3.536L10.121 21a4 4 0 11-5.657-5.657l7.071-7.071a1 1 0 001.414 1.414l7.071-7.071a2.5 2.5 0 013.536 0 2.5 2.5 0 010 3.536L9.657 17.222a1 1 0 001.414 1.414l5.429-5.428a4.5 4.5 0 000-6.364z"/></svg>
                        </button>
                        <input type="file" name="attachment" id="chat-attachment-input" class="visually-hidden-input" accept="image/*" hidden>
                    </div>

                    <div class="messages-composer-main">
                        <input type="hidden" name="receiver_id" value="<?= (int) $other_user['id_user'] ?>">
                        <textarea name="content" id="chat-input" class="messages-composer-field" placeholder="Écrivez un message..." rows="1" autocomplete="off"></textarea>
                    </div>

                    <div class="composer-actions-right">
                        <button type="submit" class="send-btn" title="Envoyer">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                        </button>
                    </div>
                </form>
                <div id="attachment-label" class="chat-attachment-label"></div>
            </footer>
        </section>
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

