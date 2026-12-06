<?php
/*
The public page "About". Needs: $paragraphs and $principles (each has a title and an explanation).
The text is written by the admin, so every piece goes through e(). The two buttons lead to the Guidelines and the Contact page.
*/
?>
<section class="mx-auto max-w-[120rem] px-4 pb-20 pt-12 sm:px-16 md:px-24 lg:px-40">
    <div class="max-w-5xl">
        <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">About <?= e(site_name()) ?></h1>
        <p class="mt-4 text-xl opacity-80">A calm place for work made by human hands.</p>

        <div class="mt-10 space-y-5 text-lg leading-relaxed">
            <?php foreach ($paragraphs as $paragraph): ?>
                <p class="wrap-anywhere whitespace-pre-line"><?= e($paragraph) ?></p>
            <?php endforeach; ?>

            <?php // Show each principle with a coloured line, title and explanation. ?>
            <ul class="mt-6 space-y-6">
                <?php foreach ($principles as $principle): ?>
                    <li class="border-l-4 border-primary/50 pl-5">
                        <h2 class="wrap-anywhere font-sans text-xl font-bold"><?= e($principle[0]) ?></h2>
                        <p class="wrap-anywhere whitespace-pre-line opacity-80"><?= e($principle[1]) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="mt-10 flex flex-wrap gap-3">
            <?php // $user is null for a visitor. The Join button is only for visitors. ?>
            <?php if ($user === null): ?>
                <a href="<?= e(url('join')) ?>" class="btn btn-primary rounded-full">Join the platform <?= icon('arrow', 18) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('guidelines')) ?>" class="btn btn-outline rounded-full">Read the guidelines</a>
            <a href="<?= e(url('contact')) ?>" class="btn btn-outline rounded-full">Contact us</a>
        </div>
    </div>
</section>
