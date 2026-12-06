<?php
/*
Checks the post Back links without a database or changes to posts.
Run with: php tests/post_navigation.php
*/
require_once __DIR__ . '/../includes/view.php';
require_once __DIR__ . '/../includes/post_navigation.php';

// Stop with a clear error if a navigation result is not what we expect.
function check_navigation(string $name, bool $correct): void
{
    if (!$correct) {
        echo "FAIL: " . $name . PHP_EOL;
        exit(1);
    }
    echo "PASS: " . $name . PHP_EOL;
}

// A filtered Explore page stays intact through the post and its forms.
$_GET['from'] = ['page' => 'explore', 'pg' => '2', 'q' => ' bird ', 'cat' => ['3', '7', '3']];
$expected = 'index.php?page=explore&pg=2&cat%5B0%5D=3&cat%5B1%5D=7&q=bird';
check_navigation('Explore filters and page', post_back_url() === $expected);
$formUrl = url_with_post_origin('add-comment');
parse_str((string)parse_url($formUrl, PHP_URL_QUERY), $formQuery);
check_navigation('Origin travels with forms', post_origin($formQuery['from']) === post_origin($_GET['from']));

// Home keeps the selected feed, sort and page.
$_GET['from'] = ['page' => 'home', 'pg' => '2', 'tab' => 'following', 'sort' => 'newest'];
check_navigation('Home feed choices', post_back_url() === 'index.php?page=home&pg=2&tab=following&sort=newest');

// A profile retains its member and filter.
$_GET['from'] = ['page' => 'profile', 'id' => '5', 'show' => 'draft'];
check_navigation('Profile and filter', post_back_url() === 'index.php?page=profile&id=5&show=draft');

// A post opened from a notification returns to the notification list.
$_GET['from'] = ['page' => 'notifications'];
check_navigation('Notifications return page', post_back_url() === 'index.php?page=notifications');

// A shared link or an outside page never becomes a redirect to another site.
$_GET = [];
check_navigation('Shared post falls back to Home', post_back_url() === 'index.php?page=home');
$_GET['from'] = ['page' => 'https://example.com', 'id' => '5'];
check_navigation('Outside page is rejected', post_back_url() === 'index.php?page=home');

// Invalid values cannot turn into unexpected page parameters.
$_GET['from'] = ['page' => 'explore', 'pg' => ['2'], 'q' => str_repeat('a', 51), 'cat' => ['x', ['3']]];
check_navigation('Invalid filters are ignored', post_back_url() === 'index.php?page=explore');

// A board keeps its id, so Back on a post comes back to the same board.
$_GET['from'] = ['page' => 'board', 'id' => '7'];
check_navigation('Board return page', post_back_url() === 'index.php?page=board&id=7');

// Only digits are accepted as the id of a board.
$_GET['from'] = ['page' => 'board', 'id' => 'abc'];
check_navigation('Board with a bad id', post_back_url() === 'index.php?page=board');

// Challenge entries return to the same challenge, but an invalid id is dropped.
$_GET['from'] = ['page' => 'challenge', 'id' => '7'];
check_navigation('Challenge return page', post_back_url() === 'index.php?page=challenge&id=7');
$_GET['from'] = ['page' => 'challenge', 'id' => 'abc'];
check_navigation('Challenge with a bad id', post_back_url() === 'index.php?page=challenge');

// The Saved page keeps its tab. Any other word is dropped.
$_GET['from'] = ['page' => 'saved', 'tab' => 'boards'];
check_navigation('Saved boards tab', post_back_url() === 'index.php?page=saved&tab=boards');
$_GET['from'] = ['page' => 'saved', 'tab' => 'nonsense'];
check_navigation('Saved with a bad tab', post_back_url() === 'index.php?page=saved');

// Board links remember which Boards tab the member came from.
$_GET['from'] = ['page' => 'home', 'tab' => 'boards'];
check_navigation('Home boards tab', post_back_url() === 'index.php?page=home&tab=boards');
$_GET['from'] = ['page' => 'profile', 'id' => '5', 'tab' => 'boards'];
check_navigation('Profile boards tab', post_back_url() === 'index.php?page=profile&id=5&tab=boards');
