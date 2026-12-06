<?php
/*
Checks the followers page and its privacy rules with example data, without opening a database.
Run with: php tests/followers_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';
require_once ROOT_PATH . '/models/UserModel.php';
require_once ROOT_PATH . '/controllers/BaseController.php';
require_once ROOT_PATH . '/controllers/ProfileController.php';

// Fake statements return a profile and empty lists rather than sending SQL to a database.
class ExampleFollowerStatement extends PDOStatement
{
    public string $query;
    public array $profile;
    public array $values = [];

    public function __construct(string $query, array $profile)
    {
        $this->query = $query;
        $this->profile = $profile;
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
        return $this->profile;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return [];
    }
}

class ExampleFollowerConnection extends PDO
{
    public array $profile;
    public array $statements = [];

    public function __construct(array $profile)
    {
        $this->profile = $profile;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $statement = new ExampleFollowerStatement($query, $this->profile);
        $this->statements[] = $statement;
        return $statement;
    }
}

// Capture the controller's decisions without rendering the shared page layout.
class ExampleFollowerController extends ProfileController
{
    public ?array $shown = null;
    public bool $missing = false;

    protected function render(string $view, array $vars = []): void
    {
        $this->shown = $vars;
    }

    protected function notFound(): void
    {
        $this->missing = true;
    }
}

function check_followers(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

// Render the real list with examples of public, private and own profiles.
function show_follower_page(array $member, array $followerRows, array $followingRows, string $tab, bool $listsHidden, bool $isAdmin): string
{
    $myId = 1;
    ob_start();
    require ROOT_PATH . '/views/profile/followers.php';
    return ob_get_clean();
}

$_SESSION = ['user_id' => 1];
$member = [
    'UserID' => 2, 'Username' => 'owner', 'IsProfilePublic' => 1,
    'ShowFollowerCount' => 1, 'IsBanned' => 0, 'BannedUntil' => null,
];
$publicRow = [
    'UserID' => 3, 'Username' => 'clay', 'FirstName' => 'A <maker>', 'LastName' => 'Person',
    'AvatarFile' => null, 'Badge' => null, 'ViewerFollows' => 1, 'IsProfilePublic' => 1,
];
$privateRow = $publicRow;
$privateRow['UserID'] = 4;
$privateRow['Username'] = 'private';
$privateRow['IsProfilePublic'] = 0;
$ownRow = $publicRow;
$ownRow['UserID'] = 1;
$ownRow['Username'] = 'myself';

$page = show_follower_page($member, [$publicRow, $privateRow, $ownRow], [], 'followers', false, false);
check_followers('Names are escaped', strpos($page, 'A &lt;maker&gt;') !== false && strpos($page, 'A <maker>') === false);
check_followers('Following button keeps the list owner and tab', strpos($page, 'aria-label="Unfollow @clay"') !== false && strpos($page, 'name="back_followers" value="2"') !== false && strpos($page, 'name="back_tab" value="followers"') !== false);
check_followers('Private profile stays visible without a follow button', strpos($page, '@private') !== false && strpos($page, 'Unfollow @private') === false);
check_followers('There is no follow button for yourself', strpos($page, 'Unfollow @myself') === false);
$adminPage = show_follower_page($member, [$privateRow], [], 'followers', false, true);
check_followers('Admins can follow private profiles as on the profile page', strpos($adminPage, 'Unfollow @private') !== false);
$followingPage = show_follower_page($member, [], [$publicRow], 'following', false, false);
check_followers('Following tab shows its list and return tab', strpos($followingPage, '>Following</h1>') !== false && strpos($followingPage, 'name="back_tab" value="following"') !== false);
$hiddenPage = show_follower_page($member, [$publicRow], [], 'followers', true, false);
check_followers('Hidden lists do not show member rows', strpos($hiddenPage, 'keeps these lists private') !== false && strpos($hiddenPage, '@clay') === false);

// Check the controller does not load hidden lists and blocks another member's private profile.
$_GET = ['id' => '2'];
$hiddenMember = $member;
$hiddenMember['ShowFollowerCount'] = 0;
$db = new ExampleFollowerConnection($hiddenMember);
$controller = new ExampleFollowerController($db, ['UserID' => 1, 'RoleName' => 'member'], 'followers');
$controller->followers();
check_followers('Hidden follower lists are not fetched', $controller->shown['listsHidden'] === true && count($db->statements) === 1);
$privateMember = $member;
$privateMember['IsProfilePublic'] = 0;
$db = new ExampleFollowerConnection($privateMember);
$controller = new ExampleFollowerController($db, ['UserID' => 1, 'RoleName' => 'member'], 'followers');
$controller->followers();
check_followers('Another member cannot open private profile lists', $controller->missing && count($db->statements) === 1);
$db = new ExampleFollowerConnection($privateMember);
$controller = new ExampleFollowerController($db, ['UserID' => 1, 'RoleName' => 'admin'], 'followers');
$controller->followers();
check_followers('An admin can open private profile lists', !$controller->missing && $controller->shown['isAdmin'] === true && count($db->statements) === 3);
$db = new ExampleFollowerConnection($hiddenMember);
$controller = new ExampleFollowerController($db, ['UserID' => 2, 'RoleName' => 'member'], 'followers');
$controller->followers();
check_followers('The owner can see their hidden lists', $controller->shown['listsHidden'] === false && count($db->statements) === 3);

// Both queries include the privacy setting and use the viewer and list owner separately.
$db = new ExampleFollowerConnection($member);
$users = new UserModel($db);
$users->followersOf(2, 1);
$users->followingOf(2, 1);
foreach ($db->statements as $statement) {
    check_followers('List query includes privacy and binds both members', strpos($statement->query, 'u.`IsProfilePublic`') !== false && $statement->values[':viewer'] === 1 && $statement->values[':id'] === 2);
}
