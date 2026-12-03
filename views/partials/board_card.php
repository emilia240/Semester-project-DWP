<?php
/*
One board as a card: the cover picture (the newest post on it), the name, the owner and the number of posts.
Needs:    $b            one row from BoardModel (ofOwner, publicBoards or savedBy): BoardID, BoardName, OwnerUsername, PostCount, CoverFile (can be NULL), IsPublic
          $postOrigin   where the Back button of the board page leads to (the page this card is on)
Optional: $showOwner      false = leave "by name" out (on the profile of that owner). Default: true.
          $showVisibility true = a small Public / Private label (only for the member's own boards). Default: false.
*/
$ownerShown = true;
if (isset($showOwner)) {
    $ownerShown = $showOwner;
}
$visibilityShown = false;
if (isset($showVisibility)) {
    $visibilityShown = $showVisibility;
}

$link  = url_with_post_origin('board', ['id' => $b['BoardID']], $postOrigin);
$count = (int)$b['PostCount'];
$postWord = 'posts';
if ($count === 1) {
    $postWord = 'post';
}
?>
<a href="<?= e($link) ?>" class="group mb-6 block break-inside-avoid">
    <div class="relative overflow-hidden rounded-box bg-base-300">
        <?php // A board with no post (yet) has no cover: a bookmark icon takes its place. ?>
        <?php if ($b['CoverFile'] !== null): ?>
            <img src="<?= e(ImageUploader::url($b['CoverFile'], true)) ?>" <?= image_attrs($b['CoverFile'], true) ?> alt="" loading="lazy" class="mx-auto h-auto max-h-[40rem] w-full object-contain">
        <?php else: ?>
            <div class="flex items-center justify-center p-12 opacity-80"><?= icon('bookmark', 40) ?></div>
        <?php endif; ?>
        <?php if ($visibilityShown): ?>
            <?php
            $label      = 'Private';
            $labelColor = 'badge-neutral';
            if ((int)$b['IsPublic'] === 1) {
                $label      = 'Public';
                $labelColor = 'badge-success';
            }
            ?>
            <span class="badge <?= e($labelColor) ?> absolute left-2 top-2 border-0 text-xs font-bold"><?= e($label) ?></span>
        <?php endif; ?>
    </div>
    <p class="wrap-anywhere mt-2 line-clamp-2 font-bold leading-snug group-hover:underline"><?= e($b['BoardName']) ?></p>
    <p class="wrap-anywhere text-sm opacity-80"><?php if ($ownerShown): ?>by <?= e($b['OwnerUsername']) ?> · <?php endif; ?><?= $count ?> <?= e($postWord) ?></p>
</a>
