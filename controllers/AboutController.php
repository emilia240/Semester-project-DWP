<?php
/*
AboutController  =  the three public pages that show the texts the admin edits in Admin > Site info + pages:
  about       the description of the site
  guidelines  the rules, shown as cards (the same rules the members read in join step 3)
  contact     the contact form (the message is e-mailed to the contact address), and the e-mail and phone number
Everybody may open them (route access 'all'). They only SHOW the texts, nothing can be changed here.
*/
class AboutController extends BaseController
{
    // About: the description of the site. A blank line in the text starts a new paragraph.
    public function index(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        // No settings row: there is nothing to show, so it is a "page not found".
        if ($row === null) {
            $this->notFound();
            return;
        }

        // Windows ends a line with two characters. We make it one, so that the blank line between paragraphs is found.
        $text = str_replace("\r\n", "\n", (string)$row['SiteDescription']);
        $pieces = explode("\n\n", $text);

        // Separate ordinary paragraphs from principle blocks that start with "## ".
        $paragraphs = [];
        $principles = [];
        foreach ($pieces as $piece) {
            $piece = trim($piece);
            if ($piece === '') {
                continue;
            }

            // The first line is the title; any following lines explain the principle.
            if (str_starts_with($piece, '## ')) {
                $parts = explode("\n", $piece, 2);
                $title = trim(substr($parts[0], 3));
                $explanation = '';
                if (count($parts) === 2) {
                    $explanation = trim($parts[1]);
                }
                $principles[] = [$title, $explanation];
            } else {
                $paragraphs[] = $piece;
            }
        }

        // If the admin has not written any principles, show the three from the home page.
        if (count($principles) === 0) {
            $principles[] = ['No generative content', 'No AI images, generative fill or AI upscaling. Reported posts get reviewed by people.'];
            $principles[] = ['Process over polish', 'Materials, hours and mistakes belong in the caption. That’s the interesting part.'];
            $principles[] = ['Every discipline, every level', 'Sewing sits beside digital illustration. Year one sits beside year thirty.'];
        }

        $this->render('about', [
            'title'      => 'About',
            'paragraphs' => $paragraphs,
            'principles' => $principles,
        ]);
    }

    // Guidelines: every rule is a card. In the text of the rules a blank line starts a new rule,
    // the first line of a rule is its title and the lines after it explain it.
    public function guidelines(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        if ($row === null) {
            $this->notFound();
            return;
        }

        $text   = str_replace("\r\n", "\n", (string)$row['RulesAndRegulations']);
        $blocks = explode("\n\n", $text);

        // $rules becomes a list of small lists: [title, explanation].
        $rules = [];
        foreach ($blocks as $block) {
            $block = trim($block);

            // A piece with nothing in it (from an extra blank line) is skipped.
            if ($block === '') {
                continue;
            }

            // Cut the rule into its first line (the title) and the rest (the explanation).
            $parts       = explode("\n", $block, 2);
            $title       = trim($parts[0]);
            $explanation = '';
            if (count($parts) === 2) {
                $explanation = trim($parts[1]);
            }

            $rules[] = [$title, $explanation];
        }

        $this->render('guidelines', [
            'title' => 'Community guidelines',
            'rules' => $rules,
        ]);
    }

    // Contact: a form (name, e-mail, message) and the e-mail and phone number from Site info.
    // The message is sent as an e-mail to the contact address of the site. Steps, like the sign-up form:
    //   1. CSRF token ok?   2. read the fields   3. check them   4. the captcha (Turnstile)   5. send the e-mail   6. redirect
    public function contact(): void
    {
        // The same Cloudflare Turnstile check as on the sign-up form.
        require_once ROOT_PATH . '/includes/captcha.php';
        // send_mail() lives in mailer.php. It is loaded here because only this page needs it.
        require_once ROOT_PATH . '/includes/mailer.php';

        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        if ($row === null) {
            $this->notFound();
            return;
        }

        $errors = [];
        $old    = ['name' => '', 'email' => '', 'message' => ''];

        if (is_post()) {

            // 1. CSRF: only the form of this page may send a message.
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {

                // 2. Read the fields (always as strings, spaces at the ends removed).
                $name    = post_str('name');
                $email   = post_str('email');
                $message = post_str('message');

                // What we show again in the form if something is wrong.
                $old = ['name' => $name, 'email' => $email, 'message' => $message];

                // 3. Check the fields on the server (the HTML attributes are only a convenience).
                // preg_match finds a line break in the name. A line break in an e-mail subject could add extra e-mail headers.
                if ($name === '' || mb_strlen($name) > 80 || preg_match('/[\r\n]/', $name)) {
                    $errors['name'] = 'Please write your name (one line, up to 80 characters).';
                }
                // validate_email() gives back an error text, or '' when the e-mail is fine.
                $emailError = validate_email($email);
                if ($emailError !== '') {
                    $errors['email'] = $emailError;
                }
                if ($message === '' || mb_strlen($message) > 2000) {
                    $errors['message'] = 'Please write a message (up to 2000 characters).';
                }

                // 4. The captcha is checked last, so a form with a mistake does not use up the check.
                // && means "and". The captcha is only asked when there are no other errors.
                if (!$errors) {
                    $captchaError = captcha_check();
                    if ($captchaError !== null) {
                        $errors['captcha'] = $captchaError;
                    }
                }

                // 5. Send the e-mail to the contact address of the site (the admin can change it in Site info).
                if (!$errors) {
                    $subject = 'Message from the contact form: ' . $name;
                    $body    = "Name: " . $name . "\nE-mail: " . $email . "\n\n" . $message . "\n";
                    $sent    = send_mail((string)$row['ContactEmail'], $subject, $body);

                    if ($sent) {
                        flash_set('success', 'Thank you! Your message was sent. We answer within a few days.');
                        if (MAIL_MODE === 'log') {
                            flash_set('info', 'DEV MODE: no real e-mail was sent. Open logs/mail.log to read it.');
                        }
                        // 6. Redirect, so that a reload of the page does not send the message again.
                        redirect_to(url('contact'));
                    } else {
                        $errors['form'] = 'We could not send your message right now. Please try again later, or write to us by e-mail.';
                    }
                }
            }
        }

        // The phone number is optional (NULL when empty). For the link tel:... only digits and + are kept.
        $phone     = '';
        $phoneLink = '';
        if ($row['ContactPhone'] !== null) {
            $phone     = (string)$row['ContactPhone'];
            $phoneLink = preg_replace('/[^0-9+]/', '', $phone);
        }

        $this->render('contact', [
            'title'     => 'Contact',
            'email'     => (string)$row['ContactEmail'],
            'phone'     => $phone,
            'phoneLink' => $phoneLink,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }
}
