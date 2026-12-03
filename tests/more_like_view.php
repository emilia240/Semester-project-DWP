<?php
/*
Checks the suggested post cards and their Back link without a database.
Run with: php tests/more_like_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/includes/post_navigation.php';

// The view only needs an address for each photo. No file is created or changed.
class ImageUploader
{
    public static function url(string $file, bool $thumb = false): string
    {
        return 'uploads/' . $file;
    }
}

// Stop with a clear message if the page does not match the expected behaviour.
function check_more_like(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Render the real post view with simple example data instead of a database.
function show_test_post(array $moreLike): string
{
    $post = [
        'PostID' => 10, 'UserID' => 2, 'PostTitle' => 'A vase', 'PostDescription' => '',
        'AltText' => 'A vase', 'IsDraft' => 0, 'UploadedAt' => '2026-01-01 10:00:00',
        'AuthorUsername' => 'maker', 'AuthorFirstName' => 'A', 'AuthorLastName' => 'Maker',
        'AuthorAvatarFile' => null, 'images' => [['FileName' => 'example.jpg']],
        'categories' => [], 'tags' => [], 'LikeCount' => 0, 'LikedByMe' => 0, 'AuthorShowLikes' => 1,
    ];
    $user = null;
    $saveBoards = [];
    $showFollow = false;
    $isFollowing = false;
    $mine = false;
    $canDelete = false;
    $savedForm = null;
    $comments = [];
    $commentTotal = 0;
    $replyTo = 0;
    $oldComment = null;
    $editId = 0;
    $editOld = null;
    $reportNotice = null;

    ob_start();
    require ROOT_PATH . '/views/post/show.php';
    return ob_get_clean();
}

$_SESSION = [];
$_GET = ['from' => ['page' => 'explore', 'pg' => '2', 'q' => 'clay', 'cat' => ['3']]];
$similar = [
    'PostID' => 11, 'PostTitle' => 'A bowl', 'AltText' => 'A bowl',
    'CoverFile' => 'bowl.jpg', 'AuthorUsername' => 'maker',
];

$html = show_test_post([$similar]);
$likePosition = strpos($html, 'aria-label="Like. Log in to like this post"');
$commentPosition = strpos($html, 'aria-label="0 comments"');
$savePosition = strpos($html, 'aria-label="Save. Log in to save this post"');
$linkPosition = strpos($html, 'data-copy=');
check_more_like('Post actions keep the requested order', $likePosition !== false && $likePosition < $commentPosition && $commentPosition < $savePosition && $savePosition < $linkPosition);
$commentsPosition = strpos($html, 'id="comments"');
$suggestionsPosition = strpos($html, 'id="more-like-h"');
check_more_like('Suggestions appear after comments', $commentsPosition !== false && $suggestionsPosition > $commentsPosition);

preg_match('~<a href="([^"]+)" class="group mb-6~', $html, $match);
$link = html_entity_decode($match[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
$query = [];
parse_str((string)parse_url($link, PHP_URL_QUERY), $query);
$expectedOrigin = ['page' => 'explore', 'pg' => '2', 'cat' => ['3'], 'q' => 'clay'];
check_more_like('Suggested post keeps Explore filters', ($query['id'] ?? '') === '11' && ($query['from'] ?? []) === $expectedOrigin);

$emptyHtml = show_test_post([]);
check_more_like('No section without matches', strpos($emptyHtml, 'id="more-like-h"') === false);
