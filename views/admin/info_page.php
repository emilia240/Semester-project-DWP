<?php
/*
Admin area: edit ONE legal page (inside the admin layout). Needs: $slug (terms, privacy, cookies or copyright), $values (title, body) and $errors (field name => message).
Everything from the database goes through e().
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-site']); ?>

    <div>
        <a href="<?= e(url('admin-site')) ?>" class="link link-hover inline-flex items-center gap-1 text-sm"><?= icon('back', 14) ?> Site info + pages</a>
        <h2 class="mt-2 text-3xl font-semibold">Edit the page</h2>
        <p class="mt-1 opacity-80">Everybody can read this page. A blank line starts a new paragraph. Start a paragraph with ## and a space to make its first line a heading. <a class="link" href="<?= e(url($slug)) ?>">See the page</a></p>
    </div>

    <div class="tbh-card p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-page', ['slug' => $slug])) ?>" class="space-y-6" data-validate>
            <?= csrf_field() ?>

            <label class="block">
                <span class="mb-1 block font-bold">Title</span>
                <input type="text" class="input input-bordered w-full <?= field_class($errors, 'title') ?>" name="title" value="<?= e($values['title']) ?>" required maxlength="80"<?= field_attrs($errors, 'title') ?>>
                <?= field_error($errors, 'title') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Text</span>
                <span class="mb-2 block text-sm opacity-80">Up to 8000 characters.</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'body') ?>" name="body" rows="18" required maxlength="8000"<?= field_attrs($errors, 'body') ?>><?= e($values['body']) ?></textarea>
                <?= field_error($errors, 'body') ?>
            </label>

            <button type="submit" class="btn btn-primary rounded-full">Save the page</button>
        </form>
    </div>
<?php partial('admin_close'); ?>
