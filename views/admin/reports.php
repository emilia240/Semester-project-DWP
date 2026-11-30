<?php
/*
Admin area: the list of the OPEN reports, the oldest first, 12 on a page (inside the admin layout).
Needs: $user (an admin), $rows (one entry per report, with Kind, ThingText, ShortReason and ReportedText ready), $pg (the page number),
$hasNext (is there a next page?) and $atPageLimit.
Everything from the database goes through e(). The Review button opens the page of ONE report (admin-report), where the admin decides.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-reports']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Reports</h2>
        <p class="mt-1 opacity-80">Posts and comments that members reported and nobody has looked at yet. The oldest report is on top.</p>
    </div>

    <?php if (count($rows) > 0): ?>
    <?php // Only this box scrolls sideways on a small screen, not the whole page. tabindex="0" lets a keyboard user scroll it. ?>
    <div class="tbh-card overflow-x-auto" tabindex="0" role="region" aria-label="Open reports">
        <table class="table">
            <caption class="sr-only">Open reports with what was reported, the maker, the reason, the reporter, the date and the Review button</caption>
            <thead>
                <tr>
                    <th scope="col">Reported</th>
                    <?php // On a phone the maker, the reason and the date are shown under the first cell instead. ?>
                    <th scope="col" class="hidden sm:table-cell">Maker</th>
                    <th scope="col" class="hidden sm:table-cell">Reason</th>
                    <th scope="col" class="hidden sm:table-cell">Reported by</th>
                    <th scope="col" class="hidden sm:table-cell">Date</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <th scope="row" class="max-w-md font-normal">
                            <span class="badge badge-outline badge-sm mr-1"><?= e($row['Kind']) ?></span>
                            <span class="wrap-anywhere"><?= e($row['ThingText']) ?></span>
                            <?php // Only on a phone (sm:hidden = hidden from the small size up). ?>
                            <p class="wrap-anywhere mt-1 text-sm opacity-80 sm:hidden">@<?= e($row['MakerName']) ?> · <?= e($row['ShortReason']) ?> · <?= e($row['ReportedText']) ?></p>
                        </th>
                        <td class="hidden sm:table-cell"><a href="<?= e(url('admin-user', ['id' => $row['MakerID']])) ?>" class="hover:underline">@<?= e($row['MakerName']) ?></a></td>
                        <td class="hidden max-w-xs wrap-anywhere sm:table-cell"><?= e($row['ShortReason']) ?></td>
                        <td class="hidden sm:table-cell">@<?= e($row['ReporterName']) ?></td>
                        <td class="hidden whitespace-nowrap sm:table-cell"><?= e($row['ReportedText']) ?></td>
                        <td class="text-right">
                            <a href="<?= e(url('admin-report', ['id' => $row['ReportID']])) ?>" class="btn btn-sm btn-primary rounded-full" aria-label="Review the report about <?= e($row['Kind']) ?> <?= e($row['ThingText']) ?>">Review</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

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
