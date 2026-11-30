<?php
/*
Admin area: the list of the crafts with the number of published posts in each (inside the admin layout). Only a list, no buttons that change anything.
Needs: $user (an admin) and $crafts (one entry per craft: CategoryID, CategoryName, PostCount).
Everything from the database goes through e().
*/
?>
<?php partial('admin_open', ['adminActive' => 'admin-crafts']); ?>

    <div>
        <h2 class="text-3xl font-semibold">Crafts</h2>
        <p class="mt-1 opacity-80">The crafts members can choose for a post and for their profile. The list is fixed, so it is only shown here. The number is the published posts in that craft.</p>
    </div>

    <?php // Only this box scrolls sideways on a small screen, not the whole page. tabindex="0" lets a keyboard user scroll it. ?>
    <div class="tbh-card overflow-x-auto" tabindex="0" role="region" aria-label="All crafts">
        <table class="table">
            <caption class="sr-only">All crafts with the number of published posts</caption>
            <thead>
                <tr>
                    <th scope="col">Craft</th>
                    <th scope="col" class="text-right">Posts</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($crafts as $craft): ?>
                    <tr>
                        <?php // The name opens Explore with only this craft ticked, so the admin can see the posts. ?>
                        <th scope="row" class="font-normal"><a href="<?= e(url('explore', ['cat' => [$craft['CategoryID']]])) ?>" class="hover:underline"><?= e($craft['CategoryName']) ?></a></th>
                        <td class="text-right"><?= (int)$craft['PostCount'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php partial('admin_close'); ?>
