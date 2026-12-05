<?php
/*
The Saved page (members only). Two tabs, chosen with ?tab=posts or ?tab=boards:
  Saved posts   the posts on my board "My saved" (what the Save button puts there first)
  Saved boards  my own boards (with a box to make a new one) and the public boards of other members that I saved
Needs: $tab ('posts' or 'boards'), $posts (the cards of "My saved"), $myBoards (my own boards, without "My saved"),
       $savedBoards (boards of others that I saved), $defaultBoardId (the id of "My saved"), $postOrigin.
Every button is a POST form with a CSRF token. Everything from the database goes through e().
*/
$tabList = ['posts' => 'Saved posts', 'boards' => 'Saved boards'];
?>
<section class="mx-auto max-w-[120rem] px-4 pb-16 pt-12 sm:px-16 md:px-24 lg:px-40">
    <p class="font-hand text-3xl text-accent"><?= e(site_name()) ?></p>
    <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">Saved</h1>
    <p class="mt-4 text-xl opacity-80">The posts you want to come back to, and the boards you keep.</p>

    <?php // The tabs are links (each loads the page with ?tab=...), like the tabs on the front page. ?>
    <nav class="tabs tabs-border mt-8" aria-label="Saved">
        <?php foreach ($tabList as $tabKey => $tabName): ?>
            <?php
            $tabClass   = 'tab text-base font-bold first:pl-0';
            $tabCurrent = '';
            if ($tabKey === $tab) {
                $tabClass  .= ' tab-active';
                $tabCurrent = ' aria-current="page"';
            }
            ?>
            <a class="<?= e($tabClass) ?>" href="<?= e(url('saved', ['tab' => $tabKey])) ?>"<?= $tabCurrent ?>><?= e($tabName) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'posts'): ?>
        <?php if (count($posts) > 0): ?>
            <div class="mt-8 columns-2 gap-5 md:columns-3 lg:columns-4">
                <?php foreach ($posts as $p): ?>
                    <?php // Keep the action beside the card link so the button can sit over the picture. ?>
                    <div class="relative break-inside-avoid">
                        <?php partial('mini_card', ['p' => $p, 'postOrigin' => $postOrigin]); ?>
                        <?php // Remove the post from "My saved" and return to this page. ?>
                        <form method="post" action="<?= e(url('save-post')) ?>" class="absolute right-2 top-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int)$p['PostID'] ?>">
                            <input type="hidden" name="board_id" value="<?= (int)$defaultBoardId ?>">
                            <input type="hidden" name="back" value="saved">
                            <button type="submit" class="btn btn-neutral btn-sm gap-1 rounded-full border-0 shadow-md" aria-label="Unsave <?= e($p['PostTitle']) ?>"><?= icon('x', 12) ?> Unsave</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="tbh-card mt-8 p-10 text-center">
                <p class="font-display text-2xl font-semibold">Nothing saved yet</p>
                <p class="mt-2 opacity-80">Open a post you like and use its Save button. It lands here, on “My saved”.</p>
                <a href="<?= e(url('explore')) ?>" class="btn btn-primary mt-5 rounded-full">Explore posts</a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php // This link opens the new-board window, or the full form page without JavaScript. ?>
        <div class="mt-8 flex flex-wrap items-end justify-between gap-3 border-b border-base-300 pb-2">
            <h2 class="text-base font-bold">Your boards</h2>
            <a href="<?= e(url_with_post_origin('new-board-form', ['back' => 'saved'], $postOrigin)) ?>" class="btn btn-primary btn-sm gap-1 rounded-full" data-new-board data-action="<?= e(url_with_post_origin('new-board', [], $postOrigin)) ?>" data-post="0" data-back="saved"><?= icon('plus', 14) ?> New board</a>
        </div>

        <?php if (count($myBoards) > 0): ?>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($myBoards as $b): ?>
                    <?php partial('board_card', ['b' => $b, 'postOrigin' => $postOrigin, 'showOwner' => false, 'manage' => true]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mt-6 opacity-80">You have no boards of your own yet. Use “New board”, or make one from the Save button on a post.</p>
        <?php endif; ?>

        <h2 class="mt-12 border-b border-base-300 pb-2 text-base font-bold">Boards you saved</h2>
        <?php if (count($savedBoards) > 0): ?>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($savedBoards as $b): ?>
                    <?php partial('board_card', ['b' => $b, 'postOrigin' => $postOrigin, 'inSavedList' => true]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mt-6 opacity-80">You have not saved a board of somebody else. Open a public board and use “Save board”.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
