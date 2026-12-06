<?php
/*
The public FAQ page. Needs: $items (the questions: Question and Answer) and $isAdmin (true shows the Edit button).
The texts were written by the admin, so every one goes through e(). Each question opens like a folding card (daisyUI "collapse"); only one is open at a time.
*/
?>
<section class="mx-auto max-w-[120rem] px-4 pb-20 pt-12 sm:px-16 md:px-24 lg:px-40">
    <div class="max-w-5xl">
        <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">Frequently asked questions</h1>
        <p class="mt-4 text-xl opacity-80">Quick answers to the things people ask first.</p>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin-faq')) ?>" class="btn btn-sm mt-4 rounded-full"><?= icon('pencil', 14) ?> Edit the questions (admin)</a>
        <?php endif; ?>

        <?php if (count($items) > 0): ?>
            <div class="mt-10 space-y-3">
                <?php foreach ($items as $i => $item): ?>
                    <?php
                    // The first question starts open.
                    $checked = '';
                    if ($i === 0) {
                        $checked = ' checked';
                    }
                    ?>
                    <div class="collapse collapse-arrow tbh-card">
                        <input type="radio" name="faq"<?= $checked ?> aria-label="<?= e($item['Question']) ?>">
                        <div class="collapse-title font-display text-xl font-semibold"><?= e($item['Question']) ?></div>
                        <div class="collapse-content text-base opacity-80"><p class="wrap-anywhere whitespace-pre-line"><?= e($item['Answer']) ?></p></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="tbh-card mt-10 p-8 text-center">
                <p class="font-display text-2xl font-semibold">No questions yet</p>
                <p class="mt-2 opacity-80">Check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
</section>
