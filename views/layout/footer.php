<?php
/* The bottom of every normal page: footer, mobile bar and the cookie notice. */
?>
</main>

<footer class="border-t border-base-300 bg-base-100 pb-28 md:pb-10">
    <?php // Five columns on a big screen (the brand and four lists), two on a tablet, one on a phone. The same layout as the daisy design. ?>
    <div class="mx-auto grid max-w-[120rem] gap-10 px-4 py-12 sm:grid-cols-2 sm:px-16 md:px-24 lg:grid-cols-[1.5fr_repeat(4,1fr)] lg:px-40">
        <div class="sm:col-span-2 lg:col-span-1">
            <p class="font-display text-2xl font-bold"><?= e(site_name()) ?></p>
            <p class="mt-2 max-w-sm opacity-80">A place for work made by hands. No generated images, no synthetic feeds, just makers showing what they made and how they made it.</p>
            <p class="mt-4 font-hand text-2xl text-accent">Made slowly, by hand.</p>
        </div>

        <?php // Like the daisy design: a member sees Hot feed and Boards (the two tabs of the home page), everybody sees Explore. Challenge and Saved come when those pages are built. ?>
        <nav aria-label="Explore">
            <h2 class="font-sans text-xs font-bold uppercase tracking-widest opacity-80">Explore</h2>
            <ul class="mt-3 space-y-2">
                <?php if ($user !== null): ?>
                    <li><a class="link link-hover" href="<?= e(url('home')) ?>">Hot feed</a></li>
                    <li><a class="link link-hover" href="<?= e(url('home', ['tab' => 'boards'])) ?>">Boards</a></li>
                <?php endif; ?>
                <li><a class="link link-hover" href="<?= e(url('explore')) ?>">Explore</a></li>
            </ul>
        </nav>

        <?php // A visitor sees "Come in" (join, log in), a member sees "You" (profile, settings). ?>
        <nav aria-label="Account">
            <h2 class="font-sans text-xs font-bold uppercase tracking-widest opacity-80"><?= $user === null ? 'Come in' : 'You' ?></h2>
            <ul class="mt-3 space-y-2">
                <?php if ($user === null): ?>
                    <li><a class="link link-hover" href="<?= e(url('join')) ?>">Join us</a></li>
                    <li><a class="link link-hover" href="<?= e(url('login')) ?>">Log in</a></li>
                <?php else: ?>
                    <li><a class="link link-hover" href="<?= e(url('profile')) ?>">Profile</a></li>
                    <li><a class="link link-hover" href="<?= e(url('edit-profile')) ?>">Settings</a></li>
                    <?php // Only an admin sees this link. The admin pages are protected in PHP as well, so hiding the link is only for tidiness. ?>
                    <?php if ($user['RoleName'] === 'admin'): ?>
                        <li><a class="link link-hover" href="<?= e(url('admin')) ?>">Admin dashboard</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
        </nav>

        <?php // Guidelines and Contact are parts of the About page (the rules and the contact information the admin edits). ?>
        <nav aria-label="About the site">
            <h2 class="font-sans text-xs font-bold uppercase tracking-widest opacity-80">The site</h2>
            <ul class="mt-3 space-y-2">
                <li><a class="link link-hover" href="<?= e(url('about')) ?>">About</a></li>
                <li><a class="link link-hover" href="<?= e(url('about')) ?>#rules">Guidelines</a></li>
                <li><a class="link link-hover" href="<?= e(url('faq')) ?>">FAQ</a></li>
                <li><a class="link link-hover" href="<?= e(url('about')) ?>#contact">Contact</a></li>
            </ul>
        </nav>

        <nav aria-label="Legal">
            <h2 class="font-sans text-xs font-bold uppercase tracking-widest opacity-80">Legal</h2>
            <ul class="mt-3 space-y-2">
                <li><a class="link link-hover" href="<?= e(url('terms')) ?>">Terms of service</a></li>
                <li><a class="link link-hover" href="<?= e(url('privacy')) ?>">Privacy</a></li>
                <li><a class="link link-hover" href="<?= e(url('cookies')) ?>">Cookies</a></li>
                <li><a class="link link-hover" href="<?= e(url('copyright')) ?>">Copyright</a></li>
            </ul>
        </nav>
    </div>
    <p class="border-t border-base-300 py-4 text-center text-sm opacity-80">© 2026 <?= e(site_name()) ?> · No ads. No AI images.</p>
</footer>

<!-- bottom bar on a phone (daisyUI "dock") -->
<nav class="dock dock-md z-40 border-t border-base-300 bg-base-100 md:hidden" aria-label="Main">
    <a href="<?= e(url('home')) ?>" class="<?= $page === 'home' ? 'dock-active' : '' ?>"><?= icon('home', 22) ?><span class="dock-label">Home</span></a>
    <a href="<?= e(url('explore')) ?>" class="<?= $page === 'explore' ? 'dock-active' : '' ?>"><?= icon('compass', 22) ?><span class="dock-label">Explore</span></a>
    <?php if ($user === null): ?>
        <a href="<?= e(url('login')) ?>" class="<?= $page === 'login' ? 'dock-active' : '' ?>"><?= icon('user', 22) ?><span class="dock-label">Log in</span></a>
        <a href="<?= e(url('join')) ?>" class="<?= $page === 'join' ? 'dock-active' : '' ?>"><?= icon('plus', 22) ?><span class="dock-label">Join</span></a>
    <?php else: ?>
        <?php
        // "Settings" is dark on every page that sits inside the Settings layout.
        $inSettings = in_array($page, ['edit-profile', 'members', 'password'], true);
        ?>
        <a href="<?= e(url('profile')) ?>" class="<?= $page === 'profile' ? 'dock-active' : '' ?>"><?= icon('user', 22) ?><span class="dock-label">Profile</span></a>
        <a href="<?= e(url('edit-profile')) ?>" class="<?= $inSettings ? 'dock-active' : '' ?>"><?= icon('settings', 22) ?><span class="dock-label">Settings</span></a>
    <?php endif; ?>
</nav>

<!-- cookie notice (assets/js/app.js shows it once). We only use the session cookie and the theme choice. -->
<div id="cookie-note" class="fixed bottom-36 left-3 right-3 z-50 hidden max-w-sm rounded-box border border-base-300 bg-base-100 p-4 shadow-xl md:bottom-16 md:left-4 md:right-auto" role="dialog" aria-label="Cookies">
    <p class="text-sm">We only use cookies that keep you logged in and remember your theme. <a class="link" href="<?= e(url('cookies')) ?>">Read more</a></p>
    <button type="button" class="btn btn-primary btn-sm mt-3 rounded-full" data-cookie-ok>Got it</button>
</div>
