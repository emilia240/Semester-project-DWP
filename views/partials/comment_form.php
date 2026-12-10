<?php
/*
The box to write a comment, a reply (when $parent is more than 0) or to change a comment you wrote (when $edit is more than 0).
Members only.
Needs: $postId, $parent, $text to refill, and $focus for the reply and edit boxes. Optional: $edit = the CommentID being changed.
Without JavaScript it is a normal form. app.js provides the bold, italic and emoji helpers.
*/
$parent = (int)($parent ?? 0);
$edit   = (int)($edit ?? 0);
$boxId  = $edit > 0 ? 'edit-body-' . $edit : ($parent > 0 ? 'reply-body-' . $parent : 'comment-body');
?>
<?php
// Choose the action in separate steps, then keep the original page in its address.
$formPage = 'add-comment';
if ($edit > 0) {
    $formPage = 'edit-comment';
}
?>
<form method="post" action="<?= e(url_with_post_origin($formPage)) ?>" class="tbh-card <?= ($parent > 0 || $edit > 0) ? 'mt-3' : 'mt-4' ?> p-4"<?= ($parent > 0 || $edit > 0) ? '' : ' id="comment-form"' ?>>
    <?= csrf_field() ?>
    <?php if ($edit > 0): ?>
        <input type="hidden" name="id" value="<?= $edit ?>">
    <?php else: ?>
        <input type="hidden" name="post" value="<?= (int)$postId ?>">
        <input type="hidden" name="parent" value="<?= $parent ?>">
    <?php endif; ?>
    <div data-rich-text>
        <div class="mb-2 flex items-center gap-1" role="toolbar" aria-label="Text styling">
            <button type="button" class="btn btn-ghost btn-sm btn-square font-bold" data-wrap="**" data-target="<?= $boxId ?>" aria-label="Bold" aria-pressed="false">B</button>
            <button type="button" class="btn btn-ghost btn-sm btn-square italic" data-wrap="*" data-target="<?= $boxId ?>" aria-label="Italic" aria-pressed="false">I</button>
            <?php // The emoji button is hidden until app.js shows it, because the picker needs JavaScript. ?>
            <button type="button" class="btn btn-ghost btn-sm btn-square" data-emoji-toggle aria-label="Add an emoji" aria-expanded="false" aria-controls="<?= $boxId ?>-emojis" hidden>😊</button>
        </div>
        <?php partial('emoji_picker', ['panelId' => $boxId . '-emojis']); ?>
        <label for="<?= $boxId ?>" id="<?= $boxId ?>-label" class="sr-only"><?= $edit > 0 ? 'Change your comment' : ($parent > 0 ? 'Your reply' : 'Your comment') ?></label>
        <textarea class="textarea w-full" rows="3" name="body" id="<?= $boxId ?>" required maxlength="<?= CommentController::MAX_LENGTH ?>"<?= !empty($focus) ? ' autofocus' : '' ?>
            placeholder="<?= $parent > 0 ? 'Write a reply…' : 'Ask about the technique, or tell them what’s working.' ?>"><?= e($text ?? '') ?></textarea>
        <?php // With JavaScript, the member sees formatting here instead of the marks in the text box. ?>
        <div class="tbh-editor textarea min-h-24 w-full whitespace-pre-wrap break-words" data-rich-editor data-placeholder="<?= $parent > 0 ? 'Write a reply…' : 'Ask about the technique, or tell them what’s working.' ?>" contenteditable="true" role="textbox" aria-multiline="true" aria-required="true" aria-labelledby="<?= $boxId ?>-label" aria-placeholder="<?= $parent > 0 ? 'Write a reply…' : 'Ask about the technique, or tell them what’s working.' ?>" hidden><?= editor_formatted_text($text ?? '') ?></div>
        <p class="mt-1 text-sm font-semibold text-error" data-rich-error role="alert" hidden></p>
    </div>
    <div class="mt-3 flex items-center justify-end gap-2">
        <?php if ($parent > 0 || $edit > 0): ?><a href="<?= e(url_with_post_origin('post', ['id' => $postId]) . '#comment-' . ($edit > 0 ? $edit : $parent)) ?>" class="btn btn-ghost btn-sm rounded-full" data-cancel-box>Cancel</a><?php endif; ?>
        <button type="submit" class="btn btn-primary btn-sm rounded-full"><?= $edit > 0 ? 'Save changes' : ($parent > 0 ? 'Send reply' : 'Post comment') ?></button>
    </div>
</form>
