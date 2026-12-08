<?php
/*
index.php  =  the FRONT CONTROLLER: the one entrance to the site.     (design pattern from the OOP lecture)

Every link on the site looks like   index.php?page=login   and ends up HERE. This file:
  1. loads everything (includes/init.php)
  2. looks the page up in the route table below
  3. checks WHO may open it (the security check lives in ONE place, so no page can forget it)
  4. creates the right controller and calls its method
The controller does the work and shows a view. Unknown page names get a 404.

Route table:   page name  =>  [ controller class,  method,  who may open it ]
Who may open it:
  'all'     everybody, logged in or not
  'guest'   visitors only (a logged-in user is sent to the front page)
  'member'  logged-in members only: e-mail confirmed, not banned (confirm_logged_in() sends the others to the login page)
            and the join steps are finished (otherwise they are sent to the missing step)
  'admin'   role admin only (the join steps must be finished too)
  'onboarding'  like 'member', but without the join-steps check for steps 2 and 3
*/
require_once 'includes/init.php';

$routes = [
    'home'        => ['HomeController', 'index', 'all'],
    'explore'     => ['ExploreController', 'index', 'all'],                   // the Explore wall (everybody; a visitor only gets a taste)
    'login'       => ['AuthController', 'login', 'guest'],
    'join'        => ['AuthController', 'join', 'guest'],
    'check-inbox' => ['AuthController', 'checkInbox', 'guest'],
    'verify'      => ['AuthController', 'verify', 'all'],
    'resend'      => ['AuthController', 'resend', 'guest'],
    'forgot'      => ['AuthController', 'forgot', 'guest'],
    'reset'       => ['AuthController', 'reset', 'all'],
    'logout'      => ['AuthController', 'logout', 'all'],
    'members'     => ['AccountController', 'index', 'member'],
    'appearance'  => ['AccountController', 'appearance', 'member'],           // Settings > Appearance (theme, text size, animations)
    'password'    => ['AccountController', 'password', 'member'],
    'delete-account' => ['AccountController', 'deleteAccount', 'member'],     // POST only: delete my own account
    'save-settings' => ['AccountController', 'saveSettings', 'member'],       // POST only: the privacy and notification switches
    'profile'     => ['ProfileController', 'show', 'member'],                 // my profile, or ?id= another member's
    'follow'      => ['ProfileController', 'follow', 'member'],               // POST only: follow or unfollow a member
    'followers'   => ['ProfileController', 'followers', 'member'],            // the Followers / Following lists of a member
    'edit-profile' => ['ProfileController', 'edit', 'member'],                // GET shows the form, POST saves it (my own profile only)
    'join-crafts'     => ['OnboardingController', 'crafts', 'onboarding'],        // join step 2
    'join-guidelines' => ['OnboardingController', 'guidelines', 'onboarding'],    // join step 3
    'about'       => ['AboutController', 'index', 'all'],               // About: the description the admin edits
    'guidelines'  => ['AboutController', 'guidelines', 'all'],          // Community guidelines: the rules the admin edits, one card each
    'contact'     => ['AboutController', 'contact', 'all'],             // Contact: the e-mail and phone the admin edits
    'faq'         => ['FaqController', 'index', 'all'],                 // the questions and answers the admin edits
    'terms'       => ['InfoPageController', 'show', 'all'],             // the four legal pages: one method, the route name is the page
    'privacy'     => ['InfoPageController', 'show', 'all'],
    'cookies'     => ['InfoPageController', 'show', 'all'],
    'copyright'   => ['InfoPageController', 'show', 'all'],
    'notifications' => ['NotificationController', 'index', 'member'],         // my notifications, the newest first
    'open-notification' => ['NotificationController', 'open', 'member'],      // POST only: mark one as read and go to what it is about
    'read-all-notifications' => ['NotificationController', 'readAll', 'member'],  // POST only: "Mark all as read"
    'delete-notification' => ['NotificationController', 'delete', 'member'],  // POST only: delete one notification that is read
    'delete-read-notifications' => ['NotificationController', 'deleteRead', 'member'],  // POST only: delete all notifications that are read
    'saved'       => ['BoardController', 'saved', 'member'],                 // my saved posts and boards (two tabs)
    'save-board'  => ['BoardController', 'saveBoard', 'member'],            // POST only: save the public board of somebody else, or unsave it
    'board'       => ['BoardController', 'show', 'all'],                    // one board: public for everybody, private only for the owner (403)
    'edit-board'  => ['BoardController', 'edit', 'member'],                 // GET shows the form (?id=), POST saves the new name and description of my board
    'board-privacy' => ['BoardController', 'setPrivacy', 'member'],         // POST only: make my board public or private
    'confirm-delete-board' => ['BoardController', 'confirmDelete', 'member'],  // the "Are you sure?" page (without JavaScript)
    'delete-board' => ['BoardController', 'delete', 'member'],              // POST only: delete my board
    'save-post'   => ['BoardController', 'savePost', 'member'],              // POST only: put a post on one of my boards, or take it off
    'new-board'   => ['BoardController', 'newBoard', 'member'],              // POST only: make a new board
    'new-board-form' => ['BoardController', 'newForm', 'member'],          // the "New board" page when JavaScript is off
    'challenge'   => ['ChallengeController', 'index', 'all'],                // the weekly challenge: the running one, or ?id= another one
    'join-challenge' => ['ChallengeController', 'join', 'member'],            // POST only: join the challenge, or leave it again
    'post'        => ['PostController', 'show', 'all'],
    'create'      => ['PostController', 'create', 'member'],
    'edit'        => ['PostController', 'edit', 'member'],
    'confirm-delete-post' => ['PostController', 'confirmDelete', 'member'],
    'delete-post' => ['PostController', 'delete', 'member'],            // POST only
    'like'        => ['LikeController', 'likeOrUnlike', 'member'],            // POST only
    'like-comment' => ['LikeController', 'likeOrUnlikeComment', 'member'],     // POST only
    'add-comment' => ['CommentController', 'add', 'member'],                  // POST only
    'edit-comment' => ['CommentController', 'update', 'member'],              // POST only
    'confirm-delete-comment' => ['CommentController', 'confirmDelete', 'member'],
    'delete-comment' => ['CommentController', 'delete', 'member'],            // POST only
    'report-comment' => ['ReportController', 'comment', 'member'],            // GET shows the form, POST saves it
    'report-post' => ['ReportController', 'post', 'member'],                  // GET shows the form, POST saves it
    'admin'       => ['AdminController', 'index', 'admin'],
    'admin-site'  => ['AdminController', 'site', 'admin'],                   // GET shows the form, POST saves the site texts
    'admin-faq'   => ['AdminController', 'faq', 'admin'],                    // the FAQ questions: GET shows the list, POST adds or deletes one
    'admin-faq-edit' => ['AdminController', 'faqEdit', 'admin'],             // ?id=: GET shows the form for one question, POST saves it
    'admin-page'  => ['AdminController', 'infoPage', 'admin'],               // ?slug=terms: GET shows the form for one legal page, POST saves it
    'admin-users' => ['AdminController', 'users', 'admin'],                  // the list of all users
    'admin-user'  => ['AdminController', 'user', 'admin'],                   // one user: GET shows him, POST bans / blocks / unbans
    'admin-posts' => ['AdminController', 'posts', 'admin'],                  // the list of all published posts: GET shows, POST deletes one
    'admin-comments' => ['AdminController', 'comments', 'admin'],             // the list of all comments: GET shows, POST deletes one
    'admin-reports' => ['AdminController', 'reports', 'admin'],               // the list of the open reports
    'admin-report' => ['AdminController', 'report', 'admin'],                 // one open report: GET shows it
    'admin-challenges' => ['AdminController', 'challenges', 'admin'],         // challenge list and POST delete
    'admin-challenge' => ['AdminController', 'challengeEdit', 'admin'],       // create or edit a challenge
    'admin-confirm-delete-challenge' => ['AdminController', 'confirmDeleteChallenge', 'admin'], // confirmation page
    'admin-crafts' => ['AdminController', 'crafts', 'admin'],                 // the list of the crafts with their post numbers (read only)
    'admin-styling' => ['AdminController', 'styling', 'admin'],               // GET shows the looks, POST saves the chosen look
];

// ?page= is user input. We only use it as a KEY to look up in our own table, never as a file name.
$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !isset($routes[$page])) {
    $page = null;
}

if ($page === null) {
    http_response_code(404);
    $user = logged_in() ? current_user() : null;
    render('pages/not_found', ['title' => 'Page not found', 'user' => $user, 'page' => '404']);
    exit;
}

[$class, $method, $access] = $routes[$page];

if ($access === 'guest' && logged_in()) {
    redirect_to(url('home'));
}
if ($access === 'member' || $access === 'onboarding') {
    $user = confirm_logged_in();
} elseif ($access === 'admin') {
    $user = confirm_admin();
} else {
    $user = logged_in() ? current_user() : null;
}

// Until both join steps are finished, protected pages lead to the missing step.
if ($access === 'member' || $access === 'admin') {
    $missingStep = onboarding_next_step($db, $user);
    if ($missingStep !== null) {
        redirect_to(url($missingStep));
    }
}

$controller = new $class($db, $user, $page);
$controller->$method();
