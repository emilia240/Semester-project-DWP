<?php
/*
Checks the board page with example data, without connecting to a database.
Run with: php tests/board_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
// The visitor home page needs a site name even when no settings are loaded.
define('SITE_NAME', 'To Be Human');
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

// The home page reads a site name; this example model never asks a database.
class SiteSettingModel
{
    public function __construct(PDO $db)
    {
    }

    public function name(): string
    {
        return SITE_NAME;
    }
}

$db = new ExampleBoardPageConnection();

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

// These example boards exercise the actual tabs without reading the database.
function show_test_profile_tab(bool $isOwn, bool $hidden, string $tab): string
{
    $member = [
        'UserID' => 2, 'FirstName' => 'A', 'LastName' => 'Maker', 'Username' => 'maker',
        'Badge' => null, 'CreatedAt' => '2026-01-01', 'Tagline' => null, 'AboutText' => null,
    ];
    $boardRows = [[
        'BoardID' => 7, 'BoardName' => 'Example board', 'OwnerUsername' => 'maker',
        'PostCount' => 1, 'CoverFile' => null, 'IsPublic' => 0,
    ]];
    $postOrigin = ['page' => 'profile', 'id' => 2, 'show' => 'all', 'tab' => $tab];
    $crafts = [];
    $links = [];
    $posts = [];
    $show = 'all';
    $publishedCount = 0;
    $followers = 0;
    $following = 0;
    $showFollowers = true;
    $isFollowing = false;
    ob_start();
    require ROOT_PATH . '/views/profile/show.php';
    return ob_get_clean();
}

$ownBoards = show_test_profile_tab(true, false, 'boards');
check_board_view('Own boards show their visibility and no post filters', strpos($ownBoards, 'Private</span>') !== false && strpos($ownBoards, 'Drafts are only visible') === false);
check_board_view('Profile board links keep the Boards tab', strpos($ownBoards, 'from%5Btab%5D=boards') !== false);
$ownPosts = show_test_profile_tab(true, false, 'posts');
check_board_view('Post filters remain on the Posts tab', strpos($ownPosts, 'Drafts are only visible') !== false && strpos($ownPosts, 'Example board') === false);
$otherBoards = show_test_profile_tab(false, false, 'boards');
check_board_view('Other profile tabs keep the member ID', strpos($otherBoards, 'tab=boards&amp;id=2') !== false);
check_board_view('Other boards have no visibility label', strpos($otherBoards, 'badge-neutral') === false);
$hiddenProfile = show_test_profile_tab(false, true, 'boards');
check_board_view('Hidden profiles show no board cards or tabs', strpos($hiddenProfile, 'Example board') === false && strpos($hiddenProfile, 'aria-label="Profile"') === false);

function show_test_home_boards(?array $user, array $boardRows): string
{
    $tab = 'boards';
    $sort = 'hot';
    $pg = 1;
    $pickedIds = [];
    $postOrigin = ['page' => 'home', 'tab' => 'boards'];
    $maker = null;
    $coolest = [];
    $pins = [];
    ob_start();
    require ROOT_PATH . '/views/home.php';
    return ob_get_clean();
}

$exampleBoards = [[
    'BoardID' => 7, 'BoardName' => 'Example board', 'OwnerUsername' => 'maker',
    'PostCount' => 1, 'CoverFile' => null, 'IsPublic' => 1,
]];
$visitorHome = show_test_home_boards(null, $exampleBoards);
check_board_view('Visitors see public board cards with a Boards return link', strpos($visitorHome, 'Example board') !== false && strpos($visitorHome, 'from%5Btab%5D=boards') !== false);
$memberHome = show_test_home_boards(['FirstName' => 'Mira', 'RoleName' => 'member'], []);
check_board_view('Empty Boards tab has a friendly message', strpos($memberHome, 'No public boards yet') !== false);
