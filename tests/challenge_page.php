<?php
/*
Checks the Challenge page with example rows, without connecting to a database.
Run with: php tests/challenge_page.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/includes/post_navigation.php';
require_once ROOT_PATH . '/models/ChallengeModel.php';
require_once ROOT_PATH . '/controllers/BaseController.php';
require_once ROOT_PATH . '/controllers/ChallengeController.php';

// These example statements return supplied rows instead of using a database.
class ExampleChallengeStatement extends PDOStatement
{
    public mixed $row;
    public array $values = [];

    public function __construct(mixed $row)
    {
        $this->row = $row;
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->values[$param] = $value;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return $this->row;
    }
}

class ExampleChallengeConnection extends PDO
{
    public array $rows;
    public array $queries = [];
    public array $statements = [];

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->queries[] = $query;
        $row = array_shift($this->rows);
        $statement = new ExampleChallengeStatement($row);
        $this->statements[] = $statement;
        return $statement;
    }
}

class ExampleChallengeController extends ChallengeController
{
    public bool $missing = false;
    public array $shown = [];

    protected function notFound(): void
    {
        $this->missing = true;
    }

    protected function render(string $view, array $vars = []): void
    {
        $this->shown = $vars;
    }
}

function check_challenge(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Render the real view with an example challenge and no post images.
function show_challenge(?array $challenge, ?array $user): string
{
    $entries = [];
    $postOrigin = ['page' => 'challenge'];
    $isAdmin = false;
    ob_start();
    require ROOT_PATH . '/views/challenge/show.php';
    return ob_get_clean();
}

$challenge = [
    'ChallengeID' => 7, 'ChallengeName' => 'Clay, <flowers>', 'Description' => 'Make <art>',
    'StartDate' => '2026-12-01', 'EndDate' => '2026-12-07', 'Status' => 'running', 'EntryCount' => 0,
];
$db = new ExampleChallengeConnection([$challenge]);
$model = new ChallengeModel($db);
check_challenge('Running challenge is selected first', $model->current() === $challenge && count($db->queries) === 1);
$db = new ExampleChallengeConnection([false, $challenge]);
$model = new ChallengeModel($db);
check_challenge('Last ended challenge is used when none is running', $model->current() === $challenge && count($db->queries) === 2);
$db = new ExampleChallengeConnection([false, false]);
$model = new ChallengeModel($db);
check_challenge('No current or ended challenge gives null', $model->current() === null);

$_GET = ['id' => 'abc'];
$db = new ExampleChallengeConnection([false]);
$controller = new ExampleChallengeController($db, null, 'challenge');
$controller->index();
check_challenge('Invalid challenge id gives the not-found page', $controller->missing && $db->statements[0]->values[':id'] === 0);

$memberPage = show_challenge($challenge, ['UserID' => 1]);
check_challenge('Challenge theme and description are escaped', strpos($memberPage, '&lt;flowers&gt;') !== false && strpos($memberPage, 'Make &lt;art&gt;') !== false);
check_challenge('Member can open a preselected entry form', strpos($memberPage, 'page=create&amp;challenge=1') !== false);
$visitorPage = show_challenge($challenge, null);
check_challenge('Visitor cannot see the member entry button', strpos($visitorPage, 'Post an entry') === false);
$challenge['Status'] = 'ended';
check_challenge('Ended challenge has no entry button', strpos(show_challenge($challenge, ['UserID' => 1]), 'Post an entry') === false);
check_challenge('No challenge shows a friendly message', strpos(show_challenge(null, null), 'No challenge right now') !== false);
