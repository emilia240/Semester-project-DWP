<?php
/*
The admin confirmation page for deleting a challenge when the dialog is unavailable.
Needs $challenge. Posts stay, but their challenge links and members' joins are removed.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-challenges']); ?>
    <div class="tbh-card p-6">
        <h2 class="text-3xl font-semibold">Delete this challenge?</h2>
        <p class="mt-4 wrap-anywhere">Are you sure you want to delete “<?= e($challenge['ChallengeName']) ?>”? The members who joined are removed from it. The posts stay, but they are not entries any more.</p>
        <?php // Only the confirmed POST with a CSRF token deletes the challenge. ?>
        <form method="post" action="<?= e(url('admin-challenges')) ?>" class="mt-6 flex flex-wrap gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$challenge['ChallengeID'] ?>">
            <a href="<?= e(url('admin-challenges')) ?>" class="btn rounded-full">Keep it</a>
            <button type="submit" class="btn btn-error rounded-full">Yes, delete</button>
        </form>
    </div>
<?php partial('admin_close'); ?>
