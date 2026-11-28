<?php
/*
AdminController  =  the admin area (teacher requirement: a backend for the site owner, password protected with a session).
Only users with the role "admin" get here: index.php checks the role BEFORE this class is even created
(route access 'admin'). More admin tools (users, ban, posts, comments, reports) come step by step.

  index   the dashboard: the numbers of the site at a glance
  site    edit the site description, the rules and the contact information (GET shows the form, POST saves it)
  users   the list of all users, 12 on a page, with a search (only looking for now; ban and block come in the next step)
*/
class AdminController extends BaseController
{
    private const USERS_PER_PAGE = 12;     // The same page size as Explore.
    private const MAX_PAGE       = 9999;   // Limits the OFFSET used by a page number from the address.
    private const MAX_SEARCH     = 50;     // The most characters a search may have.

    public function index(): void
    {
        // The model counts members, posts, comments and so on. The controller only hands the numbers to the view.
        $admin   = new AdminModel($this->db);
        $numbers = $admin->dashboardNumbers();

        $this->render('admin/index', ['title' => 'Admin area', 'numbers' => $numbers]);
    }

    // =================================================================
    //   Site texts: description, rules and contact information (one settings row)
    // =================================================================
    public function site(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        // No settings row = nothing to edit. Say so and go back to the dashboard.
        if ($row === null) {
            flash_set('error', 'The site settings are missing in the database.');
            redirect_to(url('admin'));
        }

        $errors = [];

        // The form starts with the saved texts. (string) turns a NULL phone into an empty text.
        $values = [
            'description' => (string)$row['SiteDescription'],
            'rules'       => (string)$row['RulesAndRegulations'],
            'email'       => (string)$row['ContactEmail'],
            'phone'       => (string)$row['ContactPhone'],
        ];

        if (is_post()) {
            // Step 1: is the form really from our own page? (CSRF token)
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Step 2: read the fields. post_str() always gives a text and cuts spaces at the start and the end.
                $values['description'] = post_str('description');
                $values['email']       = post_str('email');
                $values['phone']       = post_str('phone');
                // A text box sends Windows line breaks (\r\n). We keep plain \n, so a blank line is always "\n\n".
                $values['rules']       = str_replace(["\r\n", "\r"], "\n", post_str('rules'));

                // Step 3: check every field on the server. The form attributes (required, maxlength) can be removed in the browser.
                if ($values['description'] === '' || mb_strlen($values['description']) > 600) {
                    $errors['description'] = 'The description must be 1-600 characters.';
                }
                if ($values['rules'] === '' || mb_strlen($values['rules']) > 4000) {
                    $errors['rules'] = 'The rules must be 1-4000 characters. Join step 3 needs them.';
                }
                // validate_email() gives back an error text, or '' when the e-mail is fine.
                $emailError = validate_email($values['email']);
                if ($emailError !== '') {
                    $errors['email'] = $emailError;
                }
                // The phone number is optional. If it is filled, only digits, + - ( ) and spaces are allowed, 3-20 characters.
                if ($values['phone'] !== '' && preg_match('/^[0-9+\-() ]{3,20}$/', $values['phone']) !== 1) {
                    $errors['phone'] = 'The phone number may only have digits, spaces and + - ( ), 3-20 characters.';
                }

                // Step 4: no errors = save, then go back to the form with a message (Post, Redirect, Get).
                if (count($errors) === 0) {
                    $phone = $values['phone'];
                    if ($phone === '') {
                        $phone = null;
                    }
                    $settings->updateTexts($values['description'], $values['rules'], $values['email'], $phone);
                    flash_set('success', 'The site texts were saved.');
                    redirect_to(url('admin-site'));
                }
            }
        }

        $this->render('admin/site', ['title' => 'Admin: site texts', 'values' => $values, 'errors' => $errors]);
    }

    // =================================================================
    //   Users: the list of everybody who has an account, 12 on a page, with a search
    //   (the same pages as Explore: we ask for ONE MORE user than we show; if it exists there is a next page)
    // =================================================================
    public function users(): void
    {
        // Read the page number. It starts as 1 and only changes when the address holds a good number.
        $pg = 1;
        // ?? '1' means: when there is no pg in the address, use the text '1'.
        $pgFromAddress = $_GET['pg'] ?? '1';
        // && means "and also". ctype_digit is true when the text has digits only. A text longer than 4 characters is too big.
        if (is_string($pgFromAddress) && ctype_digit($pgFromAddress) && strlen($pgFromAddress) <= 4) {
            // (int) turns the text "3" into the number 3.
            $pg = (int)$pgFromAddress;
        }
        if ($pg < 1) {
            $pg = 1;
        }
        if ($pg > self::MAX_PAGE) {
            $pg = self::MAX_PAGE;
        }

        // The search words from the address (user input, so readSearch() checks them). An empty text means no search.
        $search = $this->readSearch();

        $perPage = self::USERS_PER_PAGE;
        $offset  = ($pg - 1) * $perPage;

        // Ask for one more user than we show. If it comes, there is a next page.
        $admin   = new AdminModel($this->db);
        $users   = $admin->listUsers($perPage + 1, $offset, $search);
        $hasNext = count($users) > $perPage;
        // array_slice keeps only the users we show. The extra one (only used to find out about the next page) is dropped.
        $users   = array_slice($users, 0, $perPage);

        // Do not offer a Next link that would lead back to the same maximum page.
        $atPageLimit = false;
        if ($pg === self::MAX_PAGE && $hasNext) {
            $atPageLimit = true;
        }

        // For every user we prepare short texts for the table: the status, the join date and e-mail confirmed.
        $rows = [];
        foreach ($users as $oneUser) {
            // Status: blocked for good, banned until a date, or active.
            if ((int)$oneUser['BannedNow'] === 1) {
                if ($oneUser['BannedUntil'] === null) {
                    $oneUser['StatusText'] = 'Blocked';
                } else {
                    $oneUser['StatusText'] = 'Banned until ' . date('j M Y', strtotime($oneUser['BannedUntil']));
                }
            } else {
                $oneUser['StatusText'] = 'Active';
            }

            // Joined: the date the account was made, like 24 Nov 2026.
            $oneUser['JoinedText'] = date('j M Y', strtotime($oneUser['CreatedAt']));

            // A user who never clicked the link in the e-mail has EmailVerifiedAt = NULL.
            if ($oneUser['EmailVerifiedAt'] === null) {
                $oneUser['ConfirmedText'] = 'No';
            } else {
                $oneUser['ConfirmedText'] = 'Yes';
            }

            $rows[] = $oneUser;
        }

        $this->render('admin/users', [
            'title'       => 'Admin: users',
            'rows'        => $rows,
            'pg'          => $pg,
            'hasNext'     => $hasNext,
            'atPageLimit' => $atPageLimit,
            'search'      => $search,
        ]);
    }

    // Read ?q=... from the address. It is user input, so it is checked. Anything wrong quietly becomes "" (no search).
    // (ExploreController has the same function for its search.)
    private function readSearch(): string
    {
        $fromAddress = $_GET['q'] ?? '';      // ?? '' means: no q in the address = an empty text
        // ?q[]=x gives a list, not text. ! means "not". We ignore it.
        if (!is_string($fromAddress)) {
            return '';
        }
        // trim cuts the spaces off the start and the end.
        $text = trim($fromAddress);
        // A text that is too long is ignored. mb_strlen counts letters like æ ø å as one character each.
        if (mb_strlen($text) > self::MAX_SEARCH) {
            return '';
        }
        return $text;
    }
}
