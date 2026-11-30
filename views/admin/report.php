<?php
/*
Admin area: ONE open report (inside the admin layout).
Needs: $user (an admin) and $report (one row from AdminModel::findOpenReport: the reason, the reporter, and the post, comment or profile it is about).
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
                <blockquote class="wrap-anywhere mt-2 rounded-box border border-base-300 bg-base-200 p-4"><?= e($report['CommentText']) ?></blockquote>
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
<?php partial('admin_close'); ?>
