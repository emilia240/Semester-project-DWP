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
        'Description' => 'A quiet <clay> place for ideas',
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
check_board_view('Owner sees privacy, delete and remove controls', strpos($ownerPage, 'Make public') !== false && strpos($ownerPage, 'Delete board') !== false && strpos($ownerPage, 'aria-label="Remove A vase from this board"') !== false);
check_board_view('Owner can edit a regular board', strpos($ownerPage, 'page=edit-board&amp;id=7') !== false);
check_board_view('Board name is escaped', strpos($ownerPage, 'Ideas &lt;clay&gt;') !== false);
check_board_view('Board description is shown and escaped', strpos($ownerPage, 'A quiet &lt;clay&gt; place for ideas') !== false);
check_board_view('Post links keep this board as origin', strpos($ownerPage, 'from%5Bpage%5D=board') !== false && strpos($ownerPage, 'from%5Bid%5D=7') !== false);

$defaultPage = show_test_board(true, true);
check_board_view('My saved has no privacy or delete buttons', strpos($defaultPage, 'always stays private') !== false && strpos($defaultPage, 'Delete board') === false && strpos($defaultPage, 'Make public') === false);
check_board_view('My saved cannot be edited', strpos($defaultPage, 'page=edit-board') === false);

$_SESSION = [];
$visitorPage = show_test_board(false, false);
check_board_view('Visitors do not see owner controls', strpos($visitorPage, 'Delete board') === false && strpos($visitorPage, 'Make public') === false && strpos($visitorPage, 'aria-label="Remove A vase from this board"') === false);
check_board_view('Visitors cannot edit another board', strpos($visitorPage, 'page=edit-board') === false);

// The edit form keeps the board id and escapes values when a field has an error.
$board = ['BoardID' => 7];
$values = ['name' => 'Ideas <clay>', 'description' => 'Quiet <place>'];
$errors = ['name' => 'Please choose another name'];
ob_start();
require ROOT_PATH . '/views/board/edit.php';
$editForm = ob_get_clean();
check_board_view('Edit form keeps its id, CSRF token and escaped values', strpos($editForm, 'page=edit-board&amp;id=7') !== false && strpos($editForm, 'name="csrf_token"') !== false && strpos($editForm, 'Ideas &lt;clay&gt;') !== false && strpos($editForm, 'Quiet &lt;place&gt;') !== false);
check_board_view('Edit form shows accessible field errors', strpos($editForm, 'Please choose another name') !== false && strpos($editForm, 'aria-invalid="true"') !== false);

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
        'BoardID' => 7, 'UserID' => 2, 'BoardName' => 'Example board', 'Description' => null, 'OwnerUsername' => 'maker',
        'PostCount' => 1, 'CoverFile' => null, 'Cover2File' => null, 'Cover3File' => null, 'IsPublic' => 0, 'IsSaved' => 0,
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

function show_test_home_boards(?array $user, array $boardRows, ?array $challenge = null): string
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
    'BoardID' => 7, 'UserID' => 2, 'BoardName' => 'Example board', 'Description' => null, 'OwnerUsername' => 'maker',
    'PostCount' => 1, 'CoverFile' => null, 'Cover2File' => null, 'Cover3File' => null, 'IsPublic' => 1, 'IsSaved' => 0,
]];
$visitorHome = show_test_home_boards(null, $exampleBoards);
check_board_view('Visitors see public board cards with a Boards return link', strpos($visitorHome, 'Example board') !== false && strpos($visitorHome, 'from%5Btab%5D=boards') !== false);
$memberHome = show_test_home_boards(['FirstName' => 'Mira', 'RoleName' => 'member'], []);
check_board_view('Empty Boards tab has a friendly message', strpos($memberHome, 'No public boards yet') !== false);
check_board_view('Home has no challenge note when none is running', strpos($memberHome, 'This week’s challenge') === false);
$challengeHome = show_test_home_boards(['FirstName' => 'Mira', 'RoleName' => 'member'], [], ['ChallengeName' => 'Clay <flowers>']);
check_board_view('Home shows an escaped challenge note linking to the challenge', strpos($challengeHome, 'Clay &lt;flowers&gt;') !== false && strpos($challengeHome, 'href="index.php?page=challenge"') !== false);
check_board_view('Challenge note works without a Coolest box', strpos($challengeHome, 'This week’s challenge') !== false && strpos($challengeHome, 'Coolest this week</h2>') === false);

// A sample board card checks its pictures, description and action buttons without a database.
function show_test_board_card(array $extra, array $options): string
{
    $b = [
        'BoardID' => 7, 'UserID' => 2, 'BoardName' => 'Slow <stitching>', 'Description' => 'Quiet <hands>',
        'OwnerUsername' => 'maker', 'PostCount' => 3, 'CoverFile' => 'a.jpg',
        'Cover2File' => 'b.jpg', 'Cover3File' => null, 'IsPublic' => 1, 'IsSaved' => 0,
    ];
    foreach ($extra as $key => $value) {
        $b[$key] = $value;
    }
    $postOrigin = ['page' => 'home', 'tab' => 'boards'];
    $vars = ['b' => $b, 'postOrigin' => $postOrigin];
    foreach ($options as $key => $value) {
        $vars[$key] = $value;
    }
    ob_start();
    partial('board_card', $vars);
    return ob_get_clean();
}

$_SESSION = ['user_id' => 1];
$_GET = [];
$notSaved = show_test_board_card([], []);
check_board_view('Card shows pictures, escaped description, count and escaped name', strpos($notSaved, 'a.jpg') !== false && strpos($notSaved, 'b.jpg') !== false && strpos($notSaved, 'Quiet &lt;hands&gt;') !== false && strpos($notSaved, '3 posts') !== false && strpos($notSaved, 'Slow &lt;stitching&gt;') !== false);
check_board_view('Board card mosaic uses a shorter 16:9 frame', strpos($notSaved, 'aspect-[16/9]') !== false);
check_board_view('Card has an empty square when the board has fewer than three posts', strpos($notSaved, '<span class="bg-base-200"></span>') !== false);
check_board_view('An unsaved card has a Save board action that returns to the list', strpos($notSaved, 'Save board</button>') !== false && strpos($notSaved, 'name="back" value="list"') !== false);
$savedBoardCard = show_test_board_card(['IsSaved' => 1], []);
check_board_view('A saved board card says Saved', strpos($savedBoardCard, 'Saved</button>') !== false && strpos($savedBoardCard, 'aria-label="Unsave the board') !== false);
$savedListCard = show_test_board_card(['IsSaved' => 1], ['inSavedList' => true]);
check_board_view('Saved-board list action says Unsave', strpos($savedListCard, 'Unsave</button>') !== false);
$ownBoardCard = show_test_board_card(['UserID' => 1, 'IsPublic' => 0], ['manage' => true, 'showOwner' => false]);
check_board_view('Own board card has privacy and delete controls but no save button', strpos($ownBoardCard, 'Private</span>') !== false && strpos($ownBoardCard, 'data-confirm=') !== false && strpos($ownBoardCard, 'name="back" value="list"') !== false && strpos($ownBoardCard, 'Save board') === false);
$_SESSION = [];
$visitorBoardCard = show_test_board_card([], []);
check_board_view('Visitor board card links to login and join window', strpos($visitorBoardCard, 'data-like-guest') !== false && strpos($visitorBoardCard, '<form method="post"') === false);
$emptyBoardCard = show_test_board_card(['CoverFile' => null, 'PostCount' => 0], []);
check_board_view('Board without posts shows a bookmark', strpos($emptyBoardCard, 'col-span-3 row-span-2') !== false && strpos($emptyBoardCard, '0 posts') !== false);

// The Saved posts tab places an Unsave form over each post picture.
function show_test_saved_posts(): string
{
    $tab = 'posts';
    $posts = [[
        'PostID' => 10, 'PostTitle' => 'A vase', 'AltText' => 'A vase',
        'CoverFile' => 'example.jpg', 'AuthorUsername' => 'maker',
    ]];
    $postOrigin = ['page' => 'saved', 'tab' => 'posts'];
    $defaultBoardId = 7;
    ob_start();
    require ROOT_PATH . '/views/board/saved.php';
    return ob_get_clean();
}

$savedPostsPage = show_test_saved_posts();
check_board_view('Saved posts use a top-right Unsave pill and CSRF form', strpos($savedPostsPage, 'aria-label="Unsave A vase"') !== false && strpos($savedPostsPage, 'class="absolute right-2 top-2"') !== false && strpos($savedPostsPage, 'name="csrf_token"') !== false);
