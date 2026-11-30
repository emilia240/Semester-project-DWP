<?php
/*
Admin area: choose the look and the name of the site (inside the admin layout).
Needs: $user (an admin), $looks (name saved in the database => name shown, from SiteSettingModel::LOOKS),
$chosen (the look that is saved now), $nameInForm (the text for the site name field; not called $siteName, because head.php uses that name) and $errors (field name => message).
Everything goes through e(). The coloured circles are made by CSS classes (tbh-swatch-...), not by style="" (the site forbids inline styles).
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-styling']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Styling</h2>
        <p class="mt-1 opacity-80">The name and the main colour of the whole site. When you save, every page changes for everybody. Each look is readable in the light and in the dark theme.</p>
    </div>

    <div class="tbh-card p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-styling')) ?>" class="space-y-6">
            <?= csrf_field() ?>

            <label class="block">
                <span class="mb-1 block font-bold">Site name</span>
                <span class="mb-2 block text-sm opacity-80">Shown in the browser tab, the header, the footer and in e-mails. Up to 30 characters.</span>
                <input type="text" class="input input-bordered w-full max-w-md <?= field_class($errors, 'site_name') ?>" name="site_name" value="<?= e($nameInForm) ?>" required maxlength="30"<?= field_attrs($errors, 'site_name') ?>>
                <?= field_error($errors, 'site_name') ?>
            </label>

            <?php // A fieldset with a legend tells a screen reader that these radio buttons belong together. ?>
            <fieldset>
                <legend class="mb-3 font-bold">Choose a look</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <?php foreach ($looks as $value => $label): ?>
                        <?php
                        // The look that is saved now is ticked. (=== means "is exactly the same as".)
                        $checked = '';
                        if ($chosen === $value) {
                            $checked = ' checked';
                        }
                        ?>
                        <label class="flex cursor-pointer items-center gap-3 rounded-box border border-base-300 p-4">
                            <input type="radio" name="look" value="<?= e($value) ?>" class="radio radio-primary"<?= $checked ?>>
                            <?php // The circle only shows the colour. The name next to it is what a screen reader reads, so the circle is hidden from it. ?>
                            <span class="tbh-swatch tbh-swatch-<?= e($value) ?>" aria-hidden="true"></span>
                            <span class="font-bold"><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error($errors, 'look') ?>
            </fieldset>

            <button type="submit" class="btn btn-primary rounded-full">Save the name and the look</button>
        </form>
    </div>
<?php partial('admin_close'); ?>
