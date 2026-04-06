<?php
    $threadComments = $comments ?? [];
    $threadPostId = (int) ($postId ?? 0);
    $threadCurrentUserId = (int) ($currentUserId ?? 0);
    $threadIsAdmin = !empty($isAdmin);
    $threadIdPrefix = (string) ($threadIdPrefix ?? ('post' . $threadPostId));
    $threadReturnTo = (string) ($threadReturnTo ?? appUrl('index.php?action=posts_view&id=' . $threadPostId));
    $threadReactionDefinitions = \App\Model\Forum\Like::getReactionDefinitions();

    $childrenByParent = [];
    foreach($threadComments as $commentRow) {
        $parentId = empty($commentRow['parent_comment_id']) ? 0 : (int) $commentRow['parent_comment_id'];
        if(!isset($childrenByParent[$parentId])) {
            $childrenByParent[$parentId] = [];
        }
        $childrenByParent[$parentId][] = $commentRow;
    }

    $renderCommentNode = function($commentRow, $depth = 0) use (&$renderCommentNode, $childrenByParent, $threadPostId, $threadCurrentUserId, $threadIsAdmin, $threadIdPrefix, $threadReturnTo) {
        $commentId = (int) $commentRow['id_comments'];
        $threadReactionDefinitions = \App\Model\Forum\Like::getReactionDefinitions();
        $commentReactions = (array) ($commentRow['reaction_counts'] ?? []);
        $currentCommentReaction = (string) ($commentRow['current_reaction'] ?? '');
        $offset = min($depth * 22, 120);
        $formId = "reply-form-" . $threadIdPrefix . "-" . $commentId;
        $textareaId = "reply-text-" . $threadIdPrefix . "-" . $commentId;
        $canDelete = $threadCurrentUserId > 0 && ($threadCurrentUserId === (int) $commentRow['user_id'] || $threadIsAdmin);
        $children = $childrenByParent[$commentId] ?? [];
?>
        <div class="thread-comment" style="--thread-offset: <?= $offset ?>px;">
            <div class="thread-comment-head">
                <span class="comment-author"><?= htmlspecialchars($commentRow['username'] ?? 'Utilisateur') ?></span>
                <span class="comment-date"><?= htmlspecialchars($commentRow['created_at'] ?? '') ?></span>
                <?php if($canDelete): ?>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=comments_delete&id=' . $commentId . '&post_id=' . $threadPostId . '&return_to=' . rawurlencode($threadReturnTo))) ?>" class="thread-comment-delete">Supprimer</a>
                <?php endif; ?>
            </div>

            <div class="thread-comment-body"><?= nl2br(htmlspecialchars($commentRow['content'] ?? '')) ?></div>

            <div class="thread-comment-actions">
                <div class="forum-reaction-bar">
                    <?php foreach($threadReactionDefinitions as $reactionKey => $reactionDef): ?>
                        <?php $reactionCount = (int) ($commentReactions[$reactionKey] ?? 0); ?>
                        <form class="forum-like-form" action="<?= htmlspecialchars(appUrl('index.php?action=comments_reaction_toggle')) ?>" method="POST">
                            <input type="hidden" name="comment_id" value="<?= $commentId ?>">
                            <input type="hidden" name="post_id" value="<?= $threadPostId ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($threadReturnTo) ?>">
                            <input type="hidden" name="reaction" value="<?= htmlspecialchars($reactionKey) ?>">
                            <button type="submit" class="forum-reaction-chip forum-reaction-chip-small<?= $currentCommentReaction === $reactionKey ? ' is-active' : '' ?>"<?= $threadCurrentUserId <= 0 ? ' disabled' : '' ?>>
                                <span class="forum-reaction-emoji"><?= htmlspecialchars($reactionDef['emoji']) ?></span>
                                <span class="forum-reaction-count"><?= $reactionCount ?></span>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>

                <?php if($threadCurrentUserId > 0): ?>
                    <button type="button" class="thread-reply-btn" onclick="toggleReplyForm('<?= $formId ?>', '<?= $textareaId ?>')">Repondre</button>
                <?php endif; ?>
            </div>

            <?php if($threadCurrentUserId > 0): ?>
                <form id="<?= $formId ?>" class="thread-reply-form" action="<?= htmlspecialchars(appUrl('index.php?action=comments_add')) ?>" method="POST" novalidate style="display:none;">
                    <input type="hidden" name="post_id" value="<?= $threadPostId ?>">
                    <input type="hidden" name="parent_comment_id" value="<?= $commentId ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($threadReturnTo) ?>">
                    <textarea id="<?= $textareaId ?>" name="content" placeholder="Repondre a ce commentaire..."></textarea>
                    <button type="submit" class="btn btn-primary">Publier</button>
                </form>
            <?php endif; ?>
        </div>

        <?php foreach($children as $childRow): ?>
            <?php $renderCommentNode($childRow, $depth + 1); ?>
        <?php endforeach; ?>
<?php
    };
?>

<?php if(!empty($childrenByParent[0])): ?>
    <?php foreach($childrenByParent[0] as $rootComment): ?>
        <?php $renderCommentNode($rootComment, 0); ?>
    <?php endforeach; ?>
<?php else: ?>
    <div class="forum-empty-note">Aucun commentaire.</div>
<?php endif; ?>
