<?php
/*
Admin area: the dashboard (inside the admin layout: partials/admin_open and admin_close). Needs: $user (an admin; index.php already refused everybody else),
$numbers (members, banned, posts, drafts, comments, reports), $maker (the maker of the week, or null), $coolest (a list of posts) and $hot (a list of posts).
Everything from the database goes through e().
*/

// The words for the "Needs your attention" box. 1 report and many reports are written differently.
$reportCount = (int)$numbers['reports'];
$reportText  = $reportCount . ' open reports are waiting for a moderator.';
if ($reportCount === 1) {
    $reportText = '1 open report is waiting for a moderator.';
}


// The boxes on the dashboard: the key in $numbers, the words under the number.
$boxes = [
    'members'  => 'Members',
    'banned'   => 'Banned or blocked now',
    'posts'    => 'Published posts',
    'drafts'   => 'Drafts',
    'comments' => 'Comments',
    'reports'  => 'Open reports',
];
?>
<?php partial('admin_open', ['adminActive' => 'admin']); ?>

    <h2 class="sr-only">Dashboard</h2>

    <?php // The first thing the admin should see: is anything waiting? ?>
    <section class="tbh-card p-5" aria-labelledby="attention-h">
        <h3 id="attention-h" class="text-xl font-semibold">Needs your attention</h3>
        <?php if ($reportCount > 0): ?>
            <p class="mt-2"><?= e($reportText) ?></p>
            <a href="<?= e(url('admin-reports')) ?>" class="btn btn-primary mt-3 rounded-full"><?= icon('flag', 16) ?> Review the reports</a>
        <?php else: ?>
            <p class="mt-2 opacity-80">Nothing needs your attention. There are no open reports.</p>
        <?php endif; ?>
    </section>

    <?php // One box for each number. A list of boxes is easy to extend later. ?>
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3" aria-label="The site in numbers">
        <?php foreach ($boxes as $key => $label): ?>
            <li class="tbh-card p-5">
                <p class="font-display text-4xl font-semibold"><?= (int)$numbers[$key] ?></p>
                <p class="mt-1 text-sm opacity-80"><?= e($label) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php // What visitors see on the front page right now. Nobody picks these posts: the database views choose them, so there is nothing to edit here. ?>
    <section class="tbh-card space-y-5 p-5" aria-labelledby="front-h">
        <div>
            <h3 id="front-h" class="text-xl font-semibold">On the front page now</h3>
            <p class="mt-1 text-sm opacity-80">These are chosen automatically from the likes and comments. You cannot pick them, but you can remove a post (Posts) or ban its maker (Users).</p>
        </div>

        <div>
            <h4 class="font-bold">Maker of the week</h4>
            <?php if ($maker !== null): ?>
                <p class="wrap-anywhere mt-1"><a href="<?= e(url('post', ['id' => $maker['PostID']])) ?>" class="link link-primary"><?= e($maker['PostTitle']) ?></a> by @<?= e($maker['Username']) ?></p>
            <?php else: ?>
                <p class="mt-1 opacity-80">Nobody yet. A maker needs likes or saves this week.</p>
            <?php endif; ?>
        </div>

        <div>
            <h4 class="font-bold">Coolest this week</h4>
            <?php if (count($coolest) > 0): ?>
                <ol class="mt-1 list-inside list-decimal space-y-1">
                    <?php foreach ($coolest as $one): ?>
                        <?php
                        // "1 like" but "2 likes" and "0 likes".
                        $likeWord = 'likes';
                        if ((int)$one['LikeCount'] === 1) {
                            $likeWord = 'like';
                        }
                        ?>
                        <li class="wrap-anywhere"><a href="<?= e(url('post', ['id' => $one['PostID']])) ?>" class="link link-primary"><?= e($one['PostTitle']) ?></a> by @<?= e($one['AuthorUsername']) ?> <span class="opacity-80">· <?= (int)$one['LikeCount'] ?> <?= e($likeWord) ?></span></li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <p class="mt-1 opacity-80">None yet. No post got a like this week.</p>
            <?php endif; ?>
        </div>

        <div>
            <h4 class="font-bold">Top of the hot feed</h4>
            <?php if (count($hot) > 0): ?>
                <ol class="mt-1 list-inside list-decimal space-y-1">
                    <?php foreach ($hot as $one): ?>
                        <?php
                        // "1 like" but "2 likes" and "0 likes".
                        $likeWord = 'likes';
                        if ((int)$one['LikeCount'] === 1) {
                            $likeWord = 'like';
                        }
                        ?>
                        <li class="wrap-anywhere"><a href="<?= e(url('post', ['id' => $one['PostID']])) ?>" class="link link-primary"><?= e($one['PostTitle']) ?></a> by @<?= e($one['AuthorUsername']) ?> <span class="opacity-80">· <?= (int)$one['LikeCount'] ?> <?= e($likeWord) ?></span></li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <p class="mt-1 opacity-80">No posts yet.</p>
            <?php endif; ?>
        </div>
    </section>
<?php partial('admin_close'); ?>
