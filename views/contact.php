<?php
/*
The public page "Contact". Needs: $email, $phone ('' = none) and $phoneLink (digits and + only).
The texts are written by the admin, so every piece goes through e().
*/
?>
<section class="mx-auto max-w-3xl px-4 pb-20 pt-12">
    <p class="font-hand text-3xl text-accent"><?= e(site_name()) ?></p>
    <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">Contact</h1>
    <p class="mt-4 text-xl opacity-80">Questions, ideas, or something that does not feel right? Write to us.</p>

    <div class="tbh-card mt-10 space-y-4 p-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest opacity-80">E-mail</p>
            <a class="link link-primary text-lg wrap-anywhere" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
        </div>
        <?php if ($phone !== ''): ?>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest opacity-80">Phone</p>
                <a class="link link-primary text-lg" href="tel:<?= e($phoneLink) ?>"><?= e($phone) ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>
