<?php
    $sharePostId = (int) ($sharePostId ?? 0);
    $shareReturnTo = (string) ($shareReturnTo ?? appUrl('forum/'));
    $sharePanelId = (string) ($sharePanelId ?? ('share-panel-' . $sharePostId));
    $shareSearchId = (string) ($shareSearchId ?? ('share-search-' . $sharePostId));
    $sharePostLink = appUrl('index.php?action=posts_view&id=' . $sharePostId);
    $forumHasShareUsers = (bool) ($forumHasShareUsers ?? false);
?>

<div class="forum-share-panel" id="<?= htmlspecialchars($sharePanelId) ?>" hidden>
    <div class="forum-share-tools">
        <button type="button" class="forum-share-copy-btn" data-post-link="<?= htmlspecialchars($sharePostLink) ?>">Copier le lien du post</button>
    </div>

    <?php if($forumHasShareUsers): ?>
        <form class="forum-share-form" action="<?= htmlspecialchars(appUrl('index.php?action=messages_share_post')) ?>" method="POST" data-share-form>
            <input type="hidden" name="post_id" value="<?= $sharePostId ?>">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($shareReturnTo) ?>">

            <div class="forum-share-search-row">
                <input
                    type="text"
                    id="<?= htmlspecialchars($shareSearchId) ?>"
                    class="forum-share-search"
                    placeholder="Rechercher un ou plusieurs utilisateurs..."
                    autocomplete="off"
                    data-share-search
                >
                <button type="submit" class="forum-share-send-btn" data-share-submit disabled>Partager</button>
            </div>

            <div class="forum-share-selected-list" data-share-selected-list hidden></div>
            <div class="forum-share-hidden-fields" data-share-hidden-fields></div>
            <div class="forum-share-results" data-share-results hidden></div>
            <div class="forum-share-feedback" data-share-feedback aria-live="polite">
                Recherchez puis choisissez un ou plusieurs utilisateurs.
            </div>
        </form>
    <?php else: ?>
        <div class="forum-empty-note">Aucun utilisateur disponible pour le partage.</div>
    <?php endif; ?>
</div>
