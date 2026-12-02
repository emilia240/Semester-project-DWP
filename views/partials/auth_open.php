<?php
/*
The "split screen" used by log in, join and the password pages: a calm picture panel on the left
(only on wide screens), the form on the right. Close it with partial('auth_close').
The panel shows the cover photo of the maker of the week (the same post as on the front page). When there is no maker yet, it shows plain colour and craft doodles.
Needs: $picture (the maker row, or null when there is no picture).
*/
?>
<div class="grid min-h-screen lg:grid-cols-[1fr_1.05fr]">
    <aside class="relative hidden overflow-hidden bg-base-300 lg:block">
        <?php if ($picture !== null): ?>
            <?php
            // The file name of the cover photo becomes an address. The alt text is the one the maker wrote; without it we use the title.
            $pictureFile = ImageUploader::url($picture['CoverFile']);
            $pictureAlt  = $picture['PostTitle'];
            if ($picture['AltText'] !== null && $picture['AltText'] !== '') {
                $pictureAlt = $picture['AltText'];
            }
            ?>
            <img src="<?= e($pictureFile) ?>" alt="<?= e($pictureAlt) ?>" class="absolute inset-0 h-full w-full object-cover">
            <?php // The name of the site and the caption sit on a light card, so they can be read on every photo. ?>
            <a href="<?= e(url('home')) ?>" class="absolute left-10 top-8 z-10 rounded-full bg-base-100/90 px-5 py-2 font-display text-3xl font-bold"><?= e(site_name()) ?></a>
            <a href="<?= e(url('post', ['id' => $picture['PostID']])) ?>" class="absolute bottom-10 left-10 right-10 z-10 block rounded-2xl bg-base-100/90 p-5">
                <span class="font-hand text-2xl text-accent">Maker of the week</span>
                <span class="mt-1 block font-display text-xl font-semibold"><?= e($picture['PostTitle']) ?></span>
                <span class="block opacity-80">by @<?= e($picture['Username']) ?></span>
            </a>
        <?php else: ?>
            <a href="<?= e(url('home')) ?>" class="absolute left-10 top-8 z-10 font-display text-3xl font-bold"><?= e(site_name()) ?></a>
            <span aria-hidden="true" class="absolute left-16 top-40 -rotate-12 text-accent"><?= craft_icon('brush', 150) ?></span>
            <span aria-hidden="true" class="absolute right-20 top-56 rotate-12 text-primary"><?= craft_icon('scissors', 130) ?></span>
            <span aria-hidden="true" class="absolute left-40 top-[26rem] rotate-6 text-secondary"><?= craft_icon('yarn', 160) ?></span>
            <span aria-hidden="true" class="absolute bottom-48 right-24 -rotate-6 text-accent"><?= craft_icon('pencil', 120) ?></span>
            <p class="absolute bottom-10 left-10 right-10 font-hand text-5xl leading-tight">Made slowly, by hand.</p>
        <?php endif; ?>
    </aside>
    <main id="main" class="flex flex-col px-6 py-8 sm:px-12">
        <a href="<?= e(url('home')) ?>" class="font-display text-2xl font-bold lg:hidden"><?= e(site_name()) ?></a>
        <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-8">
            <?php partial('flash'); ?>
