<?php
/*
Post navigation keeps the page a visitor came from while they use a post.
It only accepts our own page names and their known filter values.
*/

// Check the return information from a link before using it.
function post_origin($value): array
{
    if (!is_array($value) || !isset($value['page']) || !is_string($value['page'])) {
        return [];
    }

    $page = $value['page'];
    if (!in_array($page, ['home', 'explore', 'profile', 'members', 'notifications', 'board', 'saved', 'challenge'], true)) {
        return [];
    }

    $origin = ['page' => $page];

    // These pages use a numbered page and a list of craft IDs.
    if ($page === 'home' || $page === 'explore') {
        if (isset($value['pg']) && is_scalar($value['pg'])) {
            $number = (string)$value['pg'];
            if (ctype_digit($number) && strlen($number) <= 4 && (int)$number > 0) {
                $origin['pg'] = $number;
            }
        }
        if (isset($value['cat']) && is_array($value['cat'])) {
            $crafts = [];
            foreach ($value['cat'] as $craft) {
                if (!is_scalar($craft)) {
                    continue;
                }
                $id = (string)$craft;
                if (ctype_digit($id) && strlen($id) <= 4 && (int)$id > 0) {
                    $crafts[$id] = $id;
                }
            }
            if (count($crafts) > 0) {
                $origin['cat'] = array_values($crafts);
            }
        }
    }

    // Search text is limited in the same way as on Explore.
    if ($page === 'explore' && isset($value['q']) && is_string($value['q'])) {
        $search = trim($value['q']);
        if (mb_check_encoding($search, 'UTF-8') && mb_strlen($search) <= 50 && $search !== '') {
            $origin['q'] = $search;
        }
    }

    // Keep only the feed choices that Home understands.
    if ($page === 'home') {
        if (isset($value['tab']) && in_array($value['tab'], ['hot', 'boards', 'following'], true)) {
            $origin['tab'] = $value['tab'];
        }
        if (isset($value['sort']) && in_array($value['sort'], ['hot', 'newest'], true)) {
            $origin['sort'] = $value['sort'];
        }
    }

    // A profile, a board or a challenge has an id. The profile may also show only drafts.
    if ($page === 'profile' || $page === 'board' || $page === 'challenge') {
        if (isset($value['id']) && is_scalar($value['id'])) {
            $id = (string)$value['id'];
            if (ctype_digit($id) && strlen($id) <= 10 && (int)$id > 0) {
                $origin['id'] = $id;
            }
        }
        if ($page === 'profile' && isset($value['show']) && in_array($value['show'], ['all', 'published', 'draft'], true)) {
            $origin['show'] = $value['show'];
        }
    }

    // The Saved page and the profile know two tabs.
    if ($page === 'saved' || $page === 'profile') {
        if (isset($value['tab']) && in_array($value['tab'], ['posts', 'boards'], true)) {
            $origin['tab'] = $value['tab'];
        }
    }

    return $origin;
}

// Add the checked origin to a link or form action so the next page can keep it.
function url_with_post_origin(string $page, array $query = [], ?array $origin = null): string
{
    if ($origin === null) {
        $origin = [];
        if (isset($_GET['from'])) {
            $origin = post_origin($_GET['from']);
        }
    } else {
        $origin = post_origin($origin);
    }
    if (count($origin) > 0) {
        $query['from'] = $origin;
    }
    return url($page, $query);
}

// Build the Back link using our own route helper, never an outside address.
function post_back_url(): string
{
    $origin = [];
    if (isset($_GET['from'])) {
        $origin = post_origin($_GET['from']);
    }
    if (count($origin) === 0) {
        return url('home');
    }
    $page = $origin['page'];
    unset($origin['page']);
    return url($page, $origin);
}
