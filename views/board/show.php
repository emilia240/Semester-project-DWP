<?php
/*
The page of one board. Needs: $board (the board with its owner, from BoardModel::find), $posts (the cards of the posts on it,
newest on the board first), $isOwner (is the logged-in member the owner), $isBoardSaved (did I save this board of somebody else), $postOrigin (so Back on a post comes back to this board).
BoardController::show() has already checked who may see it: a public board is for everybody, a private board only for the owner.
The owner can make the board public or private and delete it ("My saved" can do neither: it always stays private).
Under each post the owner sees a Remove button. All the buttons are POST forms with a CSRF token.
Everything that comes from the database goes through e().
*/
$isDefault = ((int)$board['IsDefault'] === 1);
$isPublic  = ((int)$board['IsPublic'] === 1);
$count     = count($posts);

// The word for the badge and the button that flips it.
$visibilityText = 'Private';
$visibilityBadge = 'badge badge-ghost';
$flipTo   = 'public';
$flipText = 'Make public';
if ($isPublic) {
    $visibilityText  = 'Public';
    $visibilityBadge = 'badge badge-success';
    $flipTo   = 'private';
    $flipText = 'Make private';
}
?>
<section class="mx-auto max-w-[120rem] px-4 pb-16 pt-6 sm:px-16 md:px-24 lg:px-40">
    <?php // Back to the page that opened this board, or Home. ?>
    <a href="<?= e(post_back_url()) ?>" class="btn btn-ghost btn-sm mb-4 gap-1"><?= icon('back', 16) ?> Back</a>

    <p class="font-hand text-3xl text-accent">Board</p>
    <h1 class="mt-1 wrap-anywhere text-5xl font-semibold sm:text-6xl"><?= e($board['BoardName']) ?></h1>

    <?php // A board description is optional, so show this paragraph only when there is one. ?>
    <?php if ($board['Description'] !== null && $board['Description'] !== ''): ?>
        <p class="mt-2 max-w-2xl wrap-anywhere text-lg opacity-80"><?= e($board['Description']) ?></p>
    <?php endif; ?>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <?= avatar(['UserID' => $board['UserID'], 'FirstName' => $board['OwnerFirstName'], 'LastName' => $board['OwnerLastName'], 'AvatarFile' => $board['OwnerAvatarFile']], 40) ?>
        <?php // Members can open the owner's profile; visitors see the plain name. ?>
        <?php if (logged_in()): ?>
            <a href="<?= e(url('profile', ['id' => $board['UserID']])) ?>" class="font-bold hover:underline">@<?= e($board['OwnerUsername']) ?></a>
        <?php else: ?>
            <span class="font-bold">@<?= e($board['OwnerUsername']) ?></span>
        <?php endif; ?>
        <span class="opacity-80"><?= (int)$count ?> <?= e($count === 1 ? 'post' : 'posts') ?></span>
        <?php if ($isOwner): ?>
            <span class="<?= e($visibilityBadge) ?> badge-sm font-bold"><?= e($visibilityText) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($isOwner): ?>
        <div class="mt-5 flex flex-wrap items-center gap-2">
            <?php if ($isDefault): ?>
                <p class="text-sm opacity-80">This is your own list. It always stays private: only you can see it.</p>
            <?php else: ?>
                <?php // Edit: a normal link to the edit page (name and description). ?>
                <a href="<?= e(url('edit-board', ['id' => $board['BoardID']])) ?>" class="btn btn-sm btn-outline gap-1 rounded-full border-base-300"><?= icon('pencil', 14) ?> Edit</a>
                <?php // The word "public" or "private" is sent; the controller checks it again and only changes a board that is mine. ?>
                <form method="post" action="<?= e(url('board-privacy')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="board_id" value="<?= (int)$board['BoardID'] ?>">
                    <input type="hidden" name="visibility" value="<?= e($flipTo) ?>">
                    <button type="submit" class="btn btn-sm btn-outline rounded-full border-base-300"><?= e($flipText) ?></button>
                </form>
                <?php // The link opens the "Are you sure?" window with JavaScript, and the normal page without. ?>
                <a href="<?= e(url('confirm-delete-board', ['id' => $board['BoardID']])) ?>" class="btn btn-ghost btn-sm gap-1 rounded-full text-error" data-confirm="Delete “<?= e($board['BoardName']) ?>”?" data-confirm-text="The posts stay where they are. Only the board is removed." data-confirm-form="delete-board-form"><?= icon('trash', 14) ?> Delete board</a>
                <form method="post" action="<?= e(url('delete-board')) ?>" id="delete-board-form" class="hidden">
                    <?= csrf_field() ?>
                    <input type="hidden" name="board_id" value="<?= (int)$board['BoardID'] ?>">
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php // Somebody else's public board: a member can save it (and take it away again). A visitor is asked to log in. ?>
    <?php if ($isOwner === false): ?>
        <div class="mt-5">
            <?php if (logged_in()): ?>
                <?php // Keep the original page and tab in the form address for the Back link after saving. ?>
                <form method="post" action="<?= e(url_with_post_origin('save-board')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="board_id" value="<?= (int)$board['BoardID'] ?>">
                    <?php if ($isBoardSaved): ?>
                        <button type="submit" class="btn btn-sm btn-neutral gap-1 rounded-full" aria-label="Unsave this board"><?= icon('bookmark', 14) ?> Saved</button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-sm btn-primary rounded-full"><?= icon('bookmark', 14) ?> Save board</button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <a href="<?= e(url('login')) ?>" class="btn btn-sm btn-primary rounded-full">Log in to save this board</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($count > 0): ?>
        <div class="mt-8 columns-2 gap-5 md:columns-3 lg:columns-4">
            <?php foreach ($posts as $p): ?>
                <?php // The Remove button is placed over the picture, outside the picture link. ?>
                <div class="relative break-inside-avoid">
                    <?php partial('mini_card', ['p' => $p, 'postOrigin' => $postOrigin]); ?>
                    <?php if ($isOwner): ?>
                        <?php // Take the post off this board and stay on this board page. ?>
                        <form method="post" action="<?= e(url('save-post')) ?>" class="absolute right-2 top-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int)$p['PostID'] ?>">
                            <input type="hidden" name="board_id" value="<?= (int)$board['BoardID'] ?>">
                            <input type="hidden" name="back" value="board">
                            <button type="submit" class="btn btn-neutral btn-sm gap-1 rounded-full border-0 shadow-md" aria-label="Remove <?= e($p['PostTitle']) ?> from this board"><?= icon('x', 12) ?> Remove</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="tbh-card mt-8 p-10 text-center">
            <p class="font-display text-2xl font-semibold">Nothing on this board yet</p>
            <?php if ($isOwner): ?>
                <p class="mt-2 opacity-80">Open a post you like and use its Save button to put it here.</p>
                <a href="<?= e(url('explore')) ?>" class="btn btn-primary mt-5 rounded-full">Explore posts</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
