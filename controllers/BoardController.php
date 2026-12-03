<?php
/*
BoardController  =  saving posts on boards.

  savePost()  POST  put a post on one of MY boards, or take it off again (the same button does both)
  newBoard()  POST  make a new board (and, from the post page, put the post on it right away)

Every button is a POST form with a CSRF token. Who is saving is ALWAYS the member in the login ($this->user), never an id from the form.
The board id comes from the form, but the model is only asked about boards that belong to the member in the login.
*/
class BoardController extends BaseController
{
    // A board name is 1 to 50 characters (the column Board.BoardName is VARCHAR(50)).
    public const NAME_MAX = 50;

    // =================================================================
    //   Put a post on a board, or take it off (the Save box on the post page)
    // =================================================================
    public function savePost(): void
    {
        $this->checkForm();

        $boards  = new BoardModel($this->db);
        $myId    = (int)$this->user['UserID'];   // (int) turns the value into a whole number
        $postId  = $this->readId('post_id');
        $boardId = $this->readId('board_id');
        $back    = post_str('back');

        // Is the board MINE? find() gives the board with its owner. "!== $myId" means "is not exactly my id".
        $board = null;
        if ($boardId > 0) {
            $board = $boards->find($boardId);
        }
        if ($board === null || (int)$board['UserID'] !== $myId) {
            flash_set('error', 'That board does not exist.');
            redirect_to($this->backAddress($back, $postId, 0));
        }

        // Can this post be saved? (It must exist, be published, and its maker must not be banned.)
        if ($postId === 0 || $boards->postCanBeSaved($postId) === false) {
            flash_set('error', 'That post cannot be saved.');
            redirect_to($this->backAddress($back, $postId, $boardId));
        }

        // The model puts the post on the board, or takes it off. It answers true when the post is ON the board now.
        $isOnBoard = $boards->toggleSavedPost($boardId, $postId);
        if ($isOnBoard) {
            flash_set('success', 'Saved to “' . $board['BoardName'] . '”.');
        } else {
            flash_set('info', 'Removed from “' . $board['BoardName'] . '”.');
        }
        redirect_to($this->backAddress($back, $postId, $boardId));
    }

    // =================================================================
    //   A new board (private at first; the owner can make it public on the board page)
    // =================================================================
    public function newBoard(): void
    {
        $this->checkForm();

        $boards = new BoardModel($this->db);
        $myId   = (int)$this->user['UserID'];
        $postId = $this->readId('post_id');   // 0 when the form is not on a post page
        $back   = post_str('back');
        $name   = post_str('name');

        // The name: 1 to 50 characters, and not used by another board of mine.
        // mb_strlen() counts letters, not bytes, so "ä" counts as one.
        $nameLength = mb_strlen($name);
        if ($nameLength < 1 || $nameLength > self::NAME_MAX) {
            flash_set('error', 'Give the board a name of 1 to ' . self::NAME_MAX . ' characters.');
            redirect_to($this->backAddress($back, $postId, 0));
        }
        if ($boards->nameTaken($myId, $name)) {
            flash_set('error', 'You already have a board called “' . $name . '”.');
            redirect_to($this->backAddress($back, $postId, 0));
        }

        $newBoardId = $boards->create($myId, $name);

        // On a post page the post goes on the new board right away.
        if ($postId > 0 && $boards->postCanBeSaved($postId)) {
            $boards->toggleSavedPost($newBoardId, $postId);
            flash_set('success', 'Board “' . $name . '” made and the post is saved on it.');
        } else {
            flash_set('success', 'Board “' . $name . '” made.');
        }
        redirect_to($this->backAddress($back, $postId, $newBoardId));
    }

    // =================================================================
    //   Small helpers (private = only this class may use them)
    // =================================================================

    // The same two checks for every button: it must be a POST, and the CSRF token must be right.
    private function checkForm(): void
    {
        if (!is_post()) {
            redirect_to(url('home'));
        }
        if (!csrf_check()) {
            flash_set('error', 'The form expired. Please try again.');
            redirect_to(url('home'));
        }
    }

    // A number from the form. Only digits are accepted. 0 means "no good number".
    private function readId(string $field): int
    {
        $raw = post_str($field);
        // ctype_digit() = the text has only the digits 0-9. strlen() limits the length so the number cannot be huge.
        if (!ctype_digit($raw) || strlen($raw) > 10) {
            return 0;
        }
        $id = (int)$raw;
        return $id;
    }

    /*
    Where does the member land after a button? $back is a word from the form, and only the words below are understood:
      'home'  the feed, with its checked page and filters.
      'post'  (or anything else)  the post page. url_with_post_origin() keeps the "from" part, so Back still works there.
    The address is always built by url(), never taken from the form, so nobody can send a member to another website.
    */
    private function backAddress(string $back, int $postId, int $boardId): string
    {
        // A feed form carries its checked origin in the address, not an arbitrary return URL.
        if ($back === 'home') {
            return post_back_url() . '#feed';
        }
        if ($postId > 0) {
            return url_with_post_origin('post', ['id' => $postId]);
        }
        return url('home');
    }
}
