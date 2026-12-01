<?php
/*
Admin area: edit ONE FAQ question (inside the admin layout). Needs: $faqId, $values (question, answer, position) and $errors (field name => message).
Everything from the database goes through e().
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-site']); ?>

    <div>
        <a href="<?= e(url('admin-faq')) ?>" class="link link-hover inline-flex items-center gap-1 text-sm"><?= icon('back', 14) ?> FAQ</a>
        <h2 class="mt-2 text-3xl font-semibold">Edit the question</h2>
    </div>

    <div class="tbh-card p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-faq-edit', ['id' => $faqId])) ?>" class="space-y-6" data-validate>
            <?= csrf_field() ?>

            <label class="block">
                <span class="mb-1 block font-bold">Question</span>
                <input type="text" class="input input-bordered w-full <?= field_class($errors, 'question') ?>" name="question" value="<?= e($values['question']) ?>" required maxlength="200"<?= field_attrs($errors, 'question') ?>>
                <?= field_error($errors, 'question') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Answer</span>
                <span class="mb-2 block text-sm opacity-80">Up to 2000 characters.</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'answer') ?>" name="answer" rows="6" required maxlength="2000"<?= field_attrs($errors, 'answer') ?>><?= e($values['answer']) ?></textarea>
                <?= field_error($errors, 'answer') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Position in the list</span>
                <span class="mb-2 block text-sm opacity-80">1 is the top. A number from 1 to 999.</span>
                <input type="text" inputmode="numeric" class="input input-bordered w-32 <?= field_class($errors, 'position') ?>" name="position" value="<?= e($values['position']) ?>" required maxlength="3"<?= field_attrs($errors, 'position') ?>>
                <?= field_error($errors, 'position') ?>
            </label>

            <button type="submit" class="btn btn-primary rounded-full">Save the question</button>
        </form>
    </div>
<?php partial('admin_close'); ?>
