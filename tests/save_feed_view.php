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
    $saveBoards = [
        ['BoardID' => 7, 'BoardName' => 'My saved', 'IsDefault' => 1, 'IsPublic' => 0, 'HasPost' => $saved ? 1 : 0],
        ['BoardID' => 8, 'BoardName' => 'Glaze ideas', 'IsDefault' => 0, 'IsPublic' => 1, 'HasPost' => 0],
        ['BoardID' => 9, 'BoardName' => 'Secret', 'IsDefault' => 0, 'IsPublic' => 0, 'HasPost' => 0],
    ];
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
check_save_view('Saved and unsaved posts show their own state', strpos($savedCard, 'aria-label="Remove from Saved"') !== false && strpos($otherCard, 'aria-label="Save to Saved"') !== false);
check_save_view('The menu shows board types and New board', strpos($savedCard, 'Save to…') !== false && strpos($savedCard, 'Glaze ideas') !== false && strpos($savedCard, 'New board') !== false && strpos($savedCard, 'circle cx="12" cy="12" r="10"') !== false && strpos($savedCard, 'rect x="3" y="11"') !== false);
check_save_view('New board link keeps the post and return page', strpos($savedCard, 'data-new-board') !== false && strpos($savedCard, 'data-post="10"') !== false && strpos($savedCard, 'data-back="home"') !== false && strpos($savedCard, 'page=new-board-form') !== false);
check_save_view('Save forms keep the feed filters', strpos($savedCard, 'from%5Bpg%5D=2') !== false && strpos($savedCard, 'from%5Bcat%5D%5B0%5D=3') !== false && strpos($savedCard, 'name="back" value="home"') !== false);

$_SESSION = [];
$visitorCard = show_feed_card(10, false, null);
check_save_view('Visitors can open the join window or login', strpos($visitorCard, 'page=login') !== false && strpos($visitorCard, 'aria-label="Save. Log in to save this post"') !== false && strpos($visitorCard, 'data-like-guest') !== false);
check_save_view('Drafts do not show Save', strpos(show_feed_card(12, false, null, true), 'Save. Log in') === false);

// The shared form uses different field IDs in the modal and the no-JavaScript page.
function show_board_form(string $idPrefix): string
{
    $action = 'index.php?page=new-board';
    $postId = 10;
    $back = 'home';
    $cancelHref = null;
    ob_start();
    require ROOT_PATH . '/views/partials/board_form.php';
    return ob_get_clean();
}

$modalBoardForm = show_board_form('modal');
$pageBoardForm = show_board_form('page');
check_save_view('New board form has description and public choice', strpos($modalBoardForm, 'name="description"') !== false && strpos($modalBoardForm, 'name="is_public"') !== false);
check_save_view('Modal and fallback form use different field IDs', strpos($modalBoardForm, 'id="modal-board-name"') !== false && strpos($pageBoardForm, 'id="page-board-name"') !== false);
