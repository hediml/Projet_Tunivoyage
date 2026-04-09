<?php

$cssPath = __DIR__ . '/public/assets/css/style.css';
$content = file_get_contents($cssPath);

$newGlobalRules = "
/* Force horizontal alignment for comment actions */
.thread-comment-actions, 
.legacy-shell .thread-comment-actions,
.forum-thread-card .thread-comment-actions {
    display: flex !important;
    flex-direction: row !important;
    flex-wrap: wrap !important;
    gap: 15px !important;
    align-items: center !important;
    margin-top: 0.6rem !important;
    position: relative !important;
    z-index: 10 !important;
}

.thread-reply-btn,
.legacy-shell .thread-reply-btn,
.forum-thread-card .thread-reply-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    margin: 0 !important;
    color: #2f8f35 !important; /* Force green if requested, or keep heritage */
}

.thread-reply-btn.is-danger,
.legacy-shell .thread-reply-btn.is-danger {
    color: #d32f2f !important;
}
";

// Append to the end of the file to ensure it's the last rule
$content .= "\n\n" . $newGlobalRules;

file_put_contents($cssPath, $content);
echo "Successfully appended global rules to style.css\n";
