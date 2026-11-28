<?php
/*
AdminModel contains the database queries for the admin area.
Step 1: only the numbers on the dashboard. They are all counts (SELECT COUNT(*)).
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

    // Runs one COUNT query and gives back the number. (int) turns the text from the database into a whole number.
    private function countOf(string $sql): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }
}
