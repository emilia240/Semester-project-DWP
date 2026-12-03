<?php
/* The top of every HTML page (up to and including <body>). Needs $title. */

// The site name the admin saved. The tab title is just the name on the home page, and "Page - Name" on every other page.
$siteName  = site_name();
$pageTitle = $siteName;
if ($title !== $siteName) {
    $pageTitle = $title . ' - ' . $siteName;
}

// The look the admin chose. 'default' needs no attribute: it is the original colours.
$look = site_look();
$lookAttribute = '';
if ($look !== 'default') {
    $lookAttribute = ' data-accent="' . e($look) . '"';
}
?>
<!doctype html>
<html lang="en" data-theme="tobehuman"<?= $lookAttribute ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($siteName) ?> is a calm place for work made by human hands. No ads, no AI images.">
    <link rel="preload" href="assets/fonts/fraunces-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/app.css">
    <!-- No "defer": it must run before the page is drawn (see the comment in the file). -->
    <script src="assets/js/theme.js"></script>
</head>
<?php // flex flex-col = the page is one column: header, main and footer under each other. With min-h-screen and "flex-1" on <main> (header.php), the footer stays at the bottom of the screen even on a short page. ?>
<body class="flex min-h-screen flex-col bg-base-200 text-base-content antialiased">
<a href="#main" class="btn btn-primary btn-sm sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[100]">Skip to content</a>
