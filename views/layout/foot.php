<?php /* The bottom of every HTML page: the two little windows, the toast, the JavaScript file and the closing tags. */ ?>
<?php partial('modals'); ?>
<div class="toast toast-bottom toast-center z-[90] mb-16 hidden md:mb-4" id="toast" role="status" aria-live="polite"><div class="alert rounded-full bg-neutral px-5 text-neutral-content shadow-lg"><span id="toast-text"></span></div></div>
<?php // The file's changed time gives the script a new address after an update, so browsers fetch the new version. ?>
<script src="assets/js/app.js?v=<?= e(filemtime(ROOT_PATH . '/assets/js/app.js')) ?>" defer></script>
</body>
</html>
