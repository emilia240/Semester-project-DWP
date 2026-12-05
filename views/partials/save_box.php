<?php
/*
The Save button on a post. Members choose one of their boards from the menu.
Visitors get a link to log in. The menu works without JavaScript, and its new-board link has a page fallback.
Needs: $post, $saveBoards, $user. Optional: $postOrigin, $back, $iconOnly.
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
?>
<?php if ($user === null): ?>
    <a href="<?= e(url_with_post_origin('login', ['back' => $postId], $origin)) ?>" class="btn btn-ghost btn-sm gap-1" aria-label="Save. Log in to save this post" data-like-guest="<?= $postId ?>"><?= icon('bookmark', 18) ?><?php if (!$showIconOnly): ?> Save<?php endif; ?></a>
<?php else: ?>
    <?php
    // A filled bookmark shows that this post is already on one of the member's boards.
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
        $saveClass = 'btn btn-ghost btn-sm gap-1 text-primary [&_svg]:fill-current';
    }
    ?>
    <div class="dropdown static">
        <button type="button" tabindex="0" class="<?= e($saveClass) ?>" aria-label="<?= e($saveText) ?> this post on a board"><?= icon('bookmark', 18) ?><?php if (!$showIconOnly): ?> <?= e($saveText) ?><?php endif; ?></button>
        <form method="post" action="<?= e(url_with_post_origin('save-post', [], $origin)) ?>" tabindex="0" class="dropdown-content left-0 z-50 mt-2 w-56 max-w-full rounded-box border border-base-300 bg-base-100 p-2 shadow-xl">
            <?= csrf_field() ?>
            <input type="hidden" name="post_id" value="<?= $postId ?>">
            <input type="hidden" name="back" value="<?= e($returnPage) ?>">
            <ul class="menu w-full p-0">
                <li class="menu-title">Save to…</li>
                <?php foreach ($saveBoards as $saveBoard): ?>
                    <?php
                    $onBoard = ((int)$saveBoard['HasPost'] === 1);
                    $boardLabel = $saveBoard['BoardName'];
                    $boardIcon = icon('lock', 14);
                    if ((int)$saveBoard['IsDefault'] === 1) {
                        $boardLabel = 'Saved';
                        $boardIcon = '';
                    } elseif ((int)$saveBoard['IsPublic'] === 1) {
                        $boardIcon = icon('globe', 14);
                    }

                    // This label tells screen readers whether the button saves or removes the post.
                    $boardAction = 'Save to ' . $boardLabel;
                    if ($onBoard) {
                        $boardAction = 'Remove from ' . $boardLabel;
                    }
                    ?>
                    <li>
                        <button type="submit" name="board_id" value="<?= (int)$saveBoard['BoardID'] ?>" aria-label="<?= e($boardAction) ?>">
                            <?= $boardIcon ?>
                            <span class="min-w-0 flex-1 wrap-anywhere text-left"><?= e($boardLabel) ?></span>
                            <?php if ($onBoard): ?><?= icon('check', 14) ?><?php endif; ?>
                        </button>
                    </li>
                <?php endforeach; ?>
                <li>
                    <a href="<?= e(url_with_post_origin('new-board-form', ['post' => $postId, 'back' => $returnPage], $origin)) ?>" class="font-bold text-primary" data-new-board data-action="<?= e(url_with_post_origin('new-board', [], $origin)) ?>" data-post="<?= $postId ?>" data-back="<?= e($returnPage) ?>"><?= icon('plus', 14) ?> New board</a>
                </li>
            </ul>
        </form>
    </div>
<?php endif; ?>
