<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
    <h1>Chat avec <?= htmlspecialchars($other_user['username']) ?></h1>
    <a href="index.php?action=messages" style="color: grey; font-weight: 600;">Retour</a>
</div>

<div class="card" style="padding: 1rem;">
    <div id="chat-box" class="chat-container">
        <?php foreach ($messages as $m): ?>
            <div data-id="<?= (int) $m['id_message'] ?>" class="bubble <?= ((int) $m['sender_id'] === (int) $_SESSION['user_id']) ? 'bubble-me' : 'bubble-other' ?>">
                <?php if(trim((string) ($m['content'] ?? '')) !== ''): ?>
                    <div><?= nl2br(htmlspecialchars($m['content'])) ?></div>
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

                <div style="font-size: 0.7rem; margin-top: 6px; opacity: 0.7;"><?= htmlspecialchars($m['created_at']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <form id="chat-form" class="chat-input-area" data-validate>
        <input type="hidden" name="receiver_id" value="<?= (int) $other_user['id_user'] ?>">
        <input type="text" name="content" id="chat-input" placeholder="Ecrivez un message..." autocomplete="off" maxlength="1000">
        <input type="file" name="attachment" id="chat-attachment-input" accept="image/*" style="display:none;">
        <button type="button" class="btn" style="background:#e8f5e9;" id="attach-btn">Image</button>
        <button type="submit" class="btn btn-primary">Envoyer</button>
    </form>
    <div id="attachment-label" style="font-size: 0.85rem; color: #1b5e20; margin-top: 8px; min-height: 1.1rem;"></div>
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

        fetch('index.php?action=messages_send_ajax', {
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
        fetch(`index.php?action=messages_sync&with=${otherUserId}&last_id=${lastId}`)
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
                const attachmentPart = renderAttachment(m);
                div.innerHTML = `${contentPart}${attachmentPart}<div style="font-size: 0.7rem; margin-top: 6px; opacity: 0.7;">${escapeHtml(m.created_at)}</div>`;
                chatBox.appendChild(div);
                lastId = Number(m.id_message);
            });

            chatBox.scrollTop = chatBox.scrollHeight;
        });
    }

    setInterval(syncMessages, 3000);
</script>
