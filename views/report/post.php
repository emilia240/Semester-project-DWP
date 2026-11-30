<?php
/*
The report page for a POST. It works without JavaScript and shows an error under the title.
Needs: $post (the post, from PostModel::find), $reasons (the four reasons), $old (reason and details), $error and $back (the address of the post).
Everything from the database or the member goes through e().
*/
?>
<section class="mx-auto max-w-xl px-4 pb-16 pt-10">
    <h1 class="text-4xl font-semibold">Report this post</h1>
    <p class="mt-3 opacity-80">Thank you for looking out for the community. A moderator will take a look.</p>

    <blockquote class="mt-4 wrap-anywhere rounded-box border border-base-300 bg-base-200 p-4">
        <p class="font-bold"><?= e($post['PostTitle']) ?></p>
        <p class="mt-1 text-sm opacity-80">by @<?= e($post['AuthorUsername']) ?></p>
    </blockquote>

    <?php if ($error !== null): ?>
        <div class="alert alert-error mt-4" role="alert"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url_with_post_origin('report-post')) ?>" class="mt-6 space-y-3">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$post['PostID'] ?>">
        <fieldset class="space-y-3">
            <legend class="mb-1 font-bold">Why are you reporting it?</legend>
            <?php foreach ($reasons as $key => $label): ?>
                <?php
                // The reason that was chosen before an error is ticked again.
                $checked = '';
                if ($old['reason'] === $key) {
                    $checked = ' checked';
                }
                ?>
                <label class="flex items-center gap-3"><input type="radio" name="reason" value="<?= e($key) ?>" class="radio radio-primary radio-sm" required<?= $checked ?>> <?= e($label) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <label class="block">
            <span class="mb-1 block text-sm font-bold">Anything we should know? <span class="font-normal opacity-80">(optional, needed for “Something else”)</span></span>
            <textarea class="textarea w-full" rows="3" name="details" maxlength="<?= ReportController::MAX_DETAILS ?>"><?= e($old['details']) ?></textarea>
        </label>
        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <a href="<?= e($back) ?>" class="btn rounded-full">Cancel</a>
            <button type="submit" class="btn btn-primary rounded-full">Send report</button>
        </div>
    </form>
</section>
