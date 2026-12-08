<?php
/*
BoardController  =  boards: saving posts on them and the page of one board.

  show()           GET   the page of one board (public: everybody, private: only the owner, everybody else gets 403)
  saved()          GET   the Saved page: tab "Saved posts" and tab "Saved boards"
  saveBoard()      POST  save the public board of somebody else, or take it away again
  savePost()       POST  put a post on one of MY boards, or take it off again (the same button does both)
  newBoard()       POST  make a new board (and, from the post page, put the post on it right away)
  edit()           GET+POST  change the name and the description of my board (the same method shows the form and saves it)
  setPrivacy()     POST  make my board public or private
  confirmDelete()  GET   the "Are you sure?" page for deleting my board (for people without JavaScript)
  delete()         POST  delete my board (the posts on it stay)

Every button is a POST form with a CSRF token. Who is saving is ALWAYS the member in the login ($this->user), never an id from the form.
The board id comes from the form, but the model is only asked about boards that belong to the member in the login.
*/
class BoardController extends BaseController
{
    // A board name is 1 to 50 characters (the column Board.BoardName is VARCHAR(50)).
    public const NAME_MAX = 50;

    // Board descriptions are optional and have at most 200 characters.
    public const DESCRIPTION_MAX = 200;

    // =================================================================
    //   The page of one board
    // =================================================================
    public function show(): void
    {
        $boards  = new BoardModel($this->db);
        $boardId = $this->readQueryId('id');

        // An id that is not a real number can never be a board. find() gives null when there is no such board.
        $board = null;
        if ($boardId > 0) {
            $board = $boards->find($boardId);
        }
        if ($board === null) {
            $this->notFound();
            return;
        }

        // Who is looking? viewerId() is 0 for a visitor. "===" means "is exactly equal".
        $viewerId = $this->viewerId();
        $isOwner  = false;
        if ($viewerId > 0 && $viewerId === (int)$board['UserID']) {
            $isOwner = true;
        }

        // A board of a member who is banned right now is not shown to other people (like his profile).
        if ($isOwner === false && is_banned($board)) {
            $this->notFound();
            return;
        }

        // A private board is only for its owner. Everybody else (also a visitor) gets "403 No access".
        if ((int)$board['IsPublic'] === 0 && $isOwner === false) {
            $this->forbidden();
            return;
        }

        $postModel = new PostModel($this->db);
        $posts     = $postModel->onBoard($boardId, 100, $viewerId);

        // Did I save this board of somebody else? (Only a member who is not the owner can.)
        $isBoardSaved = false;
        if ($viewerId > 0 && $isOwner === false) {
            $isBoardSaved = $boards->isBoardSaved($viewerId, $boardId);
        }

        $this->render('board/show', [
            'title'      => $board['BoardName'],
            'board'      => $board,
            'posts'      => $posts,
            'isOwner'    => $isOwner,
            'isBoardSaved' => $isBoardSaved,
            // The posts opened from here bring the member back to this board with the Back button.
            'postOrigin' => ['page' => 'board', 'id' => $boardId],
        ]);
    }

    // =================================================================
    //   The Saved page (two tabs)
    // =================================================================
    public function saved(): void
    {
        $boards = new BoardModel($this->db);
        $myId   = (int)$this->user['UserID'];

        // Which tab? Only the word "boards" is understood. Anything else (or nothing) means the first tab, "posts".
        $tab = 'posts';
        if (isset($_GET['tab']) && $_GET['tab'] === 'boards') {
            $tab = 'boards';
        }

        // The first tab shows the posts on my board "My saved". The second tab shows my own boards and the boards I saved.
        $defaultBoardId = $boards->defaultBoardId($myId);
        $posts          = [];
        $myBoards       = [];
        $savedBoards    = [];
        if ($tab === 'posts' && $defaultBoardId > 0) {
            $postModel = new PostModel($this->db);
            $posts     = $postModel->onBoard($defaultBoardId, 100, $myId);
        }
        if ($tab === 'boards') {
            $myBoards    = $boards->ofOwner($myId, false, $myId);
            $savedBoards = $boards->savedBy($myId);
        }

        $this->render('board/saved', [
            'title'          => 'Saved',
            'tab'            => $tab,
            'posts'          => $posts,
            'myBoards'       => $myBoards,
            'savedBoards'    => $savedBoards,
            'defaultBoardId' => $defaultBoardId,
            'postOrigin'     => ['page' => 'saved', 'tab' => $tab],
        ]);
    }

    // =================================================================
    //   Save the board of somebody else (or take it away again)
    // =================================================================
    public function saveBoard(): void
    {
        $this->checkForm();

        $boards  = new BoardModel($this->db);
        $myId    = (int)$this->user['UserID'];
        $boardId = $this->readId('board_id');

        $board = null;
        if ($boardId > 0) {
            $board = $boards->find($boardId);
        }

        // The board must exist and be public. A private board cannot be saved (nobody but the owner may even see it).
        // A member cannot save his own board, and a board of a banned member is not shown to others.
        $canSave = false;
        if ($board !== null) {
            $canSave = true;
            if ((int)$board['IsPublic'] === 0) {
                $canSave = false;
            }
            if ((int)$board['UserID'] === $myId) {
                $canSave = false;
            }
            if (is_banned($board)) {
                $canSave = false;
            }
        }
        if ($canSave === false) {
            flash_set('error', 'That board cannot be saved.');
            redirect_to(url('saved', ['tab' => 'boards']));
        }

        // The model saves it, or takes it away if it is saved already. It answers true when the board is saved now.
        $isSaved = $boards->toggleSavedBoard($myId, $boardId);
        if ($isSaved) {
            flash_set('success', 'Board saved. You find it on your Saved page.');
        } else {
            flash_set('info', 'Board removed from your saved boards.');
        }
        // A board-card button returns to the list that contained the card.
        if (post_str('back') === 'list') {
            redirect_to(post_back_url());
        }
        // Keep the checked page and tab so the board's Back link still works.
        redirect_to(url_with_post_origin('board', ['id' => $boardId]));
    }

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
        $isDefault = ((int)$board['IsDefault'] === 1);
        if ($isOnBoard && $isDefault) {
            flash_set('success', 'Post saved.');
        } elseif ($isOnBoard) {
            flash_set('success', 'Saved to “' . $board['BoardName'] . '”.');
        } elseif ($isDefault) {
            flash_set('info', 'Removed from your saved posts.');
        } else {
            flash_set('info', 'Removed from “' . $board['BoardName'] . '”.');
        }
        redirect_to($this->backAddress($back, $postId, $boardId));
    }

    // Show the same new-board form as the modal for members without JavaScript.
    public function newForm(): void
    {
        $postId = $this->readQueryId('post');

        // Only known return choices are accepted from the address.
        $back = 'post';
        if (isset($_GET['back']) && ($_GET['back'] === 'home' || $_GET['back'] === 'saved')) {
            $back = $_GET['back'];
        }

        $this->render('board/new', [
            'title'      => 'New board',
            'postId'     => $postId,
            'back'       => $back,
            'cancelHref' => $this->backAddress($back, $postId, 0),
        ]);
    }

    // =================================================================
    //   A new board (name, optional description, and a switch for public or private)
    // =================================================================
    public function newBoard(): void
    {
        $this->checkForm();

        $boards = new BoardModel($this->db);
        $myId   = (int)$this->user['UserID'];
        $postId = $this->readId('post_id');   // 0 when the form is not on a post page
        $back   = post_str('back');
        $name   = post_str('name');
        $description = post_str('description');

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

        // A description may be empty, but it must fit in the database column.
        if (mb_strlen($description) > self::DESCRIPTION_MAX) {
            flash_set('error', 'The description can have at most ' . self::DESCRIPTION_MAX . ' characters.');
            redirect_to($this->backAddress($back, $postId, 0));
        }

        // A checked switch sends "1"; without it, the board stays private.
        $isPublic = false;
        if (post_str('is_public') === '1') {
            $isPublic = true;
        }

        $newBoardId = $boards->create($myId, $name, $description, $isPublic);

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
    //   Edit my board: the name and the description (GET shows the form, POST saves it). Never "My saved".
    // =================================================================
    public function edit(): void
    {
        $boards  = new BoardModel($this->db);
        $myId    = (int)$this->user['UserID'];

        // The board id stays in the address when the form is shown and when it is saved.
        $boardId = $this->readQueryId('id');
        $board   = null;
        if ($boardId > 0) {
            $board = $boards->find($boardId);
        }
        if ($board === null) {
            $this->notFound();
            return;
        }

        // Only the owner, and never "My saved" (IsDefault = 1). "!==" means "is not exactly equal to"; "||" means "or".
        $isMine    = ((int)$board['UserID'] === $myId);
        $isDefault = ((int)$board['IsDefault'] === 1);
        if ($isMine === false || $isDefault) {
            $this->forbidden();
            return;
        }

        // What the form shows at the start: the saved name and description (a NULL description shows as an empty box).
        $errors = [];
        $values = [
            'name'        => $board['BoardName'],
            'description' => '',
        ];
        if ($board['Description'] !== null) {
            $values['description'] = $board['Description'];
        }

        if (is_post()) {
            if (!csrf_check()) {
                $errors['form'] = 'The form expired. Please try again.';
            } else {
                // Read what was typed. Nothing from a form is trusted yet.
                $values['name']        = post_str('name');
                $values['description'] = post_str('description');

                // The name: 1 to 50 characters, and not used by ANOTHER board of mine. mb_strlen() counts letters, not bytes.
                $nameLength = mb_strlen($values['name']);
                if ($nameLength < 1 || $nameLength > self::NAME_MAX) {
                    $errors['name'] = 'Give the board a name of 1 to ' . self::NAME_MAX . ' characters.';
                } elseif ($boards->nameTakenByOther($myId, $values['name'], $boardId)) {
                    $errors['name'] = 'You already have a board called “' . $values['name'] . '”.';
                }

                // The description may be empty, but it must fit in the database column.
                if (mb_strlen($values['description']) > self::DESCRIPTION_MAX) {
                    $errors['description'] = 'The description can have at most ' . self::DESCRIPTION_MAX . ' characters.';
                }

                // No errors: save and go back to the board.
                if (count($errors) === 0) {
                    $boards->updateText($boardId, $myId, $values['name'], $values['description']);
                    flash_set('success', 'The board was saved.');
                    redirect_to(url('board', ['id' => $boardId]));
                }
            }
        }

        $this->render('board/edit', [
            'title'   => 'Edit board',
            'board'   => $board,
            'values'  => $values,
            'errors'  => $errors,
        ]);
    }

    // =================================================================
    //   Public or private (only the owner, never "My saved")
    // =================================================================
    public function setPrivacy(): void
    {
        $this->checkForm();

        $boards  = new BoardModel($this->db);
        $myId    = (int)$this->user['UserID'];
        $boardId = $this->readId('board_id');

        // The new value comes from the form as the word "public" or "private". Anything else counts as "private" (the safe choice).
        $makePublic = false;
        if (post_str('visibility') === 'public') {
            $makePublic = true;
        }

        // setPublic() only changes a board that is MINE and is not "My saved". It answers true when a row was changed.
        $changed = $boards->setPublic($boardId, $myId, $makePublic);
        if ($changed && $makePublic) {
            flash_set('success', 'The board is public now. Everybody can see it.');
        } elseif ($changed) {
            flash_set('success', 'The board is private now. Only you can see it.');
        } else {
            flash_set('error', 'The board could not be changed.');
        }
        redirect_to(url('board', ['id' => $boardId]));
    }

    // =================================================================
    //   Delete my board. The posts stay where they are: only the board and its list go.
    // =================================================================
    public function confirmDelete(): void
    {
        $boards  = new BoardModel($this->db);
        $boardId = $this->readQueryId('id');
        $board   = null;
        if ($boardId > 0) {
            $board = $boards->find($boardId);
        }
        if ($board === null) {
            $this->notFound();
            return;
        }
        // Only the owner, and never "My saved".
        if ((int)$board['UserID'] !== (int)$this->user['UserID'] || (int)$board['IsDefault'] === 1) {
            $this->forbidden();
            return;
        }
        $this->render('board/delete', ['title' => 'Delete board', 'board' => $board]);
    }

    public function delete(): void
    {
        $this->checkForm();

        $boards  = new BoardModel($this->db);
        $myId    = (int)$this->user['UserID'];
        $boardId = $this->readId('board_id');

        // deleteBoard() only deletes a board that is MINE and is not "My saved". It answers true when a row was deleted.
        $deleted = $boards->deleteBoard($boardId, $myId);
        if ($deleted) {
            flash_set('success', 'The board was deleted. The posts are still there.');
        } else {
            flash_set('error', 'The board could not be deleted.');
        }
        // The bin on a board card returns to the list that contained the card.
        if (post_str('back') === 'list') {
            redirect_to(post_back_url());
        }
        redirect_to(url('saved', ['tab' => 'boards']));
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

    // A number from the address (?id=5). Only digits are accepted. 0 means "no good number".
    private function readQueryId(string $field): int
    {
        $raw = $_GET[$field] ?? '';   // ?? '' means: if it is not in the address, use an empty text
        if (!is_string($raw) || !ctype_digit($raw) || strlen($raw) > 10) {
            return 0;
        }
        $id = (int)$raw;
        return $id;
    }

    // The "No access" page with the status 403.
    private function forbidden(): void
    {
        http_response_code(403);
        $this->render('pages/forbidden', ['title' => 'No access']);
    }

    /*
    Where does the member land after a button? $back is a word from the form, and only the words below are understood:
      'home'  the feed, with its checked page and filters.
      'board' the page of the board (the Remove button under a post on a board page).
      'saved' the Saved page, on the posts or boards tab.
      'post'  (or anything else)  the post page. url_with_post_origin() keeps the "from" part, so Back still works there.
    The address is always built by url(), never taken from the form, so nobody can send a member to another website.
    */
    private function backAddress(string $back, int $postId, int $boardId): string
    {
        if ($back === 'board' && $boardId > 0) {
            return url('board', ['id' => $boardId]);
        }
        if ($back === 'saved') {
            // A new-board form has no post ID, even when the name was invalid.
            if ($postId === 0) {
                return url('saved', ['tab' => 'boards']);
            }
            return url('saved');
        }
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
