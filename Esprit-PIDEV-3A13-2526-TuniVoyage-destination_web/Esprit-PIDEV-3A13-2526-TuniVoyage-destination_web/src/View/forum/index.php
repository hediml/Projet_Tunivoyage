<?php
    $role = strtoupper((string) ($_SESSION['role'] ?? ''));
    $isAdmin = ($role === 'ROLE_ADMIN');
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
    $reactionDefinitions = \App\Model\Forum\Like::getReactionDefinitions();
    $forumShareUsersPayload = [];
    if(isset($shareUsers) && is_array($shareUsers)) {
        foreach($shareUsers as $shareUser) {
            $shareUserId = (int) ($shareUser['id_user'] ?? 0);
            if($shareUserId <= 0) {
                continue;
            }

            $shareUsername = trim((string) ($shareUser['username'] ?? 'Utilisateur'));
            if($shareUsername === '') {
                $shareUsername = 'Utilisateur';
            }

            $forumShareUsersPayload[] = [
                'id' => $shareUserId,
                'username' => $shareUsername,
                'email' => trim((string) ($shareUser['email'] ?? '')),
            ];
        }
    }
    $forumShareUsersJson = json_encode(
        $forumShareUsersPayload,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    );
    if($forumShareUsersJson === false) {
        $forumShareUsersJson = '[]';
    }
    $forumHasShareUsers = !empty($forumShareUsersPayload);
?>

<div class="legacy-forum-shell">
    <section class="section-head legacy-section-head">
        <div>
            <span class="eyebrow">Espace forum</span>
            <h1>Forum TuniVoyage</h1>
            <p>Retrouvez l ambiance visuelle des pages client et partagez vos experiences avec la communaute.</p>
        </div>
        <?php if($currentUserId > 0): ?>
            <div class="action-row">
                <a href="<?= htmlspecialchars(appUrl('messages/')) ?>" class="btn btn-secondary">Messages</a>
                <a href="#forum-create-panel" class="btn btn-primary">Nouvelle publication</a>
            </div>
        <?php endif; ?>
    </section>

    <?php if($currentUserId > 0): ?>
        <div class="panel legacy-forum-composer" id="forum-create-panel">
            <div class="legacy-panel-topline">
                <span class="pill">Connecte : <?= htmlspecialchars($_SESSION['username'] ?? 'Utilisateur') ?></span>
            </div>

            <form class="entity-form" action="<?= htmlspecialchars(appUrl('index.php?action=posts_create')) ?>" method="POST" enctype="multipart/form-data" novalidate>
                <div class="form-grid one-col">
                    <div>
                        <label for="forum-content">Votre publication</label>
                        <textarea id="forum-content" name="content" rows="5" placeholder="Quoi de neuf ? Partagez votre experience..."></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <input type="file" name="image" id="forum-image-input" class="visually-hidden-input" accept="image/*">
                    <button type="button" class="btn btn-secondary" id="forum-image-btn">Image</button>
                    <span class="forum-file-label" id="forum-image-label"></span>
                    <button type="submit" class="btn btn-primary">Publier</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="legacy-forum-feed">
        <?php foreach ($posts as $post): ?>
            <?php
                $postId = (int) $post['post_id'];
                $comments = $commentsByPost[$postId] ?? [];
                $sentiment = strtolower((string) ($post['sentiment'] ?? 'neutral'));
                $postReactions = (array) ($post['reaction_counts'] ?? []);
                $currentPostReaction = (string) ($post['current_reaction'] ?? '');
                $sentimentLabel = 'Neutre';
                if($sentiment === 'positive') {
                    $sentimentLabel = 'Positif';
                } elseif($sentiment === 'negative') {
                    $sentimentLabel = 'Negatif';
                }
                $imageUrl = mediaUrl($post['image_path'] ?? '');
            ?>

            <article class="panel forum-post legacy-forum-post">
                <div class="forum-post-header">
                    <span class="forum-post-user"><?= htmlspecialchars($post['username'] ?? 'Utilisateur inconnu') ?></span>
                    <span class="forum-post-date"><?= htmlspecialchars($post['created_at']) ?></span>
                    <span class="sentiment-badge"><?= htmlspecialchars($sentimentLabel) ?></span>
                </div>

                <div class="forum-post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></div>

                <?php if($imageUrl !== ''): ?>
                    <img class="forum-post-image" src="<?= htmlspecialchars($imageUrl) ?>" alt="Post image">
                <?php endif; ?>

                <div class="forum-post-footer forum-post-actions">
                    <div class="forum-reaction-bar">
                        <?php foreach($reactionDefinitions as $reactionKey => $reactionDef): ?>
                            <?php $reactionCount = (int) ($postReactions[$reactionKey] ?? 0); ?>
                            <form class="forum-like-form" action="<?= htmlspecialchars(appUrl('index.php?action=posts_reaction_toggle')) ?>" method="POST">
                                <input type="hidden" name="post_id" value="<?= $postId ?>">
                                <input type="hidden" name="return_to" value="<?= htmlspecialchars(appUrl('forum/')) ?>">
                                <input type="hidden" name="reaction" value="<?= htmlspecialchars($reactionKey) ?>">
                                <button type="submit" class="forum-reaction-chip<?= $currentPostReaction === $reactionKey ? ' is-active' : '' ?>"<?= $currentUserId <= 0 ? ' disabled' : '' ?>>
                                    <span class="forum-reaction-emoji"><?= htmlspecialchars($reactionDef['emoji']) ?></span>
                                    <span class="forum-reaction-label"><?= htmlspecialchars($reactionDef['label']) ?></span>
                                    <span class="forum-reaction-count"><?= $reactionCount ?></span>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>

                    <div class="action-row legacy-forum-actions">
                        <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_view&id=' . $postId)) ?>" class="btn btn-secondary btn-small">Voir le post</a>
                        <?php if($currentUserId > 0): ?>
                            <button type="button" class="btn btn-soft btn-small" onclick="toggleSharePanel('share-panel-<?= $postId ?>')">Partager</button>
                        <?php endif; ?>
                        <?php if($currentUserId === (int) $post['user_id'] || $isAdmin): ?>
                            <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_edit&id=' . $postId . '&return_to=' . rawurlencode(appUrl('forum/')))) ?>" class="btn btn-secondary btn-small">Modifier</a>
                            <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_delete&id=' . $postId)) ?>" class="btn btn-danger btn-small" onclick="return confirm('Supprimer ce post ?')">Supprimer</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if($currentUserId > 0): ?>
                    <?php
                        $sharePostId = $postId;
                        $shareReturnTo = appUrl('forum/');
                        $sharePanelId = 'share-panel-' . $postId;
                        $shareSearchId = 'share-search-' . $postId;
                        include __DIR__ . '/_share_panel.php';
                    ?>
                <?php endif; ?>

                <div class="comment-box legacy-forum-comments">
                    <h3 class="forum-comments-title">Commentaires</h3>
                    <?php
                        $threadIdPrefix = 'idx-' . $postId;
                        $threadReturnTo = appUrl('forum/');
                        include __DIR__ . '/_comments_thread.php';
                    ?>

                    <?php if($currentUserId > 0): ?>
                        <form class="comment-form entity-form" action="<?= htmlspecialchars(appUrl('index.php?action=comments_add')) ?>" method="POST" novalidate>
                            <input type="hidden" name="post_id" value="<?= $postId ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars(appUrl('forum/')) ?>">
                            <textarea name="content" placeholder="Ajouter un commentaire..."></textarea>
                            <button type="submit" class="btn btn-primary">Publier</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>

<script>
    function escapeShareHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function(char) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[char] || char;
        });
    }

    function normalizeShareText(value) {
        return String(value || '').trim().toLowerCase();
    }

    function getShareInitial(value) {
        const text = String(value || '').trim();
        return text ? text.charAt(0).toUpperCase() : 'U';
    }

    const forumShareUsers = <?= $forumShareUsersJson ?>.map(function(user) {
        const username = String(user.username || 'Utilisateur').trim() || 'Utilisateur';
        const email = String(user.email || '').trim();

        return {
            id: Number(user.id || 0),
            username: username,
            email: email,
            searchText: normalizeShareText(`${username} ${email}`)
        };
    }).filter(function(user) {
        return user.id > 0;
    });

    function toggleReplyForm(formId, textId) {
        const form = document.getElementById(formId);
        if (!form) return;
        const isHidden = form.style.display === 'none' || form.style.display === '';
        form.style.display = isHidden ? 'flex' : 'none';
        if (isHidden && textId) {
            const txt = document.getElementById(textId);
            if (txt) txt.focus();
        }
    }

    function toggleSharePanel(panelId) {
        const panel = document.getElementById(panelId);
        if (!panel) return;
        const isHidden = panel.hasAttribute('hidden');
        document.querySelectorAll('.forum-share-panel').forEach(item => {
            if (item.id !== panelId) {
                item.setAttribute('hidden', 'hidden');
            }
        });
        if (isHidden) {
            panel.removeAttribute('hidden');
            const input = panel.querySelector('[data-share-search]');
            if (input) input.focus();
        } else {
            panel.setAttribute('hidden', 'hidden');
        }
    }

    function setShareFeedback(node, message, tone = '') {
        if (!node) return;
        node.textContent = message;
        node.classList.remove('is-error', 'is-success');
        if (tone === 'error' || tone === 'success') {
            node.classList.add(`is-${tone}`);
        }
    }

    function renderShareUserMeta(user) {
        const safeUsername = escapeShareHtml(user.username);
        const safeEmail = escapeShareHtml(user.email);

        return `
            <div class="forum-share-user-main">
                <span class="forum-share-avatar">${escapeShareHtml(getShareInitial(user.username))}</span>
                <span class="forum-share-user-copy">
                    <span class="forum-share-username">${safeUsername}</span>
                    ${safeEmail ? `<span class="forum-share-user-email">${safeEmail}</span>` : ''}
                </span>
            </div>
        `;
    }

    function findExactShareMatch(query, selectedIds) {
        const normalizedQuery = normalizeShareText(query);
        if (!normalizedQuery) {
            return null;
        }

        return forumShareUsers.find(function(user) {
            return !selectedIds.has(user.id)
                && (
                    normalizeShareText(user.username) === normalizedQuery
                    || normalizeShareText(user.email) === normalizedQuery
                );
        });
    }

    document.querySelectorAll('[data-share-form]').forEach(function(form) {
        const searchInput = form.querySelector('[data-share-search]');
        const resultsBox = form.querySelector('[data-share-results]');
        const selectedBox = form.querySelector('[data-share-selected-list]');
        const hiddenFields = form.querySelector('[data-share-hidden-fields]');
        const submitButton = form.querySelector('[data-share-submit]');
        const feedback = form.querySelector('[data-share-feedback]');
        const selectedIds = new Set();

        if (!searchInput || !resultsBox || !selectedBox || !hiddenFields || !submitButton || !feedback) {
            return;
        }

        function getMatches(query) {
            if (!query) {
                return [];
            }

            return forumShareUsers.filter(function(user) {
                return !selectedIds.has(user.id) && user.searchText.includes(query);
            }).slice(0, 8);
        }

        function renderSelections() {
            const selectedUsers = forumShareUsers.filter(function(user) {
                return selectedIds.has(user.id);
            });

            hiddenFields.innerHTML = selectedUsers.map(function(user) {
                return `<input type="hidden" name="receiver_ids[]" value="${user.id}">`;
            }).join('');

            selectedBox.hidden = selectedUsers.length === 0;
            selectedBox.innerHTML = selectedUsers.map(function(user) {
                const safeUsername = escapeShareHtml(user.username);

                return `
                    <span class="forum-share-chip">
                        <span class="forum-share-avatar">${escapeShareHtml(getShareInitial(user.username))}</span>
                        <span class="forum-share-chip-label">${safeUsername}</span>
                        <button
                            type="button"
                            class="forum-share-chip-remove"
                            data-share-remove="${user.id}"
                            aria-label="Retirer ${safeUsername}"
                        >
                            x
                        </button>
                    </span>
                `;
            }).join('');

            submitButton.disabled = selectedUsers.length === 0;
        }

        function renderResults() {
            const query = normalizeShareText(searchInput.value);
            const matches = getMatches(query);

            if (!query) {
                resultsBox.hidden = true;
                resultsBox.innerHTML = '';
                if (selectedIds.size === 0) {
                    setShareFeedback(feedback, 'Recherchez puis choisissez un ou plusieurs utilisateurs.');
                } else {
                    setShareFeedback(feedback, 'Vous pouvez ajouter d autres utilisateurs avant de partager.');
                }
                return;
            }

            if (matches.length === 0) {
                resultsBox.hidden = false;
                resultsBox.innerHTML = '<div class="forum-share-empty">Aucun utilisateur correspondant.</div>';
                setShareFeedback(feedback, 'Aucun resultat pour cette recherche.', 'error');
                return;
            }

            resultsBox.hidden = false;
            resultsBox.innerHTML = matches.map(function(user) {
                return `
                    <button type="button" class="forum-share-result" data-share-result="${user.id}">
                        ${renderShareUserMeta(user)}
                        <span class="forum-share-result-action">Ajouter</span>
                    </button>
                `;
            }).join('');
            setShareFeedback(feedback, 'Choisissez un ou plusieurs utilisateurs.');
        }

        function addSelectionById(userId) {
            if (!userId || selectedIds.has(userId)) {
                return;
            }
            selectedIds.add(userId);
            renderSelections();
            renderResults();
        }

        function removeSelectionById(userId) {
            if (!selectedIds.has(userId)) {
                return;
            }
            selectedIds.delete(userId);
            renderSelections();
            renderResults();
        }

        searchInput.addEventListener('input', renderResults);

        searchInput.addEventListener('keydown', function(event) {
            if (event.key !== 'Enter') {
                return;
            }

            const exactMatch = findExactShareMatch(searchInput.value, selectedIds);
            if (!exactMatch) {
                return;
            }

            event.preventDefault();
            addSelectionById(exactMatch.id);
            searchInput.value = '';
        });

        resultsBox.addEventListener('click', function(event) {
            const button = event.target.closest('[data-share-result]');
            if (!button) {
                return;
            }

            event.preventDefault();
            addSelectionById(Number(button.dataset.shareResult || 0));
            searchInput.value = '';
            renderResults();
            searchInput.focus();
        });

        selectedBox.addEventListener('click', function(event) {
            const button = event.target.closest('[data-share-remove]');
            if (!button) {
                return;
            }

            removeSelectionById(Number(button.dataset.shareRemove || 0));
            searchInput.focus();
        });

        form.addEventListener('submit', function(event) {
            if (selectedIds.size === 0) {
                event.preventDefault();
                setShareFeedback(feedback, 'Selectionnez au moins un utilisateur avant de partager.', 'error');
                searchInput.focus();
                return;
            }

            setShareFeedback(feedback, 'Partage en cours...');
            submitButton.disabled = true;
        });

        renderSelections();
        renderResults();
    });

    const forumImageInput = document.getElementById('forum-image-input');
    const forumImageBtn = document.getElementById('forum-image-btn');
    const forumImageLabel = document.getElementById('forum-image-label');

    if (forumImageBtn && forumImageInput) {
        forumImageBtn.addEventListener('click', function() {
            forumImageInput.click();
        });
    }

    if (forumImageInput && forumImageLabel) {
        forumImageInput.addEventListener('change', function() {
            forumImageLabel.textContent = forumImageInput.files.length > 0 ? forumImageInput.files[0].name : '';
        });
    }
</script>
