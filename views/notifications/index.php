<?php
/*
The Notifications page. Needs: $rows (the notifications of the logged-in member, newest first, from NotificationModel::listFor)
and $unreadCount (how many are not read yet).
The page only exists for logged-in members. Every text that came from the database goes through e().

Each notification is one card:
  - the whole left part is a little form with ONE button: clicking it marks the notification as read and opens what it is about
  - a READ notification also has a small bin button (a second form) to delete it
Both forms are POST forms with the CSRF token, because they change something in the database.
"New" is written as a word (not only a colour), so it also works for people who cannot see the colours.
*/
?>
<section class="mx-auto max-w-3xl px-4 pb-20 pt-12">
    <p class="font-hand text-3xl text-accent"><?= e(site_name()) ?></p>
    <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">Notifications</h1>
    <p class="mt-4 text-xl opacity-80">When someone comments on your post, replies to your comment or follows you. Likes do not send notifications.</p>

    <?php // The button only shows when there is something to mark. ?>
    <?php if ($unreadCount > 0): ?>
        <form method="post" action="<?= e(url('read-all-notifications')) ?>" class="mt-6">
            <?= csrf_field() ?>
            <button type="submit" class="btn rounded-full"><?= icon('check', 16) ?> Mark all as read (<?= (int)$unreadCount ?>)</button>
        </form>
    <?php endif; ?>

    <?php if (count($rows) > 0): ?>
        <ul class="mt-8 space-y-3" aria-label="Your notifications">
            <?php foreach ($rows as $row): ?>
                <?php
                // Read or not read? ReadAt is NULL until the member clicked it. === null means "is exactly NULL".
                $isUnread = false;
                if ($row['ReadAt'] === null) {
                    $isUnread = true;
                }

                // The sentence is built from the type. Three types exist: comment, reply and follow.
                if ($row['NotificationType'] === 'comment') {
                    $action = 'commented on your post';
                } elseif ($row['NotificationType'] === 'reply') {
                    $action = 'replied to your comment on';
                } else {
                    $action = 'started following you';
                }

                // The card of a notification that is read is a little quieter.
                $textClass = 'wrap-anywhere';
                if (!$isUnread) {
                    $textClass = 'wrap-anywhere opacity-80';
                }
                ?>
                <li class="tbh-card flex items-center gap-1">
                    <form method="post" action="<?= e(url('open-notification')) ?>" class="min-w-0 flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$row['NotificationID'] ?>">
                        <button type="submit" class="flex w-full cursor-pointer items-start gap-3 rounded-box p-4 text-left">
                            <?= avatar($row, 40) ?>
                            <span class="min-w-0 flex-1">
                                <span class="block <?= e($textClass) ?>">
                                    <span class="font-bold">@<?= e($row['Username']) ?></span>
                                    <?= e($action) ?>
                                    <?php // Only a comment or a reply has a post. A follow has no post title. ?>
                                    <?php if ($row['PostTitle'] !== null): ?>
                                        <span class="font-bold">“<?= e($row['PostTitle']) ?>”</span>
                                    <?php endif; ?>
                                </span>
                                <span class="mt-1 block text-sm opacity-80"><?= e(when($row['CreatedAt'])) ?></span>
                            </span>
                            <?php if ($isUnread): ?>
                                <span class="badge badge-primary badge-sm shrink-0">New</span>
                            <?php endif; ?>
                        </button>
                    </form>
                    <?php // Only a notification that is already read can be deleted. The model checks this again. ?>
                    <?php if (!$isUnread): ?>
                        <form method="post" action="<?= e(url('delete-notification')) ?>" class="shrink-0 p-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$row['NotificationID'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm btn-circle" aria-label="Delete this notification"><?= icon('trash', 16) ?></button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="tbh-card mt-8 p-8 text-center">
            <p class="font-display text-2xl font-semibold">Nothing here yet</p>
            <p class="mt-2 opacity-80">You will see a card here when someone comments on one of your posts, replies to a comment of yours or starts to follow you.</p>
        </div>
    <?php endif; ?>
</section>
