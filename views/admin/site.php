<?php
/*
Admin area: edit the site texts. Needs: $user (an admin), $values (description, rules, email, phone) and $errors (field name => message).
Everything from the database goes through e().
*/
?>
<section class="mx-auto max-w-4xl px-4 pb-16 pt-12 sm:px-8">
    <p class="font-hand text-4xl text-accent">Hi Boss</p>
    <h1 class="mt-1 text-5xl font-semibold">Site texts</h1>
    <p class="mt-3 text-lg opacity-80">The description, the rules and the contact information of the site.</p>

    <?php partial('admin_nav', ['adminActive' => 'admin-site']); ?>

    <div class="tbh-card mt-6 p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-site')) ?>" class="space-y-6" data-validate>
            <?= csrf_field() ?>

            <label class="block">
                <span class="mb-1 block font-bold">Description of the site</span>
                <span class="mb-2 block text-sm opacity-80">A few sentences about what the site is. Up to 600 characters.</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'description') ?>" name="description" rows="4" required maxlength="600"<?= field_attrs($errors, 'description') ?>><?= e($values['description']) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Rules and regulations</span>
                <span class="mb-2 block text-sm opacity-80">Members read these in join step 3. A blank line starts a new rule. The first line of a rule is its title, the lines after it explain it. Up to 4000 characters.</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'rules') ?>" name="rules" rows="14" required maxlength="4000"<?= field_attrs($errors, 'rules') ?>><?= e($values['rules']) ?></textarea>
                <?= field_error($errors, 'rules') ?>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block font-bold">Contact e-mail</span>
                    <input type="email" class="input input-bordered w-full <?= field_class($errors, 'email') ?>" name="email" value="<?= e($values['email']) ?>" required maxlength="190"<?= field_attrs($errors, 'email') ?>>
                    <?= field_error($errors, 'email') ?>
                </label>
                <label class="block">
                    <span class="mb-1 block font-bold">Contact phone (optional)</span>
                    <input type="tel" class="input input-bordered w-full <?= field_class($errors, 'phone') ?>" name="phone" value="<?= e($values['phone']) ?>" maxlength="20"<?= field_attrs($errors, 'phone') ?>>
                    <?= field_error($errors, 'phone') ?>
                </label>
            </div>

            <button type="submit" class="btn btn-primary rounded-full">Save the texts</button>
        </form>
    </div>
</section>
