<?php
/*
Admin area: the dashboard. Needs: $user (an admin; index.php already refused everybody else),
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
<section class="mx-auto max-w-4xl px-4 pb-16 pt-12 sm:px-8">
    <p class="font-hand text-4xl text-accent">Hi Boss</p>
    <h1 class="mt-1 text-5xl font-semibold">Admin area</h1>
    <p class="mt-3 text-lg opacity-80">Hello <?= e($user['Username']) ?>. Only the role <strong>admin</strong> can see this page. Here is the site at a glance.</p>

    <?php partial('admin_nav', ['adminActive' => 'admin']); ?>

    <?php // One box for each number. A list of boxes is easy to extend later. ?>
    <ul class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3" aria-label="The site in numbers">
        <?php foreach ($boxes as $key => $label): ?>
            <li class="tbh-card p-5">
                <p class="font-display text-4xl font-semibold"><?= (int)$numbers[$key] ?></p>
                <p class="mt-1 text-sm opacity-80"><?= e($label) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
