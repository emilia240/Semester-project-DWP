<?php
/*
Admin area: the list of the OPEN reports, the oldest first, 12 on a page (inside the admin layout).
Needs: $user (an admin), $rows (one entry per report, with Kind, ThingText, ShortReason and ReportedText ready), $pg (the page number),
$hasNext (is there a next page?) and $atPageLimit.
Everything from the database goes through e(). Each report is a card. "Keep + close" is a button right on the card (a small form with the CSRF token).
"Remove + tell the maker why" opens the page of ONE report (admin-report), where the admin writes the reason.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-reports']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Reports</h2>
        <p class="mt-1 opacity-80">Posts and comments that members reported and nobody has looked at yet. The oldest report is on top.</p>
    </div>

    <?php if (count($rows) > 0): ?>
    <?php // One card for each open report (the same look as the Daisy design). The title opens the report page. ?>
    <ul class="space-y-4" aria-label="Open reports">
        <?php foreach ($rows as $row): ?>
            <li class="tbh-card p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-outline"><?= e($row['Kind']) ?></span>
                    <span class="badge badge-primary">Open</span>
                    <span class="text-sm opacity-80">reported by @<?= e($row['ReporterName']) ?> · <?= e($row['ReportedText']) ?></span>
                </div>
                <p class="wrap-anywhere mt-2 font-display text-xl font-semibold"><a href="<?= e(url('admin-report', ['id' => $row['ReportID']])) ?>" class="hover:underline"><?= e($row['ThingText']) ?></a></p>
                <p class="mt-1 text-sm opacity-80">Made by <a href="<?= e(url('admin-user', ['id' => $row['MakerID']])) ?>" class="link link-hover">@<?= e($row['MakerName']) ?></a></p>
                <p class="wrap-anywhere mt-1 opacity-80">Reason: <?= e($row['ShortReason']) ?></p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <?php // Remove needs a reason for the maker, so this button opens the report page at the remove box. A profile has nothing to remove. ?>
                    <?php if ($row['Kind'] !== 'Profile'): ?>
                        <a href="<?= e(url('admin-report', ['id' => $row['ReportID']])) ?>#remove" class="btn btn-sm btn-error rounded-full">Remove + tell the maker why</a>
                    <?php endif; ?>
                    <?php // Keep needs nothing more, so it is a small form of its own: one click closes the report. ?>
                    <form method="post" action="<?= e(url('admin-report', ['id' => $row['ReportID']])) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" name="action" value="keep" class="btn btn-sm rounded-full">Keep + close report</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php // Previous / Next page, like the other admin lists. ?>
    <nav class="flex items-center justify-between gap-3" aria-label="Pages of the reports">
        <?php if ($pg > 1): ?>
            <a href="<?= e(url('admin-reports', ['pg' => $pg - 1])) ?>" class="btn rounded-full"><?= icon('back', 16) ?> Previous page</a>
        <?php else: ?><span></span><?php endif; ?>
        <span class="text-sm opacity-80">Page <?= (int)$pg ?></span>
        <?php if ($hasNext && !$atPageLimit): ?>
            <a href="<?= e(url('admin-reports', ['pg' => $pg + 1])) ?>" class="btn btn-primary rounded-full">Next page <?= icon('arrow', 16) ?></a>
        <?php else: ?><span></span><?php endif; ?>
    </nav>
    <?php if ($atPageLimit): ?>
        <p class="text-center font-display text-xl opacity-80">You have reached the page limit. More reports exist but cannot be shown here.</p>
    <?php endif; ?>

    <?php elseif ($pg > 1): ?>
        <?php // A page number that is too high (or the last report of the last page was just handled): nothing on this page. ?>
        <p class="text-lg opacity-80">There are no more reports on this page.</p>
        <p class="mt-4"><a href="<?= e(url('admin-reports')) ?>" class="btn rounded-full">Back to the first page</a></p>
    <?php else: ?>
        <div class="tbh-card p-10 text-center">
            <p class="font-display text-2xl font-semibold">No open reports</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">Nothing needs your attention here. When a member reports a post or a comment, it appears in this list.</p>
        </div>
    <?php endif; ?>
<?php partial('admin_close'); ?>
