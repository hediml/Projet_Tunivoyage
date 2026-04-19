<?php
    $role = strtoupper((string) ($_SESSION['role'] ?? ''));
    $isAdmin = ($role === 'ROLE_ADMIN');
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
    $postId = (int) ($post['post_id'] ?? 0);
    $reactionDefinitions = \App\Model\Forum\Like::getReactionDefinitions();
    $postReactions = (array) ($post['reaction_counts'] ?? []);
    $currentPostReaction = (string) ($post['current_reaction'] ?? '');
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
            <span class="eyebrow">Discussion</span>
            <h1>Discussion TuniVoyage</h1>
            <p>Consultez le detail d un post et continuez la conversation avec le meme style que les autres pages client.</p>
        </div>
        <div class="action-row">
            <a href="<?= htmlspecialchars(appUrl('forum/')) ?>" class="btn btn-secondary">Retour au forum</a>
        </div>
    </section>

    <div class="panel forum-thread-card">
        <div class="forum-post-header forum-post-main">
            <div class="forum-post-user"><?= htmlspecialchars($post['username'] ?? 'Utilisateur inconnu') ?></div>
            <div class="forum-post-date"><?= htmlspecialchars($post['created_at']) ?></div>
            <div class="sentiment-badge">
                <?php if(($post['sentiment'] ?? 'neutral') === 'positive'): ?>
                    Positif
                <?php elseif(($post['sentiment'] ?? 'neutral') === 'negative'): ?>
                    Negatif
                <?php else: ?>
                    Neutre
                <?php endif; ?>
            </div>
        </div>
        <p class="forum-post-content forum-post-content-large"><?= nl2br(htmlspecialchars($post['content'])) ?></p>

        <?php $postImageUrl = mediaUrl($post['image_path'] ?? ''); ?>
        <?php if($postImageUrl !== ''): ?>
            <div class="forum-post-media">
                <img src="<?= htmlspecialchars($postImageUrl) ?>" alt="Post image" class="forum-post-preview">
            </div>
        <?php endif; ?>

        <div class="forum-post-actions forum-post-actions-primary">
            <div class="forum-reaction-bar">
                <?php foreach($reactionDefinitions as $reactionKey => $reactionDef): ?>
                    <?php $reactionCount = (int) ($postReactions[$reactionKey] ?? 0); ?>
                    <form class="forum-like-form" action="<?= htmlspecialchars(appUrl('index.php?action=posts_reaction_toggle')) ?>" method="POST">
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars(appUrl('index.php?action=posts_view&id=' . $postId)) ?>">
                        <input type="hidden" name="reaction" value="<?= htmlspecialchars($reactionKey) ?>">
                        <button type="submit" class="forum-reaction-chip<?= $currentPostReaction === $reactionKey ? ' is-active' : '' ?>"<?= $currentUserId <= 0 ? ' disabled' : '' ?>>
                            <span class="forum-reaction-emoji"><?= htmlspecialchars($reactionDef['emoji']) ?></span>
                            <span class="forum-reaction-label"><?= htmlspecialchars($reactionDef['label']) ?></span>
                            <span class="forum-reaction-count"><?= $reactionCount ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>

            <div class="legacy-inline-actions">
                <?php if($currentUserId === (int) ($post['user_id'] ?? 0) || $isAdmin): ?>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_edit&id=' . $postId . '&return_to=' . rawurlencode(appUrl('index.php?action=posts_view&id=' . $postId)))) ?>" class="btn btn-primary">Modifier</a>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=posts_delete&id=' . $postId)) ?>" class="btn btn-danger" onclick="return confirm('Supprimer ce post ?')">Supprimer</a>
                <?php endif; ?>
                <?php if($currentUserId > 0): ?>
                    <button type="button" class="btn btn-soft" onclick="toggleSharePanel('share-panel-<?= $postId ?>')">Partager</button>
                <?php endif; ?>
            </div>
        </div>

        <?php if($currentUserId > 0): ?>
            <?php
                $sharePostId = $postId;
                $shareReturnTo = appUrl('index.php?action=posts_view&id=' . $postId);
                $sharePanelId = 'share-panel-' . $postId;
                $shareSearchId = 'share-search-' . $postId;
                include __DIR__ . '/_share_panel.php';
            ?>
        <?php endif; ?>

        <div class="section-divider forum-comment-panel">
            <h3 class="forum-comments-title">Commentaires</h3>

            <?php
                $threadIdPrefix = 'view-' . $postId;
                $threadReturnTo = appUrl('index.php?action=posts_view&id=' . $postId);
                include __DIR__ . '/_comments_thread.php';
            ?>

            <?php if($currentUserId > 0): ?>
                <div class="comment-box forum-comment-panel">
                    <h4>Ajouter un commentaire</h4>
                    <form action="<?= htmlspecialchars(appUrl('index.php?action=comments_add')) ?>" method="POST" novalidate>
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars(appUrl('index.php?action=posts_view&id=' . $postId)) ?>">
                        <div class="form-group">
                            <textarea name="content" rows="3" placeholder="Votre commentaire..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Commenter</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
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
                resultsBox.innerHTML = '<div class="forum-empty-note">Aucun utilisateur trouve.</div>';
                setShareFeedback(feedback, 'Aucun utilisateur ne correspond a votre recherche.', 'error');
                return;
            }

            resultsBox.hidden = false;
            resultsBox.innerHTML = matches.map(function(user) {
                return `
                    <button type="button" class="forum-share-result" data-share-option="${user.id}">
                        ${renderShareUserMeta(user)}
                        <span class="forum-share-result-action">Ajouter</span>
                    </button>
                `;
            }).join('');
            setShareFeedback(feedback, 'Choisissez un utilisateur dans les suggestions.');
        }

        function addShareUser(userId) {
            const resolvedId = Number(userId || 0);
            const user = forumShareUsers.find(function(item) {
                return item.id === resolvedId;
            });

            if (!user || selectedIds.has(user.id)) {
                return;
            }

            selectedIds.add(user.id);
            searchInput.value = '';
            renderSelections();
            renderResults();
            setShareFeedback(feedback, `${user.username} a ete ajoute a la liste de partage.`, 'success');
            searchInput.focus();
        }

        function removeShareUser(userId) {
            const resolvedId = Number(userId || 0);
            if (!selectedIds.has(resolvedId)) {
                return;
            }

            selectedIds.delete(resolvedId);
            renderSelections();
            renderResults();
            searchInput.focus();
        }

        searchInput.addEventListener('input', function() {
            renderResults();
        });

        searchInput.addEventListener('focus', function() {
            if (searchInput.value.trim() !== '') {
                renderResults();
            }
        });

        searchInput.addEventListener('keydown', function(event) {
            if (event.key !== 'Enter') {
                return;
            }

            const firstMatch = resultsBox.querySelector('[data-share-option]');
            if (!firstMatch) {
                return;
            }

            event.preventDefault();
            addShareUser(firstMatch.dataset.shareOption);
        });

        resultsBox.addEventListener('click', function(event) {
            const option = event.target.closest('[data-share-option]');
            if (!option) {
                return;
            }

            addShareUser(option.dataset.shareOption);
        });

        form.addEventListener('click', function(event) {
            const removeButton = event.target.closest('[data-share-remove]');
            if (!removeButton) {
                return;
            }

            removeShareUser(removeButton.dataset.shareRemove);
        });

        form.addEventListener('submit', function(event) {
            if (selectedIds.size === 0) {
                const exactMatch = findExactShareMatch(searchInput.value, selectedIds);
                if (exactMatch) {
                    selectedIds.add(exactMatch.id);
                    renderSelections();
                }
            }

            if (selectedIds.size > 0) {
                return;
            }

            event.preventDefault();
            setShareFeedback(feedback, 'Selectionnez au moins un utilisateur avant de partager.', 'error');
            searchInput.focus();
        });

        document.addEventListener('click', function(event) {
            if (!form.contains(event.target)) {
                resultsBox.hidden = true;
            }
        });

        renderSelections();
    });

    document.querySelectorAll('.forum-share-copy-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            const relativeLink = button.dataset.postLink || '';
            const absoluteLink = relativeLink.startsWith('http')
                ? relativeLink
                : `${window.location.origin}${relativeLink.startsWith('/') ? '' : '/'}${relativeLink}`;

            navigator.clipboard.writeText(absoluteLink).then(function() {
                button.textContent = 'Lien copie';
                setTimeout(function() {
                    button.textContent = 'Copier le lien du post';
                }, 1600);
            });
        });
    });
</script>
