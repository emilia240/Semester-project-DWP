<?php
/*
Admin area: the FAQ questions (inside the admin layout). Needs: $items (the questions: FaqID, Question, Answer, SortOrder),
$values (question, answer: what was typed in the add form) and $errors (field name => message).
Everything from the database goes through e(). Delete has an "Are you sure?" window (data-confirm, assets/js/app.js).
Without JavaScript the Delete button sends its form straight away.
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-site']); ?>

    <div>
        <a href="<?= e(url('admin-site')) ?>" class="link link-hover inline-flex items-center gap-1 text-sm"><?= icon('back', 14) ?> Site info + pages</a>
        <h2 class="mt-2 text-3xl font-semibold">FAQ</h2>
        <p class="mt-1 opacity-80">The questions and answers on the <a class="link" href="<?= e(url('faq')) ?>">FAQ page</a>. They are shown in the order of their position number.</p>
    </div>

    <?php if (count($items) > 0): ?>
        <ul class="space-y-4" aria-label="The questions">
            <?php foreach ($items as $item): ?>
                <li class="tbh-card p-5">
                    <p class="text-sm opacity-80">Position <?= (int)$item['SortOrder'] ?></p>
                    <p class="wrap-anywhere mt-1 font-display text-xl font-semibold"><?= e($item['Question']) ?></p>
                    <p class="wrap-anywhere mt-1 whitespace-pre-line opacity-80"><?= e($item['Answer']) ?></p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="<?= e(url('admin-faq-edit', ['id' => $item['FaqID']])) ?>" class="btn btn-sm rounded-full" aria-label="Edit the question <?= e($item['Question']) ?>"><?= icon('pencil', 14) ?> Edit</a>
                        <?php // The id of this form is different on every row, because data-confirm-form finds the form by its id. ?>
                        <form method="post" action="<?= e(url('admin-faq')) ?>" id="form-faq-delete-<?= (int)$item['FaqID'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$item['FaqID'] ?>">
                            <button type="submit" class="btn btn-sm btn-error btn-outline rounded-full" aria-label="Delete the question <?= e($item['Question']) ?>" data-confirm="Delete this question?" data-confirm-text="It is removed from the FAQ page for good." data-confirm-form="form-faq-delete-<?= (int)$item['FaqID'] ?>"><?= icon('trash', 14) ?> Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="tbh-card p-8 text-center">
            <p class="font-display text-2xl font-semibold">No questions yet</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">Add the first one below.</p>
        </div>
    <?php endif; ?>

    <div class="tbh-card p-6">
        <h3 class="text-2xl font-semibold">Add a question</h3>
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mt-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin-faq')) ?>" class="mt-4 space-y-6" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">

            <label class="block">
                <span class="mb-1 block font-bold">Question</span>
                <input type="text" class="input input-bordered w-full <?= field_class($errors, 'question') ?>" name="question" value="<?= e($values['question']) ?>" required maxlength="200"<?= field_attrs($errors, 'question') ?>>
                <?= field_error($errors, 'question') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Answer</span>
                <span class="mb-2 block text-sm opacity-80">Up to 2000 characters. The new question goes to the end of the list.</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'answer') ?>" name="answer" rows="5" required maxlength="2000"<?= field_attrs($errors, 'answer') ?>><?= e($values['answer']) ?></textarea>
                <?= field_error($errors, 'answer') ?>
            </label>

            <button type="submit" class="btn btn-primary rounded-full">Add the question</button>
        </form>
    </div>
<?php partial('admin_close'); ?>
