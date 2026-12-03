<?php
/*
The Save button on a post, with the little box under it.
Needs: $post (the post row), $saveBoards (the boards of the logged-in member from BoardModel::forSaveBox, with HasPost),
       $user (the member, or null for a visitor).
Optional: $postOrigin (the feed to return to), $back ('home' on the feed), $iconOnly (hide the word on a feed card).
A member sees ALL his boards: "My saved" first. Each board is a tiny POST form with one button: it puts the post on the board,
or takes it off when it is on the board already. Under the list: a box to make a new board (the post goes on it right away).
A visitor cannot save: the button leads to the login page, and after logging in he comes back to this post (like the heart).
The box opens with a click or the keyboard (daisyUI "dropdown"), so it works without JavaScript.
*/
$origin = null;
if (isset($postOrigin)) {
    $origin = $postOrigin;
}
$returnPage = 'post';
if (isset($back) && $back === 'home') {
    $returnPage = 'home';
}
$showIconOnly = false;
if (isset($iconOnly)) {
    $showIconOnly = $iconOnly;
}
$postId = (int)$post['PostID'];
$boardNameId = 'new-board-name-' . $postId;
?>
<?php if ($user === null): ?>
    <a href="<?= e(url_with_post_origin('login', ['back' => $postId], $origin)) ?>" class="btn btn-ghost btn-sm gap-1" aria-label="Save. Log in to save this post"><?= icon('bookmark', 18) ?><?php if (!$showIconOnly): ?> Save<?php endif; ?></a>
<?php else: ?>
    <?php
    // Is the post on at least one of my boards? Then the button says "Saved" and gets the main colour.
    $isSaved = false;
    foreach ($saveBoards as $saveBoard) {
        if ((int)$saveBoard['HasPost'] === 1) {
            $isSaved = true;
        }
    }
    $saveText  = 'Save';
    $saveClass = 'btn btn-ghost btn-sm gap-1';
    if ($isSaved) {
        $saveText  = 'Saved';
        $saveClass = 'btn btn-ghost btn-sm gap-1 text-primary';
    }
    ?>
    <div class="dropdown static">
        <button type="button" tabindex="0" class="<?= e($saveClass) ?>" aria-label="<?= e($saveText) ?> this post on a board"><?= icon('bookmark', 18) ?><?php if (!$showIconOnly): ?> <?= e($saveText) ?><?php endif; ?></button>
        <div tabindex="0" class="dropdown-content left-0 z-50 mt-2 w-64 max-w-full rounded-box border border-base-300 bg-base-100 p-3 shadow-xl">
            <p class="px-1 pb-2 text-sm font-bold">Save to a board</p>
            <ul class="space-y-2">
                <?php foreach ($saveBoards as $saveBoard): ?>
                    <?php
                    $onBoard    = ((int)$saveBoard['HasPost'] === 1);
                    $boardLabel = 'Save here';
                    if ($onBoard) {
                        $boardLabel = 'Remove';
                    }
                    ?>
                    <li>
                        <form method="post" action="<?= e(url_with_post_origin('save-post', [], $origin)) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= $postId ?>">
                            <input type="hidden" name="board_id" value="<?= (int)$saveBoard['BoardID'] ?>">
                            <input type="hidden" name="back" value="<?= e($returnPage) ?>">
                            <button type="submit" class="btn btn-ghost btn-sm flex w-full items-center justify-between gap-2 text-left">
                                <span class="min-w-0 flex-1 wrap-anywhere"><?= e($saveBoard['BoardName']) ?></span>
                                <?php if ($onBoard): ?>
                                    <span class="flex shrink-0 items-center gap-1 text-primary"><?= icon('check', 14) ?> <?= e($boardLabel) ?></span>
                                <?php else: ?>
                                    <span class="shrink-0 opacity-80"><?= e($boardLabel) ?></span>
                                <?php endif; ?>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php // A new board: the name, then the post goes on it. It starts private. ?>
            <form method="post" action="<?= e(url_with_post_origin('new-board', [], $origin)) ?>" class="mt-3 border-t border-base-300 pt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="post_id" value="<?= $postId ?>">
                <input type="hidden" name="back" value="<?= e($returnPage) ?>">
                <label for="<?= e($boardNameId) ?>" class="px-1 text-sm font-bold">New board</label>
                <input type="text" id="<?= e($boardNameId) ?>" name="name" maxlength="<?= (int)BoardController::NAME_MAX ?>" required placeholder="Name of the board" class="input input-sm mt-1 w-full">
                <button type="submit" class="btn btn-primary btn-sm mt-2 w-full rounded-full">Create and save</button>
            </form>
        </div>
    </div>
<?php endif; ?>
