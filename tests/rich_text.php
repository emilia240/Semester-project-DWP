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

// A link shows only the website name, the full address stays in the href.
$short = format_text('See https://www.etsy.com/shop/abc?x=1&y=2 now');
check_rich_text('A link shows only the website name, without www.', strpos($short, '>etsy.com</a>') !== false);
check_rich_text('The full address stays inside the link', strpos($short, 'href="https://www.etsy.com/shop/abc?x=1&amp;y=2"') !== false);

// With false the whole address is the link text (editor and admin report).
$full = format_text('See https://www.etsy.com/shop/abc now', false);
check_rich_text('With false the link text is the whole address', strpos($full, '>https://www.etsy.com/shop/abc</a>') !== false);

// The editor must read the whole address back, or saving would turn the link into only a website name.
$editorLink = editor_formatted_text('See https://www.etsy.com/shop/abc now');
check_rich_text('The editor keeps the whole address as link text', strpos($editorLink, '>https://www.etsy.com/shop/abc</a>') !== false);

// Notifications and admin messages need the whole address, including its path and query.
$plainLink = plain_formatted_text('See https://www.etsy.com/shop/abc?x=1&y=2 now');
check_rich_text('Plain text keeps the whole address', $plainLink === 'See https://www.etsy.com/shop/abc?x=1&y=2 now');

// A script address is not a link at all, and a tag inside a link is still harmless.
$bad = format_text('javascript:alert(1) <script>x</script> https://a.com/<b>');
check_rich_text('No script tag comes out', strpos($bad, '<script>') === false);
