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
                    <div class="mb-2 break-inside-avoid">
                        <?php partial('mini_card', ['p' => $p, 'postOrigin' => $postOrigin]); ?>
                        <?php // Take the post off "My saved" (the same route as the Save box). back=saved brings me back here. ?>
                        <form method="post" action="<?= e(url('save-post')) ?>" class="-mt-3 mb-5">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int)$p['PostID'] ?>">
                            <input type="hidden" name="board_id" value="<?= (int)$defaultBoardId ?>">
                            <input type="hidden" name="back" value="saved">
                            <button type="submit" class="btn btn-ghost btn-xs gap-1 rounded-full"><?= icon('x', 12) ?> Remove</button>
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
        <h2 class="mt-8 border-b border-base-300 pb-2 text-base font-bold">Your boards</h2>

        <?php // A new board starts private. The owner can make it public on the page of the board. ?>
        <form method="post" action="<?= e(url('new-board')) ?>" class="mt-5 flex flex-wrap items-end gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="back" value="saved">
            <div>
                <label for="saved-new-board" class="block text-sm font-bold">New board</label>
                <input type="text" id="saved-new-board" name="name" maxlength="<?= (int)BoardController::NAME_MAX ?>" required placeholder="Name of the board" class="input mt-1">
            </div>
            <button type="submit" class="btn btn-primary rounded-full">Create board</button>
        </form>

        <?php if (count($myBoards) > 0): ?>
            <div class="mt-6 columns-2 gap-5 md:columns-3 lg:columns-4">
                <?php foreach ($myBoards as $b): ?>
                    <?php partial('board_card', ['b' => $b, 'postOrigin' => $postOrigin, 'showOwner' => false, 'showVisibility' => true]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mt-6 opacity-80">You have no boards of your own yet. Make one above, or from the Save button on a post.</p>
        <?php endif; ?>

        <h2 class="mt-12 border-b border-base-300 pb-2 text-base font-bold">Boards you saved</h2>
        <?php if (count($savedBoards) > 0): ?>
            <div class="mt-6 columns-2 gap-5 md:columns-3 lg:columns-4">
                <?php foreach ($savedBoards as $b): ?>
                    <?php partial('board_card', ['b' => $b, 'postOrigin' => $postOrigin]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mt-6 opacity-80">You have not saved a board of somebody else. Open a public board and use “Save board”.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
