<?php
/*
Checks the maker card with example data, without connecting to a database.
Run with: php tests/maker_card_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/includes/post_navigation.php';

class ImageUploader
{
    public static function url(string $file, bool $thumb = false): string
    {
        return 'uploads/' . $file;
    }
}

function check_maker_card(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Show the real card with one maker and a comment instead of reading the database.
function show_maker_card(): string
{
    $maker = [
        'PostID' => 10, 'UserID' => 2, 'PostTitle' => 'A <vase>',
        'CoverFile' => 'vase.jpg', 'AltText' => 'A vase', 'Username' => 'claymaker',
        'FirstName' => 'A', 'LastName' => 'Maker', 'AvatarFile' => null, 'Tagline' => 'Made by hand',
    ];
    $comments = [['CommentText' => 'Beautiful work']];
    $postOrigin = ['page' => 'home'];
    $wide = true;
    ob_start();
    require ROOT_PATH . '/views/partials/maker_card.php';
    return ob_get_clean();
}

$_SESSION = ['user_id' => 1];
$memberCard = show_maker_card();
$usernamePosition = strpos($memberCard, '>claymaker</a>');
$headingPosition = strpos($memberCard, '>Maker of the week</h2>');
check_maker_card('Maker username comes before the heading', $usernamePosition !== false && $usernamePosition < $headingPosition);
check_maker_card('The maker tagline is not shown on the card', strpos($memberCard, 'Made by hand') === false);
check_maker_card('Photo link contains the work pill and the escaped post title', preg_match('~<a href="[^"]*page=post[^"]*"[^>]*aria-label="Open A &lt;vase&gt;">.*?Check out their work.*?</a>~s', $memberCard) === 1);
check_maker_card('Comments and the maker profile link remain available', strpos($memberCard, 'Beautiful work') !== false && strpos($memberCard, 'page=profile&amp;id=2') !== false);

$_SESSION = [];
$visitorCard = show_maker_card();
check_maker_card('Visitors can open the post but not the member profile', strpos($visitorCard, 'page=post') !== false && strpos($visitorCard, 'page=profile') === false);
