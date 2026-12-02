<?php
/*
Admin area: ONE user. Details and the buttons ban for 7 days, block for good, unban and delete the user.
Needs: $user (the admin), $target (the user we look at), $isMe (true = the admin looks at himself), $statusText, $joined,
$banDays (7), $error ('' = no error), $confirmAction (the action to confirm: ban, block, unban or delete, or '' for none),
$why (the reason typed before) and $maxWhy (the longest reason).
Ban and block ask for a reason on the confirmation page: the member gets it in an e-mail. Unban and delete have a short pop-up and no reason.
Everything from the database goes through e().
*/

// Is this user banned or blocked right now? (BannedNow is 1 or 0 from the database.)
$isBanned = ((int)$target['BannedNow'] === 1);
// Blocked for good = banned and no end date.
$isBlocked = ($isBanned && $target['BannedUntil'] === null);
?>
<?php partial('admin_open', ['adminActive' => 'admin-users']); ?>

<div>
    <a href="<?= e(url('admin-users')) ?>" class="link link-hover inline-flex items-center gap-1 text-sm"><?= icon('back', 14) ?> Back to the users</a>
    <h2 class="mt-2 text-3xl font-semibold">Manage @<?= e($target['Username']) ?></h2>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<?php // The details of the user. ?>
<div class="tbh-card p-6">
    <div class="flex items-center gap-4">
        <?= avatar($target, 64) ?>
        <div class="min-w-0">
            <p class="text-xl font-bold"><?= e($target['FirstName'] . ' ' . $target['LastName']) ?></p>
            <p class="opacity-80">@<?= e($target['Username']) ?></p>
        </div>
    </div>
    <dl class="mt-6 grid gap-x-8 gap-y-3 sm:grid-cols-2">
        <div><dt class="text-sm opacity-80">E-mail</dt><dd class="wrap-anywhere font-bold"><?= e($target['Email']) ?></dd></div>
        <div><dt class="text-sm opacity-80">Role</dt><dd class="font-bold"><?= e($target['RoleName']) ?></dd></div>
        <div><dt class="text-sm opacity-80">Joined</dt><dd class="font-bold"><?= e($joined) ?></dd></div>
        <div>
            <dt class="text-sm opacity-80">Status</dt>
            <dd>
                <?php // A banned or blocked user gets a red badge. The words are there too, so colour is not the only signal. ?>
                <?php if ($isBanned): ?>
                    <span class="badge badge-error"><?= e($statusText) ?></span>
                <?php else: ?>
                    <span class="badge badge-ghost"><?= e($statusText) ?></span>
                <?php endif; ?>
            </dd>
        </div>
    </dl>
    <p class="mt-6"><a href="<?= e(url('profile', ['id' => $target['UserID']])) ?>" class="btn btn-sm rounded-full">View profile</a></p>
</div>

<?php // The action links open a dialog with JavaScript, or a confirmation page without it. ?>
<div class="tbh-card p-6">
    <h3 class="text-2xl font-semibold">Ban or block</h3>

    <?php if ($isMe): ?>
        <?php // No buttons on your own page. The server also refuses it (AdminController::user). ?>
        <p class="mt-3">This is you. An admin can never ban or block himself, so you can never lock yourself out.</p>
    <?php elseif ($confirmAction !== ''): ?>
        <?php // The confirmation page. For ban and block it also asks WHY: the member reads it in an e-mail. ?>
        <?php if ($confirmAction === 'ban'): ?>
            <p class="mt-3">Ban @<?= e($target['Username']) ?> for <?= (int)$banDays ?> days?</p>
        <?php elseif ($confirmAction === 'block'): ?>
            <p class="mt-3">Block @<?= e($target['Username']) ?> for good?</p>
        <?php elseif ($confirmAction === 'unban'): ?>
            <p class="mt-3">Unban @<?= e($target['Username']) ?>? They get an e-mail that they can log in again.</p>
        <?php else: ?>
            <p class="mt-3">Delete @<?= e($target['Username']) ?> for good? Their posts, comments, likes and pictures are deleted too. This cannot be undone.</p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin-user', ['id' => $target['UserID']])) ?>" class="mt-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= e($confirmAction) ?>">
            <?php if ($confirmAction === 'ban' || $confirmAction === 'block'): ?>
                <label class="block">
                    <span class="mb-1 block font-bold">Why? @<?= e($target['Username']) ?> will read this in an e-mail.</span>
                    <textarea class="textarea textarea-bordered w-full" name="why" rows="4" maxlength="<?= (int)$maxWhy ?>" required><?= e($why) ?></textarea>
                </label>
            <?php endif; ?>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="<?= e(url('admin-user', ['id' => $target['UserID']])) ?>" class="btn rounded-full">Keep it</a>
                <?php if ($confirmAction === 'ban'): ?>
                    <button type="submit" class="btn btn-warning rounded-full">Yes, ban and send the e-mail</button>
                <?php elseif ($confirmAction === 'block'): ?>
                    <button type="submit" class="btn btn-error rounded-full">Yes, block and send the e-mail</button>
                <?php elseif ($confirmAction === 'unban'): ?>
                    <button type="submit" class="btn rounded-full">Yes, unban</button>
                <?php else: ?>
                    <button type="submit" class="btn btn-error rounded-full">Yes, delete the user</button>
                <?php endif; ?>
            </div>
        </form>
    <?php else: ?>
        <p class="mt-1 opacity-80">A banned user is sent out when they open a protected page. A ban of <?= (int)$banDays ?> days lifts on its own. A block has no end. For a ban or a block you write why, and the user gets an e-mail.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <?php if (!$isBanned): ?>
                <a href="<?= e(url('admin-user', ['id' => $target['UserID'], 'confirm' => 'ban'])) ?>" class="btn btn-warning rounded-full">Ban for <?= (int)$banDays ?> days</a>
            <?php endif; ?>

            <?php if (!$isBlocked): ?>
                <a href="<?= e(url('admin-user', ['id' => $target['UserID'], 'confirm' => 'block'])) ?>" class="btn btn-error rounded-full">Block for good</a>
            <?php endif; ?>

            <?php if ($isBanned): ?>
                <a href="<?= e(url('admin-user', ['id' => $target['UserID'], 'confirm' => 'unban'])) ?>" class="btn rounded-full" data-confirm="Unban @<?= e($target['Username']) ?>?" data-confirm-text="They can log in again." data-confirm-yes="Yes, unban" data-confirm-form="form-unban">Unban</a>
                <form method="post" action="<?= e(url('admin-user', ['id' => $target['UserID']])) ?>" id="form-unban" class="hidden">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unban">
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php // Delete the user: not on your own page, not on an admin, and not while another confirmation is open. ?>
<?php if (!$isMe && $confirmAction === ''): ?>
    <div class="tbh-card p-6">
        <h3 class="text-2xl font-semibold">Delete user</h3>
        <?php if ($target['RoleName'] === 'admin'): ?>
            <p class="mt-3">An admin account cannot be deleted here.</p>
        <?php else: ?>
            <p class="mt-1 opacity-80">Deletes @<?= e($target['Username']) ?> for good, with all their posts, comments, likes and pictures. This cannot be undone. If you only want to stop them, ban or block them instead.</p>
            <div class="mt-4">
                <a href="<?= e(url('admin-user', ['id' => $target['UserID'], 'confirm' => 'delete'])) ?>" class="btn btn-error rounded-full" data-confirm="Delete @<?= e($target['Username']) ?> for good?" data-confirm-text="Their posts, comments, likes and pictures are deleted too. This cannot be undone." data-confirm-yes="Yes, delete the user" data-confirm-form="form-delete">Delete user</a>
                <form method="post" action="<?= e(url('admin-user', ['id' => $target['UserID']])) ?>" id="form-delete" class="hidden">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                </form>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php partial('admin_close'); ?>
