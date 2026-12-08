<?php
/*
BoardModel  =  everything about boards that touches the database. Three tables work together:
  Board           one row per board (owner, name, IsDefault, IsPublic). The board "My saved" (IsDefault = 1) is made by a TRIGGER
                  when a member signs up (trg_user_default_board), so every member already has it.
  BoardPost       which post is on which board (a junction table: one row = one post on one board). Its key is (BoardID, PostID),
                  so the same post can never be on the same board twice.
  UserSavedBoard  which member saved the (public) board of somebody else (junction table too).

"Saving a post" = a row in BoardPost. Taking it off the board = deleting that row. The view maker_of_the_week counts these rows.
The controller checks who owns a board before saving or removing a post. Board privacy and deletion also check the owner in SQL.
*/
class BoardModel
{
    // The same rule as the rest of the site: an owner with a running ban is hidden.
    private const OWNER_OK = '(u.IsBanned = 0 OR u.BannedUntil <= NOW())';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =================================================================
    //   Reading
    // =================================================================

    // One board with its owner, or null. Used by the board page and by the checks of the buttons.
    public function find(int $boardId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.BoardID, b.UserID, b.BoardName, b.Description, b.IsDefault, b.IsPublic, b.CreatedAt,
                    u.Username AS OwnerUsername, u.FirstName AS OwnerFirstName, u.LastName AS OwnerLastName,
                    u.AvatarFile AS OwnerAvatarFile, u.IsBanned, u.BannedUntil
               FROM `Board` b
               JOIN `User` u ON u.UserID = b.UserID
              WHERE b.BoardID = :board'
        );
        $stmt->bindValue(':board', $boardId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $row;
    }

    // The id of the board "My saved" of this member (every member has one, made by the trigger). 0 if it is missing.
    public function defaultBoardId(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT BoardID FROM `Board` WHERE UserID = :me AND IsDefault = 1 LIMIT 1');
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $boardId = $stmt->fetchColumn();
        if ($boardId === false) {
            return 0;
        }
        return (int)$boardId;
    }

    /*
    The list in the Save box on a post: ALL the boards of this member ("My saved" first), and for each one
    HasPost = 1 when this post is on the board already (then the button says "Remove").
    EXISTS (...) asks "is there at least one such row?" and answers 1 or 0.
    */
    public function forSaveBox(int $userId, int $postId): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.BoardID, b.BoardName, b.IsDefault, b.IsPublic,
                    EXISTS (SELECT 1 FROM `BoardPost` bp WHERE bp.BoardID = b.BoardID AND bp.PostID = :post) AS HasPost
               FROM `Board` b
              WHERE b.UserID = :me
              ORDER BY b.IsDefault DESC, b.BoardName ASC'
        );
        $stmt->bindValue(':post', $postId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        return $rows;
    }

    /*
    Fetch the member's boards and their saved feed posts together, not one query per card.
    The feed supplies at most one page of post IDs. Board uses idx_board_user and
    BoardPost's primary key finds the saved posts for each board.
    */
    public function forFeed(int $userId, array $postIds): array
    {
        if (count($postIds) === 0) {
            return [];
        }

        // Make one named placeholder for each post, so the IDs are never put into SQL text.
        $names = [];
        foreach ($postIds as $index => $postId) {
            $names[] = ':post' . $index;
        }
        $postNames = implode(', ', $names);

        $stmt = $this->db->prepare(
            'SELECT b.BoardID, b.BoardName, b.IsDefault, b.IsPublic, bp.PostID
               FROM `Board` b
               LEFT JOIN `BoardPost` bp ON bp.BoardID = b.BoardID AND bp.PostID IN (' . $postNames . ')
              WHERE b.UserID = :me
              ORDER BY b.IsDefault DESC, b.BoardName ASC'
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        foreach ($postIds as $index => $postId) {
            $stmt->bindValue($names[$index], $postId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // Remember each board once and which of the visible posts it contains.
        $boards = [];
        $saved = [];
        foreach ($rows as $row) {
            $boardId = (int)$row['BoardID'];
            $boards[$boardId] = $row;
            if ($row['PostID'] !== null) {
                $saved[$boardId][(int)$row['PostID']] = true;
            }
        }

        // Give every post its own board list with the same HasPost value as the post page.
        $result = [];
        foreach ($postIds as $postId) {
            $result[$postId] = [];
            foreach ($boards as $boardId => $board) {
                $board['HasPost'] = 0;
                if (isset($saved[$boardId][$postId])) {
                    $board['HasPost'] = 1;
                }
                $result[$postId][] = $board;
            }
        }
        return $result;
    }

    // Can this post be saved? It must exist, be published, and its maker must not be banned (the same rule as the feed).
    public function postCanBeSaved(int $postId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
               FROM `Post` p
               JOIN `User` u ON u.UserID = p.UserID
              WHERE p.PostID = :post AND p.IsDraft = 0 AND ' . self::OWNER_OK
        );
        $stmt->bindValue(':post', $postId, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        return $count > 0;
    }

    // Is this name already used by another board of the same member?
    public function nameTaken(int $userId, string $name): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `Board` WHERE UserID = :me AND BoardName = :name');
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        return $count > 0;
    }

    // Is this name used by ANOTHER board of the same member? The board I am changing (:board) does not count against itself.
    // "<>" means "is not equal to".
    public function nameTakenByOther(int $userId, string $name, int $boardId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `Board` WHERE UserID = :me AND BoardName = :name AND BoardID <> :board');
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':board', $boardId, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        return $count > 0;
    }

    // Did this member save this board of somebody else? (The button says "Saved" or "Save board".)
    public function isBoardSaved(int $userId, int $boardId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `UserSavedBoard` WHERE UserID = :me AND BoardID = :board');
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':board', $boardId, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        return $count > 0;
    }

    /*
    The boards as little cards (name, owner, number of posts, cover picture). One shared query for all the lists:
      - the boards of one member        (profile, Saved page)
      - the public boards of everybody  (Boards tab on the home page)
      - the boards I saved              (Saved page)
    $join and $where are only ever text written in THIS file (never user input), so they are safe to put in the SQL.
    The count, newest date and cover only use published posts by makers without a running ban, like the board page.
    The BoardPost primary key starts with BoardID, so it helps find each board's posts.
    */
    private function cards(string $join, string $where, array $params, string $order, int $limit, int $viewerId): array
    {
        // The card can show the covers of the three newest visible posts.
        $cover1 = $this->coverSql(0);
        $cover2 = $this->coverSql(1);
        $cover3 = $this->coverSql(2);

        $stmt = $this->db->prepare(
            "SELECT b.BoardID, b.UserID, b.BoardName, b.Description, b.IsDefault, b.IsPublic, u.Username AS OwnerUsername,
                    (SELECT COUNT(*)
                       FROM `BoardPost` bp
                       JOIN `Post` p ON p.PostID = bp.PostID
                       JOIN `User` maker ON maker.UserID = p.UserID
                      WHERE bp.BoardID = b.BoardID AND p.IsDraft = 0
                        AND (maker.IsBanned = 0 OR maker.BannedUntil <= NOW())) AS PostCount,
                    (SELECT MAX(bp.AddedAt)
                       FROM `BoardPost` bp
                       JOIN `Post` p ON p.PostID = bp.PostID
                       JOIN `User` maker ON maker.UserID = p.UserID
                      WHERE bp.BoardID = b.BoardID AND p.IsDraft = 0
                        AND (maker.IsBanned = 0 OR maker.BannedUntil <= NOW())) AS LastAddedAt,
                    ($cover1) AS CoverFile,
                    ($cover2) AS Cover2File,
                    ($cover3) AS Cover3File,
                    EXISTS (SELECT 1 FROM `UserSavedBoard` sb WHERE sb.BoardID = b.BoardID AND sb.UserID = :viewer) AS IsSaved
               FROM `Board` b
               JOIN `User` u ON u.UserID = b.UserID
               $join
               $where
              ORDER BY $order
              LIMIT :limit"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_INT);
        }
        // Use the viewer's ID to check whether they saved each board.
        $stmt->bindValue(':viewer', $viewerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        return $rows;
    }

    // Find one cover at the given position, excluding drafts and banned makers.
    // OFFSET skips earlier covers; the position is chosen in this file, not by the visitor.
    private function coverSql(int $skip): string
    {
        return 'SELECT i.FileName
                  FROM `BoardPost` bp
                  JOIN `Post` p ON p.PostID = bp.PostID
                  JOIN `User` maker ON maker.UserID = p.UserID
                  JOIN `PostImage` i ON i.PostID = p.PostID AND i.Position = 1
                 WHERE bp.BoardID = b.BoardID AND p.IsDraft = 0
                   AND (maker.IsBanned = 0 OR maker.BannedUntil <= NOW())
                 ORDER BY bp.AddedAt DESC, bp.PostID DESC
                 LIMIT 1 OFFSET ' . (int)$skip;
    }

    // The boards of ONE member. $onlyPublic = true: only the public ones (what everybody else may see). "My saved" is left out here.
    // The viewer ID tells the cards whether this viewer saved a board.
    public function ofOwner(int $ownerId, bool $onlyPublic, int $viewerId): array
    {
        $where = 'WHERE b.UserID = :owner AND b.IsDefault = 0';
        if ($onlyPublic) {
            $where = $where . ' AND b.IsPublic = 1';
        }
        $rows = $this->cards('', $where, [':owner' => $ownerId], 'b.BoardName ASC', 100, $viewerId);
        return $rows;
    }

    // The public boards of everybody, with at least one visible post, the board with the newest visible post first.
    public function publicBoards(int $limit, int $viewerId): array
    {
        $where = 'WHERE b.IsPublic = 1 AND b.IsDefault = 0 AND ' . self::OWNER_OK
               . ' AND EXISTS (SELECT 1 FROM `BoardPost` x JOIN `Post` xp ON xp.PostID = x.PostID
                              JOIN `User` maker ON maker.UserID = xp.UserID
                              WHERE x.BoardID = b.BoardID AND xp.IsDraft = 0
                                AND (maker.IsBanned = 0 OR maker.BannedUntil <= NOW()))';
        $params = [];
        // Home is a discovery list for members, so leave out boards they already saved.
        if ($viewerId > 0) {
            $where = $where . ' AND NOT EXISTS (SELECT 1 FROM `UserSavedBoard` saved
                                                WHERE saved.UserID = :homeViewer AND saved.BoardID = b.BoardID)';
            // This separate name is needed because PDO MySQL may not allow reusing one placeholder twice.
            $params[':homeViewer'] = $viewerId;
        }
        $rows = $this->cards('', $where, $params, 'LastAddedAt DESC, b.BoardID DESC', $limit, $viewerId);
        return $rows;
    }

    // The boards of other members that this member saved. A board that became private is not shown any more.
    public function savedBy(int $userId): array
    {
        $join  = 'JOIN `UserSavedBoard` s ON s.BoardID = b.BoardID AND s.UserID = :me';
        $where = 'WHERE b.IsPublic = 1 AND ' . self::OWNER_OK;
        $rows  = $this->cards($join, $where, [':me' => $userId], 's.SavedAt DESC', 100, $userId);
        return $rows;
    }

    // =================================================================
    //   Changing (the controller has checked the CSRF token before it calls these)
    // =================================================================

    // An empty description becomes NULL. The board is private unless the member selects public.
    public function create(int $userId, string $name, string $description, bool $isPublic): int
    {
        $descriptionValue = null;
        if ($description !== '') {
            $descriptionValue = $description;
        }
        $publicValue = 0;
        if ($isPublic) {
            $publicValue = 1;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO `Board` (UserID, BoardName, Description, IsDefault, IsPublic) VALUES (:me, :name, :description, 0, :public)'
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':description', $descriptionValue);
        $stmt->bindValue(':public', $publicValue, PDO::PARAM_INT);
        $stmt->execute();
        $newId = (int)$this->db->lastInsertId();   // lastInsertId() = the id the database just gave to the new row
        return $newId;
    }

    /*
    Put the post on the board, or take it off if it is on the board already. Returns true when the post is ON the board afterwards.
    The controller has already checked that the board is MINE.
    */
    public function toggleSavedPost(int $boardId, int $postId): bool
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM `BoardPost` WHERE BoardID = :board AND PostID = :post');
        $check->bindValue(':board', $boardId, PDO::PARAM_INT);
        $check->bindValue(':post', $postId, PDO::PARAM_INT);
        $check->execute();
        $isOnBoard = (int)$check->fetchColumn() > 0;

        if ($isOnBoard) {
            $remove = $this->db->prepare('DELETE FROM `BoardPost` WHERE BoardID = :board AND PostID = :post');
            $remove->bindValue(':board', $boardId, PDO::PARAM_INT);
            $remove->bindValue(':post', $postId, PDO::PARAM_INT);
            $remove->execute();
            return false;
        }

        $add = $this->db->prepare('INSERT INTO `BoardPost` (BoardID, PostID) VALUES (:board, :post)');
        $add->bindValue(':board', $boardId, PDO::PARAM_INT);
        $add->bindValue(':post', $postId, PDO::PARAM_INT);
        $add->execute();
        return true;
    }

    // Change the name and the description of one of MY boards, but never "My saved" (its name stays).
    // An empty description becomes NULL. "AND UserID = :me" and "AND IsDefault = 0" keep it safe, even if the controller forgot to check.
    public function updateText(int $boardId, int $userId, string $name, string $description): void
    {
        $descriptionValue = null;
        if ($description !== '') {
            $descriptionValue = $description;
        }
        $stmt = $this->db->prepare(
            'UPDATE `Board` SET BoardName = :name, Description = :description WHERE BoardID = :board AND UserID = :me AND IsDefault = 0'
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':description', $descriptionValue);
        $stmt->bindValue(':board', $boardId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Public or private. "AND IsDefault = 0": the board "My saved" always stays private. "AND UserID = :me": only MY board.
    public function setPublic(int $boardId, int $userId, bool $isPublic): bool
    {
        $value = 0;
        if ($isPublic) {
            $value = 1;
        }
        $stmt = $this->db->prepare('UPDATE `Board` SET IsPublic = :value WHERE BoardID = :board AND UserID = :me AND IsDefault = 0');
        $stmt->bindValue(':value', $value, PDO::PARAM_INT);
        $stmt->bindValue(':board', $boardId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        // rowCount() = how many rows the UPDATE changed (0 when it was not my board, or the value was the same already)
        $changed = $stmt->rowCount() > 0;
        return $changed;
    }

    // Delete one of MY boards, but never "My saved". The posts stay: only the rows in BoardPost and UserSavedBoard go (ON DELETE CASCADE).
    public function deleteBoard(int $boardId, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM `Board` WHERE BoardID = :board AND UserID = :me AND IsDefault = 0');
        $stmt->bindValue(':board', $boardId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $deleted = $stmt->rowCount() > 0;
        return $deleted;
    }

    // Save the (public) board of somebody else, or take it away again. Returns true when it is saved afterwards.
    public function toggleSavedBoard(int $userId, int $boardId): bool
    {
        if ($this->isBoardSaved($userId, $boardId)) {
            $remove = $this->db->prepare('DELETE FROM `UserSavedBoard` WHERE UserID = :me AND BoardID = :board');
            $remove->bindValue(':me', $userId, PDO::PARAM_INT);
            $remove->bindValue(':board', $boardId, PDO::PARAM_INT);
            $remove->execute();
            return false;
        }

        $add = $this->db->prepare('INSERT INTO `UserSavedBoard` (UserID, BoardID) VALUES (:me, :board)');
        $add->bindValue(':me', $userId, PDO::PARAM_INT);
        $add->bindValue(':board', $boardId, PDO::PARAM_INT);
        $add->execute();
        return true;
    }
}
