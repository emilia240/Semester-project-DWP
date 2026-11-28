<?php
/*
Admin area: the dashboard (inside the admin layout: partials/admin_open and admin_close). Needs: $user (an admin; index.php already refused everybody else),
$numbers (members, banned, posts, drafts, comments, reports).
*/

// The boxes on the dashboard: the key in $numbers, the words under the number.
$boxes = [
    'members'  => 'Members',
    'banned'   => 'Banned or blocked now',
    'posts'    => 'Published posts',
    'drafts'   => 'Drafts',
    'comments' => 'Comments',
    'reports'  => 'Open reports',
];
?>
<?php partial('admin_open', ['adminActive' => 'admin']); ?>

    <h2 class="sr-only">Dashboard</h2>
    <?php // One box for each number. A list of boxes is easy to extend later. ?>
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3" aria-label="The site in numbers">
        <?php foreach ($boxes as $key => $label): ?>
            <li class="tbh-card p-5">
                <p class="font-display text-4xl font-semibold"><?= (int)$numbers[$key] ?></p>
                <p class="mt-1 text-sm opacity-80"><?= e($label) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php partial('admin_close'); ?>
