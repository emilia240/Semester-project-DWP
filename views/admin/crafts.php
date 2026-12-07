<?php
/*
Admin area: the list of the crafts with the number of published posts in each (inside the admin layout). Only a list of small cards, no buttons that change anything.
Needs: $user (an admin) and $crafts (one entry per craft: CategoryID, CategoryName, PostCount).
Everything from the database goes through e().
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-crafts']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Crafts</h2>
        <p class="mt-1 opacity-80">The crafts members can choose for a post and for their profile. The list is fixed, so it is only shown here. The number is the published posts in that craft.</p>
    </div>

    <?php
    // The biggest number of posts in one craft. Every bar is drawn compared to this number.
    // It is never lower than 1, because a bar with a maximum of 0 does not work.
    $mostPosts = 1;
    foreach ($crafts as $craft) {
        $count = (int)$craft['PostCount'];
        if ($count > $mostPosts) {
            $mostPosts = $count;
        }
    }
    ?>

    <?php // One small card for each craft: the name (a link to Explore with this craft ticked), the number of posts and a thin bar. ?>
    <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="All crafts">
        <?php foreach ($crafts as $craft): ?>
            <?php
            // "1 post" or "3 posts": the word follows the number.
            $count = (int)$craft['PostCount'];
            $postWord = 'posts';
            if ($count === 1) {
                $postWord = 'post';
            }
            ?>
            <li class="tbh-card p-4">
                <a href="<?= e(url('explore', ['cat' => [$craft['CategoryID']]])) ?>" class="flex items-baseline justify-between gap-3 hover:underline">
                    <span class="wrap-anywhere font-semibold"><?= e($craft['CategoryName']) ?></span>
                    <span class="shrink-0 text-sm opacity-80"><?= $count ?> <?= e($postWord) ?></span>
                </a>
                <?php // The bar only repeats the number, so a screen reader skips it (aria-hidden). ?>
                <progress class="progress progress-primary mt-3 h-2 w-full" value="<?= $count ?>" max="<?= $mostPosts ?>" aria-hidden="true"></progress>
            </li>
        <?php endforeach; ?>
    </ul>
<?php partial('admin_close'); ?>
