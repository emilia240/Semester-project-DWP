<?php
/*
The menu of the admin area. Needs: $adminActive (the page name of the current admin page, like 'admin' or 'admin-site').
The current page gets a filled button and aria-current="page", so a screen reader also hears where you are.
*/
$adminItems = [
    'admin'      => 'Dashboard',
    'admin-site' => 'Site texts',
    'admin-users' => 'Users',
];
?>
<nav class="mt-6 flex flex-wrap gap-2" aria-label="Admin menu">
    <?php foreach ($adminItems as $adminPage => $adminLabel): ?>
        <?php
        $adminClass = 'btn btn-sm btn-outline rounded-full';
        $adminCurrent = '';
        if ($adminPage === $adminActive) {
            $adminClass = 'btn btn-sm btn-neutral rounded-full';
            $adminCurrent = ' aria-current="page"';
        }
        ?>
        <a href="<?= e(url($adminPage)) ?>" class="<?= e($adminClass) ?>"<?= $adminCurrent ?>><?= e($adminLabel) ?></a>
    <?php endforeach; ?>
</nav>
