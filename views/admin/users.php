<?php
/*
Admin area: the list of users, 12 on a page, with a search (inside the admin layout). Needs: $user (an admin) and $rows (one entry per user, with the ready texts
StatusText, JoinedText and ConfirmedText), $pg (the page number), $hasNext (is there a next page?), $atPageLimit and
$search (the typed words, "" = no search). Everything from the database goes through e().
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-users']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Users</h2>
        <p class="mt-1 opacity-80">Page <?= (int)$pg ?>, the newest accounts first.</p>
    </div>

    <?php // The search form is a GET form: the words travel in the address (?q=...), so the result can be bookmarked. ?>
    <form method="get" action="index.php" role="search" class="flex w-full max-w-xl items-center gap-2">
        <?php // GET forms send these fields in the address, so the front controller opens this page. ?>
        <input type="hidden" name="page" value="admin-users">
        <label for="users-q" class="sr-only">Search users by username, name or e-mail</label>
        <?php // maxlength 50 matches the limit in AdminController (it is checked there too, because the address can be typed by hand). ?>
        <input id="users-q" type="search" name="q" value="<?= e($search) ?>" maxlength="50" placeholder="Search a username, name or e-mail" class="input input-bordered min-w-0 w-full rounded-full">
        <button type="submit" class="btn btn-primary rounded-full"><?= icon('search', 16) ?> Search</button>
    </form>
    <?php if ($search !== ''): ?>
        <p class="wrap-anywhere text-sm opacity-80">Users for “<?= e($search) ?>” <a href="<?= e(url('admin-users')) ?>" class="link link-primary ml-1">Clear search</a></p>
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
    <div class="tbh-card overflow-x-auto" tabindex="0" role="region" aria-label="All users">
        <table class="table">
            <caption class="sr-only">All users with status, e-mail, role, whether the e-mail is confirmed, and join date</caption>
            <thead>
                <tr>
                    <th scope="col">User</th>
                    <th scope="col">Status</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Role</th>
                    <th scope="col">Confirmed</th>
                    <th scope="col">Joined</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php // The first cell: the photo (or the initials), the username and the real name, like in the daisy design. avatar() makes safe HTML. ?>
                        <th scope="row">
                            <div class="flex items-center gap-3">
                                <?= avatar($row, 36) ?>
                                <div>
                                    <?php // The username opens the Manage page of this user. ?>
                                    <p class="font-bold"><a href="<?= e(url('admin-user', ['id' => $row['UserID']])) ?>" class="hover:underline"><?= e($row['Username']) ?></a></p>
                                    <p class="text-sm font-normal opacity-80"><?= e($row['FirstName'] . ' ' . $row['LastName']) ?></p>
                                </div>
                            </div>
                        </th>
                        <td>
                            <?php // A banned or blocked user gets a red badge. The words are there too, so colour is not the only signal. ?>
                            <?php if ((int)$row['BannedNow'] === 1): ?>
                                <span class="badge badge-error"><?= e($row['StatusText']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-ghost"><?= e($row['StatusText']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['Email']) ?></td>
                        <td><?= e($row['RoleName']) ?></td>
                        <td><?= e($row['ConfirmedText']) ?></td>
                        <td class="whitespace-nowrap"><?= e($row['JoinedText']) ?></td>
                        <td class="text-right">
                            <?php // Your own row says "This is you". You can still open the page, but it has no buttons. ?>
                            <?php if ((int)$row['UserID'] === (int)$user['UserID']): ?>
                                <span class="badge badge-ghost whitespace-nowrap">This is you</span>
                            <?php endif; ?>
                            <a href="<?= e(url('admin-user', ['id' => $row['UserID']])) ?>" class="btn btn-sm rounded-full" aria-label="Manage <?= e($row['Username']) ?>">Manage</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php // Previous / Next page, like on Explore. ?>
    <nav class="flex items-center justify-between gap-3" aria-label="Pages of the users">
        <?php if ($pg > 1): ?>
            <a href="<?= e(url('admin-users', $prevParams)) ?>" class="btn rounded-full"><?= icon('back', 16) ?> Previous page</a>
        <?php else: ?><span></span><?php endif; ?>
        <span class="text-sm opacity-80">Page <?= (int)$pg ?></span>
        <?php if ($hasNext && !$atPageLimit): ?>
            <a href="<?= e(url('admin-users', $nextParams)) ?>" class="btn btn-primary rounded-full">Next page <?= icon('arrow', 16) ?></a>
        <?php else: ?><span></span><?php endif; ?>
    </nav>
    <?php if ($atPageLimit): ?>
        <p class="text-center font-display text-xl opacity-80">You have reached the page limit. More users exist but cannot be shown here.</p>
    <?php endif; ?>

    <?php elseif ($pg > 1): ?>
        <?php // A page number that is too high: nothing on this page. ?>
        <p class="text-lg opacity-80">There are no more users on this page.</p>
        <p class="mt-4"><a href="<?= e(url('admin-users', $pageParams)) ?>" class="btn rounded-full">Back to the first page</a></p>
    <?php elseif ($search !== ''): ?>
        <?php // The search words found nobody. ?>
        <div class="tbh-card p-10 text-center">
            <p class="font-display text-2xl font-semibold">We could not find anybody</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">No user matches “<?= e($search) ?>”. Try a part of a username, a name or an e-mail.</p>
            <a href="<?= e(url('admin-users')) ?>" class="btn btn-primary mt-5 rounded-full">Clear search</a>
        </div>
    <?php else: ?>
        <p class="text-lg opacity-80">There are no users yet.</p>
    <?php endif; ?>
<?php partial('admin_close'); ?>
