<?php
/*
Admin area: the list of users, 12 on a page, with a search. Needs: $user (an admin) and $rows (one entry per user, with the ready texts
StatusText, JoinedText and ConfirmedText), $pg (the page number), $hasNext (is there a next page?), $atPageLimit and
$search (the typed words, "" = no search). Everything from the database goes through e().
*/
?>
<section class="mx-auto max-w-5xl px-4 pb-16 pt-12 sm:px-8">
    <p class="font-hand text-4xl text-accent">Hi Boss</p>
    <h1 class="mt-1 text-5xl font-semibold">Users</h1>
    <p class="mt-3 text-lg opacity-80">Page <?= (int)$pg ?>, the newest accounts first.</p>

    <?php partial('admin_nav', ['adminActive' => 'admin-users']); ?>

    <?php // The search form is a GET form: the words travel in the address (?q=...), so the result can be bookmarked. ?>
    <form method="get" action="index.php" role="search" class="mt-6 flex w-full max-w-xl items-center gap-2">
        <?php // GET forms send these fields in the address, so the front controller opens this page. ?>
        <input type="hidden" name="page" value="admin-users">
        <label for="users-q" class="sr-only">Search users by username, name or e-mail</label>
        <?php // maxlength 50 matches the limit in AdminController (it is checked there too, because the address can be typed by hand). ?>
        <input id="users-q" type="search" name="q" value="<?= e($search) ?>" maxlength="50" placeholder="Search a username, name or e-mail" class="input input-bordered min-w-0 w-full rounded-full">
        <button type="submit" class="btn btn-primary rounded-full"><?= icon('search', 16) ?> Search</button>
    </form>
    <?php if ($search !== ''): ?>
        <p class="mt-3 wrap-anywhere text-sm opacity-80">Users for “<?= e($search) ?>” <a href="<?= e(url('admin-users')) ?>" class="link link-primary ml-1">Clear search</a></p>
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
    <?php // The status is the 2nd column so a phone sees it without scrolling. The table can be wider than a phone screen. Only this box scrolls sideways, not the whole page. tabindex="0" lets a keyboard user scroll it. ?>
    <div class="tbh-card mt-6 overflow-x-auto" tabindex="0" role="region" aria-label="All users">
        <table class="table">
            <caption class="sr-only">All users with role, status and join date</caption>
            <thead>
                <tr>
                    <th scope="col">Username</th>
                    <th scope="col">Status</th>
                    <th scope="col">Name</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Role</th>
                    <th scope="col">E-mail confirmed</th>
                    <th scope="col">Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <th scope="row"><?= e($row['Username']) ?></th>
                        <td>
                            <?php // A banned or blocked user gets a red badge. The words are there too, so colour is not the only signal. ?>
                            <?php if ((int)$row['BannedNow'] === 1): ?>
                                <span class="badge badge-error"><?= e($row['StatusText']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-ghost"><?= e($row['StatusText']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['FirstName'] . ' ' . $row['LastName']) ?></td>
                        <td><?= e($row['Email']) ?></td>
                        <td><?= e($row['RoleName']) ?></td>
                        <td><?= e($row['ConfirmedText']) ?></td>
                        <td><?= e($row['JoinedText']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php // Previous / Next page, like on Explore. ?>
    <nav class="mt-6 flex items-center justify-between gap-3" aria-label="Pages of the users">
        <?php if ($pg > 1): ?>
            <a href="<?= e(url('admin-users', $prevParams)) ?>" class="btn rounded-full"><?= icon('back', 16) ?> Previous page</a>
        <?php else: ?><span></span><?php endif; ?>
        <span class="text-sm opacity-80">Page <?= (int)$pg ?></span>
        <?php if ($hasNext && !$atPageLimit): ?>
            <a href="<?= e(url('admin-users', $nextParams)) ?>" class="btn btn-primary rounded-full">Next page <?= icon('arrow', 16) ?></a>
        <?php else: ?><span></span><?php endif; ?>
    </nav>
    <?php if ($atPageLimit): ?>
        <p class="mt-8 text-center font-display text-xl opacity-80">You have reached the page limit. More users exist but cannot be shown here.</p>
    <?php endif; ?>

    <?php elseif ($pg > 1): ?>
        <?php // A page number that is too high: nothing on this page. ?>
        <p class="mt-8 text-lg opacity-80">There are no more users on this page.</p>
        <p class="mt-4"><a href="<?= e(url('admin-users', $pageParams)) ?>" class="btn rounded-full">Back to the first page</a></p>
    <?php elseif ($search !== ''): ?>
        <?php // The search words found nobody. ?>
        <div class="tbh-card mt-8 p-10 text-center">
            <p class="font-display text-2xl font-semibold">We could not find anybody</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">No user matches “<?= e($search) ?>”. Try a part of a username, a name or an e-mail.</p>
            <a href="<?= e(url('admin-users')) ?>" class="btn btn-primary mt-5 rounded-full">Clear search</a>
        </div>
    <?php else: ?>
        <p class="mt-8 text-lg opacity-80">There are no users yet.</p>
    <?php endif; ?>
</section>
