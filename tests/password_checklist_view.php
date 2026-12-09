<?php
/*
Checks the new-password checklist on all three pages without a database.
Run with: php tests/password_checklist_view.php
*/
define('ROOT_PATH', dirname(__DIR__));
define('SITE_NAME', 'To Be Human');
define('MIN_AGE', 13);
define('TURNSTILE_SITE_KEY', 'example');
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/view.php';

// These examples give the pages a site name without opening a database.
class SiteSettingModel
{
    public function __construct(PDO $db) {}
    public function name(): string { return SITE_NAME; }
}

class ExamplePasswordConnection extends PDO
{
    public function __construct() {}
}

$db = new ExamplePasswordConnection();
$_SESSION = [];
$authPicture = null;
$old = ['first_name' => '', 'last_name' => '', 'username' => '', 'email' => '', 'birthdate' => '', 'human_made' => false];
$errors = ['password' => 'Choose a stronger password.'];
$error = '';
$rawToken = 'example';
$user = ['FirstName' => 'A', 'LastName' => 'Maker', 'Username' => 'maker', 'Email' => 'example@example.com', 'RoleName' => 'admin', 'EmailVerifiedAt' => '2026-01-01'];
$birthdate = '';
$settings = ['IsProfilePublic' => 1, 'ShowLikes' => 1, 'ShowFollowerCount' => 1, 'NotificationsOn' => 1];

foreach (['auth/join', 'auth/reset', 'account/index'] as $view) {
    // Render the actual view with example data, then inspect its HTML.
    ob_start();
    require ROOT_PATH . '/views/' . $view . '.php';
    $html = ob_get_clean();
    $document = new DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $input = $xpath->query('//input[@data-password-rules and @id="new-password"]');
    $rules = $xpath->query('//*[@id="password-requirements"]//*[@data-password-rule]');
    $label = $xpath->query('//label[@for="new-password"]');
    if ($input->length !== 1 || $rules->length !== 5 || $label->length !== 1) {
        echo 'FAIL: Password checklist on ' . $view . PHP_EOL;
        exit(1);
    }
    // The length guidance is understandable and no status words are shown without JavaScript.
    $list = $xpath->query('//*[@id="password-requirements"]')->item(0);
    if (strpos($list->textContent, 'At least 8 characters') === false || strpos($list->textContent, 'bytes') !== false ||
        $xpath->query('//*[@data-password-mark and not(@hidden)]')->length !== 0 ||
        $xpath->query('//*[@data-password-status and not(@hidden)]')->length !== 0) {
        echo 'FAIL: Password checklist guidance on ' . $view . PHP_EOL;
        exit(1);
    }

    // Screen readers can find both the list and any server-side field error.
    $description = $input->item(0)->getAttribute('aria-describedby');
    if (strpos($description, 'password-requirements') === false) {
        echo 'FAIL: Password checklist description on ' . $view . PHP_EOL;
        exit(1);
    }
    if ($view !== 'auth/reset' && strpos($description, 'error-password') === false) {
        echo 'FAIL: Password error description on ' . $view . PHP_EOL;
        exit(1);
    }
    echo 'PASS: Password checklist on ' . $view . PHP_EOL;
}
