<?php
/*
AdminModel contains the database queries for the admin area.
Step 1: the numbers on the dashboard. They are all counts (SELECT COUNT(*)).
Step 4: the list of all users.
Step 6: one user, and the ban / block / unban actions.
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

    // Runs one COUNT query and gives back the number. (int) turns the text from the database into a whole number.
    private function countOf(string $sql): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }
}
