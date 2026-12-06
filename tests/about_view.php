<?php
/*
Checks About page paragraphs and principles with example text, without a database.
Run with: php tests/about_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
define('SITE_NAME', 'To Be Human');
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/controllers/BaseController.php';
require_once ROOT_PATH . '/controllers/AboutController.php';

// Give the controller example settings instead of querying the database.
class SiteSettingModel
{
    public static string $description = '';

    public function __construct(PDO $db)
    {
    }

    public function get(): ?array
    {
        return ['SiteDescription' => self::$description];
    }

    public function name(): string
    {
        return SITE_NAME;
    }
}

class ExampleAboutConnection extends PDO
{
    public function __construct()
    {
    }
}

// Capture the controller's data before rendering it in the real About view.
class ExampleAboutController extends AboutController
{
    public array $shown = [];

    protected function render(string $view, array $vars = []): void
    {
        $this->shown = $vars;
    }
}

function check_about(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

function about_data(string $description, PDO $db): array
{
    SiteSettingModel::$description = $description;
    $controller = new ExampleAboutController($db, null, 'about');
    $controller->index();
    return $controller->shown;
}

function show_about(array $data, ?array $user): string
{
    $paragraphs = $data['paragraphs'];
    $principles = $data['principles'];
    ob_start();
    require ROOT_PATH . '/views/about.php';
    return ob_get_clean();
}

$db = new ExampleAboutConnection();
$defaultData = about_data(" First paragraph \r\n\r\nSecond paragraph", $db);
check_about('Ordinary paragraphs stay separate', $defaultData['paragraphs'] === ['First paragraph', 'Second paragraph']);
check_about('Default principles appear without custom blocks', count($defaultData['principles']) === 3 && $defaultData['principles'][0][0] === 'No generative content');

$customData = about_data("Introduction <script>\r\n\r\n## Our <principle>\r\nFirst line\r\nSecond line\r\n\r\n## Another\r\nExplanation", $db);
check_about('Custom blocks use their first line as the title', $customData['principles'] === [['Our <principle>', "First line\nSecond line"], ['Another', 'Explanation']]);
check_about('Custom blocks replace the default principles', count($customData['principles']) === 2);
$visitorPage = show_about($customData, null);
check_about('Paragraphs and principle titles are escaped', strpos($visitorPage, 'Introduction &lt;script&gt;') !== false && strpos($visitorPage, 'Our &lt;principle&gt;') !== false && strpos($visitorPage, '<script>') === false);
check_about('Visitors can join and open Guidelines and Contact', strpos($visitorPage, 'page=join') !== false && strpos($visitorPage, 'page=guidelines') !== false && strpos($visitorPage, 'page=contact') !== false);
$memberPage = show_about($customData, ['UserID' => 1]);
check_about('Members do not see the Join button', strpos($memberPage, 'page=join') === false);
