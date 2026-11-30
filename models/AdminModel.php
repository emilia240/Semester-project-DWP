<?php
/*
AdminModel contains the database queries for the admin area.
Step 1: the numbers on the dashboard. They are all counts (SELECT COUNT(*)).
Step 4: the list of all users.
Step 6: one user, and the ban / block / unban actions.
Step 7: the list of all published posts, and finding one post.
(Deleting a post is NOT here: PostModel::delete() already does it, and the admin uses that one.)
Step 8: the list of all comments, and finding one comment.
(Deleting a comment is NOT here either: CommentModel::delete() already does it.)
*/
class AdminModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    The numbers for the dashboard, as a list:  ['members' => 4, 'blocked' => 0, ...]
    Each number is one small query. The SQL text is written here in this file and has no user input, so nothing can be injected.
    */
    public function dashboardNumbers(): array
    {
        $numbers = [];

        // Everybody who has an account (members and admins).
        $numbers['members'] = $this->countOf('SELECT COUNT(*) FROM `User`');

        // Banned or blocked right now. A ban with an end date that has passed no longer counts.
        // NULL in BannedUntil means "blocked for good", so it counts too.
        $numbers['banned'] = $this->countOf('SELECT COUNT(*) FROM `User` WHERE `IsBanned` = 1 AND (`BannedUntil` IS NULL OR `BannedUntil` > NOW())');

        // Published posts (IsDraft = 0), including posts by banned makers, and drafts (IsDraft = 1).
        $numbers['posts']  = $this->countOf('SELECT COUNT(*) FROM `Post` WHERE `IsDraft` = 0');
        $numbers['drafts'] = $this->countOf('SELECT COUNT(*) FROM `Post` WHERE `IsDraft` = 1');

        $numbers['comments'] = $this->countOf('SELECT COUNT(*) FROM `Comment`');

        // Reports that nobody has handled yet.
        $numbers['reports'] = $this->countOf('SELECT COUNT(*) FROM `Report` WHERE `Status` = \'open\'');

        return $numbers;
    }

    /*
    The users for ONE page of the admin list, the newest first.
      $limit  = how many rows to read (the controller asks for one more than it shows, to know if a next page exists)
      $offset = how many rows to skip (page 3 with 12 per page = skip 24)
      $search = words to look for in the username, the name or the e-mail ('' = no search, everybody)
    Each row has the role name (a join with the table Role) and BannedNow = 1 or 0: is the user banned or blocked right now?
    It is the same rule as on the dashboard: IsBanned = 1 and (BannedUntil is empty = blocked for good, or the end date has not come yet).
    The password hash is NOT selected: the list does not need it, so it cannot leak by mistake.
    Index: idx_user_created (sql/10_user_created_index.sql) can help with ORDER BY CreatedAt, UserID, but the database chooses whether to use it.
    It is a LEFT JOIN on purpose: every user has a role (the foreign key guarantees it), so the result is the same as with a normal JOIN,
    but LEFT JOIN tells the database to read User first, and then it can walk the index in the right order.
    (With a normal JOIN it started with the tiny Role table and sorted all users by hand. Checked with EXPLAIN on 6000 users.)
    A search with LIKE '%words%' cannot use an index. That is fine for a small site (see Known limits).
    */
    public function listUsers(int $limit, int $offset, string $search): array
    {
        $sql = 'SELECT u.UserID, u.Username, u.FirstName, u.LastName, u.AvatarFile, u.Email, u.CreatedAt, u.EmailVerifiedAt, u.BannedUntil, r.RoleName,
                       (u.IsBanned = 1 AND (u.BannedUntil IS NULL OR u.BannedUntil > NOW())) AS BannedNow
                FROM `User` u
                LEFT JOIN `Role` r ON r.RoleID = u.RoleID';

        // The values that go into the query. They are never put inside the SQL text: only as parameters.
        $params = [];

        // A search adds one WHERE part. The database is case-sensitive (utf8mb4_bin), so both sides are made lower case.
        // One parameter name for each place, because the same :name may not appear twice in one query.
        if ($search !== '') {
            $pattern = '%' . mb_strtolower($search) . '%';
            $sql .= " WHERE LOWER(u.Username) LIKE :search0
                       OR LOWER(CONCAT(u.FirstName, ' ', u.LastName)) LIKE :search1
                       OR LOWER(u.Email) LIKE :search2";
            $params[':search0'] = $pattern;
            $params[':search1'] = $pattern;
            $params[':search2'] = $pattern;
        }

        // UserID is the tie-break, so two users made in the same second always keep the same order from page to page.
        $sql .= ' ORDER BY u.CreatedAt DESC, u.UserID DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        // LIMIT and OFFSET must be whole numbers, so they are bound as integers.
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /*
    ONE user for the admin "Manage" page (the same columns as the list, found by id), or null when there is no such user.
    The password hash is NOT selected. BannedNow = 1 or 0 uses the same ban rule as the list and the dashboard.
    */
    public function findUser(int $userId): ?array
    {
        $sql = 'SELECT u.UserID, u.Username, u.FirstName, u.LastName, u.AvatarFile, u.Email, u.CreatedAt, u.EmailVerifiedAt, u.BannedUntil, r.RoleName,
                       (u.IsBanned = 1 AND (u.BannedUntil IS NULL OR u.BannedUntil > NOW())) AS BannedNow
                FROM `User` u
                LEFT JOIN `Role` r ON r.RoleID = u.RoleID
                WHERE u.UserID = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        // fetch() gives false when nothing was found. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // Ban for a number of days. The database counts from ITS clock (NOW()), so the end date is always right.
    public function banForDays(int $userId, int $days): void
    {
        $sql  = 'UPDATE `User` SET `IsBanned` = 1, `BannedUntil` = DATE_ADD(NOW(), INTERVAL :days DAY) WHERE `UserID` = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Block for good: IsBanned = 1 and NO end date (NULL means "never ends").
    public function blockForGood(int $userId): void
    {
        $sql  = 'UPDATE `User` SET `IsBanned` = 1, `BannedUntil` = NULL WHERE `UserID` = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $userId]);
    }

    // Lift a ban or a block: IsBanned back to 0 and the end date cleared.
    public function unban(int $userId): void
    {
        $sql  = 'UPDATE `User` SET `IsBanned` = 0, `BannedUntil` = NULL WHERE `UserID` = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $userId]);
    }

    /*
    The posts for ONE page of the admin list, the newest first. Only PUBLISHED posts (IsDraft = 0):
    a draft is private to its maker, and nobody else sees it, not even the admin.
      $limit  = how many rows to read (the controller asks for one more than it shows, to know if a next page exists)
      $offset = how many rows to skip
      $search = words to look for in the title or in the maker's username ('' = no search)
    Each row has the maker (a join with User) and CoverFile, the file name of the first picture (position 1), or NULL when there is none.
    The cover comes from the same query (a LEFT JOIN), so there is no extra query for each post.
    Index: idx_post_uploaded can help with ORDER BY UploadedAt (the primary key PostID is part of every index, so it can help with the tie-break too),
    but the database chooses whether to use it. The Explore feed has the same shape. Measured with 6000 posts: one page opens in about 20 ms.
    A search with LIKE '%words%' cannot use an index. That is fine for a small site (see Known limits).
    */
    public function listPosts(int $limit, int $offset, string $search): array
    {
        $sql = 'SELECT p.PostID, p.PostTitle, p.UploadedAt, u.UserID, u.Username, pi.FileName AS CoverFile
                FROM `Post` p
                JOIN `User` u ON u.UserID = p.UserID
                LEFT JOIN `PostImage` pi ON pi.PostID = p.PostID AND pi.Position = 1
                WHERE p.IsDraft = 0';

        // The values that go into the query. They are never put inside the SQL text: only as parameters.
        $params = [];

        // A search adds one more condition. The brackets matter: the title OR the username, and also not a draft.
        // The database is case-sensitive (utf8mb4_bin), so both sides are made lower case.
        if ($search !== '') {
            $pattern = '%' . mb_strtolower($search) . '%';
            $sql .= ' AND (LOWER(p.PostTitle) LIKE :search0 OR LOWER(u.Username) LIKE :search1)';
            $params[':search0'] = $pattern;
            $params[':search1'] = $pattern;
        }

        // PostID is the tie-break, so two posts made in the same second always keep the same order from page to page.
        $sql .= ' ORDER BY p.UploadedAt DESC, p.PostID DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        // LIMIT and OFFSET must be whole numbers, so they are bound as integers.
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /*
    The OPEN reports for ONE page of the admin list, the oldest first (the oldest report has waited longest).
    A report points to exactly ONE thing: a post, a comment or a user (the database CHECK makes sure). The other two columns are empty (NULL).
    So the thing and its maker are read with LEFT JOINs: a LEFT JOIN gives NULL when there is nothing to join, and the row is kept.
    COALESCE gives the first value that is not NULL. Only one of pu, cu and ru is filled, so that one is the maker.
    $limit and $offset work like in listPosts(). Closed reports are not listed (a "kept" report is closed, a removed post or comment takes its reports with it).
    */
    public function listOpenReports(int $limit, int $offset): array
    {
        $sql = 'SELECT r.ReportID, r.Reason, r.CreatedAt, r.PostID, r.CommentID, r.ReportedUserID,
                       rep.Username AS ReporterName,
                       p.PostTitle,
                       c.CommentText, c.PostID AS CommentPostID,
                       COALESCE(pu.UserID, cu.UserID, ru.UserID) AS MakerID,
                       COALESCE(pu.Username, cu.Username, ru.Username) AS MakerName
                FROM `Report` r
                JOIN `User` rep ON rep.UserID = r.ReporterID
                LEFT JOIN `Post` p ON p.PostID = r.PostID
                LEFT JOIN `User` pu ON pu.UserID = p.UserID
                LEFT JOIN `Comment` c ON c.CommentID = r.CommentID
                LEFT JOIN `User` cu ON cu.UserID = c.UserID
                LEFT JOIN `User` ru ON ru.UserID = r.ReportedUserID
                WHERE r.Status = \'open\'
                ORDER BY r.CreatedAt ASC, r.ReportID ASC
                LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        // LIMIT and OFFSET must be whole numbers, so they are bound as integers.
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ONE open report with everything the detail page needs (the thing, its maker with e-mail, the post a comment is under), or null
    // when there is no such report or it is not open any more.
    public function findOpenReport(int $reportId): ?array
    {
        $sql = 'SELECT r.ReportID, r.Reason, r.CreatedAt, r.PostID, r.CommentID, r.ReportedUserID,
                       rep.UserID AS ReporterID, rep.Username AS ReporterName,
                       p.PostTitle,
                       c.CommentText, c.PostID AS CommentPostID, cp.PostTitle AS CommentPostTitle,
                       COALESCE(pu.UserID, cu.UserID, ru.UserID) AS MakerID,
                       COALESCE(pu.Username, cu.Username, ru.Username) AS MakerName,
                       COALESCE(pu.Email, cu.Email, ru.Email) AS MakerEmail
                FROM `Report` r
                JOIN `User` rep ON rep.UserID = r.ReporterID
                LEFT JOIN `Post` p ON p.PostID = r.PostID
                LEFT JOIN `User` pu ON pu.UserID = p.UserID
                LEFT JOIN `Comment` c ON c.CommentID = r.CommentID
                LEFT JOIN `Post` cp ON cp.PostID = c.PostID
                LEFT JOIN `User` cu ON cu.UserID = c.UserID
                LEFT JOIN `User` ru ON ru.UserID = r.ReportedUserID
                WHERE r.ReportID = :id AND r.Status = \'open\'';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $reportId]);
        $row = $stmt->fetch();

        // fetch() gives false when nothing was found. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // The admin keeps the post or comment and closes the report: Status becomes 'dismissed' and HandlerID is this admin.
    // The database trigger trg_report_resolved fills ResolvedAt by itself. AND Status = 'open' makes sure only an open report changes.
    // Returns true when a report was closed, false when there was nothing to close (somebody closed it a moment ago).
    public function closeReportKept(int $reportId, int $adminId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE `Report` SET `Status` = \'dismissed\', `HandlerID` = :admin WHERE `ReportID` = :id AND `Status` = \'open\''
        );
        $stmt->bindValue(':admin', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $reportId, PDO::PARAM_INT);
        $stmt->execute();
        // rowCount() = how many rows the UPDATE changed.
        return $stmt->rowCount() > 0;
    }

    // ONE post with its maker's username (for the message after a delete), or null when there is no such post.
    public function findPost(int $postId): ?array
    {
        $sql = 'SELECT p.PostID, p.PostTitle, u.Username
                FROM `Post` p
                JOIN `User` u ON u.UserID = p.UserID
                WHERE p.PostID = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $postId]);
        $row = $stmt->fetch();

        // fetch() gives false when nothing was found. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    /*
    The comments for ONE page of the admin list, the newest first. Replies are comments too (ParentCommentID is not empty), so they are in the list as well.
      $limit  = how many rows to read (the controller asks for one more than it shows, to know if a next page exists)
      $offset = how many rows to skip
      $search = words to look for in the comment text or in the writer's username ('' = no search)
    Each row has the writer (User) and the post it is under (Post). Both come from the same query, so there is no extra query per comment.
    LEFT JOIN on purpose: every comment always has a writer and a post (the database makes sure of it), so the rows are the same as with a normal JOIN.
    But with LEFT JOIN the database starts from Comment and can read the rows in the order of the index idx_comment_created (CreatedAt, CommentID),
    and it stops after the 13 rows we need. With a normal JOIN it starts from the small User table and sorts ALL comments first.
    Measured with 106000 test comments: a normal JOIN took 122 ms, this one 8 ms.
    A search with LIKE '%words%' cannot use an index (see Known limits).
    */
    public function listComments(int $limit, int $offset, string $search): array
    {
        $sql = 'SELECT c.CommentID, c.CommentText, c.CreatedAt, c.ParentCommentID, c.PostID, p.PostTitle, u.UserID, u.Username
                FROM `Comment` c
                LEFT JOIN `User` u ON u.UserID = c.UserID
                LEFT JOIN `Post` p ON p.PostID = c.PostID';

        // The values that go into the query. They are never put inside the SQL text: only as parameters.
        $params = [];

        // A search adds a WHERE: the comment text OR the username. The database is case-sensitive (utf8mb4_bin), so both sides are made lower case.
        if ($search !== '') {
            $pattern = '%' . mb_strtolower($search) . '%';
            $sql .= ' WHERE (LOWER(c.CommentText) LIKE :search0 OR LOWER(u.Username) LIKE :search1)';
            $params[':search0'] = $pattern;
            $params[':search1'] = $pattern;
        }

        // CommentID is the tie-break, so two comments written in the same second always keep the same order from page to page.
        $sql .= ' ORDER BY c.CreatedAt DESC, c.CommentID DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        // LIMIT and OFFSET must be whole numbers, so they are bound as integers.
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ONE comment with its writer's username (for the message after a delete), or null when there is no such comment.
    public function findComment(int $commentId): ?array
    {
        $sql = 'SELECT c.CommentID, c.PostID, u.Username
                FROM `Comment` c
                JOIN `User` u ON u.UserID = c.UserID
                WHERE c.CommentID = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $commentId]);
        $row = $stmt->fetch();

        // fetch() gives false when nothing was found. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    /*
    All the crafts (the table Category) with the number of PUBLISHED posts in each, sorted by name. This is only a read, nothing is changed.
    The list of crafts is fixed (29 rows made by the SQL script), so there is no page and no search.
    LEFT JOIN keeps a craft that has no post at all (the count is then 0). With a normal JOIN that craft would disappear from the list.
    The check "p.IsDraft = 0" is written in the ON part, not in a WHERE: a WHERE would remove the crafts without posts again.
    COUNT(p.PostID) counts only the real posts. A craft without posts has NULL there and NULL is not counted.
    A post with 3 crafts is counted once in each of its 3 crafts.
    The SQL has no user input, so nothing can be injected.
    */
    public function listCrafts(): array
    {
        $sql = 'SELECT c.CategoryID, c.CategoryName, COUNT(p.PostID) AS PostCount
                  FROM `Category` c
                  LEFT JOIN `PostCategory` pc ON pc.CategoryID = c.CategoryID
                  LEFT JOIN `Post` p ON p.PostID = pc.PostID AND p.IsDraft = 0
                 GROUP BY c.CategoryID, c.CategoryName
                 ORDER BY c.CategoryName';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Runs one COUNT query and gives back the number. (int) turns the text from the database into a whole number.
    private function countOf(string $sql): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }
}
