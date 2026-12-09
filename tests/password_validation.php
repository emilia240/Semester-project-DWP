<?php
/*
Checks the rules for new passwords without connecting to a database.
Run with: php tests/password_validation.php
*/
require_once __DIR__ . '/../includes/functions.php';

// Each example checks one rule or an allowed password.
$examples = [
    ['A123456789', 'small letter'],
    ['abcd123!', 'capital letter'],
    ['Abcdefg!', 'number'],
    ['abcdEFG1', 'symbol'],
    ['Abcd123 ', 'symbol'],
    ['Abcd123æ', 'symbol'],
    ['Abcd123!', ''],
    ['Abcd123£', ''],
    ['Abc1!', 'at least 8'],
    [str_repeat('a', 65) . 'B12345!', ''],
    [str_repeat('a', 66) . 'B12345!', 'at most 72'],
];

foreach ($examples as $example) {
    $message = validate_password($example[0], 'another-user', 'another@example.com');
    // An empty expected message means the password is accepted.
    if ($example[1] === '') {
        $correct = ($message === '');
    } else {
        $correct = (strpos($message, $example[1]) !== false);
    }
    if (!$correct) {
        echo 'FAIL: Password validation' . PHP_EOL;
        exit(1);
    }
}
echo 'PASS: New password requirements' . PHP_EOL;
