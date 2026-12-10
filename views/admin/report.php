<?php
/*
Admin area: ONE open report (inside the admin layout).
Needs: $user (an admin), $report (one row from AdminModel::findOpenReport: the reason, the reporter, and the post, comment or profile it is about),
$why (the text the admin wrote, shown again after an error) and $errors (field name => message).
Everything from the database goes through e().
*/

// What was reported: a post, a comment or a profile. Only one of PostID, CommentID and ReportedUserID is filled.
$isPost    = $report['PostID'] !== null;
$isComment = $report['CommentID'] !== null;
$kind      = 'Profile';
if ($isPost) {
    $kind = 'Post';
} elseif ($isComment) {
    $kind = 'Comment';
}
?>
<?php partial('admin_open', ['adminActive' => 'admin-reports']); ?>

    <div>
        <a href="<?= e(url('admin-reports')) ?>" class="link link-hover inline-flex items-center gap-1 text-sm"><?= icon('back', 14) ?> All reports</a>
        <h2 class="mt-2 text-3xl font-semibold">Report about a <?= e(strtolower($kind)) ?></h2>
    </div>

    <div class="tbh-card space-y-4 p-6">
        <div>
            <h3 class="font-bold">The reason</h3>
            <p class="wrap-anywhere mt-1"><?= e($report['Reason']) ?></p>
            <p class="mt-1 text-sm opacity-80">Reported by @<?= e($report['ReporterName']) ?> on <?= e(date('j M Y, H:i', strtotime($report['CreatedAt']))) ?></p>
        </div>

        <div>
            <h3 class="font-bold">What was reported</h3>
            <?php if ($isPost): ?>
                <p class="wrap-anywhere mt-1"><a href="<?= e(url('post', ['id' => $report['PostID']])) ?>" class="link link-primary"><?= e($report['PostTitle']) ?></a></p>
            <?php elseif ($isComment): ?>
                <blockquote class="wrap-anywhere mt-2 rounded-box border border-base-300 bg-base-200 p-4"><?= format_text($report['CommentText'], false) ?></blockquote>
                <p class="wrap-anywhere mt-2 text-sm opacity-80">On the post <a href="<?= e(url('post', ['id' => $report['CommentPostID']])) ?>#comment-<?= (int)$report['CommentID'] ?>" class="link link-primary">“<?= e($report['CommentPostTitle']) ?>”</a></p>
            <?php else: ?>
                <p class="mt-1"><a href="<?= e(url('profile', ['id' => $report['ReportedUserID']])) ?>" class="link link-primary">@<?= e($report['MakerName']) ?></a></p>
            <?php endif; ?>
        </div>

        <div>
            <h3 class="font-bold">The maker</h3>
            <?php // The Manage page of this user is where the admin can ban or block him. ?>
            <p class="mt-1">@<?= e($report['MakerName']) ?> · <a href="<?= e(url('admin-user', ['id' => $report['MakerID']])) ?>" class="link link-primary">Open in Users (to ban or block)</a></p>
        </div>
    </div>

    <?php // The decision: two forms, each with its own button. Both send the token and the same button name "action". ?>
    <div class="tbh-card space-y-6 p-6">
        <h3 class="text-xl font-semibold">What do you want to do?</h3>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-report', ['id' => $report['ReportID']])) ?>" class="space-y-2">
            <?= csrf_field() ?>
            <p class="opacity-80">Keep it: the <?= e(strtolower($kind)) ?> stays and the report is closed.</p>
            <button type="submit" name="action" value="keep" class="btn rounded-full">Keep and close the report</button>
        </form>

        <?php // A report about a profile has nothing to remove: the admin uses the Users page (ban or block) for that. ?>
        <?php if ($isPost || $isComment): ?>
            <hr class="border-base-300">
            <form method="post" action="<?= e(url('admin-report', ['id' => $report['ReportID']])) ?>" class="space-y-3" id="remove">
                <?= csrf_field() ?>
                <label class="block">
                    <span class="mb-1 block font-bold">Remove it and tell @<?= e($report['MakerName']) ?> why</span>
                    <span class="mb-2 block text-sm opacity-80">The <?= e(strtolower($kind)) ?> is removed for good<?= $isPost ? ' with its photos, likes and comments' : ' with its replies' ?>. The maker gets your reason in an e-mail. Up to 500 characters.</span>
                    <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'why') ?>" name="why" rows="4" required maxlength="500"<?= field_attrs($errors, 'why') ?>><?= e($why) ?></textarea>
                    <?= field_error($errors, 'why') ?>
                </label>
                <button type="submit" name="action" value="remove" class="btn btn-error rounded-full">Remove the <?= e(strtolower($kind)) ?> and send the e-mail</button>
            </form>
        <?php endif; ?>
    </div>
<?php partial('admin_close'); ?>
