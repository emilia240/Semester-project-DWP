<?php
/*
Checks the board page with example data, without connecting to a database.
Run with: php tests/board_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/includes/post_navigation.php';
require_once ROOT_PATH . '/controllers/BaseController.php';
require_once ROOT_PATH . '/controllers/BoardController.php';

// The card only needs an example image address.
class ImageUploader
{
    public static function url(string $file, bool $thumb = false): string
    {
        return 'uploads/' . $file;
    }
}

// This empty connection lets us check the return address without opening a database.
class ExampleBoardPageConnection extends PDO
{
    public function __construct()
    {
    }
}

function check_board_view(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Render the real board view with one example post.
function show_test_board(bool $isOwner, bool $isDefault): string
{
    $board = [
        'BoardID' => 7, 'UserID' => 2, 'BoardName' => 'Ideas <clay>',
        'IsDefault' => $isDefault ? 1 : 0, 'IsPublic' => 0,
        'OwnerFirstName' => 'A', 'OwnerLastName' => 'Maker',
        'OwnerAvatarFile' => null, 'OwnerUsername' => 'maker',
    ];
    $posts = [[
        'PostID' => 10, 'PostTitle' => 'A vase', 'AltText' => 'A vase',
        'CoverFile' => 'example.jpg', 'AuthorUsername' => 'maker',
    ]];
    $postOrigin = ['page' => 'board', 'id' => 7];
    $isBoardSaved = false;
    ob_start();
    require ROOT_PATH . '/views/board/show.php';
    return ob_get_clean();
}

$_SESSION = ['user_id' => 2];
$_GET = [];
$ownerPage = show_test_board(true, false);
check_board_view('Owner sees privacy, delete and remove controls', strpos($ownerPage, 'Make public') !== false && strpos($ownerPage, 'Delete board') !== false && strpos($ownerPage, '> Remove</button>') !== false);
check_board_view('Board name is escaped', strpos($ownerPage, 'Ideas &lt;clay&gt;') !== false);
check_board_view('Post links keep this board as origin', strpos($ownerPage, 'from%5Bpage%5D=board') !== false && strpos($ownerPage, 'from%5Bid%5D=7') !== false);

$defaultPage = show_test_board(true, true);
check_board_view('My saved has no privacy or delete buttons', strpos($defaultPage, 'always stays private') !== false && strpos($defaultPage, 'Delete board') === false && strpos($defaultPage, 'Make public') === false);

$_SESSION = [];
$visitorPage = show_test_board(false, false);
check_board_view('Visitors do not see owner controls', strpos($visitorPage, 'Delete board') === false && strpos($visitorPage, 'Make public') === false && strpos($visitorPage, '> Remove</button>') === false);

// Saving another member's board keeps the page and tab that opened it.
$_SESSION = ['user_id' => 1];
$_GET['from'] = ['page' => 'saved', 'tab' => 'boards'];
$otherBoardPage = show_test_board(false, false);
check_board_view('Save board form keeps its origin', strpos($otherBoardPage, 'page=save-board&amp;from%5Bpage%5D=saved&amp;from%5Btab%5D=boards') !== false);
$boardUrl = url_with_post_origin('board', ['id' => 7]);
parse_str((string)parse_url($boardUrl, PHP_URL_QUERY), $boardQuery);
$_GET['from'] = $boardQuery['from'];
check_board_view('Saved board returns to Saved boards', post_back_url() === 'index.php?page=saved&tab=boards');

// A failed new-board form must return to the Boards tab even before a board ID exists.
$controller = new BoardController(new ExampleBoardPageConnection(), ['UserID' => 1], 'new-board');
$backAddress = new ReflectionMethod(BoardController::class, 'backAddress');
$backAddress->setAccessible(true);
check_board_view('New board errors stay on Boards tab', $backAddress->invoke($controller, 'saved', 0, 0) === 'index.php?page=saved&tab=boards');
check_board_view('New boards return to Boards tab', $backAddress->invoke($controller, 'saved', 0, 7) === 'index.php?page=saved&tab=boards');
check_board_view('Removing a saved post returns to Posts tab', $backAddress->invoke($controller, 'saved', 10, 7) === 'index.php?page=saved');
