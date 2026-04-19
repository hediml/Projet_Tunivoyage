<?php
    $totalUnread = 0;
    foreach($conversations as $conversationItem) {
        $totalUnread += (int) ($conversationItem['unread_count'] ?? 0);
    }

    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
    $conversationUserIds = [];
    foreach($conversations as $conversationItem) {
        $otherUserId = (int) ($conversationItem['other_user_id'] ?? 0);
        if($otherUserId > 0) {
            $conversationUserIds[$otherUserId] = true;
        }
    }

    $availableUsers = [];
    if(isset($users) && is_array($users)) {
        foreach($users as $userItem) {
            $userId = (int) ($userItem['id_user'] ?? 0);
            if($userId <= 0 || $userId === $currentUserId) {
                continue;
            }

            $username = trim((string) ($userItem['username'] ?? 'Utilisateur'));
            if($username === '') {
                $username = 'Utilisateur';
            }

            $availableUsers[] = [
                'id_user' => $userId,
                'username' => $username,
                'has_conversation' => isset($conversationUserIds[$userId])
            ];
        }
    }

    usort($availableUsers, function($a, $b) {
        return strcasecmp((string) ($a['username'] ?? ''), (string) ($b['username'] ?? ''));
    });

    $conversationTimeLabel = function($dateValue) {
        if(empty($dateValue)) {
            return '';
        }

        $timestamp = strtotime((string) $dateValue);
        if($timestamp === false) {
            return '';
        }

        if(date('Y-m-d', $timestamp) === date('Y-m-d')) {
            return date('H:i', $timestamp);
        }

        return date('d/m', $timestamp);
    };

    $conversationPreview = function($conversationItem) {
        $text = trim((string) ($conversationItem['last_message'] ?? ''));
        if((int) ($conversationItem['last_shared_post_id'] ?? 0) > 0) {
            if($text !== '') {
                return 'Post partage: ' . $text;
            }

            return 'Publication partagee';
        }

        if($text === '' && !empty($conversationItem['last_message_file_path'])) {
            return 'Image envoyee';
        }

        if($text === '') {
            return 'Nouvelle conversation';
        }

        if(function_exists('mb_strimwidth')) {
            return mb_strimwidth($text, 0, 45, '...');
        }

        if(strlen($text) > 45) {
            return substr($text, 0, 45) . '...';
        }

        return $text;
    };

    $forumUrl = appUrl('forum/');
    $chatUrl = static function(int $userId): string {
        return appUrl('chat/?with=' . $userId);
    };
?>

<div class="legacy-messages-shell">
    <section class="section-head legacy-section-head">
        <div>
            <span class="eyebrow">Messages</span>
            <h1>Messagerie TuniVoyage</h1>
            <p>Retrouvez vos conversations dans le meme layout que les pages reclamations, boutique et reservations cote client.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary" href="<?= htmlspecialchars($forumUrl) ?>">Forum</a>
            <button type="button" id="open-user-picker" class="btn btn-primary">Nouveau message</button>
        </div>
    </section>

    <div class="panel messages-panel legacy-messages-panel">
        <div class="messages-panel-head">
            <div class="messages-brand">
                <div class="messages-brand-logo">TV</div>
                <div>
                    <div class="messages-brand-title">TuniVoyage</div>
                    <div class="conversation-preview">Conversations recentes et nouveaux echanges</div>
                </div>
            </div>

            <div class="messages-head-actions">
                <?php if($totalUnread > 0): ?>
                    <span class="pill"><?= (int) $totalUnread ?> non lu(s)</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="messages-search-wrap">
            <input type="text" id="conversation-search" class="messages-search" placeholder="Rechercher une conversation ou un utilisateur...">
        </div>

        <div class="messages-user-picker" id="user-picker" hidden>
            <div class="messages-user-picker-head">Selectionner un utilisateur</div>
            <div class="messages-user-list" id="users-list">
                <?php if(count($availableUsers) > 0): ?>
                    <?php foreach($availableUsers as $u): ?>
                        <?php
                            $userName = (string) ($u['username'] ?? 'Utilisateur');
                            $userInitial = strtoupper(substr($userName, 0, 1));
                            $hasConversation = !empty($u['has_conversation']);
                        ?>
                        <a href="<?= htmlspecialchars($chatUrl((int) $u['id_user'])) ?>" class="messages-user-row" data-user-name="<?= htmlspecialchars(strtolower($userName)) ?>">
                            <div class="messages-user-avatar"><?= htmlspecialchars($userInitial) ?></div>
                            <div class="messages-user-main">
                                <div class="messages-user-name"><?= htmlspecialchars($userName) ?></div>
                                <div class="messages-user-subtitle">
                                    <?= $hasConversation ? 'Conversation existante' : 'Demarrer une nouvelle conversation' ?>
                                </div>
                            </div>
                            <span class="messages-user-action"><?= $hasConversation ? 'Ouvrir' : 'Nouveau' ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="conversation-empty">
                        <p>Aucun utilisateur disponible.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="conversations-list">
            <?php if(count($conversations) > 0): ?>
                <?php foreach($conversations as $conv): ?>
                    <?php
                        $name = (string) ($conv['other_user_name'] ?? 'Utilisateur');
                        $initial = strtoupper(substr($name, 0, 1));
                        $preview = $conversationPreview($conv);
                        $timeLabel = $conversationTimeLabel($conv['last_created_at'] ?? null);
                        $unread = (int) ($conv['unread_count'] ?? 0);
                    ?>
                    <a href="<?= htmlspecialchars($chatUrl((int) $conv['other_user_id'])) ?>" class="conversation-row" data-name="<?= htmlspecialchars(strtolower($name)) ?>" data-preview="<?= htmlspecialchars(strtolower($preview)) ?>">
                        <div class="conversation-avatar"><?= htmlspecialchars($initial) ?></div>

                        <div class="conversation-main">
                            <div class="conversation-name"><?= htmlspecialchars($name) ?></div>
                            <div class="conversation-preview"><?= htmlspecialchars($preview) ?></div>
                        </div>

                        <div class="conversation-side">
                            <div class="conversation-time"><?= htmlspecialchars($timeLabel) ?></div>
                            <?php if($unread > 0): ?>
                                <div class="conversation-badge"><?= $unread ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="conversation-empty">
                    <p>Vous n avez pas encore de conversations.</p>
                    <button type="button" class="btn btn-primary" id="open-user-picker-empty">Demarrer une conversation</button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const searchInput = document.getElementById('conversation-search');
    const conversationRows = Array.from(document.querySelectorAll('.conversation-row'));
    const userRows = Array.from(document.querySelectorAll('.messages-user-row'));
    const openUserPickerBtn = document.getElementById('open-user-picker');
    const openUserPickerEmptyBtn = document.getElementById('open-user-picker-empty');
    const userPicker = document.getElementById('user-picker');

    function toggleUserPicker() {
        if (!userPicker) return;
        const isHidden = userPicker.hasAttribute('hidden');
        if (isHidden) {
            userPicker.removeAttribute('hidden');
            if (openUserPickerBtn) openUserPickerBtn.classList.add('is-open');
            return;
        }

        userPicker.setAttribute('hidden', 'hidden');
        if (openUserPickerBtn) openUserPickerBtn.classList.remove('is-open');
    }

    if (openUserPickerBtn && userPicker) {
        openUserPickerBtn.addEventListener('click', function() {
            toggleUserPicker();
        });
    }

    if (openUserPickerEmptyBtn && userPicker) {
        openUserPickerEmptyBtn.addEventListener('click', function() {
            toggleUserPicker();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = searchInput.value.trim().toLowerCase();

            conversationRows.forEach(row => {
                const name = row.dataset.name || '';
                const preview = row.dataset.preview || '';
                const visible = query === '' || name.includes(query) || preview.includes(query);
                row.style.display = visible ? 'flex' : 'none';
            });

            userRows.forEach(row => {
                const name = row.dataset.userName || '';
                const visible = query === '' || name.includes(query);
                row.style.display = visible ? 'flex' : 'none';
            });
        });
    }
</script>
