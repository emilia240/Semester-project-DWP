<?php
/*
view.php  =  everything the VIEWS (the HTML files in views/) need.

MVC in this project (see README):
  index.php        front controller: the ONE entrance. Reads ?page=... and picks a controller.
  controllers/     the "heavy lifters": read the form, validate, decide what happens next.
  models/          everything that talks to the database (all SQL lives here).
  views/           what the visitor sees: HTML with as little PHP as possible.
This file holds the helpers that connect controllers and views: url(), render(), partial() ...
*/

require_once __DIR__ . '/icons.php';

/*
url() = the address of a page of OUR site.
  url('login')                          ->  index.php?page=login
  url('verify', ['token' => 'abc'])     ->  index.php?page=verify&token=abc
Always build links with this function (not by hand), so a page name is written in one place only.
*/
function url(string $page, array $query = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $query);
}

/*
render() = show a view inside the shared layout.
$vars become normal variables inside the view:  render('auth/login', ['errors' => $errors])  ->  $errors
Layouts:
  'site'  header + footer (normal pages)
  'split' the picture-and-form screen used by log in, join and the password pages
*/
function render(string $view, array $vars = []): void
{
    $vars += ['title' => site_name(), 'layout' => 'site', 'page' => '', 'user' => null];
    extract($vars, EXTR_SKIP);
    $layoutDir = __DIR__ . '/../views/layout/';

    require $layoutDir . 'head.php';
    if ($layout === 'site') {
        require $layoutDir . 'header.php';
    }
    require __DIR__ . '/../views/' . $view . '.php';        // $view is always written by us in a controller, never by a visitor
    if ($layout === 'site') {
        require $layoutDir . 'footer.php';
    }
    require $layoutDir . 'foot.php';
}

/* partial() = include a small reusable piece of HTML (views/partials/...) */
function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/../views/partials/' . $name . '.php';
}

// ---------------------------------------------------------------------
// Forms: show the error under a field
// ---------------------------------------------------------------------

/* The red sentence under a field, or '' when that field has no error. $errors comes from the controller. */
function field_error(array $errors, string $name): string
{
    if (!isset($errors[$name])) {
        return '';
    }
    return '<p class="mt-1 text-sm font-semibold text-error" id="error-' . e($name) . '">' . e($errors[$name]) . '</p>';
}

/* Extra attributes for the <input> itself, so a screen reader also knows the field has a problem. */
function field_attrs(array $errors, string $name): string
{
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="error-' . e($name) . '"' : '';
}

/* 'input-error' (a red border) when the field has an error, otherwise nothing. */
function field_class(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'input-error' : '';
}

// ---------------------------------------------------------------------
// Small pieces
// ---------------------------------------------------------------------

/*
avatar() = a round picture of the user: the profile photo when there is one, otherwise a badge with the initials.
The size comes from a fixed list of ready-made classes, because the Content-Security-Policy does not allow
style="width: 40px" in the HTML. The colour depends on the user id, so a person always gets the same colour.
*/
function avatar(array $user, int $size = 40): string
{
    $sizes = [
        24 => 'size-6 text-[10px]',
        36 => 'size-9 text-sm',
        40 => 'size-10 text-base',
        48 => 'size-12 text-lg',
        56 => 'size-14 text-xl',
        64 => 'size-16 text-2xl',
        120 => 'size-30 text-5xl',
    ];
    $colors = ['bg-[#4a6a3c] text-white', 'bg-[#3f5d85] text-white', 'bg-[#8a5a12] text-white', 'bg-[#a14a26] text-white', 'bg-[#6a4f93] text-white'];

    // A profile photo: the file name comes from the database, but we still only accept a name that looks EXACTLY like
    // the ones we make (32 letters/numbers + .jpg). preg_match() checks a text against such a pattern.
    // && means "and": the member has a photo (isset) AND the name has the right shape.
    if (isset($user['AvatarFile']) && preg_match('/^[a-f0-9]{32}\.jpg$/', $user['AvatarFile'])) {
        $photoClass = 'inline-block shrink-0 rounded-full bg-base-300 object-cover ' . ($sizes[$size] ?? $sizes[40]);
        return '<img src="' . e(ImageUploader::url($user['AvatarFile'])) . '" alt="" class="' . $photoClass . '">';
    }

    $color   = $colors[$user['UserID'] % count($colors)];
    $letters = mb_strtoupper(mb_substr($user['FirstName'], 0, 1) . mb_substr($user['LastName'], 0, 1));

    return '<span class="inline-flex shrink-0 items-center justify-center rounded-full font-display font-semibold '
        . $color . ' ' . ($sizes[$size] ?? $sizes[40]) . '" aria-hidden="true">' . e($letters) . '</span>';
}


// ---------------------------------------------------------------------
// Posts
// ---------------------------------------------------------------------

/*
when() = "just now", "3 hours ago", "yesterday", "12 Mar" for a date from the database.
*/
function when(string $dateTime): string
{
    $ts = strtotime($dateTime);
    $now = time();
    $diff = $now - $ts;
    if ($diff < 60) {
        return 'just now';
    }
    if (date('Y-m-d', $ts) === date('Y-m-d', $now)) {
        if ($diff < 3600) {
            $m = intdiv($diff, 60);
            return $m . ' minute' . ($m === 1 ? '' : 's') . ' ago';
        }
        $h = intdiv($diff, 3600);
        return $h . ' hour' . ($h === 1 ? '' : 's') . ' ago';
    }
    $days = (int)floor((strtotime(date('Y-m-d', $now)) - strtotime(date('Y-m-d', $ts))) / 86400);
    if ($days === 1) {
        return 'yesterday';
    }
    if ($days < 7) {
        return $days . ' days ago';
    }
    return date('Y', $ts) === date('Y', $now) ? date('j M', $ts) : date('j M Y', $ts);
}

/*
format_text() = the text of a post, made safe and a little nicer.
Step 1 is ALWAYS e(): every < and > from the visitor becomes harmless text, so nobody can post a script.
Only after that do we turn **bold**, *italic*, links and #tags into HTML, using only tags we write ourselves.
Links only match http:// and https:// (never javascript:), open in a new tab, and show the "do you trust this link?" warning first.
A link shows only the website name (etsy.com) as its text. The full address stays inside the link itself.
$shortLinks = false shows the whole address instead (used where the full address must be seen: the editor and the admin report).
*/
function format_text(string $text, bool $shortLinks = true): string
{
    $safe = e($text);
    $safe = preg_replace('~\*\*\*(.+?)\*\*\*~s', '<strong><em>$1</em></strong>', $safe);   // ***both*** first, so the tags nest correctly
    $safe = preg_replace('~\*\*(.+?)\*\*~s', '<strong>$1</strong>', $safe);
    // *italic*: the opening * must touch the first word, a space before the closing * is forgiven (a double click often selects it).
    $safe = preg_replace('~(?<![\w*])\*(?!\s)(.+?)\*(?![\w*])~s', '<em>$1</em>', $safe);
    // Keep links and our formatting tags separate so a #tag cannot insert HTML into an href.
    $parts = preg_split('~(<[^>]+>|https?://[^\s<]+)~i', $safe, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $index => $part) {
        if ($index % 2 === 1) {
            if ($part[0] !== '<') {
                // The words shown for the link. We start with the whole address.
                $linkText = $part;
                if ($shortLinks) {
                    // parse_url() cuts an address into pieces. PHP_URL_HOST asks for the website name only, like www.etsy.com.
                    $host = parse_url($part, PHP_URL_HOST);
                    // is_string() is true when we really got some words back (not "false" or "null").
                    if (is_string($host) && $host !== '') {
                        $linkText = $host;
                        // If the name starts with www. take those 4 letters away, so it reads etsy.com.
                        if (strpos($host, 'www.') === 0) {
                            $linkText = substr($host, 4);
                        }
                    }
                }
                $parts[$index] = '<a href="' . $part . '" data-ext rel="nofollow noopener noreferrer" target="_blank" class="link link-primary">' . $linkText . '</a>';
            }
            continue;
        }
        $parts[$index] = preg_replace('~(?<![\w&/=])#([\p{L}\p{N}_]+)~u', '<span class="font-bold text-primary">#$1</span>', $part);
    }
    return nl2br(implode('', $parts));
}

// Plain words for short admin lists and e-mails, without showing the saved formatting marks.
function plain_formatted_text(string $text): string
{
    // Keep the full address in notifications and admin messages.
    $html = format_text($text, false);
    $html = str_replace('<br />', '', $html);
    $plain = strip_tags($html);
    return html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// In the visual editor, the <br> already makes a new line. Do not add a second one after it.
function editor_formatted_text(string $text): string
{
    // false = keep the whole address as the link text: the editor reads this text back when the member saves.
    $html = format_text($text, false);
    return str_replace(["<br />\r\n", "<br />\n", "<br />\r"], '<br>', $html);
}

/*
image_attrs() = width="600" height="400" for a stored picture, so the page does not jump around while pictures load.
(The Content-Security-Policy does not allow style="aspect-ratio: ..." in the HTML, but width and height attributes are fine.)
*/
function image_attrs(string $fileName, bool $thumb = false): string
{
    $path = ROOT_PATH . '/' . ImageUploader::url($fileName, $thumb);
    $size = is_file($path) ? @getimagesize($path) : false;
    return $size ? 'width="' . (int)$size[0] . '" height="' . (int)$size[1] . '"' : '';
}
