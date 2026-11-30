<?php
/*
Admin area: choose the look of the site (inside the admin layout).
Needs: $user (an admin), $looks (name saved in the database => name shown, from SiteSettingModel::LOOKS),
$chosen (the look that is saved now) and $errors (field name => message).
Everything goes through e(). The coloured circles are made by CSS classes (tbh-swatch-...), not by style="" (the site forbids inline styles).
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-styling']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Styling</h2>
        <p class="mt-1 opacity-80">The main colour of the whole site: buttons, links and the heart. When you save, every page changes for everybody. Each look is readable in the light and in the dark theme.</p>
    </div>

    <div class="tbh-card p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin-styling')) ?>" class="space-y-6">
            <?= csrf_field() ?>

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

            <button type="submit" class="btn btn-primary rounded-full">Save the look</button>
        </form>
    </div>
<?php partial('admin_close'); ?>
