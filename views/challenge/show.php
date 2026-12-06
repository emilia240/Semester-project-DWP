<?php
/*
The public Challenge page shows the current or selected challenge and its entries.
Needs $challenge, $entries, $hasJoined, $isAdmin, $user and $postOrigin. Admin-written text goes through e().
*/
?>
<?php if ($challenge === null): ?>
    <section class="mx-auto max-w-3xl px-4 pb-20 pt-16 text-center">
        <p class="font-hand text-3xl text-accent">Weekly challenge</p>
        <h1 class="mt-2 text-4xl font-semibold sm:text-5xl">No challenge right now</h1>
        <p class="mt-4 text-xl opacity-80">The next theme is on its way. Until then, post what you are making.</p>
        <?php if ($user !== null): ?>
            <a href="<?= e(url('create')) ?>" class="btn btn-primary mt-8 rounded-full">New post <?= icon('arrow', 18) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php
    // Change the database dates into readable dates.
    $startText = date('j M Y', strtotime($challenge['StartDate']));
    $endText = date('j M Y', strtotime($challenge['EndDate']));

    // A theme with a comma has its second part shown in the accent colour.
    $themeParts = explode(', ', $challenge['ChallengeName'], 2);
    $status = $challenge['Status'];
    ?>
    <section class="mx-auto max-w-[120rem] px-4 pb-16 pt-10 sm:px-16 md:px-24 lg:px-40">
        <div class="grid gap-8 lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start lg:gap-12">
            <aside class="rounded-box bg-base-300 p-6 lg:sticky lg:top-24">
                <p class="font-display text-2xl font-semibold leading-snug">Any craft. Any skill level.</p>
                <p class="mt-3 leading-relaxed opacity-80">Make something that fits the theme and post it. Follow your curiosity.</p>
                <p class="mt-5 border-t border-base-content/15 pt-4 text-sm font-bold opacity-80"><?= e($startText) ?> to <?= e($endText) ?></p>
                <p class="mt-1 text-sm opacity-80"><?= (int)$challenge['JoinedCount'] ?> joined · <?= (int)$challenge['EntryCount'] ?> entries</p>
            </aside>

            <div>
                <p class="font-hand text-3xl text-accent">
                    <?php if ($status === 'running'): ?>Weekly challenge<?php elseif ($status === 'upcoming'): ?>Coming soon<?php else: ?>Past challenge<?php endif; ?>
                </p>
                <h1 class="wrap-anywhere mt-1 text-4xl font-semibold leading-[1.1] sm:text-5xl">
                    <?php if (count($themeParts) === 2): ?>
                        <?= e($themeParts[0]) ?>, <em class="font-medium text-accent"><?= e($themeParts[1]) ?></em>
                    <?php else: ?>
                        <?= e($challenge['ChallengeName']) ?>
                    <?php endif; ?>
                </h1>
                <p class="wrap-anywhere mt-5 max-w-2xl whitespace-pre-line text-2xl leading-relaxed opacity-85"><?= e($challenge['Description']) ?></p>

                <?php if ($status === 'upcoming'): ?>
                    <p class="mt-6 text-lg font-bold">It starts on <?= e($startText) ?>.</p>
                <?php elseif ($status === 'ended'): ?>
                    <p class="mt-6 text-lg font-bold">This challenge ended on <?= e($endText) ?>. Here are the entries.</p>
                <?php endif; ?>

                <div class="mt-8 flex flex-wrap items-start gap-3">
                    <?php // Visitors see the join window, or the login page without JavaScript. ?>
                    <?php if ($status === 'running' && $user === null): ?>
                        <a href="<?= e(url('login')) ?>" class="btn btn-accent btn-lg rounded-full" data-like-guest="challenge">Join this challenge <?= icon('arrow', 20) ?></a>
                    <?php endif; ?>

                    <?php // Members use one protected form to join or leave while the challenge runs. ?>
                    <?php if ($status === 'running' && $user !== null): ?>
                        <form method="post" action="<?= e(url('join-challenge')) ?>" class="flex flex-col items-start gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="challenge_id" value="<?= (int)$challenge['ChallengeID'] ?>">
                            <?php if ($hasJoined): ?>
                                <button type="submit" class="btn btn-neutral btn-lg rounded-full" aria-label="You joined this challenge. Leave it"><?= icon('check', 20) ?> You joined</button>
                                <span class="px-2 text-sm opacity-80">Press the button again to leave the challenge.</span>
                            <?php else: ?>
                                <button type="submit" class="btn btn-accent btn-lg rounded-full">Join this challenge <?= icon('arrow', 20) ?></button>
                            <?php endif; ?>
                        </form>
                        <a href="<?= e(url('create', ['challenge' => 1])) ?>" class="btn btn-outline btn-lg rounded-full">Post an entry</a>
                    <?php endif; ?>
                    <?php // The admin can edit this challenge from its public page. ?>
                    <?php if ($isAdmin): ?>
                        <a href="<?= e(url('admin-challenge', ['id' => $challenge['ChallengeID']])) ?>" class="btn btn-ghost btn-lg rounded-full"><?= icon('pencil', 16) ?> Edit challenge</a>
                    <?php endif; ?>
                </div>
                <p class="mt-4 opacity-80">No prizes. No pressure. Just a reason to make.</p>
            </div>
        </div>

        <div class="mt-14 flex items-end justify-between gap-4">
            <h2 class="text-3xl font-semibold">Entries</h2>
            <p class="text-sm opacity-80">Posts made for this challenge</p>
        </div>
        <?php if (count($entries) > 0): ?>
            <div class="mt-5 columns-2 gap-5 md:columns-3 lg:columns-4">
                <?php foreach ($entries as $entry): ?>
                    <?php partial('mini_card', ['p' => $entry, 'postOrigin' => $postOrigin]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mt-8 text-center font-display text-xl opacity-80">No entries yet. Be the first.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
