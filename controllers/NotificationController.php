<?php
/*
NotificationController  =  the Notifications page and its buttons. Members only (route access 'member').

  index()    GET   the list, the newest first
  open()     POST  click on one notification: mark it as read, then go to the post / the profile it is about
  readAll()  POST  "Mark all as read"
  delete()   POST  delete ONE notification that is already read
  deleteRead() POST delete ALL notifications that are already read

Every form that changes data is POST-only and has a CSRF token, never a plain link.
Every action works for the member in the SESSION (the login). The id of the notification comes from the form,
but the model always asks "is it MINE?" too, so an id of somebody else's notification does nothing.
The notifications are made by database triggers when somebody comments, replies or follows. Never for likes.
*/
class NotificationController extends BaseController
{
    // =================================================================
    //   The list
    // =================================================================
    public function index(): void
    {
        $notifications = new NotificationModel($this->db);
        $myId          = (int)$this->user['UserID'];   // (int) turns the value into a whole number

        $rows        = $notifications->listFor($myId);
        $unreadCount = $notifications->unreadCount($myId);
        $readCount   = $notifications->readCount($myId);

        $this->render('notifications/index', [
            'title'       => 'Notifications',
            'rows'        => $rows,
            'unreadCount' => $unreadCount,
            'readCount'   => $readCount,
        ]);
    }

    // =================================================================
    //   Click on one notification: it becomes "read", then you go to what it is about
    // =================================================================
    public function open(): void
    {
        $this->checkForm();

        $notifications = new NotificationModel($this->db);
        $myId          = (int)$this->user['UserID'];
        $notificationId = $this->readId();

        // Is there such a notification, and is it MINE? If not, the model gives null.
        $notification = null;
        if ($notificationId > 0) {
            $notification = $notifications->findFor($notificationId, $myId);
        }
        if ($notification === null) {
            flash_set('error', 'That notification does not exist any more.');
            redirect_to(url('notifications'));
        }

        // It was clicked, so it is read now.
        $notifications->markRead($notificationId, $myId);

        // Where does it lead? A follow leads to the profile of the new follower.
        if ($notification['NotificationType'] === 'follow') {
            redirect_to(url('profile', ['id' => (int)$notification['ActorID']]));
        }

        // A comment or a reply leads to the post, to the exact comment (#comment-12 is the anchor on the page).
        // The extra "from" part makes the Back button of the post come back to this page.
        if ($notification['PostID'] !== null) {
            $postLink = url_with_post_origin('post', ['id' => (int)$notification['PostID']], ['page' => 'notifications']);
            redirect_to($postLink . '#comment-' . (int)$notification['CommentID']);
        }

        // The post is gone (should not happen: the database removes the notification together with the comment).
        redirect_to(url('notifications'));
    }

    // =================================================================
    //   "Mark all as read"
    // =================================================================
    public function readAll(): void
    {
        $this->checkForm();

        $notifications = new NotificationModel($this->db);
        $myId          = (int)$this->user['UserID'];
        $notifications->markAllRead($myId);

        flash_set('success', 'All notifications are marked as read.');
        redirect_to(url('notifications'));
    }

    // =================================================================
    //   Delete one READ notification
    // =================================================================
    public function delete(): void
    {
        $this->checkForm();

        $notifications  = new NotificationModel($this->db);
        $myId           = (int)$this->user['UserID'];
        $notificationId = $this->readId();

        // The model says true only when a row was really deleted (it was mine, and it was already read).
        $wasDeleted = false;
        if ($notificationId > 0) {
            $wasDeleted = $notifications->deleteRead($notificationId, $myId);
        }

        if ($wasDeleted) {
            flash_set('success', 'Notification deleted.');
        } else {
            flash_set('info', 'Nothing was deleted. Only a notification you have read can be deleted.');
        }
        redirect_to(url('notifications'));
    }

    // Delete the read notifications and report whether any rows were removed.
    public function deleteRead(): void
    {
        // Check the request is a protected form submission before changing anything.
        $this->checkForm();

        // Only use the logged-in member's id when deleting.
        $notifications = new NotificationModel($this->db);
        $myId          = (int)$this->user['UserID'];
        $deletedCount  = $notifications->deleteAllRead($myId);

        // Tell the member whether there was anything to remove.
        if ($deletedCount > 0) {
            flash_set('success', 'The notifications you have read were deleted.');
        } else {
            flash_set('info', 'There was nothing to delete. Only notifications you have read can be deleted.');
        }
        redirect_to(url('notifications'));
    }

    // =================================================================
    //   Small helpers (private = only this class may use them)
    // =================================================================

    // Check that every changing form is a POST and has the right CSRF token.
    private function checkForm(): void
    {
        // The action addresses are only for forms. Typing one into the address bar goes back to the list.
        if (!is_post()) {
            redirect_to(url('notifications'));
        }

        // Is the form really from our own page? (CSRF token)
        if (!csrf_check()) {
            flash_set('error', 'The form expired. Please try again.');
            redirect_to(url('notifications'));
        }
    }

    // The id of the notification from the form. Only digits are accepted. 0 means "no good id".
    private function readId(): int
    {
        $raw = post_str('id');

        // ctype_digit() = the text has only the digits 0-9. strlen() limits the length so the number cannot be huge.
        if (!ctype_digit($raw) || strlen($raw) > 10) {
            return 0;
        }
        $id = (int)$raw;
        return $id;
    }
}
