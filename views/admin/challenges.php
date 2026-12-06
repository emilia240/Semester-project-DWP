<?php
/*
The admin challenge list. Needs $challenges from ChallengeModel::listAll().
The delete link opens a confirmation page, or a dialog when JavaScript is available.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-challenges']); ?>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-3xl font-semibold">Challenges</h2>
            <p class="mt-1 opacity-80">The weekly challenge on the <a class="link" href="<?= e(url('challenge')) ?>">Challenge page</a>. Only one challenge can run at a time.</p>
        </div>
        <a href="<?= e(url('admin-challenge')) ?>" class="btn btn-primary rounded-full"><?= icon('plus', 16) ?> New challenge</a>
    </div>

    <?php if (count($challenges) > 0): ?>
        <ul class="space-y-4" aria-label="The challenges">
            <?php foreach ($challenges as $item): ?>
                <?php
                // Write the status as a word, not just a colour.
                $label = 'Ended';
                $labelClass = 'badge-ghost';
                if ($item['Status'] === 'running') {
                    $label = 'Running now';
                    $labelClass = 'badge-success';
                } elseif ($item['Status'] === 'upcoming') {
                    $label = 'Coming';
                    $labelClass = 'badge-info';
                }
                $startText = date('j M Y', strtotime($item['StartDate']));
                $endText = date('j M Y', strtotime($item['EndDate']));
                ?>
                <li class="tbh-card p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge <?= e($labelClass) ?>"><?= e($label) ?></span>
                        <span class="text-sm opacity-80"><?= e($startText) ?> to <?= e($endText) ?></span>
                    </div>
                    <p class="wrap-anywhere mt-2 font-display text-xl font-semibold"><?= e($item['ChallengeName']) ?></p>
                    <p class="mt-1 text-sm opacity-80"><?= (int)$item['JoinedCount'] ?> joined · <?= (int)$item['EntryCount'] ?> entries</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="<?= e(url('challenge', ['id' => $item['ChallengeID']])) ?>" class="btn btn-sm rounded-full" aria-label="View the challenge <?= e($item['ChallengeName']) ?>"><?= icon('eye', 14) ?> View</a>
                        <a href="<?= e(url('admin-challenge', ['id' => $item['ChallengeID']])) ?>" class="btn btn-sm rounded-full" aria-label="Edit the challenge <?= e($item['ChallengeName']) ?>"><?= icon('pencil', 14) ?> Edit</a>
                        <?php // The normal link confirms on a page; JavaScript opens the existing dialog instead. ?>
                        <a href="<?= e(url('admin-confirm-delete-challenge', ['id' => $item['ChallengeID']])) ?>" class="btn btn-sm btn-error btn-outline rounded-full" aria-label="Delete the challenge <?= e($item['ChallengeName']) ?>" data-confirm="Delete this challenge?" data-confirm-text="The members who joined are removed from it. The posts stay, but they are not entries any more." data-confirm-form="form-challenge-delete-<?= (int)$item['ChallengeID'] ?>"><?= icon('trash', 14) ?> Delete</a>
                        <form method="post" action="<?= e(url('admin-challenges')) ?>" id="form-challenge-delete-<?= (int)$item['ChallengeID'] ?>" class="hidden">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$item['ChallengeID'] ?>">
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="tbh-card p-8 text-center">
            <p class="font-display text-2xl font-semibold">No challenges yet</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">Make the first one with the button above.</p>
        </div>
    <?php endif; ?>
<?php partial('admin_close'); ?>
