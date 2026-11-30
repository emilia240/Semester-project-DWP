<?php
/*
Admin area: the list of all comments (replies too), 12 on a page, with a search and a Delete button on every row (inside the admin layout).
Needs: $user (an admin), $rows (one entry per comment, with ShortText and WrittenText ready), $pg (the page number), $hasNext (is there a next page?),
$atPageLimit, $search (the typed words, "" = no search) and $listParams (the address parts of this page: q and pg, used by the delete forms).
Everything from the database goes through e().
Each Delete link has a small hidden form. data-confirm opens the "Are you sure?" window (assets/js/app.js) and sends that form after "Yes".
Without JavaScript the link opens the normal confirmation page of the comment instead.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-comments']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Comments</h2>
        <p class="mt-1 opacity-80">Page <?= (int)$pg ?>, the newest comments first. A reply is a comment too. When you delete a comment, its replies go with it.</p>
    </div>

    <?php // The search form is a GET form: the words travel in the address (?q=...), so the result can be bookmarked. ?>
    <form method="get" action="index.php" role="search" class="flex w-full max-w-xl items-center gap-2">
        <?php // GET forms send these fields in the address, so the front controller opens this page. ?>
        <input type="hidden" name="page" value="admin-comments">
        <label for="comments-q" class="sr-only">Search comments by their words or by the writer's username</label>
        <?php // maxlength 50 matches the limit in AdminController (it is checked there too, because the address can be typed by hand). ?>
        <input id="comments-q" type="search" name="q" value="<?= e($search) ?>" maxlength="50" placeholder="Search some words or a username" class="input input-bordered min-w-0 w-full rounded-full">
        <button type="submit" class="btn btn-primary rounded-full"><?= icon('search', 16) ?> Search</button>
    </form>
    <?php if ($search !== ''): ?>
        <p class="wrap-anywhere text-sm opacity-80">Comments for “<?= e($search) ?>” <a href="<?= e(url('admin-comments')) ?>" class="link link-primary ml-1">Clear search</a></p>
    <?php endif; ?>

    <?php
    // The page links keep the search words. The first page has no pg in the address.
    $pageParams = [];
    if ($search !== '') {
        $pageParams['q'] = $search;
    }
    $prevParams = $pageParams;
    $prevParams['pg'] = $pg - 1;
    $nextParams = $pageParams;
    $nextParams['pg'] = $pg + 1;
    ?>

    <?php if (count($rows) > 0): ?>
    <?php // Only this box scrolls sideways on a small screen, not the whole page. tabindex="0" lets a keyboard user scroll it. ?>
    <div class="tbh-card overflow-x-auto" tabindex="0" role="region" aria-label="All comments">
        <table class="table">
            <caption class="sr-only">All comments with the writer, the post, the date and the Delete button</caption>
            <thead>
                <tr>
                    <th scope="col">Comment</th>
                    <?php // On a phone the writer, the post and the date are shown under the comment instead (sm:table-cell = a normal cell from the small size up). ?>
                    <th scope="col" class="hidden sm:table-cell">Writer</th>
                    <th scope="col" class="hidden sm:table-cell">On the post</th>
                    <th scope="col" class="hidden sm:table-cell">Written</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php // The first cell: the start of the comment. A reply gets a small "Reply" badge. ?>
                        <th scope="row" class="max-w-md font-normal">
                            <?php if ($row['ParentCommentID'] !== null): ?>
                                <span class="badge badge-outline badge-sm mr-1">Reply</span>
                            <?php endif; ?>
                            <span class="wrap-anywhere"><?= e($row['ShortText']) ?></span>
                            <?php // Only on a phone (sm:hidden = hidden from the small size up): the writer, the post and the date under the comment. ?>
                            <p class="wrap-anywhere mt-1 text-sm opacity-80 sm:hidden">@<?= e($row['Username']) ?> · on “<?= e($row['PostTitle']) ?>” · <?= e($row['WrittenText']) ?></p>
                        </th>
                        <?php // The username opens the Manage page of this user, so the admin can ban him from here. ?>
                        <td class="hidden sm:table-cell"><a href="<?= e(url('admin-user', ['id' => $row['UserID']])) ?>" class="hover:underline">@<?= e($row['Username']) ?></a></td>
                        <?php // The post title opens the post, at the place where its comments are. ?>
                        <td class="hidden max-w-48 sm:table-cell"><a href="<?= e(url('post', ['id' => $row['PostID']])) ?>#comment-<?= (int)$row['CommentID'] ?>" class="wrap-anywhere hover:underline"><?= e($row['PostTitle']) ?></a></td>
                        <td class="hidden whitespace-nowrap sm:table-cell"><?= e($row['WrittenText']) ?></td>
                        <td class="text-right">
                            <?php // The id of this form is different on every row, because data-confirm-form finds the form by its id. ?>
                            <form method="post" action="<?= e(url('admin-comments', $listParams)) ?>" id="form-delete-<?= (int)$row['CommentID'] ?>" class="hidden">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$row['CommentID'] ?>">
                            </form>
                            <a href="<?= e(url('confirm-delete-comment', ['id' => $row['CommentID']])) ?>" class="btn btn-sm btn-error btn-outline rounded-full" aria-label="Delete the comment by <?= e($row['Username']) ?>" data-confirm="Delete this comment by @<?= e($row['Username']) ?>?" data-confirm-text="Any replies will be removed too. This cannot be undone." data-confirm-form="form-delete-<?= (int)$row['CommentID'] ?>"><?= icon('trash', 16) ?> Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php // Previous / Next page, like on Explore. ?>
    <nav class="flex items-center justify-between gap-3" aria-label="Pages of the comments">
        <?php if ($pg > 1): ?>
            <a href="<?= e(url('admin-comments', $prevParams)) ?>" class="btn rounded-full"><?= icon('back', 16) ?> Previous page</a>
        <?php else: ?><span></span><?php endif; ?>
        <span class="text-sm opacity-80">Page <?= (int)$pg ?></span>
        <?php if ($hasNext && !$atPageLimit): ?>
            <a href="<?= e(url('admin-comments', $nextParams)) ?>" class="btn btn-primary rounded-full">Next page <?= icon('arrow', 16) ?></a>
        <?php else: ?><span></span><?php endif; ?>
    </nav>
    <?php if ($atPageLimit): ?>
        <p class="text-center font-display text-xl opacity-80">You have reached the page limit. More comments exist but cannot be shown here.</p>
    <?php endif; ?>

    <?php elseif ($pg > 1): ?>
        <?php // A page number that is too high (or the last comment of the last page was just deleted): nothing on this page. ?>
        <p class="text-lg opacity-80">There are no more comments on this page.</p>
        <p class="mt-4"><a href="<?= e(url('admin-comments', $pageParams)) ?>" class="btn rounded-full">Back to the first page</a></p>
    <?php elseif ($search !== ''): ?>
        <?php // The search words found no comment. ?>
        <div class="tbh-card p-10 text-center">
            <p class="font-display text-2xl font-semibold">We could not find a comment</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">No comment matches “<?= e($search) ?>”. Try other words or a part of a username.</p>
            <a href="<?= e(url('admin-comments')) ?>" class="btn btn-primary mt-5 rounded-full">Clear search</a>
        </div>
    <?php else: ?>
        <p class="text-lg opacity-80">There are no comments yet.</p>
    <?php endif; ?>
<?php partial('admin_close'); ?>
