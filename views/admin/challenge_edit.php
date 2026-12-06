<?php
/*
The admin form creates or edits one challenge.
Needs $challengeId, $isNew, $values and $errors. Admin text goes through e().
*/
$formAction = url('admin-challenge');
if (!$isNew) {
    $formAction = url('admin-challenge', ['id' => $challengeId]);
}
?>
<?php partial('admin_open', ['adminActive' => 'admin-challenges']); ?>

    <div>
        <a href="<?= e(url('admin-challenges')) ?>" class="link link-hover inline-flex items-center gap-1 text-sm"><?= icon('back', 14) ?> Challenges</a>
        <h2 class="mt-2 text-3xl font-semibold"><?= $isNew ? 'New challenge' : 'Edit the challenge' ?></h2>
    </div>

    <div class="tbh-card p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e($formAction) ?>" class="space-y-6" data-validate>
            <?= csrf_field() ?>
            <label class="block">
                <span class="mb-1 block font-bold">Theme</span>
                <span class="mb-2 block text-sm opacity-80">The title of the challenge. A comma makes the words after it look special, for example: Small joys, made by you</span>
                <input type="text" class="input input-bordered w-full <?= field_class($errors, 'name') ?>" name="name" value="<?= e($values['name']) ?>" required maxlength="80"<?= field_attrs($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Short text</span>
                <span class="mb-2 block text-sm opacity-80">What should the members make? Up to 1000 characters.</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'text') ?>" name="text" rows="4" required maxlength="1000"<?= field_attrs($errors, 'text') ?>><?= e($values['text']) ?></textarea>
                <?= field_error($errors, 'text') ?>
            </label>

            <div class="grid gap-6 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block font-bold">First day</span>
                    <input type="date" class="input input-bordered w-full <?= field_class($errors, 'start') ?>" name="start" value="<?= e($values['start']) ?>" required<?= field_attrs($errors, 'start') ?>>
                    <?= field_error($errors, 'start') ?>
                </label>
                <label class="block">
                    <span class="mb-1 block font-bold">Last day</span>
                    <input type="date" class="input input-bordered w-full <?= field_class($errors, 'end') ?>" name="end" value="<?= e($values['end']) ?>" required<?= field_attrs($errors, 'end') ?>>
                    <?= field_error($errors, 'end') ?>
                </label>
            </div>

            <button type="submit" class="btn btn-primary rounded-full"><?= $isNew ? 'Make the challenge' : 'Save the challenge' ?></button>
        </form>
    </div>
<?php partial('admin_close'); ?>
