<?php
/*
Checks sign-up birthdate limits, including leap years, without a database.
Run with: php tests/birthdate_validation.php
*/
define('MIN_AGE', 13);
define('ROOT_PATH', dirname(__DIR__));
define('SITE_NAME', 'To Be Human');
define('TURNSTILE_SITE_KEY', 'example');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/view.php';

// Check the dates on each side of the picker's limits against the age PHP calculates.
$days = ['2026-12-09', '2024-02-29', '2025-02-28', '2025-03-01', '2028-02-29'];
foreach ($days as $day) {
    $today = new DateTime($day);
    [$oldest, $youngest] = birthdate_limits($today);
    $oldestDate = new DateTime($oldest);
    $youngestDate = new DateTime($youngest);
    $tooOld = clone $oldestDate;
    $tooOld->modify('-1 day');
    $tooYoung = clone $youngestDate;
    $tooYoung->modify('+1 day');

    if ($oldestDate->diff($today)->y !== 105 || $tooOld->diff($today)->y !== 106 ||
        $youngestDate->diff($today)->y !== 13 || $tooYoung->diff($today)->y !== 12) {
        echo 'FAIL: Birthdate picker limits on ' . $day . PHP_EOL;
        exit(1);
    }
}
echo 'PASS: Birthdate picker matches age limits, including leap years' . PHP_EOL;

// The server must also accept the two limits and refuse the days just outside them.
$today = new DateTime('today');
[$oldest, $youngest] = birthdate_limits($today);
$tooOld = new DateTime($oldest);
$tooOld->modify('-1 day');
$tooYoung = new DateTime($youngest);
$tooYoung->modify('+1 day');
if (validate_birthdate($oldest) !== '' || validate_birthdate($youngest) !== '' ||
    validate_birthdate($tooOld->format('Y-m-d')) === '' || validate_birthdate($tooYoung->format('Y-m-d')) === '') {
    echo 'FAIL: Server birthdate limits' . PHP_EOL;
    exit(1);
}
echo 'PASS: Server accepts ages 13 through 105' . PHP_EOL;

// Show the real sign-up form with example data, without opening a database.
class SiteSettingModel
{
    public function __construct(PDO $db) {}
    public function name(): string { return SITE_NAME; }
}
class ExampleBirthdateConnection extends PDO
{
    public function __construct() {}
}
$db = new ExampleBirthdateConnection();
$_SESSION = [];
$authPicture = null;
$old = ['first_name' => '', 'last_name' => '', 'username' => '', 'email' => '', 'birthdate' => '', 'human_made' => false];
$errors = ['birthdate' => 'Please check your birthdate.'];
ob_start();
require ROOT_PATH . '/views/auth/join.php';
$html = ob_get_clean();
$document = new DOMDocument();
$document->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
$xpath = new DOMXPath($document);
$input = $xpath->query('//input[@id="birthdate"]')->item(0);
$feedback = $xpath->query('//*[@id="birthdate-feedback" and @aria-live="polite"]');
if ($input === null || $input->getAttribute('min') !== $oldest || $input->getAttribute('max') !== $youngest ||
    strpos($input->getAttribute('aria-describedby'), 'error-birthdate') === false ||
    strpos($input->getAttribute('aria-describedby'), 'birthdate-feedback') === false ||
    $feedback->length !== 1 || strpos($html, 'We never show it.') !== false) {
    echo 'FAIL: Birthdate picker and guidance' . PHP_EOL;
    exit(1);
}
echo 'PASS: Sign-up has the correct picker limits and accessible feedback' . PHP_EOL;
