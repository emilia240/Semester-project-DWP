<?php
/*
The top of every Admin page: the big word "Admin" and the side menu with the admin sections (the same idea as settings_open / settings_close).
Use it like this:
    partial('admin_open', ['adminActive' => 'admin-users']);
    ... the cards of this admin page ...
    partial('admin_close');
$adminActive = the page name of the current admin page. Its menu item is dark.
More sections (posts, comments, reports ...) are added here as they are built: one more line in $adminItems.
*/

// The menu items: the page name (a route in index.php), the words and the icon.
$adminItems = [
    ['page' => 'admin',       'text' => 'Dashboard',  'icon' => 'grid'],
    ['page' => 'admin-users', 'text' => 'Users',      'icon' => 'user'],
    ['page' => 'admin-posts', 'text' => 'Posts',      'icon' => 'image'],
    ['page' => 'admin-comments', 'text' => 'Comments', 'icon' => 'comment'],
    ['page' => 'admin-reports', 'text' => 'Reports',  'icon' => 'flag'],
    ['page' => 'admin-challenges', 'text' => 'Challenges', 'icon' => 'trophy'],
    ['page' => 'admin-crafts', 'text' => 'Crafts',    'icon' => 'filter'],
    ['page' => 'admin-site',  'text' => 'Site info + pages', 'icon' => 'pencil'],
    ['page' => 'admin-styling', 'text' => 'Styling',  'icon' => 'sun'],
];
?>
<section class="mx-auto max-w-[120rem] px-4 pb-16 pt-8 sm:px-16 md:px-24 lg:px-40">
    <h1 class="text-4xl font-semibold sm:text-5xl">Admin</h1>

    <?php // On a phone the menu is a row on top (it scrolls sideways inside itself), on a big screen it is a column on the left. ?>
    <div class="mt-6 grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <nav aria-label="Admin sections" class="min-w-0">
            <ul class="menu menu-horizontal w-full flex-nowrap overflow-x-auto rounded-box bg-base-100 p-2 lg:menu-vertical lg:flex-col lg:overflow-visible">
                <?php foreach ($adminItems as $item): ?>
                    <?php
                    // The section I am in is dark (menu-active) and is marked for screen readers (aria-current).
                    $linkClass = 'whitespace-nowrap font-bold';
                    $current   = '';
                    if ($adminActive === $item['page']) {
                        $linkClass = 'whitespace-nowrap font-bold menu-active';
                        $current   = ' aria-current="page"';
                    }
                    ?>
                    <li><a href="<?= e(url($item['page'])) ?>" class="<?= e($linkClass) ?>"<?= $current ?>><?= icon($item['icon'], 18) ?> <?= e($item['text']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <?php // min-w-0 lets the content shrink on a phone, so a wide table scrolls inside its own card and not the page. ?>
        <div class="min-w-0 space-y-6">
