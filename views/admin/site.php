<?php
/*
Admin area: edit the site texts and open the other pages (inside the admin layout). Needs: $user (an admin), $values (description, rules, email, phone), $errors (field name => message)
and $legalPages (the four legal pages from the table InfoPage: PageSlug and PageTitle).
Everything from the database goes through e().
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-site']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Site info + pages</h2>
        <p class="mt-1 opacity-80">The description, the rules and the contact information of the site, and the other pages of the site.</p>
    </div>

    <div class="tbh-card p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-site')) ?>" class="space-y-6" data-validate>
            <?= csrf_field() ?>

            <label class="block">
                <span class="mb-1 block font-bold">Description of the site</span>
                <span class="mb-2 block text-sm opacity-80">A few sentences about what the site is. A blank line starts a new paragraph. Up to 600 characters.</span>
                <span class="mb-2 block text-sm opacity-80">For an About page principle, start a new paragraph with ## and a space, then its title. Write the explanation on the next line.</span>
                <textarea id="field-description" class="textarea textarea-bordered w-full <?= field_class($errors, 'description') ?>" name="description" rows="4" required maxlength="600"<?= field_attrs($errors, 'description') ?>><?= e($values['description']) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </label>

            <label class="block">
                <span class="mb-1 block font-bold">Rules and regulations</span>
                <span class="mb-2 block text-sm opacity-80">Members read these in join step 3, and on the Guidelines page. A blank line starts a new rule. The first line of a rule is its title, the lines after it explain it. Up to 4000 characters.</span>
                <textarea id="field-rules" class="textarea textarea-bordered w-full <?= field_class($errors, 'rules') ?>" name="rules" rows="14" required maxlength="4000"<?= field_attrs($errors, 'rules') ?>><?= e($values['rules']) ?></textarea>
                <?= field_error($errors, 'rules') ?>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block font-bold">Contact e-mail</span>
                    <input id="field-email" type="email" class="input input-bordered w-full <?= field_class($errors, 'email') ?>" name="email" value="<?= e($values['email']) ?>" required maxlength="190"<?= field_attrs($errors, 'email') ?>>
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
    <?php // The pages of the site (the same list as in the footer). About, Guidelines and Contact are the texts in the form above. ?>
    <div class="tbh-card p-6">
        <h3 class="text-2xl font-semibold">Pages</h3>
        <ul class="mt-3 divide-y divide-base-300">
            <li class="flex items-center justify-between gap-3 py-3">
                <a class="hover:underline" href="<?= e(url('about')) ?>">About</a>
                <a class="btn btn-xs rounded-full" href="#field-description"><?= icon('pencil', 12) ?> Edit text</a>
            </li>
            <li class="flex items-center justify-between gap-3 py-3">
                <a class="hover:underline" href="<?= e(url('guidelines')) ?>">Community guidelines</a>
                <a class="btn btn-xs rounded-full" href="#field-rules"><?= icon('pencil', 12) ?> Edit text</a>
            </li>
            <li class="flex items-center justify-between gap-3 py-3">
                <a class="hover:underline" href="<?= e(url('faq')) ?>">FAQ</a>
                <a class="btn btn-xs rounded-full" href="<?= e(url('admin-faq')) ?>"><?= icon('pencil', 12) ?> Edit text</a>
            </li>
            <li class="flex items-center justify-between gap-3 py-3">
                <a class="hover:underline" href="<?= e(url('contact')) ?>">Contact</a>
                <a class="btn btn-xs rounded-full" href="#field-email"><?= icon('pencil', 12) ?> Edit text</a>
            </li>
            <?php foreach ($legalPages as $legal): ?>
                <li class="flex items-center justify-between gap-3 py-3">
                    <a class="wrap-anywhere hover:underline" href="<?= e(url($legal['PageSlug'])) ?>"><?= e($legal['PageTitle']) ?></a>
                    <a class="btn btn-xs rounded-full" href="<?= e(url('admin-page', ['slug' => $legal['PageSlug']])) ?>" aria-label="Edit the text of <?= e($legal['PageTitle']) ?>"><?= icon('pencil', 12) ?> Edit text</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php partial('admin_close'); ?>
