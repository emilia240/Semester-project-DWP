<?php
/*
AdminController  =  the admin area (teacher requirement: a backend for the site owner, password protected with a session).
Only users with the role "admin" get here: index.php checks the role BEFORE this class is even created
(route access 'admin'). More admin tools (users, ban, posts, comments, reports) come step by step.

  index   the dashboard: the numbers of the site at a glance
  site    edit the site description, the rules and the contact information (GET shows the form, POST saves it)
*/
class AdminController extends BaseController
{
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
}
