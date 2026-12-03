<?php /* The bottom of every HTML page: the two little windows, the toast corner, the JavaScript file and the closing tags. */ ?>
<?php partial('modals'); ?>
<?php // The toast corner holds two kinds of message in one stack, so they never cover each other: the messages from PHP (flash.php) and the small ones JavaScript makes (toast() in app.js, the empty card below). ?>
<div class="toast toast-bottom toast-center z-[90] mb-16 md:mb-4">
    <?php partial('flash'); ?>
    <div class="alert hidden rounded-full bg-neutral px-5 text-neutral-content shadow-lg" id="toast" role="status"><span id="toast-text"></span></div>
</div>
<?php // The file's changed time gives the script a new address after an update, so browsers fetch the new version. ?>
<script src="assets/js/app.js?v=<?= e(filemtime(ROOT_PATH . '/assets/js/app.js')) ?>" defer></script>
</body>
</html>
