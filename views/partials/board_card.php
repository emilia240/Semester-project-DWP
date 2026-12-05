<?php
/*
One board as a card: its newest pictures, name, optional description, and actions.
Needs: $b from BoardModel and $postOrigin for the Back link.
Optional: $manage for the owner's board list, $inSavedList for the saved-board list, and $showOwner.
*/
$manageShown = false;
if (isset($manage)) {
    $manageShown = $manage;
}
$unsaveWord = false;
if (isset($inSavedList)) {
    $unsaveWord = $inSavedList;
}
$ownerShown = true;
if (isset($showOwner)) {
    $ownerShown = $showOwner;
}

$boardId = (int)$b['BoardID'];
$link = url_with_post_origin('board', ['id' => $boardId], $postOrigin);
$count = (int)$b['PostCount'];
$postWord = 'posts';
if ($count === 1) {
    $postWord = 'post';
}

// The owner cannot save their own board, so only their cards get management actions.
$isMine = false;
if (logged_in() && (int)$_SESSION['user_id'] === (int)$b['UserID']) {
    $isMine = true;
}

// Missing covers leave blank squares in the picture mosaic.
$pictures = [$b['CoverFile'], $b['Cover2File'], $b['Cover3File']];
?>
<article class="tbh-card overflow-hidden">
    <a href="<?= e($link) ?>" class="grid aspect-[16/9] grid-cols-3 grid-rows-2 gap-0.5 bg-base-300" aria-label="Open the board <?= e($b['BoardName']) ?>">
        <?php if ($pictures[0] === null): ?>
            <?php // A board with no posts uses a bookmark instead of a cover picture. ?>
            <span class="col-span-3 row-span-2 flex items-center justify-center opacity-80"><?= icon('bookmark', 40) ?></span>
        <?php else: ?>
            <img src="<?= e(ImageUploader::url($pictures[0], true)) ?>" alt="" loading="lazy" class="col-span-2 row-span-2 h-full w-full object-cover">
            <?php foreach ([1, 2] as $position): ?>
                <?php if ($pictures[$position] !== null): ?>
                    <img src="<?= e(ImageUploader::url($pictures[$position], true)) ?>" alt="" loading="lazy" class="h-full w-full object-cover">
                <?php else: ?>
                    <span class="bg-base-200"></span>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </a>

    <div class="p-4">
        <div class="flex items-start justify-between gap-2">
            <h3 class="min-w-0 wrap-anywhere text-xl font-semibold leading-tight"><a href="<?= e($link) ?>" class="hover:underline"><?= e($b['BoardName']) ?></a></h3>
            <?php if ($manageShown): ?>
                <?php
                $label = icon('lock', 12) . ' Private';
                $labelColor = 'badge-warning';
                if ((int)$b['IsPublic'] === 1) {
                    $label = icon('globe', 12) . ' Public';
                    $labelColor = 'badge-success';
                }
                ?>
                <span class="badge <?= e($labelColor) ?> shrink-0 gap-1 whitespace-nowrap font-bold"><?= $label ?></span>
            <?php endif; ?>
        </div>

        <?php if ($b['Description'] !== null && $b['Description'] !== ''): ?>
            <p class="mt-1 line-clamp-2 wrap-anywhere text-sm opacity-80"><?= e($b['Description']) ?></p>
        <?php endif; ?>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="min-w-0 wrap-anywhere text-sm opacity-80"><?= $count ?> <?= e($postWord) ?><?php if ($ownerShown): ?> · by <?= e($b['OwnerUsername']) ?><?php endif; ?></p>

            <?php if ($manageShown && $isMine): ?>
                <?php // The normal link is a fallback; JavaScript asks for confirmation first. ?>
                <a href="<?= e(url('confirm-delete-board', ['id' => $boardId])) ?>" class="btn btn-ghost btn-sm btn-circle" aria-label="Delete the board <?= e($b['BoardName']) ?>" data-confirm="Delete “<?= e($b['BoardName']) ?>”?" data-confirm-text="The posts stay where they are. Only the board is removed." data-confirm-form="delete-board-form-<?= $boardId ?>"><?= icon('trash', 16) ?></a>
                <form method="post" action="<?= e(url_with_post_origin('delete-board', [], $postOrigin)) ?>" id="delete-board-form-<?= $boardId ?>" class="hidden">
                    <?= csrf_field() ?>
                    <input type="hidden" name="board_id" value="<?= $boardId ?>">
                    <input type="hidden" name="back" value="list">
                </form>
            <?php elseif ($isMine === false): ?>
                <?php if (logged_in()): ?>
                    <?php
                    $buttonText = 'Save board';
                    $buttonClass = 'btn btn-sm rounded-full';
                    $buttonIcon = icon('bookmark', 16);
                    $buttonHelp = 'Save the board ' . $b['BoardName'];
                    if ((int)$b['IsSaved'] === 1) {
                        $buttonText = 'Saved';
                        $buttonClass = 'btn btn-sm btn-neutral rounded-full';
                        $buttonHelp = 'Unsave the board ' . $b['BoardName'];
                    }
                    if ($unsaveWord) {
                        $buttonText = 'Unsave';
                        $buttonClass = 'btn btn-sm btn-neutral rounded-full';
                        $buttonIcon = icon('x', 16);
                    }
                    ?>
                    <form method="post" action="<?= e(url_with_post_origin('save-board', [], $postOrigin)) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="board_id" value="<?= $boardId ?>">
                        <input type="hidden" name="back" value="list">
                        <button type="submit" class="<?= e($buttonClass) ?> gap-1" aria-label="<?= e($buttonHelp) ?>"><?= $buttonIcon ?> <?= e($buttonText) ?></button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('login')) ?>" class="btn btn-sm gap-1 rounded-full" data-like-guest="board"><?= icon('bookmark', 16) ?> Save board</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>
