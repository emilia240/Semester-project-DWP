<?php
/*
One of the legal pages (Terms, Privacy, Cookies, Copyright). Needs: $legalTitle (NOT $pageTitle: head.php already uses that name), $slug, $intro (the short sentence under the title), $paragraphs (the text cut at blank lines),
$changedOn (a date as text) and $isAdmin (true shows the Edit button).
The title and the text were written by the admin, so every piece goes through e(). Line breaks inside a paragraph are kept (whitespace-pre-line).
A piece whose first line starts with "## " is a heading (the rest of the piece is the text under it).
*/
?>
<section class="mx-auto max-w-[120rem] px-4 pb-20 pt-12 sm:px-16 md:px-24 lg:px-40">
    <div class="max-w-5xl">
        <h1 class="mt-1 text-5xl font-semibold sm:text-6xl"><?= e($legalTitle) ?></h1>
        <p class="mt-4 text-xl opacity-80"><?= e($intro) ?></p>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin-page', ['slug' => $slug])) ?>" class="btn btn-sm mt-4 rounded-full"><?= icon('pencil', 14) ?> Edit this page (admin)</a>
        <?php endif; ?>

        <div class="mt-10 space-y-5 text-lg leading-relaxed">
            <?php foreach ($paragraphs as $paragraph): ?>
                <?php
                // Take away spaces and blank lines around the piece.
                $piece = trim($paragraph);

                // A piece with nothing in it (from an extra blank line) is skipped.
                if ($piece === '') {
                    continue;
                }

                // Cut the piece into its first line and the rest. The rest is the text under a heading.
                $parts     = explode("\n", $piece, 2);
                $firstLine = $parts[0];
                $rest      = '';
                if (count($parts) === 2) {
                    $rest = trim($parts[1]);
                }

                // substr(..., 0, 3) = the first three letters. === means "is exactly equal to". Three letters "## " = this piece is a heading.
                $isHeading = false;
                if (substr($firstLine, 0, 3) === '## ') {
                    $isHeading = true;
                }
                ?>
                <?php if ($isHeading): ?>
                    <h2 class="pt-4 text-2xl font-semibold"><?= e(substr($firstLine, 3)) ?></h2>
                    <?php if ($rest !== ''): ?>
                        <p class="wrap-anywhere whitespace-pre-line"><?= e($rest) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="wrap-anywhere whitespace-pre-line"><?= e($piece) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <p class="mt-10 text-sm opacity-80">Last changed <?= e($changedOn) ?></p>
    </div>
</section>
