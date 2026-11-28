<?php
/*
ExploreController  =  the Explore page: a wall of posts to browse.
It shows the newest posts of everybody, with pages. The craft filter lists EVERY craft: tick one or more and the wall shows only
posts that have one of the ticked crafts. Nothing ticked = all posts. A search bar on top finds posts by words in the title, a tag, the maker's name or a craft.
The search and the craft filter work together: the words AND the ticked crafts must both fit.
Everybody may open it (see the route table in index.php). Like the front page, a visitor only gets a taste
(the first 6 posts, no pages) and a prompt to join. A member gets 12 posts on a page.

The page number comes from the address (?pg=2). The address is user input, so it is checked:
  pg    must be digits only, and at least 1 (anything else silently becomes 1)
  cat   the ticked crafts (?cat[]=3&cat[]=7). Only real craft ids are kept, everything else is ignored.
  q     the search words (?q=crochet). It must be text and at most 50 characters. Anything else becomes "no search".

Pages work with LIMIT and OFFSET: page 3 with 12 per page = skip 24 posts, take 12.
We ask for ONE MORE post than we show. If that extra post exists there is a next page, and we did not need a second
query that counts all posts.
*/
class ExploreController extends BaseController
{
    private const PER_PAGE_MEMBER  = 12;
    private const PER_PAGE_VISITOR = 6;
    private const MAX_PAGE         = 9999;    // Limits the OFFSET used by a page number from the address.
    private const MAX_SEARCH       = 50;      // The most characters a search may have.

    public function index(): void
    {
        // Read the page number. It starts as 1 and only changes when the address holds a good number.
        $pg = 1;
        // ?? '1' means: when there is no pg in the address, use the text '1'.
        $pgFromAddress = $_GET['pg'] ?? '1';
        // && means "and also". ctype_digit is true when the text has digits only. A text longer than 4 characters is too big.
        if (is_string($pgFromAddress) && ctype_digit($pgFromAddress) && strlen($pgFromAddress) <= 4) {
            // (int) turns the text "3" into the number 3.
            $pg = (int)$pgFromAddress;
        }
        if ($pg < 1) {
            $pg = 1;
        }
        if ($pg > self::MAX_PAGE) {
            $pg = self::MAX_PAGE;
        }

        // The search words from the address (user input, so readSearch() checks them). An empty text means no search.
        $search = $this->readSearch();

        // The craft choices: one for EVERY craft (visitors too). The ticked ones come from the address.
        $craftModel = new CategoryModel($this->db);
        $allCrafts  = $craftModel->all();
        $pickedIds  = $this->readPickedCrafts($allCrafts);

        $chips = [];
        foreach ($allCrafts as $craft) {
            $craftId = (int)$craft['CategoryID'];
            $isOn    = in_array($craftId, $pickedIds, true);

            $chips[] = [
                'id'   => $craftId,
                'name' => $craft['CategoryName'],
                'on'   => $isOn,
            ];
        }

        // A visitor only gets the first 6 posts. A member gets 12 posts on every page.
        $visitor = $this->user === null;
        $perPage = self::PER_PAGE_MEMBER;
        if ($visitor) {
            $perPage = self::PER_PAGE_VISITOR;
            $pg      = 1;
        }
        $offset = ($pg - 1) * $perPage;

        // The newest published posts. The model already hides drafts and posts of banned members.
        $model   = new PostModel($this->db);
        // $pickedIds = the ticked crafts. An empty list means: no filter, all posts.
        // $search = the typed words. An empty text means: no search.
        $rows    = $model->latest($perPage + 1, $offset, $this->viewerId(), $pickedIds, $search);
        $hasNext = count($rows) > $perPage;
        // array_slice keeps only the posts we show. The extra post (only used to find out about the next page) is dropped.
        $posts   = array_slice($rows, 0, $perPage);

        // Do not offer a Next link that would lead back to the same maximum page.
        $atPageLimit = false;
        if (!$visitor && $pg === self::MAX_PAGE && $hasNext) {
            $atPageLimit = true;
        }

        $this->render('explore', [
            'title'       => 'Explore',
            'posts'       => $posts,
            'hasNext'     => $hasNext,
            'atPageLimit' => $atPageLimit,
            'pg'          => $pg,
            'chips'       => $chips,
            'pickedIds'   => $pickedIds,
            'search'         => $search,
            // Remember the applied choices when a photo opens a post.
            'postOrigin'     => ['page' => 'explore', 'pg' => $pg, 'cat' => $pickedIds, 'q' => $search],
            // "Clear" for the ticks keeps the search words. "Clear search" keeps the ticks.
            'clearUrl'       => $this->exploreUrl([], $search),
            'clearSearchUrl' => $this->exploreUrl($pickedIds, ''),
        ]);
    }

    // The address of the Explore page with the given ticked craft ids and search words. Used by the Clear links.
    // #explore-crafts is a jump point: after a click the browser scrolls to the craft filter.
    private function exploreUrl(array $craftIds, string $search): string
    {
        $query = [];
        if (count($craftIds) > 0) {
            $query['cat'] = $craftIds;
        }
        if ($search !== '') {
            $query['q'] = $search;
        }
        return url('explore', $query) . '#explore-crafts';
    }

    // Read ?q=... from the address. It is user input, so it is checked. Anything wrong quietly becomes "" (no search).
    private function readSearch(): string
    {
        $fromAddress = $_GET['q'] ?? '';      // ?? '' means: no q in the address = an empty text
        // ?q[]=x gives a list, not text. ! means "not". We ignore it.
        if (!is_string($fromAddress)) {
            return '';
        }
        // trim cuts the spaces off the start and the end.
        $text = trim($fromAddress);
        // A text that is too long is ignored. mb_strlen counts letters like æ ø å as one character each.
        if (mb_strlen($text) > self::MAX_SEARCH) {
            return '';
        }
        return $text;
    }

    // Read ?cat[]=... from the address. The address is user input, so we only keep ids that are REAL crafts.
    // $allCrafts = the rows from CategoryModel::all(). Anything that is not a real craft id is silently left out.
    // (HomeController has the same function for the chips on the front page.)
    private function readPickedCrafts(array $allCrafts): array
    {
        $fromAddress = $_GET['cat'] ?? [];      // ?? [] means: no cat in the address = an empty list
        if (!is_array($fromAddress)) {
            return [];
        }

        $realIds = [];
        foreach ($allCrafts as $craft) {
            $realIds[] = (int)$craft['CategoryID'];
        }

        $picked = [];
        foreach ($fromAddress as $value) {
            // Only text made of digits can be an id. || means "or" and ! means "not": skip it when it is not text, or not digits, or too long.
            // (int) turns the text "7" into the number 7.
            if (!is_string($value) || !ctype_digit($value) || strlen($value) > 4) {
                continue;
            }
            $craftId = (int)$value;
            if (in_array($craftId, $realIds, true)) {
                $picked[$craftId] = $craftId;     // using the id as the key removes doubles (same craft twice)
            }
        }
        return array_values($picked);
    }
}
