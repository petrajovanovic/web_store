<?php
// A message in the window - over a dark page, after some action (addition, change, deletion...).
// Display if the model sets $_output['flash'] = ['title' => ..., 'text' => ..., 'type' => 'error' (optional)].
// Otvara ga public/js/admin.js (showModal).
if (empty($_output['flash'])):
    return;   // no message - this file does not print anything
endif;

$flash = $_output['flash'];
$isError = ($flash['type'] ?? '') === 'error';
?>
<dialog class="admin_dialog<?= $isError ? ' is-error' : '' ?>" id="save-success" aria-labelledby="save-success-title">
    <!-- Envelope: Click inside it does not close the window, just click on the dim part -->
    <div class="admin_dialog_inner">
        <div class="admin_dialog_icon" aria-hidden="true">
            <?php if ($isError): ?>
                <svg viewBox="0 0 24 24"><path d="M7 7l10 10M17 7L7 17"/></svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
            <?php endif; ?>
        </div>
        <h2 id="save-success-title" class="admin_dialog_title"><?= htmlspecialchars($flash['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="admin_dialog_text"><?= htmlspecialchars($flash['text'], ENT_QUOTES, 'UTF-8') ?></p>
        <button type="button" class="admin_btn admin_dialog_close" data-dialog-close autofocus>Close</button>
    </div>
</dialog>
