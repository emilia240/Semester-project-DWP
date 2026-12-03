<?php
/*
The messages that were saved with flash_set() before a redirect ("Account created!", "Wrong e-mail or password" ...).
They are shown as little cards (toasts) in the corner of the screen. views/layout/foot.php puts them there, at the end of every page.
flash_get_all() empties the list, so every message is shown exactly once.
Errors use role="alert" (read out at once), the others role="status" (read out politely).
assets/js/app.js shows the Close button and hides success and info messages after a few seconds.
Without JavaScript the messages simply stay on the screen until the next page.
*/
$classes = ['success' => 'alert-success', 'error' => 'alert-error', 'warning' => 'alert-warning', 'info' => 'alert-info'];
foreach (flash_get_all() as $f):
    // The kind of message: success, error, warning or info.
    $type = $f['type'];

    // ?? means "if this is missing, use the value after it". An unknown kind looks like an info message.
    $alertClass = $classes[$type] ?? 'alert-info';

    // Errors are read out at once (alert), the others politely (status).
    $role = 'status';
    if ($type === 'error') {
        $role = 'alert';
    }
    ?>
    <div class="alert <?= e($alertClass) ?> max-w-sm shadow-lg" role="<?= e($role) ?>" data-flash="<?= e($type) ?>">
        <span><?= e($f['message']) ?></span>
        <?php // The Close button starts hidden, because it only works with JavaScript. app.js shows it. It is a plain button, so it has the same light colour as the text of the message. ?>
        <button type="button" class="hidden cursor-pointer rounded-full p-1 opacity-80" data-flash-close aria-label="Close this message"><?= icon('x', 16) ?></button>
    </div>
<?php endforeach; ?>
