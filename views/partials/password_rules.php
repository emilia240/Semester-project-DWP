<?php
/* Password requirements for sign-up, reset and change password.
   The list works without JavaScript; app.js adds the status while the member types. */
?>
<div id="password-requirements" class="mt-2 text-xs" data-password-checklist>
    <p class="font-semibold">Your password needs:</p>
    <ul class="mt-1 space-y-1">
        <li data-password-rule="length"><span data-password-mark aria-hidden="true" hidden></span>At least 8 characters<span data-password-status class="sr-only" hidden></span></li>
        <li data-password-rule="lower"><span data-password-mark aria-hidden="true" hidden></span>A small letter (a-z)<span data-password-status class="sr-only" hidden></span></li>
        <li data-password-rule="upper"><span data-password-mark aria-hidden="true" hidden></span>A capital letter (A-Z)<span data-password-status class="sr-only" hidden></span></li>
        <li data-password-rule="number"><span data-password-mark aria-hidden="true" hidden></span>A number (0-9)<span data-password-status class="sr-only" hidden></span></li>
        <li data-password-rule="symbol"><span data-password-mark aria-hidden="true" hidden></span>A symbol, such as ! ? # $ %<span data-password-status class="sr-only" hidden></span></li>
    </ul>
    <?php // Only show this warning when the password is too long for PHP to save safely. ?>
    <p class="mt-1 text-error" data-password-too-long hidden>Password is too long. Try fewer characters.</p>
</div>
