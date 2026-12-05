<?php
/*
The new-board form is shared by the modal and its no-JavaScript page.
It sends a name, optional description, visibility choice, and where to return.
*/
$cancelAddress = null;
if (isset($cancelHref)) {
    $cancelAddress = $cancelHref;
}
?>
<form method="post" action="<?= e($action) ?>" class="mt-4 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="post_id" value="<?= (int)$postId ?>">
    <input type="hidden" name="back" value="<?= e($back) ?>">

    <div>
        <label for="<?= e($idPrefix) ?>-board-name" class="mb-1 block font-bold">Name</label>
        <input type="text" id="<?= e($idPrefix) ?>-board-name" name="name" maxlength="<?= (int)BoardController::NAME_MAX ?>" required placeholder="e.g. Slow stitching" class="input w-full">
    </div>

    <div>
        <label for="<?= e($idPrefix) ?>-board-desc" class="mb-1 block font-bold">Description <span class="font-normal opacity-80">(optional)</span></label>
        <input type="text" id="<?= e($idPrefix) ?>-board-desc" name="description" maxlength="<?= (int)BoardController::DESCRIPTION_MAX ?>" placeholder="What is this board for?" class="input w-full">
    </div>

    <?php // The board starts private. The member chooses to make it public by turning on this checkbox. ?>
    <label class="flex cursor-pointer items-center justify-between gap-4 rounded-box border border-base-300 p-3">
        <span>
            <span class="block font-bold">Public board</span>
            <span class="text-sm opacity-80">Anyone can see a public board. Private boards are just for you.</span>
        </span>
        <input type="checkbox" name="is_public" value="1" class="toggle toggle-primary shrink-0">
    </label>

    <div class="modal-action">
        <?php if ($cancelAddress !== null): ?>
            <a href="<?= e($cancelAddress) ?>" class="btn rounded-full">Cancel</a>
        <?php else: ?>
            <button type="button" class="btn rounded-full" data-close>Cancel</button>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary rounded-full">Save board</button>
    </div>
</form>
