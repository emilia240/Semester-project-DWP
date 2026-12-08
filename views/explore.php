<?php
/*
The Explore page: a wall of cover photos to browse, newest first, with pages. The craft filter narrows the wall.
Needs: $user (null = a visitor), $posts (the cards to show), $pg (the page number), $hasNext (is there a next page?), $atPageLimit,
       $chips (one choice for every craft: id, name, on or off), $pickedIds (the ticked craft ids), $clearUrl (Explore without ticks),
       $search (the typed words, "" = no search), $clearSearchUrl (Explore without the words, ticks kept).
*/
?>
<section class="pb-16" aria-labelledby="explore-h">
    <?php // Keep the page heading for screen readers, without showing it above the photos. ?>
    <h1 id="explore-h" class="sr-only">Explore</h1>

    <?php // The search and craft filter stay below the site header while the photos scroll. ?>
    <div class="sticky top-16 z-30 border-y border-base-300 bg-base-200 py-3">
    <div class="mx-auto max-w-[120rem] px-4 sm:px-16 md:px-24 lg:px-40">
    <div class="flex flex-col items-start gap-3">
    <form id="explore-filters" method="get" action="index.php" role="search" class="flex w-full max-w-[38rem] items-center gap-2">
            <?php // GET forms send these fields in the address, so the front controller opens the Explore page. ?>
            <input type="hidden" name="page" value="explore">
            <label for="explore-q" class="sr-only">Search posts by title, tag, maker or craft</label>
            <?php // maxlength 50 matches the limit in ExploreController (it is checked there too, because the address can be typed by hand). ?>
            <input id="explore-q" type="search" name="q" value="<?= e($search) ?>" maxlength="50" placeholder="Search a title, tag, maker or craft" class="input input-sm input-bordered min-w-0 w-full rounded-full">
            <button type="submit" class="btn btn-sm btn-primary rounded-full"><?= icon('search', 16) ?> Search</button>
    </form>
    <?php // Choose several crafts, then apply them together with the search words. ?>
    <div id="explore-crafts">
        <details class="relative">
            <summary class="btn btn-sm btn-secondary rounded-full"><?= icon('filter', 16) ?> Choose crafts</summary>
            <div class="absolute left-0 z-30 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-box border border-base-300 bg-base-100 p-4 shadow-xl">
                <fieldset>
                    <legend class="sr-only">Browse by craft</legend>
                    <?php // Scroll the list rather than making a long menu on a phone. ?>
                    <div class="max-h-60 space-y-2 overflow-y-auto">
                        <?php foreach ($chips as $chip): ?>
                            <label class="flex cursor-pointer items-center gap-2">
                                <?php // form connects this choice to the search form, even though it sits outside the sticky band. ?>
                                <input type="checkbox" form="explore-filters" class="checkbox checkbox-sm" name="cat[]" value="<?= (int)$chip['id'] ?>"<?= $chip['on'] ? ' checked' : '' ?>>
                                <span><?= e($chip['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <?php // After applying crafts, return to the filter without losing the search words. ?>
                <button type="submit" form="explore-filters" formaction="<?= e(url('explore') . '#explore-crafts') ?>" class="btn btn-primary btn-sm mt-4">Apply</button>
            </div>
        </details>
    </div>
    </div>
    <?php if ($search !== ''): ?>
        <p class="mt-3 wrap-anywhere text-sm opacity-80">Posts for “<?= e($search) ?>” <a href="<?= e($clearSearchUrl) ?>" class="link link-primary ml-1">Clear search</a></p>
    <?php endif; ?>
    <?php if (count($pickedIds) > 0): ?>
        <?php // Show the applied crafts, not checkbox changes that have not been submitted yet. ?>
        <div class="mt-2 flex items-center gap-2">
            <div class="flex min-w-0 gap-2 overflow-x-auto py-1" role="group" aria-label="Selected crafts">
                <?php foreach ($chips as $chip): ?>
                    <?php if ($chip['on']): ?>
                        <span class="badge badge-outline badge-primary whitespace-nowrap"><?= e($chip['name']) ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <a href="<?= e($clearUrl) ?>" class="btn btn-sm btn-ghost rounded-full"><?= icon('x', 14) ?> Clear</a>
        </div>
    <?php endif; ?>
    </div>
    </div>

    <?php // Keep the photos within the same page width as before. ?>
    <div class="mx-auto max-w-[120rem] px-4 sm:px-16 md:px-24 lg:px-40">

    <?php
    // The page links must keep the ticked crafts and the search words. The crafts go into the address as cat[]=3&cat[]=7.
    $pageParams = [];
    if (count($pickedIds) > 0) {
        $pageParams['cat'] = $pickedIds;
    }
    // ... and the search words.
    if ($search !== '') {
        $pageParams['q'] = $search;
    }
    $prevParams = $pageParams;
    $prevParams['pg'] = $pg - 1;
    $nextParams = $pageParams;
    $nextParams['pg'] = $pg + 1;
    ?>

    <?php if ($posts): ?>
        <?php // The wall: each cover photo is a tile. A tile keeps the real shape of its photo (tall, wide or square), so the wall looks uneven, like a stone wall. ?>
        <?php // columns-2 / columns-3 / columns-4 = the number of columns on a phone / a medium screen / a big screen. ?>
        <?php // data-feed-cards: app.js adds the next tiles into this box (lazy loading). Without JavaScript the page links below still work. ?>
        <div data-feed-cards class="mt-8 columns-2 gap-3 md:columns-3 lg:columns-4">
            <?php foreach ($posts as $p): ?>
                <?php
                // The maker, in the shape that avatar() wants. (The card query calls these columns Author...)
                $author = ['UserID' => $p['UserID'], 'FirstName' => $p['AuthorFirstName'], 'LastName' => $p['AuthorLastName'], 'AvatarFile' => $p['AuthorAvatarFile']];
                // A screen reader reads this text for the link, so it hears the title and the maker even when the overlay is hidden.
                $tileLabel = 'Open ' . $p['PostTitle'] . ' by ' . $p['AuthorUsername'];
                ?>
                <div class="mb-3 break-inside-avoid">
                    <a href="<?= e(url_with_post_origin('post', ['id' => $p['PostID']], $postOrigin)) ?>" class="group relative block overflow-hidden rounded-box bg-base-300" aria-label="<?= e($tileLabel) ?>">
                        <?php // The smaller picture loads faster. h-auto + w-full keeps the whole picture visible in its own shape. ?>
                        <img src="<?= e(ImageUploader::url($p['CoverFile'], true)) ?>" <?= image_attrs($p['CoverFile'], true) ?> alt="<?= e($p['AltText'] ?? $p['PostTitle']) ?>" loading="lazy" class="h-auto w-full">
                        <?php // The info layer: invisible until the mouse is on the tile or the keyboard focus is on the link. ?>
                        <?php // pointer-events-none = the layer never catches the click, so the whole tile stays one link. aria-hidden = screen readers skip it (the link text already says it). ?>
                        <span class="pointer-events-none absolute inset-0 flex items-end bg-gradient-to-t from-black/70 via-black/10 to-transparent opacity-0 transition-opacity duration-200 motion-reduce:transition-none group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden="true">
                            <span class="flex w-full items-center gap-2 p-2.5 text-white">
                                <?= avatar($author, 24) ?>
                                <span class="min-w-0">
                                    <span class="block truncate text-xs font-semibold leading-tight"><?= e($p['PostTitle']) ?></span>
                                    <span class="block truncate text-[11px] leading-tight opacity-90">@<?= e($p['AuthorUsername']) ?></span>
                                </span>
                            </span>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($user === null): ?>
            <?php // Visitors only get a taste of the wall. ?>
            <?php if ($hasNext): ?>
                <div class="tbh-card mt-4 p-6 text-center sm:p-10">
                    <p class="font-hand text-3xl text-accent">There is so much more</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold">Want to see more?</h2>
                    <p class="mx-auto mt-3 max-w-md opacity-80">Join <?= e(site_name()) ?> to keep scrolling, share your own work and follow the makers you like.</p>
                    <a href="<?= e(url('join')) ?>" class="btn btn-primary btn-lg mt-6 rounded-full">Sign up, it is free <?= icon('arrow', 20) ?></a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <?php // Members: Previous / Next page, and a friendly end. ?>
            <?php // data-feed-footer: app.js swaps this whole box after it has loaded more tiles. ?>
            <div data-feed-footer>
            <nav class="mt-6 flex items-center justify-between gap-3" aria-label="Pages of the wall">
                <?php if ($pg > 1): ?>
                    <a href="<?= e(url('explore', $prevParams)) ?>" data-pager-prev class="btn rounded-full"><?= icon('back', 16) ?> Previous page</a>
                <?php else: ?><span></span><?php endif; ?>
                <span data-pager-label class="text-sm opacity-80">Page <?= (int)$pg ?></span>
                <?php if ($hasNext && !$atPageLimit): ?>
                    <?php // data-load-more: with JavaScript this link loads the next tiles right here (and by itself when it comes into view). ?>
                    <a href="<?= e(url('explore', $nextParams)) ?>" data-load-more class="btn btn-primary rounded-full"><span data-load-more-text>Next page</span> <?= icon('arrow', 16) ?></a>
                <?php else: ?><span></span><?php endif; ?>
            </nav>
            <?php if ($atPageLimit): ?>
                <p class="mt-8 text-center font-display text-xl opacity-80">You have reached the page limit. More posts exist but cannot be shown here.</p>
            <?php elseif (!$hasNext): ?>
                <p class="mt-8 text-center font-display text-xl opacity-80">You’re all caught up. Go make something!</p>
            <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php elseif ($pg > 1): ?>
        <?php // A page number that is too high: nothing on this page. ?>
        <p class="mt-8 text-lg opacity-80">There are no more posts on this page.</p>
        <p class="mt-4"><a href="<?= e(url('explore', $pageParams)) ?>" class="btn rounded-full">Back to the first page</a></p>
    <?php elseif ($search !== ''): ?>
        <?php // The search words (maybe together with the ticked crafts) found nothing. ?>
        <div class="tbh-card mt-8 p-10 text-center">
            <p class="font-display text-2xl font-semibold">We could not find anything</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">No posts match “<?= e($search) ?>”. Try another word, a craft or a tag.</p>
            <a href="<?= e($clearSearchUrl) ?>" class="btn btn-primary mt-5 rounded-full">Clear search</a>
        </div>
    <?php elseif (count($pickedIds) > 0): ?>
        <?php // The ticked crafts have no posts yet. ?>
        <div class="tbh-card mt-8 p-10 text-center">
            <p class="font-display text-2xl font-semibold">Nothing here yet</p>
            <p class="mx-auto mt-2 max-w-md opacity-80">No posts match the crafts you ticked. Try another craft, or clear the ticks.</p>
            <a href="<?= e($clearUrl) ?>" class="btn btn-primary mt-5 rounded-full">Clear</a>
        </div>
    <?php else: ?>
        <p class="mt-8 text-lg opacity-80">No posts yet. <?= $user === null ? 'Be the first one, join us!' : 'Be the first one!' ?></p>
        <?php if ($user !== null): ?><p class="mt-4"><a href="<?= e(url('create')) ?>" class="btn btn-primary rounded-full">Make a post</a></p><?php endif; ?>
    <?php endif; ?>
    </div>
</section>
