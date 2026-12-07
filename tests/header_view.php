<?php
/*
Checks the shared page decoration with example pages, without a database.
Run with: php tests/header_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
define('SITE_NAME', 'To Be Human');
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';

// Give the header a site name without reading the database.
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

class ExampleHeaderConnection extends PDO
{
    public function __construct()
    {
    }
}

function show_test_header(string $page): string
{
    $user = null;
    ob_start();
    require ROOT_PATH . '/views/layout/header.php';
    return ob_get_clean();
}

// The home page gets doodles; other pages get one circle hidden from screen readers.
$db = new ExampleHeaderConnection();
$home = show_test_header('home');
$explore = show_test_header('explore');
$circleWrapper = '<div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">';
$circle = 'rounded-full bg-accent/15';
if (strpos($home, 'data-decor') === false || strpos($home, $circle) !== false ||
    strpos($explore, 'data-decor') !== false || strpos($explore, $circleWrapper) === false ||
    strpos($explore, $circle) === false) {
    echo "FAIL: Page decoration" . PHP_EOL;
    exit(1);
}
echo "PASS: Home has doodles; other pages have a decorative circle" . PHP_EOL;
