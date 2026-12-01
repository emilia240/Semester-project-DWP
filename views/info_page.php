<?php
/*
One of the legal pages (Terms, Privacy, Cookies, Copyright). Needs: $legalTitle (NOT $pageTitle: head.php already uses that name), $slug, $paragraphs (the text cut at blank lines),
$changedOn (a date as text) and $isAdmin (true shows the Edit button).
The title and the text were written by the admin, so every piece goes through e(). Line breaks inside a paragraph are kept (whitespace-pre-line).
*/
?>
<section class="mx-auto max-w-3xl px-4 pb-20 pt-12">
    <p class="font-hand text-3xl text-accent"><?= e(site_name()) ?></p>
    <h1 class="mt-1 text-5xl font-semibold sm:text-6xl"><?= e($legalTitle) ?></h1>
    <?php if ($isAdmin): ?>
        <a href="<?= e(url('admin-page', ['slug' => $slug])) ?>" class="btn btn-sm mt-4 rounded-full"><?= icon('pencil', 14) ?> Edit this page (admin)</a>
    <?php endif; ?>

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

    <p class="mt-10 text-sm opacity-80">Last changed <?= e($changedOn) ?></p>
</section>
