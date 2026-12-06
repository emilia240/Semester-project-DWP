<?php
/*
Checks notification display and read-notification queries with example data.
The fake PDO never opens a database or executes SQL.
Run with: php tests/notification_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/models/NotificationModel.php';

class ImageUploader
{
    public static function url(string $file, bool $thumb = false): string
    {
        return 'uploads/' . $file;
    }
}

class ExampleNotificationStatement extends PDOStatement
{
    public array $values = [];
    public int $readCountResult = 1;
    public int $deletedCount = 1;

    public function __construct()
    {
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->values[$param] = $value;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->readCountResult;
    }

    public function rowCount(): int
    {
        return $this->deletedCount;
    }
}

class ExampleNotificationConnection extends PDO
{
    public string $query = '';
    public ExampleNotificationStatement $statement;

    public function __construct()
    {
        $this->statement = new ExampleNotificationStatement();
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->query = $query;
        return $this->statement;
    }
}

// Stop at the first failed check so the test result is clear.
function check_notification(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Render the view with example rows instead of connecting to a database.
function show_notifications(array $rows, int $unreadCount, int $readCount): string
{
    ob_start();
    require ROOT_PATH . '/views/notifications/index.php';
    return ob_get_clean();
}

$_SESSION = ['user_id' => 7];
$today = date('Y-m-d H:i:s');
$yesterday = date('Y-m-d', strtotime('-1 day')) . ' 12:00:00';
$earlier = date('Y-m-d', strtotime('-3 days')) . ' 12:00:00';
$rows = [
    [
        'NotificationID' => 1, 'NotificationType' => 'comment', 'CreatedAt' => $today, 'ReadAt' => null,
        'CommentID' => 11, 'UserID' => 2, 'Username' => 'maker', 'FirstName' => 'A', 'LastName' => 'Maker',
        'AvatarFile' => null, 'PostID' => 20, 'PostTitle' => 'A vase', 'CommentText' => 'Hello <script>bad</script>',
    ],
    [
        'NotificationID' => 2, 'NotificationType' => 'reply', 'CreatedAt' => $yesterday, 'ReadAt' => $today,
        'CommentID' => 12, 'UserID' => 3, 'Username' => 'replymaker', 'FirstName' => 'B', 'LastName' => 'Maker',
        'AvatarFile' => null, 'PostID' => 21, 'PostTitle' => 'A bowl', 'CommentText' => str_repeat('a', 130),
    ],
    [
        'NotificationID' => 3, 'NotificationType' => 'follow', 'CreatedAt' => $earlier, 'ReadAt' => null,
        'CommentID' => null, 'UserID' => 4, 'Username' => 'follower', 'FirstName' => 'C', 'LastName' => 'Maker',
        'AvatarFile' => null, 'PostID' => null, 'PostTitle' => null, 'CommentText' => null,
    ],
];

$page = show_notifications($rows, 2, 5);
check_notification('Notifications are grouped by day', strpos($page, '>Today<') !== false && strpos($page, '>Yesterday<') !== false && strpos($page, '>Earlier<') !== false);
check_notification('Comment text is escaped before it is shown', strpos($page, '&lt;script&gt;bad&lt;/script&gt;') !== false && strpos($page, '<script>bad</script>') === false);
check_notification('Long comments are shortened after 120 characters', strpos($page, str_repeat('a', 120) . '…') !== false && strpos($page, str_repeat('a', 121)) === false);
check_notification('Only read notifications have a delete button', substr_count($page, 'aria-label="Delete this notification"') === 1);
check_notification('Delete read is a CSRF-protected POST form', strpos($page, 'action="index.php?page=delete-read-notifications"') !== false && strpos($page, 'name="csrf_token"') !== false);

// The list shows only 50 rows, but readCount can still reveal older read notifications.
$unreadRow = $rows[0];
$pageWithOlderRead = show_notifications([$unreadRow], 1, 1);
check_notification('Delete read appears for older read rows outside the visible list', strpos($pageWithOlderRead, 'action="index.php?page=delete-read-notifications"') !== false);
check_notification('Unread rows have no individual delete button', strpos($pageWithOlderRead, 'aria-label="Delete this notification"') === false);

// Verify the model limits both count and deletion to this member's read rows.
$db = new ExampleNotificationConnection();
$model = new NotificationModel($db);
$readCount = $model->readCount(7);
check_notification('Read count filters by member and ReadAt', $readCount === 1 && strpos($db->query, '`RecipientID` = :me AND `ReadAt` IS NOT NULL') !== false && $db->statement->values[':me'] === 7);
$deletedCount = $model->deleteAllRead(7);
check_notification('Bulk delete filters by member and ReadAt', $deletedCount === 1 && strpos($db->query, '`RecipientID` = :me AND `ReadAt` IS NOT NULL') !== false && $db->statement->values[':me'] === 7);
