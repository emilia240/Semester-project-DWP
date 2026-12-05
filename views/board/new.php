<?php
/*
The no-JavaScript page for making a board. It uses the same form as the New board window.
*/
?>
<section class="mx-auto max-w-lg px-4 pb-20 pt-12">
    <h1 class="text-4xl font-semibold">New board</h1>
    <div class="tbh-card mt-6 p-6">
        <?php partial('board_form', ['idPrefix' => 'page', 'action' => url_with_post_origin('new-board'), 'postId' => $postId, 'back' => $back, 'cancelHref' => $cancelHref]); ?>
    </div>
</section>
