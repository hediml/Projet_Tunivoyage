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

    // Detect if this is the standalone view (index) or included in chat
    $isStandalone = !isset($other_user);
?>

<style>
    /* EMERGENCY FAIL-SAFE LAYOUT */
    .legacy-shell { padding: 0 !important; margin: 0 !important; max-width: none !important; width: 100% !important; }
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
    .messages-thread-empty {
        background: #f8f9fa !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
    }
</style>

<?php if ($isStandalone): ?>
<div class="legacy-shell">
    <div class="messages-layout">
<?php endif; ?>

<aside class="messages-sidebar" style="display: flex !important; flex-direction: column !important; width: 360px !important; min-width: 360px !important; border-right: 1px solid #e1e8ed !important; background: #fdfdfd !important; height: 100% !important; overflow: hidden !important;">
    <header class="messages-sidebar-head">
        <div class="messages-sidebar-brand">
            <span class="brand-text">TuniVoyage</span>
        </div>
        <div class="messages-sidebar-tools">
            <button type="button" class="sidebar-icon-btn" title="Forum">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2v10z"/></svg>
            </button>
            <button type="button" id="open-user-picker" class="sidebar-icon-btn" title="Nouvelle discussion">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <button type="button" class="sidebar-icon-btn" title="Plus">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 12m-1 0a1 1 0 102 0 1 1 0 10-2 0M19 12m-1 0a1 1 0 102 0 1 1 0 10-2 0M5 12m-1 0a1 1 0 102 0 1 1 0 10-2 0" stroke="currentColor" stroke-width="2"/></svg>
            </button>
        </div>
    </header>

    <div class="messages-search-wrap">
        <input type="text" id="conversation-search" class="messages-search" placeholder="Rechercher une conversation ou un utilisateur...">
    </div>

    <div class="messages-user-picker" id="user-picker" hidden>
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

    <div id="conversations-list" class="messages-conversation-list" style="flex: 1 !important; overflow-y: auto !important;">
        <?php if(count($conversations) > 0): ?>
            <?php foreach($conversations as $conv): ?>
                <?php
                    $name = (string) ($conv['other_user_name'] ?? 'Utilisateur');
                    $initial = strtoupper(substr($name, 0, 1));
                    $preview = $conversationPreview($conv);
                    $timeLabel = $conversationTimeLabel($conv['last_created_at'] ?? null);
                    $unread = (int) ($conv['unread_count'] ?? 0);
                    $isActive = isset($other_user) && ((int)$other_user['id_user'] === (int)$conv['other_user_id']);
                ?>
                <a href="<?= htmlspecialchars($chatUrl((int) $conv['other_user_id'])) ?>" class="conversation-row <?= $isActive ? 'is-active' : '' ?>" data-name="<?= htmlspecialchars(strtolower($name)) ?>" data-preview="<?= htmlspecialchars(strtolower($preview)) ?>">
                    <div class="conversation-avatar"><?= htmlspecialchars($initial) ?></div>

                    <div class="conversation-main">
                        <div class="conversation-name"><?= htmlspecialchars($name) ?></div>
                        <div class="conversation-preview">
                            <?= $unread > 0 ? '<strong>' : '' ?>
                            <?= htmlspecialchars($preview) ?>
                            <?= $unread > 0 ? '</strong>' : '' ?>
                        </div>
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
                <p>Aucune conversation.</p>
            </div>
        <?php endif; ?>
    </div>
</aside>

<?php if ($isStandalone): ?>
    <section class="messages-thread-panel messages-thread-empty">
        <div class="messages-thread-empty-card">
            <h1>Sélectionnez une conversation</h1>
            <p>Choisissez une personne dans la liste pour commencer à discuter.</p>
            <div class="messages-thread-empty-actions">
                <button type="button" class="btn btn-primary" id="open-user-picker-empty">Nouvelle discussion</button>
                <a href="<?= htmlspecialchars($forumUrl) ?>" class="btn btn-secondary">Aller au Forum</a>
            </div>
        </div>
    </section>
    </div>
</div>
<?php endif; ?>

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

