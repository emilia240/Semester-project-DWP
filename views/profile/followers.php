<?php
/*
The Followers / Following lists of one member, in the style of the Daisy design.
Needs: $member, $tab, $listsHidden, $followerRows, $followingRows, $myId and $isAdmin.
Every text that came from the database goes through e().

Each row has a Follow / Following button: a small POST form to the existing "follow" page.
back_followers and back_tab tell that page to come back to this list afterwards.
*/

// Pick the open list and count the rows for the tab names.
$rows = $followerRows;
if ($tab === 'following') {
    $rows = $followingRows;
}
$followerCount = count($followerRows);
$followingCount = count($followingRows);

$heading = 'Followers';
if ($tab === 'following') {
    $heading = 'Following';
}

// Highlight the tab that is open.
$followersTabClass = 'tab font-bold';
$followingTabClass = 'tab font-bold';
if ($tab === 'followers') {
    $followersTabClass = 'tab font-bold tab-active';
} else {
    $followingTabClass = 'tab font-bold tab-active';
}
?>
<section class="mx-auto max-w-2xl px-4 pb-16 pt-10">
    <a href="<?= e(url('profile', ['id' => $member['UserID']])) ?>" class="btn btn-ghost btn-sm gap-1"><?= icon('back', 16) ?> @<?= e($member['Username']) ?></a>
    <h1 class="mt-3 text-4xl font-semibold"><?= e($heading) ?></h1>

    <?php if ($listsHidden): ?>
        <p class="mt-6 text-lg opacity-80">@<?= e($member['Username']) ?> keeps these lists private.</p>
    <?php else: ?>
        <div role="tablist" class="tabs tabs-border mt-4">
            <a role="tab" class="<?= e($followersTabClass) ?>" href="<?= e(url('followers', ['id' => $member['UserID'], 'tab' => 'followers'])) ?>"><?= e(number_format($followerCount)) ?> followers</a>
            <a role="tab" class="<?= e($followingTabClass) ?>" href="<?= e(url('followers', ['id' => $member['UserID'], 'tab' => 'following'])) ?>"><?= e((string)$followingCount) ?> following</a>
        </div>

        <?php if (count($rows) > 0): ?>
            <ul class="mt-4 divide-y divide-base-300">
                <?php foreach ($rows as $row): ?>
                    <?php
                    $fullName = $row['FirstName'] . ' ' . $row['LastName'];
                    $profileLink = url('profile', ['id' => $row['UserID']]);

                    // The button says Following when the viewer already follows this person.
                    $buttonText = 'Follow';
                    $buttonClass = 'btn btn-sm btn-primary rounded-full';
                    $buttonLabel = 'Follow @' . $row['Username'];
                    if ((int)$row['ViewerFollows'] === 1) {
                        $buttonText = 'Following';
                        $buttonClass = 'btn btn-sm btn-neutral rounded-full';
                        $buttonLabel = 'Unfollow @' . $row['Username'];
                    }

                    // Nobody follows themselves. Only admins can follow a private profile.
                    $showFollowButton = true;
                    if ((int)$row['UserID'] === $myId) {
                        $showFollowButton = false;
                    }
                    if ((int)$row['IsProfilePublic'] === 0 && $isAdmin === false) {
                        $showFollowButton = false;
                    }
                    ?>
                    <li class="flex items-center gap-4 py-4">
                        <a href="<?= e($profileLink) ?>"><?= avatar($row, 48) ?></a>
                        <div class="min-w-0 flex-1">
                            <a href="<?= e($profileLink) ?>" class="font-bold wrap-anywhere hover:underline"><?= e($fullName) ?></a>
                            <p class="truncate text-sm opacity-80">
                                @<?= e($row['Username']) ?>
                                <?php if ($row['Badge'] !== null && $row['Badge'] !== ''): ?>
                                    · <?= e($row['Badge']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php if ($showFollowButton): ?>
                            <form method="post" action="<?= e(url('follow')) ?>" class="shrink-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$row['UserID'] ?>">
                                <input type="hidden" name="back_followers" value="<?= (int)$member['UserID'] ?>">
                                <input type="hidden" name="back_tab" value="<?= e($tab) ?>">
                                <button type="submit" class="<?= e($buttonClass) ?>" aria-label="<?= e($buttonLabel) ?>"><?= e($buttonText) ?></button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="mt-8 text-center font-display text-xl opacity-80">
                <?php if ($tab === 'following'): ?>
                    Not following anyone yet.
                <?php else: ?>
                    No followers yet.
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>
