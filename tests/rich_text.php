<?php
/*
Checks how existing formatted text is shown in the editor and in plain admin text.
Run with: php tests/rich_text.php
This test does not connect to a database.
*/
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/view.php';

// Stop with a clear message if text would change or unsafe HTML would be shown.
function check_rich_text(string $name, bool $correct): void
{
    if (!$correct) {
        echo 'FAIL: ' . $name . PHP_EOL;
        exit(1);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

$editor = editor_formatted_text("Hello **maker**\nSecond line");
check_rich_text('Editor shows old bold text and one line break', $editor === 'Hello <strong>maker</strong><br>Second line');

$plain = plain_formatted_text("Hello **maker**\n<a>&");
check_rich_text('Admin text keeps words and line breaks without marks', $plain === "Hello maker\n<a>&");

$safe = editor_formatted_text('**<script>alert(1)</script>**');
check_rich_text('Editor escapes user HTML', $safe === '<strong>&lt;script&gt;alert(1)&lt;/script&gt;</strong>');
