<?php
/*
The public page "About, rules and contact". Needs: $description, $rules, $email, $phone ('' = none), $phoneLink (digits and + only).
All texts are written by the admin, so every one goes through e(). The rules keep their line breaks (whitespace-pre-line).
*/
?>
<section class="mx-auto max-w-3xl px-4 pb-16 pt-12 sm:px-8">
    <p class="font-hand text-4xl text-accent">About us</p>
    <h1 class="mt-1 text-5xl font-semibold">About <?= e(site_name()) ?></h1>
    <p class="mt-6 text-lg leading-relaxed opacity-90"><?= e($description) ?></p>

    <h2 class="mt-12 text-3xl font-semibold" id="rules">Rules and regulations</h2>
    <div class="tbh-card mt-4 p-6">
        <p class="whitespace-pre-line leading-relaxed"><?= e($rules) ?></p>
    </div>

    <h2 class="mt-12 text-3xl font-semibold" id="contact">Contact</h2>
    <ul class="mt-4 space-y-2">
        <li>E-mail: <a class="link link-primary" href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
        <?php if ($phone !== ''): ?>
            <li>Phone: <a class="link link-primary" href="tel:<?= e($phoneLink) ?>"><?= e($phone) ?></a></li>
        <?php endif; ?>
    </ul>
</section>
