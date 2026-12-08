<?php
/*
Checks how the feed's board lists are built from example rows.
The fake PDO below never connects to a database or executes SQL.
Run with: php tests/board_feed.php
*/
require_once __DIR__ . '/../models/BoardModel.php';

class ExampleBoardStatement extends PDOStatement
{
    public array $values = [];
    public int $columnValue = 0;

    public function __construct(private array $rows)
    {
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

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->columnValue;
    }
}

class ExampleBoardConnection extends PDO
{
    public int $prepared = 0;
    public ExampleBoardStatement $statement;
    public string $query = '';

    public function __construct(array $rows)
    {
        $this->statement = new ExampleBoardStatement($rows);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->prepared++;
        $this->query = $query;
        return $this->statement;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return '7';
    }
}

function check_board_feed(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Two saved posts share one board; the other board has neither post.
$rows = [
    ['BoardID' => 7, 'BoardName' => 'My saved', 'IsDefault' => 1, 'IsPublic' => 0, 'PostID' => 10],
    ['BoardID' => 7, 'BoardName' => 'My saved', 'IsDefault' => 1, 'IsPublic' => 0, 'PostID' => 11],
    ['BoardID' => 8, 'BoardName' => 'Ideas', 'IsDefault' => 0, 'IsPublic' => 0, 'PostID' => null],
];
$db = new ExampleBoardConnection($rows);
$model = new BoardModel($db);
$boards = $model->forFeed(4, [10, 11, 12]);
check_board_feed('Each post gets each board only once', count($boards[10]) === 2 && count($boards[11]) === 2 && count($boards[12]) === 2);
check_board_feed('Saved state belongs to the correct post and board', $boards[10][0]['HasPost'] === 1 && $boards[11][0]['HasPost'] === 1 && $boards[12][0]['HasPost'] === 0 && $boards[10][1]['HasPost'] === 0);
check_board_feed('One request carries the member and all post IDs', $db->prepared === 1 && $db->statement->values === [':me' => 4, ':post0' => 10, ':post1' => 11, ':post2' => 12]);
check_board_feed('An empty feed needs no request', $model->forFeed(4, []) === [] && $db->prepared === 1);

// Check the new board values without running an INSERT.
$db = new ExampleBoardConnection([]);
$model = new BoardModel($db);
$newId = $model->create(4, 'Ideas', '', false);
check_board_feed('An empty description is NULL and a board starts private', $newId === 7 && $db->statement->values[':description'] === null && $db->statement->values[':public'] === 0);
$model->create(4, 'Crafts', 'My ideas', true);
check_board_feed('A description and public choice are passed to the database', $db->statement->values[':description'] === 'My ideas' && $db->statement->values[':public'] === 1);

// Editing checks the owner's other boards and never changes the default board.
$db = new ExampleBoardConnection([]);
$model = new BoardModel($db);
$model->nameTakenByOther(4, 'Crafts', 7);
check_board_feed('Duplicate check excludes the board being edited', strpos($db->query, 'BoardID <> :board') !== false && $db->statement->values === [':me' => 4, ':name' => 'Crafts', ':board' => 7]);
$model->updateText(7, 4, 'Crafts', '');
check_board_feed('Edit keeps the owner and default-board checks and stores an empty description as NULL', strpos($db->query, 'UserID = :me AND IsDefault = 0') !== false && $db->statement->values[':board'] === 7 && $db->statement->values[':me'] === 4 && $db->statement->values[':description'] === null);
$model->updateText(7, 4, 'Crafts', 'My ideas');
check_board_feed('Edit passes a non-empty description', $db->statement->values[':description'] === 'My ideas');

// Each list passes the viewer ID so the card can show whether they saved it.
$model->publicBoards(24, 4);
check_board_feed('Home leaves boards already saved by this member out', strpos($db->query, 'NOT EXISTS (SELECT 1 FROM `UserSavedBoard` saved') !== false && strpos($db->query, 'saved.UserID = :homeViewer') !== false && $db->statement->values[':homeViewer'] === 4 && $db->statement->values[':viewer'] === 4 && $db->statement->values[':limit'] === 24);
$model->publicBoards(24, 0);
check_board_feed('Visitors still see all public boards', strpos($db->query, 'NOT EXISTS (SELECT 1 FROM `UserSavedBoard` saved') === false && $db->statement->values[':viewer'] === 0);
$model->ofOwner(2, true, 4);
check_board_feed('Another member sees only public boards', strpos($db->query, 'b.IsPublic = 1') !== false && $db->statement->values[':owner'] === 2 && $db->statement->values[':viewer'] === 4);
$model->ofOwner(4, false, 4);
check_board_feed('An owner can see private boards too', strpos($db->query, 'b.IsPublic = 1') === false);
