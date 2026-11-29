<?php
/*
Admin area: the list of published posts, 12 on a page, with a search and a Delete button on every row (inside the admin layout).
Needs: $user (an admin), $rows (one entry per post, with PublishedText ready), $pg (the page number), $hasNext (is there a next page?), $atPageLimit,
$search (the typed words, "" = no search) and $listParams (the address parts of this page: q and pg, used by the delete forms).
Everything from the database goes through e().
Each Delete link has a small hidden form. data-confirm opens the "Are you sure?" window (assets/js/app.js) and sends that form after "Yes".
Without JavaScript the link opens the normal confirmation page of the post instead.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-posts']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Posts</h2>
        <p class="mt-1 opacity-80">Page <?= (int)$pg ?>, the newest published posts first. Drafts are private to their makers, so they are not here.</p>
    </div>

    <?php // The search form is a GET form: the words travel in the address (?q=...), so the result can be bookmarked. ?>
    <form method="get" action="index.php" role="search" class="flex w-full max-w-xl items-center gap-2">
        <?php // GET forms send these fields in the address, so the front controller opens this page. ?>
        <input type="hidden" name="page" value="admin-posts">
        <label for="posts-q" class="sr-only">Search posts by title or by the maker's username</label>
        <?php // maxlength 50 matches the limit in AdminController (it is checked there too, because the address can be typed by hand). ?>
        <input id="posts-q" type="search" name="q" value="<?= e($search) ?>" maxlength="50" placeholder="Search a title or a username" class="input input-bordered min-w-0 w-full rounded-full">
        <button type="submit" class="btn btn-primary rounded-full"><?= icon('search', 16) ?> Search</button>
    </form>
    <?php if ($search !== ''): ?>
        <p class="wrap-anywhere text-sm opacity-80">Posts for “<?= e($search) ?>” <a href="<?= e(url('admin-posts')) ?>" class="link link-primary ml-1">Clear search</a></p>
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
    <div class="tbh-card overflow-x-auto" tabindex="0" role="region" aria-label="All published posts">
        <table class="table">
            <caption class="sr-only">All published posts with the maker, the publish date and the Delete button</caption>
            <thead>
                <tr>
                    <th scope="col">Post</th>
                    <?php // On a phone the maker and the date are shown under the title instead (sm:table-cell = a normal cell from the small size up). ?>
                    <th scope="col" class="hidden sm:table-cell">Maker</th>
                    <th scope="col" class="hidden sm:table-cell">Published</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php // The first cell: a small picture and the title. The title opens the post. The picture is decoration, so its alt is empty. ?>
                        <th scope="row">
                            <div class="flex items-center gap-3">
                                <?php if ($row['CoverFile'] !== null): ?>
                                    <img src="<?= e(ImageUploader::url($row['CoverFile'], true)) ?>" alt="" width="48" height="48" loading="lazy" class="size-12 shrink-0 rounded-box object-cover">
                                <?php else: ?>
                                    <?php // A post without a picture gets a grey box, so the rows keep their shape. ?>
                                    <span class="flex size-12 shrink-0 items-center justify-center rounded-box bg-base-200"><?= icon('image', 20) ?></span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <a href="<?= e(url('post', ['id' => $row['PostID']])) ?>" class="wrap-anywhere font-bold hover:underline"><?= e($row['PostTitle']) ?></a>
                                    <?php // Only on a phone (sm:hidden = hidden from the small size up): the maker and the date under the title. ?>
                                    <p class="text-sm font-normal opacity-80 sm:hidden">@<?= e($row['Username']) ?> · <?= e($row['PublishedText']) ?></p>
                                </div>
                            </div>
                        </th>
                        <?php // The username opens the Manage page of this user, so the admin can ban him from here. ?>
                        <td class="hidden sm:table-cell"><a href="<?= e(url('admin-user', ['id' => $row['UserID']])) ?>" class="hover:underline">@<?= e($row['Username']) ?></a></td>
                        <td class="hidden whitespace-nowrap sm:table-cell"><?= e($row['PublishedText']) ?></td>
                        <td class="text-right">
                            <?php // The id of this form is different on every row, because data-confirm-form finds the form by its id. ?>
                            <form method="post" action="<?= e(url('admin-posts', $listParams)) ?>" id="form-delete-<?= (int)$row['PostID'] ?>" class="hidden">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$row['PostID'] ?>">
                            </form>
                            <a href="<?= e(url('confirm-delete-post', ['id' => $row['PostID']])) ?>" class="btn btn-sm btn-error btn-outline rounded-full" aria-label="Delete <?= e($row['PostTitle']) ?>" data-confirm="Delete “<?= e($row['PostTitle']) ?>”?" data-confirm-text="The photos, the likes and the comments of this post are removed for good." data-confirm-form="form-delete-<?= (int)$row['PostID'] ?>"><?= icon('trash', 16) ?> Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php // Previous / Next page, like on Explore. ?>
    <nav class="flex items-center justify-between gap-3" aria-label="Pages of the posts">
        <?php if ($pg > 1): ?>
            <a href="<?= e(url('admin-posts', $prevParams)) ?>" class="btn rounded-full"><?= icon('back', 16) ?> Previous page</a>
        <?php else: ?><span></span><?php endif; ?>
        <span class="text-sm opacity-80">Page <?= (int)$pg ?></span>
        <?php if ($hasNext && !$atPageLimit): ?>
            <a href="<?= e(url('admin-posts', $nextParams)) ?>" class="btn btn-primary rounded-full">Next page <?= icon('arrow', 16) ?></a>
        <?php else: ?><span></span><?php endif; ?>
    </nav>
    <?php if ($atPageLimit): ?>
        <p class="text-center font-display text-xl opacity-80">You have reached the page limit. More posts exist but cannot be shown here.</p>
    <?php endif; ?>

    <?php elseif ($pg > 1): ?>
        <?php // A page number that is too high (or the last post of the last page was just deleted): nothing on this page. ?>
        <p class="text-lg opacity-80">There are no more posts on this page.</p>
        <p class="mt-4"><a href="<?= e(url('admin-posts', $pageParams)) ?>" class="btn rounded-full">Back to the first page</a></p>
    <?php elseif ($search !== ''): ?>
        <?php // The search words found no post. ?>
        <div class="tbh-card p-10 text-center">
            <p class="font-display text-2xl font-semibold">We could not find a post</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">No post matches “<?= e($search) ?>”. Try a part of a title or of a username.</p>
            <a href="<?= e(url('admin-posts')) ?>" class="btn btn-primary mt-5 rounded-full">Clear search</a>
        </div>
    <?php else: ?>
        <p class="text-lg opacity-80">There are no published posts yet.</p>
    <?php endif; ?>
<?php partial('admin_close'); ?>
