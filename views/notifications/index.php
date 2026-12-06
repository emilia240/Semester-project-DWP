<?php
/*
The Notifications page, in the same style as the Daisy design.
Needs: $rows (the newest notifications), $unreadCount and $readCount.
The page only exists for logged-in members. Every text from the database goes through e().

Notifications are grouped by day. Each row has a form to open it and, when read, a form to delete it.
The two buttons above the list are also POST forms with CSRF tokens.
*/

// Put each notification into Today, Yesterday or Earlier.
$groups = [];
$todayDate = date('Y-m-d');
$yesterdayDate = date('Y-m-d', strtotime('-1 day'));
foreach ($rows as $row) {
    // Compare the calendar day, not the exact time, so each day's items share a group.
    $rowDate = date('Y-m-d', strtotime($row['CreatedAt']));
    if ($rowDate === $todayDate) {
        $groupName = 'Today';
    } elseif ($rowDate === $yesterdayDate) {
        $groupName = 'Yesterday';
    } else {
        $groupName = 'Earlier';
    }
    $groups[$groupName][] = $row;
}
?>
<section class="mx-auto max-w-3xl px-4 pb-16 pt-10">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-5xl font-semibold">Notifications</h1>
            <p class="mt-2 opacity-80">Comments, replies and new followers. Likes stay quiet.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php // Show each action only when it has notifications to change. ?>
            <?php if ($unreadCount > 0): ?>
                <form method="post" action="<?= e(url('read-all-notifications')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm rounded-full">Mark all as read</button>
                </form>
            <?php endif; ?>
            <?php if ($readCount > 0): ?>
                <form method="post" action="<?= e(url('delete-read-notifications')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-ghost rounded-full"><?= icon('trash', 14) ?> Delete read</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (count($rows) > 0): ?>
        <?php foreach ($groups as $groupName => $items): ?>
            <h2 class="mt-10 font-sans text-xs font-bold uppercase tracking-widest opacity-80"><?= e($groupName) ?></h2>
            <ul class="mt-3 divide-y divide-base-300 border-y border-base-300" aria-label="<?= e($groupName) ?>">
                <?php foreach ($items as $row): ?>
                    <?php
                    $isUnread = false;
                    if ($row['ReadAt'] === null) {
                        $isUnread = true;
                    }

                    // The notification type tells the member what happened.
                    if ($row['NotificationType'] === 'comment') {
                        $action = 'commented on your post';
                    } elseif ($row['NotificationType'] === 'reply') {
                        $action = 'replied to your comment on';
                    } else {
                        $action = 'started following you';
                    }

                    // Comments use a speech bubble; a new follower uses a person icon.
                    if ($row['NotificationType'] === 'follow') {
                        $typeIcon = icon('user', 22);
                    } else {
                        $typeIcon = icon('comment', 22);
                    }

                    // Keep the quote short and remove its saved formatting marks.
                    $quote = '';
                    if ($row['CommentText'] !== null) {
                        $quote = plain_formatted_text($row['CommentText']);
                        if (mb_strlen($quote) > 120) {
                            $quote = mb_substr($quote, 0, 120) . '…';
                        }
                    }
                    $fullName = $row['FirstName'] . ' ' . $row['LastName'];
                    ?>
                    <li class="flex items-start">
                        <form method="post" action="<?= e(url('open-notification')) ?>" class="min-w-0 flex-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$row['NotificationID'] ?>">
                            <button type="submit" class="flex w-full cursor-pointer gap-4 py-5 text-left">
                                <?= avatar($row, 40) ?>
                                <span class="min-w-0 flex-1">
                                    <span class="block wrap-anywhere">
                                        <strong><?= e($fullName) ?></strong>
                                        <?php if ($isUnread): ?>
                                            <span class="badge badge-primary badge-xs ml-1 align-middle">new</span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="block text-sm opacity-80 wrap-anywhere">
                                        @<?= e($row['Username']) ?> <?= e($action) ?>
                                        <?php if ($row['PostTitle'] !== null): ?>
                                            <span class="font-bold">“<?= e($row['PostTitle']) ?>”</span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($quote !== ''): ?>
                                        <span class="mt-2 block font-display text-xl wrap-anywhere"><?= e($quote) ?></span>
                                    <?php endif; ?>
                                    <span class="mt-2 block text-sm opacity-80"><?= e(when($row['CreatedAt'])) ?></span>
                                </span>
                                <span class="shrink-0 text-info" aria-hidden="true"><?= $typeIcon ?></span>
                            </button>
                        </form>
                        <?php // The server also checks that only read notifications can be deleted. ?>
                        <?php if (!$isUnread): ?>
                            <form method="post" action="<?= e(url('delete-notification')) ?>" class="mt-4 shrink-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$row['NotificationID'] ?>">
                                <button type="submit" class="btn btn-ghost btn-sm btn-circle" aria-label="Delete this notification"><?= icon('x', 16) ?></button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
        <p class="mt-10 text-center font-display text-xl opacity-80">That’s everything. <a class="link" href="<?= e(url('create')) ?>">Back to your making.</a></p>
    <?php else: ?>
        <p class="mt-16 text-center font-display text-xl opacity-80">Nothing here yet. <a class="link" href="<?= e(url('create')) ?>">Back to your making.</a></p>
    <?php endif; ?>
</section>
