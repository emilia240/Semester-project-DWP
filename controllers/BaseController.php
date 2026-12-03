<?php
/*
BaseController  =  what every controller has in common.

A CONTROLLER is a "heavy lifter": it reads what the visitor sent (the form), validates it, asks the models
to read or write the database, and finally chooses a VIEW to show or a page to redirect to.
It does not contain SQL (that is the model's job) and no HTML (that is the view's job).
This is "separation of concerns": every kind of work lives in one place.

"abstract" = this class is only a template. You cannot write  new BaseController(...)  yourself,
you make a child class:  class HomeController extends BaseController { ... }
The child automatically gets $this->db, $this->user, $this->page and $this->render().
*/
abstract class BaseController
{
    protected PDO $db;           // the database connection (made once in includes/connection.php)
    protected ?array $user;      // the logged-in user, or null for a visitor (index.php already checked the access rules)
    protected string $page;      // the page name from ?page=..., used to highlight the current menu item

    // index.php creates the controller:  new HomeController($db, $user, 'home')
    public function __construct(PDO $db, ?array $user, string $page)
    {
        $this->db   = $db;
        $this->user = $user;
        $this->page = $page;
    }

    // Show a view inside the layout. The user and page name are handed to the view automatically.
    protected function render(string $view, array $vars = []): void
    {
        // Split screens show the maker's picture. The model uses the controller's existing connection.
        if (isset($vars['layout']) && $vars['layout'] === 'split') {
            $authPicture = null;
            try {
                $posts = new PostModel($this->db);
                $authPicture = $posts->makerOfTheWeek();
            } catch (PDOException $e) {
                // Keep the doodles if this picture lookup fails, and record the reason for the developer.
                error_log('auth picture: ' . $e->getMessage());
            }
            $vars['authPicture'] = $authPicture;
        }

        // The bell in the top bar shows how many notifications the member has not read yet.
        // A visitor has no bell, so only a logged-in member costs this one small query.
        // If the lookup fails, the bell simply shows no number, and the reason is written to the error log.
        $unreadNotifications = 0;
        if ($this->user !== null) {
            try {
                $notifications = new NotificationModel($this->db);
                $unreadNotifications = $notifications->unreadCount((int)$this->user['UserID']);
            } catch (PDOException $e) {
                error_log('bell count: ' . $e->getMessage());
            }
        }
        $vars['unreadNotifications'] = $unreadNotifications;

        render($view, $vars + ['user' => $this->user, 'page' => $this->page]);
    }

    // The id of the logged-in member, or 0 for a visitor. The like count queries use it to answer "did I like this?".
    protected function viewerId(): int
    {
        return $this->user === null ? 0 : (int)$this->user['UserID'];
    }

    // Show a 404 page (page not found) and stop.
    protected function notFound(): void
    {
        http_response_code(404);
        $this->render('pages/not_found', ['title' => 'Page not found']);
    }
}
