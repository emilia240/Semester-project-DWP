<?php
/*
The top bar of every normal page. Visitors and members see different buttons.
$user = the logged-in user (array) or null.   $page = the name of the current page.
The bell (notifications) is for members. A search link is added here when that page exists.
*/
?>
<header class="sticky top-0 z-40 border-b border-base-300 bg-base-100/90 backdrop-blur">
    <div class="navbar mx-auto max-w-[120rem] gap-2 px-4 sm:px-16 md:px-24 lg:px-40">
        <div class="navbar-start w-auto">
            <a href="<?= e(url('home')) ?>" class="font-display text-lg font-bold tracking-tight whitespace-nowrap sm:text-2xl" aria-label="<?= e(site_name()) ?>, home"><?= e(site_name()) ?></a>
        </div>

        <div class="navbar-end ml-auto w-auto flex-1 gap-1 sm:gap-2">
            <?php
            // The Explore link. On a phone it lives in the bottom bar, so here it only shows from a medium screen up.
            // The link of the page I am on is bold and underlined, so I can see where I am. .= adds text to the end.
            $exploreClass = 'btn btn-ghost hidden md:inline-flex';
            if ($page === 'explore') {
                $exploreClass .= ' font-bold underline decoration-2 underline-offset-8';
            }
            ?>
            <a href="<?= e(url('explore')) ?>" class="<?= e($exploreClass) ?>"><?= icon('compass', 18) ?> Explore</a>
            <?php if ($user === null): ?>
                <a href="<?= e(url('login')) ?>" class="btn btn-ghost">Log in</a>
                <a href="<?= e(url('join')) ?>" class="btn btn-primary rounded-full">Join us</a>
            <?php else: ?>
                <?php
                // The bell: a link to the Notifications page. $unreadNotifications comes from BaseController::render().
                // When something is not read yet, a small number sits next to the bell (99+ when it is more than 99).
                $unread = 0;
                if (isset($unreadNotifications)) {
                    $unread = (int)$unreadNotifications;
                }
                $bellLabel = 'Notifications';
                $bellNumber = (string)$unread;
                if ($unread > 99) {
                    $bellNumber = '99+';
                }
                if ($unread > 0) {
                    $bellLabel = 'Notifications, ' . $unread . ' not read yet';
                }
                // aria-current tells a screen reader "this is the page I am on".
                $bellCurrent = '';
                if ($page === 'notifications') {
                    $bellCurrent = ' aria-current="page"';
                }
                ?>
                <a href="<?= e(url('notifications')) ?>" class="btn btn-ghost btn-sm gap-1 px-1" aria-label="<?= e($bellLabel) ?>"<?= $bellCurrent ?>>
                    <?= icon('bell', 20) ?>
                    <?php if ($unread > 0): ?>
                        <span class="badge badge-primary badge-sm" aria-hidden="true"><?= e($bellNumber) ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= e(url('create')) ?>" class="btn btn-primary rounded-full"><?= icon('plus', 18) ?> <span class="hidden sm:inline">New post</span><span class="sm:hidden">Post</span></a>
                <div class="dropdown dropdown-end">
                    <button type="button" tabindex="0" class="btn btn-ghost btn-circle" aria-label="Your menu"><?= avatar($user, 40) ?></button>
                    <ul tabindex="0" class="menu dropdown-content z-50 mt-3 w-64 rounded-box border border-base-300 bg-base-100 p-2 shadow-xl">
                        <li class="menu-title normal-case"><?= e($user['FirstName'] . ' ' . $user['LastName']) ?><br><span class="font-normal opacity-80">@<?= e($user['Username']) ?></span></li>
                        <li><a href="<?= e(url('profile')) ?>"><?= icon('user', 18) ?> My profile</a></li>
                        <li><a href="<?= e(url('saved')) ?>"><?= icon('bookmark', 18) ?> Saved</a></li>
                        <li><a href="<?= e(url('challenge')) ?>"><?= icon('trophy', 18) ?> Challenge</a></li>
                        <li><a href="<?= e(url('edit-profile')) ?>"><?= icon('settings', 18) ?> Settings</a></li>
                        <?php if ($user['RoleName'] === 'admin'): ?>
                            <li><a href="<?= e(url('admin')) ?>"><?= icon('shield', 18) ?> Admin area</a></li>
                        <?php endif; ?>
                        <li><button type="button" data-theme-toggle><?= icon('moon', 18) ?> Dark / light</button></li>
                        <li>
                            <!-- Log out is a tiny POST form with a CSRF token: another website cannot log you out with a link or an image. -->
                            <form method="post" action="<?= e(url('logout')) ?>" class="p-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="flex w-full items-center gap-2 px-3 py-2 text-left"><?= icon('logout', 18) ?> Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php // flex-1 = "take all the free space", so a short page pushes the footer down to the bottom of the screen (see the body in head.php). ?>
<main id="main" class="relative isolate flex-1 pb-24 md:pb-0">
<?php
// The craft doodles in the side margins belong to the home page only.
// Every other page gets one quiet round shape in the top right corner instead (like the circle behind the visitor hero, only smaller).
// The wrapper hides what sticks out of the page, so the circle never makes the page scroll sideways.
if ($page === 'home') {
    partial('decor');
} else {
?>
<div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
    <div class="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-accent/15 sm:h-60 sm:w-60"></div>
</div>
<?php
}
?>
            <?php // The messages from PHP (flash) are not shown here any more. They are little cards in the corner, put there by views/layout/foot.php. ?>
