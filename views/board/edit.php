<?php
/*
Edit one of my boards: the name and the description (the switch public/private stays on the board page).
Needs: $board (the saved row, for the id), $values (name, description: what is in the form) and $errors (field name => message).
Everything from the database or the form goes through e().
*/
?>
<section class="mx-auto max-w-lg px-4 pb-20 pt-12">
    <a href="<?= e(url('board', ['id' => $board['BoardID']])) ?>" class="btn btn-ghost btn-sm mb-4 gap-1"><?= icon('back', 16) ?> Back to the board</a>
    <h1 class="text-4xl font-semibold">Edit board</h1>

    <div class="tbh-card mt-6 p-6">
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mb-4" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <?php // The id stays in the address, so the same method (edit) shows the form and saves it. ?>
        <form method="post" action="<?= e(url('edit-board', ['id' => $board['BoardID']])) ?>" class="space-y-4" data-validate>
            <?= csrf_field() ?>

            <div>
                <label for="edit-board-name" class="mb-1 block font-bold">Name</label>
                <input type="text" id="edit-board-name" name="name" value="<?= e($values['name']) ?>" maxlength="<?= (int)BoardController::NAME_MAX ?>" required class="input w-full <?= field_class($errors, 'name') ?>"<?= field_attrs($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </div>

            <div>
                <label for="edit-board-desc" class="mb-1 block font-bold">Description <span class="font-normal opacity-80">(optional)</span></label>
                <input type="text" id="edit-board-desc" name="description" value="<?= e($values['description']) ?>" maxlength="<?= (int)BoardController::DESCRIPTION_MAX ?>" placeholder="What is this board for?" class="input w-full <?= field_class($errors, 'description') ?>"<?= field_attrs($errors, 'description') ?>>
                <?= field_error($errors, 'description') ?>
            </div>

            <div class="modal-action">
                <a href="<?= e(url('board', ['id' => $board['BoardID']])) ?>" class="btn rounded-full">Cancel</a>
                <button type="submit" class="btn btn-primary rounded-full">Save board</button>
            </div>
        </form>
    </div>
</section>
