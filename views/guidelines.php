<?php
/*
The public page "Community guidelines". Needs: $rules (a list of [title, explanation]). Every rule is a card.
The texts are written by the admin, so every piece goes through e().
*/
?>
<section class="mx-auto max-w-[120rem] px-4 pb-20 pt-12 sm:px-16 md:px-24 lg:px-40">
    <div class="max-w-5xl">
        <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">Community guidelines</h1>
        <p class="mt-4 text-xl opacity-80">The same rules you read when you joined, here whenever you need them.</p>

        <?php if (count($rules) > 0): ?>
            <div class="mt-10 space-y-5">
                <?php foreach ($rules as $number => $rule): ?>
                    <?php
                    // $number starts at 0, so the first card is "Rule 1".
                    $ruleNumber = $number + 1;
                    ?>
                    <div class="tbh-card p-6">
                        <p class="text-xs font-bold uppercase tracking-widest opacity-80">Rule <?= e((string)$ruleNumber) ?></p>
                        <h2 class="mt-1 text-2xl font-semibold wrap-anywhere"><?= e($rule[0]) ?></h2>
                        <?php if ($rule[1] !== ''): ?>
                            <p class="mt-2 whitespace-pre-line opacity-80 wrap-anywhere"><?= e($rule[1]) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="tbh-card mt-10 p-8 text-center">
                <p class="font-display text-2xl font-semibold">No rules yet</p>
                <p class="mt-2 opacity-80">Check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
</section>
