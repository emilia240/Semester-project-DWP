<?php
/*
The confirmation page for deleting a board. Needs: $board.
It is the fallback for members who do not use JavaScript (with JavaScript the same question is a small window on the board page).
The posts on the board are NOT deleted: only the board and its list go.
*/
?>
<section class="mx-auto max-w-xl px-4 pb-16 pt-10">
    <h1 class="text-4xl font-semibold">Delete this board?</h1>
    <?php // Keep a long name inside the page. ?>
    <p class="mt-4 wrap-anywhere">Are you sure you want to delete “<?= e($board['BoardName']) ?>”? The posts stay where they are. Only the board is removed.</p>

    <?php // A POST form with a CSRF token prevents deletion through a plain link. ?>
    <form method="post" action="<?= e(url('delete-board')) ?>" class="mt-6 flex flex-wrap gap-3">
        <?= csrf_field() ?>
        <input type="hidden" name="board_id" value="<?= (int)$board['BoardID'] ?>">
        <a href="<?= e(url('board', ['id' => $board['BoardID']])) ?>" class="btn rounded-full">Keep it</a>
        <button type="submit" class="btn btn-error rounded-full">Yes, delete</button>
    </form>
</section>
