<?php
/*
The public page "About". Needs: $paragraphs (the description of the site, cut at blank lines).
The text is written by the admin, so every piece goes through e(). The two buttons lead to the Guidelines and the Contact page.
*/
?>
<section class="mx-auto max-w-3xl px-4 pb-20 pt-12">
    <p class="font-hand text-3xl text-accent"><?= e(site_name()) ?></p>
    <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">About <?= e(site_name()) ?></h1>
    <p class="mt-4 text-xl opacity-80">A calm place for work made by human hands.</p>

    <div class="mt-10 space-y-5 text-lg leading-relaxed">
        <?php foreach ($paragraphs as $paragraph): ?>
            <?php
            // A piece with nothing in it (from an extra blank line) is skipped.
            if (trim($paragraph) === '') {
                continue;
            }
            ?>
            <p class="wrap-anywhere whitespace-pre-line"><?= e(trim($paragraph)) ?></p>
        <?php endforeach; ?>
    </div>

    <div class="mt-10 flex flex-wrap gap-3">
        <?php // $user is null for a visitor. The Join button is only for visitors. ?>
        <?php if ($user === null): ?>
            <a href="<?= e(url('join')) ?>" class="btn btn-primary rounded-full">Join the platform <?= icon('arrow', 18) ?></a>
        <?php endif; ?>
        <a href="<?= e(url('guidelines')) ?>" class="btn btn-outline rounded-full">Read the guidelines</a>
        <a href="<?= e(url('contact')) ?>" class="btn btn-outline rounded-full">Contact us</a>
    </div>
</section>
