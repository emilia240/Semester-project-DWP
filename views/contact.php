<?php
/*
The public page "Contact". Needs: $email, $phone ('' = none), $phoneLink (digits and + only), $errors (field name => message), $old (what was typed before).
The form is checked again in PHP (AboutController::contact). The e-mail and phone are written by the admin, so every piece goes through e().
*/
?>
<section class="mx-auto max-w-[120rem] px-4 pb-20 pt-12 sm:px-16 md:px-24 lg:px-40">
    <div class="max-w-5xl">
        <h1 class="mt-1 text-5xl font-semibold sm:text-6xl">Contact</h1>
        <p class="mt-4 text-xl opacity-80">Questions, ideas, or something that does not feel right? Write to us.</p>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error mt-8" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('contact')) ?>" class="tbh-card mt-10 space-y-4 p-6" data-validate>
            <?= csrf_field() ?>
            <label class="block">
                <span class="mb-1 block font-bold">Your name</span>
                <input class="input input-bordered w-full <?= field_class($errors, 'name') ?>" name="name" value="<?= e($old['name']) ?>" autocomplete="name" required maxlength="80"<?= field_attrs($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </label>
            <label class="block">
                <span class="mb-1 block font-bold">Email</span>
                <input type="email" class="input input-bordered w-full <?= field_class($errors, 'email') ?>" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required maxlength="190"<?= field_attrs($errors, 'email') ?>>
                <?= field_error($errors, 'email') ?>
            </label>
            <label class="block">
                <span class="mb-1 block font-bold">Message</span>
                <textarea class="textarea textarea-bordered w-full <?= field_class($errors, 'message') ?>" rows="5" name="message" required maxlength="2000"<?= field_attrs($errors, 'message') ?>><?= e($old['message']) ?></textarea>
                <?= field_error($errors, 'message') ?>
            </label>

            <?php // Cloudflare adds a one-use response to the form after its human check (the same as on the sign-up form). ?>
            <div>
                <div class="cf-turnstile" data-sitekey="<?= e(TURNSTILE_SITE_KEY) ?>"></div>
                <?= field_error($errors, 'captcha') ?>
            </div>

            <button type="submit" class="btn btn-primary rounded-full">Send message</button>
        </form>
        <?php // This external script displays the Turnstile widget above. ?>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

        <p class="mt-6 text-base opacity-80">Or write to <a class="link" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>. We answer within a few days.</p>
        <?php if ($phone !== ''): ?>
            <p class="mt-2 text-base opacity-80">Or call <a class="link" href="tel:<?= e($phoneLink) ?>"><?= e($phone) ?></a>.</p>
        <?php endif; ?>
    </div>
</section>
