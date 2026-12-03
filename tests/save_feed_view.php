<?php
/*
Checks the feed Save menu with example cards, without connecting to a database.
Run with: php tests/save_feed_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/includes/post_navigation.php';
require_once ROOT_PATH . '/controllers/BaseController.php';
require_once ROOT_PATH . '/controllers/BoardController.php';

// The cards need an image address, but no image or database is needed for this test.
class ImageUploader
{
    public static function url(string $file, bool $thumb = false): string
    {
        return 'uploads/' . $file;
    }
}

function check_save_view(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Render the same card the feed uses, with a different example post and board state.
function show_feed_card(int $postId, bool $saved, ?array $user, bool $draft = false): string
{
    $p = [
        'PostID' => $postId, 'UserID' => 2, 'PostTitle' => 'A vase', 'PostDescription' => '',
        'AltText' => 'A vase', 'IsDraft' => $draft, 'UploadedAt' => '2026-01-01 10:00:00',
        'AuthorUsername' => 'maker', 'AuthorFirstName' => 'A', 'AuthorLastName' => 'Maker',
        'AuthorAvatarFile' => null, 'CoverFile' => 'example.jpg', 'Categories' => null,
        'Tags' => null, 'LikeCount' => 0, 'LikedByMe' => 0, 'AuthorShowLikes' => 1,
        'CommentCount' => 2,
    ];
    $back = 'home';
    $postOrigin = ['page' => 'home', 'pg' => '2', 'tab' => 'hot', 'sort' => 'newest', 'cat' => ['3']];
    $saveBoards = [['BoardID' => 7, 'BoardName' => 'My saved', 'HasPost' => $saved ? 1 : 0]];
    ob_start();
    partial('post_card', compact('p', 'user', 'back', 'postOrigin', 'saveBoards'));
    return ob_get_clean();
}

$_SESSION = ['user_id' => 1];
$_GET = [];
$member = ['UserID' => 1];
$savedCard = show_feed_card(10, true, $member);
$otherCard = show_feed_card(11, false, $member);

$likePosition = strpos($savedCard, 'aria-label="Like"');
$commentPosition = strpos($savedCard, 'aria-label="2 comments"');
$savePosition = strpos($savedCard, 'aria-label="Saved this post on a board"');
$reportPosition = strpos($savedCard, 'aria-label="Report this post"');
$linkPosition = strpos($savedCard, 'aria-label="Copy link"');
check_save_view('Feed actions keep the requested order', $likePosition !== false && $likePosition < $commentPosition && $commentPosition < $savePosition && $savePosition < $reportPosition && $reportPosition < $linkPosition);
check_save_view('Saved and unsaved posts show their own state', strpos($savedCard, '> Remove</span>') !== false && strpos($otherCard, '>Save here</span>') !== false);
check_save_view('Each board name field has its own label', strpos($savedCard, 'id="new-board-name-10"') !== false && strpos($otherCard, 'id="new-board-name-11"') !== false);
check_save_view('Save forms keep the feed filters', strpos($savedCard, 'from%5Bpg%5D=2') !== false && strpos($savedCard, 'from%5Bcat%5D%5B0%5D=3') !== false && strpos($savedCard, 'name="back" value="home"') !== false);

$_SESSION = [];
$visitorCard = show_feed_card(10, false, null);
check_save_view('Visitors are sent to login', strpos($visitorCard, 'page=login') !== false && strpos($visitorCard, 'aria-label="Save. Log in to save this post"') !== false);
check_save_view('Drafts do not show Save', strpos(show_feed_card(12, false, null, true), 'Save. Log in') === false);
