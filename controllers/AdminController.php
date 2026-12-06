<?php
/*
AdminController  =  the admin area (teacher requirement: a backend for the site owner, password protected with a session).
Only users with the role "admin" get here: index.php checks the role BEFORE this class is even created
(route access 'admin'). More admin tools (users, ban, posts, comments, reports) come step by step.

  index   the dashboard: what needs attention (open reports), the numbers of the site and what is on the front page now
  site    edit the site description, the rules and the contact information, and the list of pages (GET shows the form, POST saves it)
  infoPage  edit ONE legal page: Terms, Privacy, Cookies or Copyright (GET shows the form, POST saves it)
  faq     the questions of the FAQ page: the list, add a question, delete a question (GET shows, POST adds or deletes)
  faqEdit  edit ONE FAQ question (GET shows the form, POST saves it)
  users   the list of all users, 12 on a page, with a search
  user    ONE user: his details and the buttons ban for 7 days, block for good, unban and delete the user (GET shows, POST does it)
  posts   the list of all published posts, 12 on a page, with a search, and the button delete (GET shows, POST deletes)
  comments  the list of all comments (replies too), 12 on a page, with a search, and the button delete (GET shows, POST deletes)
  crafts  the list of the 29 crafts with the number of published posts in each (read only)
  challenges  list and delete challenges; challengeEdit creates or edits one
  styling  choose the look (main colour) and the name of the whole site (GET shows the form, POST saves)
  reports  the open reports of the members, the oldest first, 12 on a page (the list)
  report   ONE open report with the reported post or comment (GET shows it, POST keeps and closes it, or removes the post or comment and e-mails the maker why)
*/
class AdminController extends BaseController
{
    private const USERS_PER_PAGE = 12;     // The same page size as Explore.
    private const POSTS_PER_PAGE = 12;     // The same page size again, for the posts.
    private const COMMENTS_PER_PAGE = 12;  // And again for the comments.
    private const REPORTS_PER_PAGE = 12;   // And again for the reports.
    private const MAX_WHY        = 500;    // The longest reason the admin can write for the maker.
    private const MAX_PAGE_TITLE = 80;     // The longest title of a legal page (the column holds 80).
    private const MAX_PAGE_BODY  = 8000;   // The longest text of a legal page.
    private const MAX_QUESTION   = 200;    // The longest FAQ question (the column holds 200).
    private const MAX_ANSWER     = 2000;   // The longest FAQ answer.
    private const MAX_FAQ_ITEMS  = 50;     // The most questions: the list stays one short page.
    private const MAX_FAQ_NUMBER = 999;    // The highest position number an admin may type.
    private const MAX_PAGE       = 9999;   // Limits the OFFSET used by a page number from the address.
    private const MAX_SEARCH     = 50;     // The most characters a search may have.
    private const BAN_DAYS       = 7;      // "Ban" lasts 7 days. "Block" has no end.
    private const MAX_SITE_NAME  = 30;     // The longest site name (the column holds 60, but a long name does not fit in the header).
    private const MAX_CHALLENGE_NAME = 80; // The longest challenge theme.
    private const MAX_CHALLENGE_TEXT = 1000; // The longest challenge description.

    public function index(): void
    {
        // The model counts members, posts and reports. The controller only hands the numbers to the view.
        $admin   = new AdminModel($this->db);
        $numbers = $admin->dashboardNumbers();

        // The oldest 5 open reports, for the "Needs your attention" box. The button under them leads to all of them.
        $openRows    = $admin->listOpenReports(5, 0);
        $openReports = $this->reportRowsForView($openRows);

        // What is on the front page NOW. These are the same PostModel methods the front page uses, so the admin sees exactly what visitors see.
        // Nobody chooses these posts: the SQL views hot_posts, sticky_posts and maker_of_the_week do (see sql/03_views_triggers.sql).
        $posts   = new PostModel($this->db);
        $maker   = $posts->makerOfTheWeek();   // one row, or null when nobody has likes or saves this week
        $coolest = $posts->coolest();          // up to 4 posts with the most likes this week
        $hot     = $posts->hot(4);             // the 4 posts at the top of the hot feed

        // The small photo card wants the maker's name in a field called AuthorUsername. The maker row calls it Username, so we copy it.
        if ($maker !== null) {
            $maker['AuthorUsername'] = $maker['Username'];
        }

        $this->render('admin/index', [
            'title'   => 'Admin area',
            'numbers' => $numbers,
            'openReports' => $openReports,
            'maker'   => $maker,
            'coolest' => $coolest,
            'hot'     => $hot,
        ]);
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

        // Read all four legal pages in one query, then put them in the order of the slug list.
        $infoPages = new InfoPageModel($this->db);
        $rows = $infoPages->listPages();
        $pagesBySlug = [];
        foreach ($rows as $oneRow) {
            $pagesBySlug[$oneRow['PageSlug']] = $oneRow;
        }
        $legalPages = [];
        foreach (InfoPageModel::SLUGS as $oneSlug) {
            if (isset($pagesBySlug[$oneSlug])) {
                $legalPages[] = $pagesBySlug[$oneSlug];
            }
        }

        $this->render('admin/site', ['title' => 'Admin: site info and pages', 'values' => $values, 'errors' => $errors, 'legalPages' => $legalPages]);
    }

    // =================================================================
    //   One legal page (Terms, Privacy, Cookies, Copyright): the admin edits its title and its text
    // =================================================================
    public function infoPage(): void
    {
        // The name comes from the address, so the model checks it against its own list of four names.
        $slug = '';
        if (isset($_GET['slug']) && is_string($_GET['slug'])) {
            $slug = $_GET['slug'];
        }

        $infoPages = new InfoPageModel($this->db);
        $saved     = $infoPages->find($slug);

        // Not one of the four pages (or the row is missing): back to the list with a message.
        if ($saved === null) {
            flash_set('error', 'That page does not exist.');
            redirect_to(url('admin-site'));
        }

        $errors = [];

        // The form starts with the saved title and text.
        $values = [
            'title' => $saved['PageTitle'],
            'body'  => $saved['PageBody'],
        ];

        if (is_post()) {
            // Step 1: is the form really from our own page? (CSRF token)
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Step 2: read the fields. A text box sends Windows line breaks (\r\n). We keep plain \n, so a blank line is always "\n\n".
                $values['title'] = post_str('title');
                $values['body']  = str_replace(["\r\n", "\r"], "\n", post_str('body'));

                // Step 3: check on the server (the form attributes can be removed in the browser).
                if ($values['title'] === '' || mb_strlen($values['title']) > self::MAX_PAGE_TITLE) {
                    $errors['title'] = 'The title must be 1-' . self::MAX_PAGE_TITLE . ' characters.';
                }
                if ($values['body'] === '' || mb_strlen($values['body']) > self::MAX_PAGE_BODY) {
                    $errors['body'] = 'The text must be 1-' . self::MAX_PAGE_BODY . ' characters.';
                }

                // Step 4: no errors = save, then show the form again with a message (Post, Redirect, Get).
                if (count($errors) === 0) {
                    $infoPages->update($slug, $values['title'], $values['body']);
                    flash_set('success', 'The page was saved.');
                    redirect_to(url('admin-page', ['slug' => $slug]));
                }
            }
        }

        $this->render('admin/info_page', [
            'title'  => 'Admin: ' . $saved['PageTitle'],
            'slug'   => $slug,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    // =================================================================
    //   FAQ: the list of questions, with a form to add one and a Delete button on each
    // =================================================================
    public function faq(): void
    {
        $faq    = new FaqModel($this->db);
        $errors = [];

        // What the admin typed in the "add" form (it is shown again when something is wrong).
        $values = ['question' => '', 'answer' => ''];

        if (is_post()) {
            // Step 1: is the form really from our own page? (CSRF token)
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Step 2: which form was sent? The hidden field "action" says add or delete. Anything else is refused.
                $action = post_str('action');

                if ($action === 'delete') {
                    // The id comes from the form, so it is checked: digits only, and not too long for an id.
                    $idFromForm = post_str('id');
                    $faqId      = 0;
                    if (ctype_digit($idFromForm) && strlen($idFromForm) <= 9) {
                        // (int) turns the text "3" into the number 3.
                        $faqId = (int)$idFromForm;
                    }

                    $target = $faq->find($faqId);
                    if ($target === null) {
                        flash_set('error', 'That question no longer exists.');
                    } else {
                        $faq->delete($faqId);
                        flash_set('success', 'The question was deleted.');
                    }
                    redirect_to(url('admin-faq'));
                } elseif ($action === 'add') {
                    $values['question'] = post_str('question');
                    $values['answer']   = str_replace(["\r\n", "\r"], "\n", post_str('answer'));

                    if ($values['question'] === '' || mb_strlen($values['question']) > self::MAX_QUESTION) {
                        $errors['question'] = 'The question must be 1-' . self::MAX_QUESTION . ' characters.';
                    }
                    if ($values['answer'] === '' || mb_strlen($values['answer']) > self::MAX_ANSWER) {
                        $errors['answer'] = 'The answer must be 1-' . self::MAX_ANSWER . ' characters.';
                    }
                    if ($faq->countAll() >= self::MAX_FAQ_ITEMS) {
                        $errors['form'] = 'There are already ' . self::MAX_FAQ_ITEMS . ' questions. Delete one first.';
                    }

                    // No errors: save at the end of the list, show a message and go back to the list.
                    if (count($errors) === 0) {
                        $position = $faq->nextOrder();
                        // At 999, share the last position. The new question's higher id keeps it last.
                        if ($position > self::MAX_FAQ_NUMBER) {
                            $position = self::MAX_FAQ_NUMBER;
                        }
                        $faq->create($values['question'], $values['answer'], $position);
                        flash_set('success', 'The question was added at the end of the list.');
                        redirect_to(url('admin-faq'));
                    }
                } else {
                    $errors['form'] = 'Please use one of the buttons on the page.';
                }
            }
        }

        $this->render('admin/faq', [
            'title'  => 'Admin: FAQ',
            'items'  => $faq->listAll(),
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    // ONE FAQ question: the admin changes the question, the answer and the position in the list.
    public function faqEdit(): void
    {
        // The id comes from the address, so it is checked: digits only, and not too long for an id.
        $faqId      = 0;
        $idFromAddr = $_GET['id'] ?? '';
        // ?? '' means: when there is no id in the address, use an empty text. is_string: it could also be a list (?id[]=1).
        if (is_string($idFromAddr) && ctype_digit($idFromAddr) && strlen($idFromAddr) <= 9) {
            $faqId = (int)$idFromAddr;
        }

        $faq   = new FaqModel($this->db);
        $saved = $faq->find($faqId);

        // Not found (a wrong number, or it was deleted a second ago): back to the list with a message.
        if ($saved === null) {
            flash_set('error', 'That question no longer exists.');
            redirect_to(url('admin-faq'));
        }

        $errors = [];

        // The form starts with the saved texts.
        $values = [
            'question' => $saved['Question'],
            'answer'   => $saved['Answer'],
            'position' => (string)$saved['SortOrder'],
        ];

        if (is_post()) {
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                $values['question'] = post_str('question');
                $values['answer']   = str_replace(["\r\n", "\r"], "\n", post_str('answer'));
                $values['position'] = post_str('position');

                if ($values['question'] === '' || mb_strlen($values['question']) > self::MAX_QUESTION) {
                    $errors['question'] = 'The question must be 1-' . self::MAX_QUESTION . ' characters.';
                }
                if ($values['answer'] === '' || mb_strlen($values['answer']) > self::MAX_ANSWER) {
                    $errors['answer'] = 'The answer must be 1-' . self::MAX_ANSWER . ' characters.';
                }
                // The position is a whole number from 1 to 999. ctype_digit says "only digits"; the length check keeps the number small.
                $position = 0;
                if (ctype_digit($values['position']) && strlen($values['position']) <= 3) {
                    $position = (int)$values['position'];
                }
                if ($position < 1 || $position > self::MAX_FAQ_NUMBER) {
                    $errors['position'] = 'The position must be a number from 1 to ' . self::MAX_FAQ_NUMBER . '.';
                }

                if (count($errors) === 0) {
                    $faq->update($faqId, $values['question'], $values['answer'], $position);
                    flash_set('success', 'The question was saved.');
                    redirect_to(url('admin-faq'));
                }
            }
        }

        $this->render('admin/faq_edit', [
            'title'  => 'Admin: edit a question',
            'faqId'  => $faqId,
            'values' => $values,
            'errors' => $errors,
        ]);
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

    // =================================================================
    //   One user: details and the buttons ban / block / unban
    //   The steps follow the FigJam flow "Users": the page, the check "not yourself", Are you sure? (in the view), save, show a message.
    // =================================================================
    public function user(): void
    {
        // Step 1: read the id from the address. It must be a whole number, and the user must exist.
        $userId = 0;
        // ?? '' means: when there is no id in the address, use an empty text.
        $idFromAddress = $_GET['id'] ?? '';
        // ctype_digit is true when the text has digits only. A text longer than 9 characters is too big for an id.
        if (is_string($idFromAddress) && ctype_digit($idFromAddress) && strlen($idFromAddress) <= 9) {
            // (int) turns the text "3" into the number 3.
            $userId = (int)$idFromAddress;
        }

        $admin  = new AdminModel($this->db);
        $target = $admin->findUser($userId);
        if ($target === null) {
            $this->notFound();
            return;
        }

        // Step 2: is this me? An admin can NEVER ban or block himself, so he can never lock himself out.
        // (int) makes both ids whole numbers, so === compares them correctly.
        $isMe = false;
        if ((int)$target['UserID'] === (int)$this->user['UserID']) {
            $isMe = true;
        }

        $error = '';
        // $why = the reason the admin typed (the member reads it in an e-mail). $confirmAction = which confirmation form to show.
        $why           = '';
        $confirmAction = '';

        if (is_post()) {
            // The check "not yourself" comes FIRST, before anything else. The buttons are also hidden in the view, but the server decides.
            if ($isMe) {
                $error = 'You cannot do this to yourself.';
            } elseif (!csrf_check()) {
                // Is the form really from our own page? (CSRF token)
                $error = 'The form expired. Please try again.';
            } else {
                $action = post_str('action');
                $why    = post_str('why');

                // Which buttons make sense for this user right now? The same rules as the view, checked again here.
                $isBanned  = ((int)$target['BannedNow'] === 1);
                $isBlocked = ($isBanned && $target['BannedUntil'] === null);

                // For a ban and a block the admin must write why. $whyOk is true when the reason is there and not too long.
                $whyOk = true;
                if ($why === '' || mb_strlen($why) > self::MAX_WHY) {
                    $whyOk = false;
                }
                $whyError = 'Please write why (up to ' . self::MAX_WHY . ' characters). @' . $target['Username'] . ' will read it in an e-mail.';

                if ($action === 'ban' && !$isBanned) {
                    if (!$whyOk) {
                        // Show the same question again, with what was typed.
                        $error         = $whyError;
                        $confirmAction = 'ban';
                    } else {
                        $admin->banForDays((int)$target['UserID'], self::BAN_DAYS);
                        $sent = send_account_status_email($target['Email'], $target['Username'], 'ban', self::BAN_DAYS, $why);
                        $this->statusChanged($target, 'is banned for ' . self::BAN_DAYS . ' days', $sent);
                    }
                } elseif ($action === 'block' && !$isBlocked) {
                    if (!$whyOk) {
                        $error         = $whyError;
                        $confirmAction = 'block';
                    } else {
                        $admin->blockForGood((int)$target['UserID']);
                        $sent = send_account_status_email($target['Email'], $target['Username'], 'block', 0, $why);
                        $this->statusChanged($target, 'is blocked for good', $sent);
                    }
                } elseif ($action === 'unban' && $isBanned) {
                    $admin->unban((int)$target['UserID']);
                    $sent = send_account_status_email($target['Email'], $target['Username'], 'unban', 0, '');
                    $this->statusChanged($target, 'can log in again', $sent);
                } elseif ($action === 'delete') {
                    // Delete the user for good. An admin account is never deleted here (the same rule as "Delete my account").
                    if ($target['RoleName'] === 'admin') {
                        $error = 'An admin account cannot be deleted here.';
                    } else {
                        $this->deleteTheUser($target);
                    }
                } else {
                    // An unknown action, or one that does not fit (for example "ban" for someone who is already banned).
                    $error = 'That did not work. The page may be old: look at the status and try again.';
                }
            }
        }

        // An action link opens this page again and asks for confirmation (and, for ban and block, for the reason).
        if (!is_post() && isset($_GET['confirm'])) {
            $requestedAction = $_GET['confirm'];
            // Only our four action names may be shown in the confirmation form.
            if (is_string($requestedAction) && in_array($requestedAction, ['ban', 'block', 'unban', 'delete'], true)) {
                $confirmAction = $requestedAction;
            } else {
                $error = 'That action is not available.';
            }
        }

        // The status text, like on the list: blocked for good, banned until a date, or active.
        $statusText = 'Active';
        if ((int)$target['BannedNow'] === 1) {
            if ($target['BannedUntil'] === null) {
                $statusText = 'Blocked for good';
            } else {
                $statusText = 'Banned until ' . date('j M Y H:i', strtotime($target['BannedUntil']));
            }
        }

        $this->render('admin/user', [
            'title'         => 'Admin: ' . $target['Username'],
            'target'        => $target,
            'isMe'          => $isMe,
            'statusText'    => $statusText,
            'joined'        => date('j M Y', strtotime($target['CreatedAt'])),
            'banDays'       => self::BAN_DAYS,
            'error'         => $error,
            'confirmAction' => $confirmAction,
            'why'           => $why,
            'maxWhy'        => self::MAX_WHY,
        ]);
    }

    // Delete ONE member for good (the admin pressed "Yes, delete"). This function never comes back: it redirects to the list of users.
    // It does the same as "Delete my account" (AccountController): first the names of the picture files, then the database rows,
    // then the files. The database removes the posts, comments, likes, follows, notifications and tokens of the member by itself (ON DELETE CASCADE).
    private function deleteTheUser(array $target): void
    {
        $userId = (int)$target['UserID'];

        // Step 1: the names of the picture files (the pictures of the posts and the profile photo). We ask BEFORE the rows are gone.
        $posts = new PostModel($this->db);
        $files = $posts->imageFilesOfUser($userId);
        if ($target['AvatarFile'] !== null) {
            $files[] = $target['AvatarFile'];
        }

        // Step 2: delete the member row. The rest goes with it.
        $users = new UserModel($this->db);
        $users->deleteUser($userId);

        // Step 3: now delete the picture files from the disk.
        $uploader = new ImageUploader(ROOT_PATH . '/uploads');
        $uploader->deleteMany($files);

        flash_set('success', '@' . $target['Username'] . ' and everything they made were deleted.');
        redirect_to(url('admin-users'));
    }

    // After a ban, block or unban: say what was done, say whether the e-mail went out, and go back to the page of the user.
    // $doneText = for example "is banned for 7 days". This function never comes back (redirect_to ends the page).
    private function statusChanged(array $target, string $doneText, bool $sent): void
    {
        if ($sent) {
            flash_set('success', '@' . $target['Username'] . ' ' . $doneText . ' and got an e-mail.');
        } else {
            flash_set('warning', '@' . $target['Username'] . ' ' . $doneText . ', but the e-mail could not be sent. Please write to the user by hand.');
        }
        redirect_to(url('admin-user', ['id' => $target['UserID']]));
    }

    // =================================================================
    //   Posts: every published post, 12 on a page, with a search and a Delete button
    //   GET shows the list. POST deletes ONE post and comes back to the same page of the list.
    //   Deleting uses PostModel::delete() (the same code the maker's own Delete button uses): it returns the picture file names,
    //   and we delete the files AFTER the database rows are gone, so a post never points at a missing picture.
    // =================================================================
    public function posts(): void
    {
        // The page number and the search words come from the address, so they are checked first.
        $pg     = $this->readPage();
        $search = $this->readSearch();

        // The address of THIS list page, with the same search words and page number. The delete forms send to it,
        // so after a delete the admin is back on the same page and not on page 1.
        $listParams = [];
        if ($search !== '') {
            $listParams['q'] = $search;
        }
        if ($pg > 1) {
            $listParams['pg'] = $pg;
        }

        $admin = new AdminModel($this->db);

        if (is_post()) {
            if (!csrf_check()) {
                // Is the form really from our own page? (CSRF token)
                flash_set('error', 'The form expired. Please try again.');
            } else {
                // The id of the post comes from the form, so it is checked: digits only, and not too long for an id.
                $postId = 0;
                $idFromForm = post_str('id');
                // && means "and also".
                if (ctype_digit($idFromForm) && strlen($idFromForm) <= 9) {
                    // (int) turns the text "3" into the number 3.
                    $postId = (int)$idFromForm;
                }

                $target = $admin->findPost($postId);
                if ($target === null) {
                    // For example the maker deleted the post a second ago, or this page was old.
                    flash_set('error', 'That post no longer exists.');
                } else {
                    // 1) The database rows go first (in a transaction). We get the picture file names back.
                    $posts = new PostModel($this->db);
                    $files = $posts->delete($postId);
                    // 2) Only now the picture files are deleted from the disk.
                    $uploader = new ImageUploader(ROOT_PATH . '/uploads');
                    $uploader->deleteMany($files);

                    flash_set('success', 'The post “' . $target['PostTitle'] . '” by @' . $target['Username'] . ' was deleted.');
                }
            }
            // Post, Redirect, Get: show the list again, so a refresh of the browser cannot send the delete a second time.
            redirect_to(url('admin-posts', $listParams));
        }

        $perPage = self::POSTS_PER_PAGE;
        $offset  = ($pg - 1) * $perPage;

        // Ask for one more post than we show. If it comes, there is a next page.
        $rows    = $admin->listPosts($perPage + 1, $offset, $search);
        $hasNext = count($rows) > $perPage;
        // array_slice keeps only the posts we show. The extra one (only used to find out about the next page) is dropped.
        $rows    = array_slice($rows, 0, $perPage);

        // Do not offer a Next link that would lead back to the same maximum page.
        $atPageLimit = false;
        if ($pg === self::MAX_PAGE && $hasNext) {
            $atPageLimit = true;
        }

        // The short date text for the table, like 24 Nov 2026.
        $shown = [];
        foreach ($rows as $onePost) {
            $onePost['PublishedText'] = date('j M Y', strtotime($onePost['UploadedAt']));
            $shown[] = $onePost;
        }

        $this->render('admin/posts', [
            'title'       => 'Admin: posts',
            'rows'        => $shown,
            'pg'          => $pg,
            'hasNext'     => $hasNext,
            'atPageLimit' => $atPageLimit,
            'search'      => $search,
            'listParams'  => $listParams,
        ]);
    }

    // =================================================================
    //   Comments: every comment (replies too), 12 on a page, with a search and a Delete button
    //   GET shows the list. POST deletes ONE comment and comes back to the same page of the list.
    //   Deleting uses CommentModel::delete() (the same code the writer's own Delete button uses).
    //   The database removes the replies, the likes, the reports and the notifications of that comment by itself (ON DELETE CASCADE).
    // =================================================================
    public function comments(): void
    {
        // The page number and the search words come from the address, so they are checked first.
        $pg     = $this->readPage();
        $search = $this->readSearch();

        // The address of THIS list page, with the same search words and page number. The delete forms send to it,
        // so after a delete the admin is back on the same page and not on page 1.
        $listParams = [];
        if ($search !== '') {
            $listParams['q'] = $search;
        }
        if ($pg > 1) {
            $listParams['pg'] = $pg;
        }

        $admin = new AdminModel($this->db);

        if (is_post()) {
            if (!csrf_check()) {
                // Is the form really from our own page? (CSRF token)
                flash_set('error', 'The form expired. Please try again.');
            } else {
                // The id of the comment comes from the form, so it is checked: digits only, and not too long for an id.
                $commentId = 0;
                $idFromForm = post_str('id');
                // && means "and also".
                if (ctype_digit($idFromForm) && strlen($idFromForm) <= 9) {
                    // (int) turns the text "3" into the number 3.
                    $commentId = (int)$idFromForm;
                }

                $target = $admin->findComment($commentId);
                if ($target === null) {
                    // For example the writer deleted the comment a second ago, or this page was old.
                    flash_set('error', 'That comment no longer exists.');
                } else {
                    // One DELETE. The replies and everything that points to this comment go with it.
                    $comments = new CommentModel($this->db);
                    $comments->delete($commentId);

                    flash_set('success', 'The comment by @' . $target['Username'] . ' was deleted, with its replies.');
                }
            }
            // Post, Redirect, Get: show the list again, so a refresh of the browser cannot send the delete a second time.
            redirect_to(url('admin-comments', $listParams));
        }

        $perPage = self::COMMENTS_PER_PAGE;
        $offset  = ($pg - 1) * $perPage;

        // Ask for one more comment than we show. If it comes, there is a next page.
        $rows    = $admin->listComments($perPage + 1, $offset, $search);
        $hasNext = count($rows) > $perPage;
        // array_slice keeps only the comments we show. The extra one (only used to find out about the next page) is dropped.
        $rows    = array_slice($rows, 0, $perPage);

        // Do not offer a Next link that would lead back to the same maximum page.
        $atPageLimit = false;
        if ($pg === self::MAX_PAGE && $hasNext) {
            $atPageLimit = true;
        }

        // Texts for the table: the date like 24 Nov 2026, and a short start of the comment (a comment can have 1000 characters).
        $shown = [];
        foreach ($rows as $oneComment) {
            $oneComment['WrittenText'] = date('j M Y', strtotime($oneComment['CreatedAt']));

            // The list shows plain words, not the formatting marks saved with a comment.
            $text = plain_formatted_text($oneComment['CommentText']);
            // mb_strlen counts characters (not bytes), so æ, ø and å count as one each.
            if (mb_strlen($text) > 140) {
                $text = mb_substr($text, 0, 140) . '…';
            }
            $oneComment['ShortText'] = $text;

            $shown[] = $oneComment;
        }

        $this->render('admin/comments', [
            'title'       => 'Admin: comments',
            'rows'        => $shown,
            'pg'          => $pg,
            'hasNext'     => $hasNext,
            'atPageLimit' => $atPageLimit,
            'search'      => $search,
            'listParams'  => $listParams,
        ]);
    }

    // =================================================================
    //   Reports: the open reports of the members, the oldest first, 12 on a page.
    //   A report is about ONE post, ONE comment or ONE profile. The admin opens a report to read it (see report() below).
    // =================================================================
    public function reports(): void
    {
        // The page number comes from the address, so it is checked first (readPage gives 1 when it is wrong).
        $pg      = $this->readPage();
        $perPage = self::REPORTS_PER_PAGE;
        $offset  = ($pg - 1) * $perPage;

        $admin = new AdminModel($this->db);

        // Ask for one more report than we show. If it comes, there is a next page.
        $rows    = $admin->listOpenReports($perPage + 1, $offset);
        $hasNext = count($rows) > $perPage;
        // array_slice keeps only the reports we show. The extra one (only used to find out about the next page) is dropped.
        $rows    = array_slice($rows, 0, $perPage);

        // Do not offer a Next link that would lead back to the same maximum page.
        $atPageLimit = false;
        if ($pg === self::MAX_PAGE && $hasNext) {
            $atPageLimit = true;
        }

        // The texts for the list: what kind of thing it is, a short text of it, the date and a short reason.
        $shown = $this->reportRowsForView($rows);

        $this->render('admin/reports', [
            'title'       => 'Admin: reports',
            'rows'        => $shown,
            'pg'          => $pg,
            'hasNext'     => $hasNext,
            'atPageLimit' => $atPageLimit,
        ]);
    }

    // ONE open report. GET shows it: the reason, who reported it and the post, comment or profile it is about.
    // POST has two buttons: "keep" (close the report, nothing is removed) and "remove" (delete the post or comment and e-mail the maker why).
    public function report(): void
    {
        // The id comes from the address, so it is checked: digits only, and not too long for an id.
        $reportId   = 0;
        $idFromAddr = $_GET['id'] ?? '';
        // ?? '' means: when there is no id in the address, use an empty text. is_string: it could also be a list (?id[]=1).
        if (is_string($idFromAddr) && ctype_digit($idFromAddr) && strlen($idFromAddr) <= 9) {
            // (int) turns the text "3" into the number 3.
            $reportId = (int)$idFromAddr;
        }

        $admin  = new AdminModel($this->db);
        $report = $admin->findOpenReport($reportId);

        // Not found, or somebody closed it a moment ago: back to the list with a message.
        if ($report === null) {
            flash_set('error', 'That report no longer exists, or it was already handled.');
            redirect_to(url('admin-reports'));
        }

        $errors = [];
        $why    = '';

        if (is_post()) {
            // Step 1: is the form really from our own page? (CSRF token)
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Step 2: which button was pressed? The value comes from the form, so it is checked against the two we know.
                $action = post_str('action');

                if ($action === 'keep') {
                    // Keep: close the report, remove nothing.
                    $closed = $admin->closeReportKept((int)$report['ReportID'], (int)$this->user['UserID']);
                    if ($closed) {
                        flash_set('success', 'The report was closed. Nothing was removed.');
                    } else {
                        flash_set('error', 'That report was already handled.');
                    }
                    redirect_to(url('admin-reports'));
                } elseif ($action === 'remove') {
                    // Remove: the admin must write why, because the maker gets it in an e-mail.
                    $why = post_str('why');
                    if ($report['PostID'] === null && $report['CommentID'] === null) {
                        // A report about a profile has nothing to remove. (The page has no such button, but a form can be changed in the browser.)
                        // This message goes in the red box at the top of the decision card (a profile report has no reason box to put it under).
                        $errors['form'] = 'A profile cannot be removed here. Open the user to ban or block.';
                    } elseif ($why === '') {
                        $errors['why'] = 'Please write why. The maker will read it in an e-mail.';
                    } elseif (mb_strlen($why) > self::MAX_WHY) {
                        $errors['why'] = 'Please keep it to ' . self::MAX_WHY . ' characters or fewer.';
                    } else {
                        // No errors: delete, send the e-mail, show a message and go back to the list. This function never comes back.
                        $this->removeReported($report, $why);
                    }
                } else {
                    $errors['form'] = 'Please use one of the two buttons.';
                }
            }
        }

        $this->render('admin/report', [
            'title'  => 'Admin: report',
            'report' => $report,
            'why'    => $why,
            'errors' => $errors,
        ]);
    }

    // Remove the reported post or comment, e-mail the maker the reason, and go back to the list of reports.
    // The database removes the reports about it (and a comment's replies) by itself (ON DELETE CASCADE).
    private function removeReported(array $report, string $why): void
    {
        $makerName  = $report['MakerName'];
        $makerEmail = $report['MakerEmail'];

        if ($report['PostID'] !== null) {
            $kind = 'post';
            $what = 'your post “' . $report['PostTitle'] . '”';

            // 1) The database rows go first (in a transaction). We get the picture file names back.
            $posts = new PostModel($this->db);
            $files = $posts->delete((int)$report['PostID']);
            // 2) Only now the picture files are deleted from the disk.
            $uploader = new ImageUploader(ROOT_PATH . '/uploads');
            $uploader->deleteMany($files);
        } else {
            $kind = 'comment';
            $commentText = plain_formatted_text($report['CommentText']);
            $what = 'your comment “' . $this->shorten($commentText, 80) . '”';

            // One DELETE. The replies and everything that points to this comment go with it.
            $comments = new CommentModel($this->db);
            $comments->delete((int)$report['CommentID']);
        }

        // The maker is told AFTER the removal worked. If the e-mail fails, the admin hears it and can write to the maker by hand.
        $sent = send_content_removed_email($makerEmail, $makerName, $kind, $what, $why);
        if ($sent) {
            flash_set('success', 'The ' . $kind . ' was removed and @' . $makerName . ' got an e-mail with your reason.');
        } else {
            flash_set('warning', 'The ' . $kind . ' was removed, but the e-mail to @' . $makerName . ' could not be sent.');
        }
        redirect_to(url('admin-reports'));
    }

    // Gives every report row the words the pages need: Kind (Post, Comment or Profile), ThingText (what was reported, short),
    // ShortReason and ReportedText (the date). The dashboard and the Reports list both use it, so the words are made in ONE place.
    private function reportRowsForView(array $rows): array
    {
        $shown = [];
        foreach ($rows as $oneReport) {
            $oneReport['ReportedText'] = date('j M Y', strtotime($oneReport['CreatedAt']));
            $oneReport['ShortReason']  = $this->shorten($oneReport['Reason'], 100);

            if ($oneReport['PostID'] !== null) {
                $oneReport['Kind']      = 'Post';
                $oneReport['ThingText'] = $oneReport['PostTitle'];
            } elseif ($oneReport['CommentID'] !== null) {
                $oneReport['Kind']      = 'Comment';
                $commentText = plain_formatted_text($oneReport['CommentText']);
                $oneReport['ThingText'] = $this->shorten($commentText, 100);
            } else {
                $oneReport['Kind']      = 'Profile';
                $oneReport['ThingText'] = '@' . $oneReport['MakerName'];
            }

            $shown[] = $oneReport;
        }
        return $shown;
    }

    // The first characters of a text, with … at the end when it was cut. (mb_ = counts characters, not bytes, so æ, ø and å count as one each.)
    private function shorten(string $text, int $max): string
    {
        if (mb_strlen($text) > $max) {
            return mb_substr($text, 0, $max) . '…';
        }
        return $text;
    }

    // =================================================================
    //   Crafts: the fixed list of crafts with the number of published posts in each. Only a list: nothing can be changed here.
    //   (The 29 crafts are made by the SQL script. Adding or renaming one is a change in SQL, a known limit.)
    // =================================================================
    public function crafts(): void
    {
        // The model reads the crafts and counts their posts. The controller only hands the list to the view.
        $admin  = new AdminModel($this->db);
        $crafts = $admin->listCrafts();

        $this->render('admin/crafts', ['title' => 'Admin: crafts', 'crafts' => $crafts]);
    }

    // =================================================================
    //   Challenges: list them, or delete one after confirmation.
    // =================================================================
    public function challenges(): void
    {
        $challenges = new ChallengeModel($this->db);

        if (is_post()) {
            // A CSRF token proves the form came from this site.
            if (!csrf_check()) {
                flash_set('error', 'The form expired. Please try again.');
                redirect_to(url('admin-challenges'));
            }

            // Only a valid id may be used to find the challenge to delete.
            $idFromForm = post_str('id');
            $challengeId = 0;
            if (ctype_digit($idFromForm) && strlen($idFromForm) <= 9) {
                $challengeId = (int)$idFromForm;
            }
            $target = $challenges->find($challengeId);
            if ($target === null) {
                flash_set('error', 'That challenge no longer exists.');
            } else {
                $challenges->delete($challengeId);
                flash_set('success', 'The challenge was deleted. The posts stay, they are just not entries any more.');
            }
            redirect_to(url('admin-challenges'));
        }

        $this->render('admin/challenges', [
            'title' => 'Admin: challenges',
            'challenges' => $challenges->listAll(),
        ]);
    }

    // Show a confirmation page when the dialog cannot open, without deleting anything yet.
    public function confirmDeleteChallenge(): void
    {
        $challengeId = 0;
        if (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) && strlen($_GET['id']) <= 9) {
            $challengeId = (int)$_GET['id'];
        }
        $challenges = new ChallengeModel($this->db);
        $challenge = $challenges->find($challengeId);
        if ($challenge === null) {
            $this->notFound();
            return;
        }
        $this->render('admin/challenge_delete', [
            'title' => 'Admin: delete challenge',
            'challenge' => $challenge,
        ]);
    }

    // One form creates a challenge or edits the one named by its id.
    public function challengeEdit(): void
    {
        $challenges = new ChallengeModel($this->db);
        $challengeId = 0;
        $saved = null;

        // An id in the address must be digits and belong to an existing challenge.
        if (isset($_GET['id'])) {
            $idFromAddress = $_GET['id'];
            if (is_string($idFromAddress) && ctype_digit($idFromAddress) && strlen($idFromAddress) <= 9) {
                $challengeId = (int)$idFromAddress;
            }
            $saved = $challenges->find($challengeId);
            if ($saved === null) {
                flash_set('error', 'That challenge no longer exists.');
                redirect_to(url('admin-challenges'));
            }
        }

        // A new challenge starts today and ends six days later; an edit starts with saved values.
        $errors = [];
        $values = [
            'name' => '',
            'text' => '',
            'start' => date('Y-m-d'),
            'end' => date('Y-m-d', strtotime('+6 days')),
        ];
        if ($saved !== null) {
            $values['name'] = $saved['ChallengeName'];
            $values['text'] = $saved['Description'];
            $values['start'] = $saved['StartDate'];
            $values['end'] = $saved['EndDate'];
        }

        if (is_post()) {
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Read the submitted text and use the same line breaks on every system.
                $values['name'] = post_str('name');
                $values['text'] = str_replace(["\r\n", "\r"], "\n", post_str('text'));
                $values['start'] = post_str('start');
                $values['end'] = post_str('end');

                // Check the lengths in PHP, not only in the browser.
                if ($values['name'] === '' || mb_strlen($values['name']) > self::MAX_CHALLENGE_NAME) {
                    $errors['name'] = 'The theme must be 1-' . self::MAX_CHALLENGE_NAME . ' characters.';
                }
                if ($values['text'] === '' || mb_strlen($values['text']) > self::MAX_CHALLENGE_TEXT) {
                    $errors['text'] = 'The text must be 1-' . self::MAX_CHALLENGE_TEXT . ' characters.';
                }

                // Both dates must be real and ordered, with no overlap with another challenge.
                $startOk = $this->isRealDate($values['start']);
                $endOk = $this->isRealDate($values['end']);
                if (!$startOk) {
                    $errors['start'] = 'Please choose a real start date.';
                }
                if (!$endOk) {
                    $errors['end'] = 'Please choose a real end date.';
                }
                if ($startOk && $endOk && $values['end'] < $values['start']) {
                    $errors['end'] = 'The end date cannot be before the start date.';
                }
                if ($startOk && $endOk && !isset($errors['end'])) {
                    if ($challenges->overlaps($values['start'], $values['end'], $challengeId)) {
                        $errors['end'] = 'Another challenge already runs on some of these days. Only one challenge can run at a time.';
                    }
                }

                // Save only when every check passed, then redirect so refresh does not save again.
                if (count($errors) === 0) {
                    if ($saved === null) {
                        $challenges->create((int)$this->user['UserID'], $values['name'], $values['text'], $values['start'], $values['end']);
                        flash_set('success', 'The challenge was made.');
                    } else {
                        $challenges->update($challengeId, $values['name'], $values['text'], $values['start'], $values['end']);
                        flash_set('success', 'The challenge was saved.');
                    }
                    redirect_to(url('admin-challenges'));
                }
            }
        }

        $title = 'Admin: new challenge';
        if ($saved !== null) {
            $title = 'Admin: edit a challenge';
        }
        $this->render('admin/challenge_edit', [
            'title' => $title,
            'challengeId' => $challengeId,
            'isNew' => $saved === null,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    // PHP corrects impossible dates, so check that the result still matches what was typed.
    private function isRealDate(string $text): bool
    {
        $date = DateTime::createFromFormat('Y-m-d', $text);
        if ($date === false) {
            return false;
        }
        if ($date->format('Y-m-d') !== $text) {
            return false;
        }
        return true;
    }

    // =================================================================
    //   Styling: the admin chooses ONE look from a fixed list (the main colour of the whole site) and types the site name.
    //   GET shows the form, POST saves both. Only a name from SiteSettingModel::LOOKS is ever saved as the look.
    //   If anything is wrong NOTHING is saved (the look and the name belong to the same form).
    // =================================================================
    public function styling(): void
    {
        $settings = new SiteSettingModel($this->db);

        // No settings row = nothing to change. Say so and go back to the dashboard (the same as the site texts page).
        $row = $settings->get();
        if ($row === null) {
            flash_set('error', 'The site settings are missing in the database.');
            redirect_to(url('admin'));
        }

        $errors = [];

        // The form starts with the look and the name that are saved now.
        $chosen   = $settings->look();
        $nameInForm = $row['SiteName'];

        if (is_post()) {
            // Step 1: is the form really from our own page? (CSRF token)
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Step 2: read the word the admin chose. post_str() always gives a text and cuts spaces at the start and the end.
                $chosen = post_str('look');

                // Step 3: is it one of the names in the list? The form can be changed in the browser, so we check on the server.
                // array_key_exists asks: is this word one of the names in the list? (:: means "from this class").
                if (!array_key_exists($chosen, SiteSettingModel::LOOKS)) {
                    $errors['look'] = 'Please choose one of the looks in the list.';
                }

                // Step 4: read the site name. post_str() gives a text and cuts spaces at the start and the end.
                $nameInForm = post_str('site_name');
                if ($nameInForm === '') {
                    $errors['site_name'] = 'Please give the site a name.';
                } elseif (mb_strlen($nameInForm) > self::MAX_SITE_NAME) {
                    // mb_strlen counts characters (not bytes), so æ, ø and å count as one each.
                    $errors['site_name'] = 'Please keep the name to ' . self::MAX_SITE_NAME . ' characters or fewer.';
                } elseif (preg_match('/[\x00-\x1F\x7F]/', $nameInForm) === 1) {
                    // preg_match looks for a pattern and gives 1 when it finds it. This pattern is "a control character" (a line break, a tab ...).
                    // The name is also used in the subject of e-mails, and a subject cannot have a line break.
                    $errors['site_name'] = 'The name cannot have line breaks.';
                }

                // Step 5: no errors = save both, then go back to the form with a message (Post, Redirect, Get).
                if (count($errors) === 0) {
                    $settings->updateLook($chosen);
                    $settings->updateName($nameInForm);
                    $lookName = SiteSettingModel::LOOKS[$chosen];
                    flash_set('success', 'Saved. The look is ' . $lookName . ' and the name is “' . $nameInForm . '”.');
                    redirect_to(url('admin-styling'));
                }
            }
        }

        // After a refused look the form shows the look that is really saved (not the wrong word that was sent).
        // A refused NAME keeps what the admin typed, so it can be fixed.
        if (isset($errors['look'])) {
            $chosen = $settings->look();
        }

        $this->render('admin/styling', [
            'title'      => 'Admin: styling',
            'looks'      => SiteSettingModel::LOOKS,
            'chosen'     => $chosen,
            'nameInForm' => $nameInForm,
            'errors'     => $errors,
        ]);
    }

    // Read ?pg=... from the address. It is user input, so it is checked. Anything wrong quietly becomes page 1.
    // (users() has the same steps written out inside it. It was not changed, because it works.)
    private function readPage(): int
    {
        $pg = 1;
        // ?? '1' means: when there is no pg in the address, use the text '1'.
        $pgFromAddress = $_GET['pg'] ?? '1';
        // ctype_digit is true when the text has digits only. A text longer than 4 characters is too big.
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
        return $pg;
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
