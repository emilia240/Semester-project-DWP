<?php
/*
ChallengeModel reads the weekly challenges and who joined them for the Challenge page.
The database works out whether each challenge is upcoming, running or ended using its own date.
*/
class ChallengeModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    CASE works like if / else in SQL. The smaller queries count members and visible published entries.
    The indexes idx_userchallenge_challenge and idx_post_challenge help find those rows.
    */
    private const SELECT = "SELECT c.ChallengeID, c.ChallengeName, c.Description, c.StartDate, c.EndDate,
                   CASE WHEN CURDATE() < c.StartDate THEN 'upcoming'
                        WHEN CURDATE() > c.EndDate THEN 'ended'
                        ELSE 'running' END AS Status,
                   (SELECT COUNT(*) FROM `UserChallenge` uc WHERE uc.ChallengeID = c.ChallengeID) AS JoinedCount,
                   (SELECT COUNT(*) FROM `Post` p JOIN `User` u ON u.UserID = p.UserID
                     WHERE p.ChallengeID = c.ChallengeID AND p.IsDraft = 0 AND (u.IsBanned = 0 OR u.BannedUntil <= NOW())) AS EntryCount
              FROM `Challenge` c";

    // Find one challenge by id. The primary key finds its row.
    public function find(int $challengeId): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE c.ChallengeID = :id');
        $stmt->bindValue(':id', $challengeId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // Find the challenge running today for the Home box, or null when none is running.
    // No date index exists, so the database checks the Challenge rows for these dates.
    public function running(): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE CURDATE() BETWEEN c.StartDate AND c.EndDate ORDER BY c.StartDate DESC LIMIT 1');
        $stmt->execute();
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // Show the running challenge, or the most recently ended one if none is running.
    public function current(): ?array
    {
        $running = $this->running();
        if ($running !== null) {
            return $running;
        }

        $last = $this->db->prepare(self::SELECT . ' WHERE CURDATE() > c.EndDate ORDER BY c.EndDate DESC LIMIT 1');
        $last->execute();
        $row = $last->fetch();
        if ($row !== false) {
            return $row;
        }
        return null;
    }

    // The UserChallenge primary key finds whether this member joined this challenge.
    public function hasJoined(int $userId, int $challengeId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `UserChallenge` WHERE `UserID` = :me AND `ChallengeID` = :challenge');
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':challenge', $challengeId, PDO::PARAM_INT);
        $stmt->execute();
        $howMany = (int)$stmt->fetchColumn();
        return $howMany > 0;
    }

    // The same button removes an existing join or adds a new one.
    // The UserChallenge primary key finds the row and prevents the same join twice.
    public function toggleJoin(int $userId, int $challengeId): bool
    {
        if ($this->hasJoined($userId, $challengeId)) {
            $leave = $this->db->prepare('DELETE FROM `UserChallenge` WHERE `UserID` = :me AND `ChallengeID` = :challenge');
            $leave->bindValue(':me', $userId, PDO::PARAM_INT);
            $leave->bindValue(':challenge', $challengeId, PDO::PARAM_INT);
            $leave->execute();
            return false;
        }

        $join = $this->db->prepare('INSERT INTO `UserChallenge` (`UserID`, `ChallengeID`) VALUES (:me, :challenge)');
        $join->bindValue(':me', $userId, PDO::PARAM_INT);
        $join->bindValue(':challenge', $challengeId, PDO::PARAM_INT);
        $join->execute();
        return true;
    }

    // The admin list shows at most 100 challenges, newest start first.
    // No date index exists, so the database sorts the challenge rows by date.
    public function listAll(): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' ORDER BY c.StartDate DESC, c.ChallengeID DESC LIMIT 100');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Check whether another challenge includes any of these days. Ignore the row being edited.
    // There is no date index, so the database checks the challenge dates.
    public function overlaps(string $start, string $end, int $ignoreId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM `Challenge` WHERE `StartDate` <= :end AND `EndDate` >= :start AND `ChallengeID` <> :ignore'
        );
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->bindValue(':ignore', $ignoreId, PDO::PARAM_INT);
        $stmt->execute();
        $howMany = (int)$stmt->fetchColumn();
        return $howMany > 0;
    }

    // Create a challenge and record which admin set it up.
    public function create(int $adminId, string $name, string $description, string $start, string $end): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `Challenge` (`SetUpByUserID`, `ChallengeName`, `Description`, `StartDate`, `EndDate`)
             VALUES (:admin, :name, :descr, :start, :end)'
        );
        $stmt->bindValue(':admin', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':descr', $description);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->execute();
        $newId = (int)$this->db->lastInsertId();
        return $newId;
    }

    // Update only the selected challenge; its primary key finds the row.
    public function update(int $challengeId, string $name, string $description, string $start, string $end): void
    {
        $stmt = $this->db->prepare(
            'UPDATE `Challenge` SET `ChallengeName` = :name, `Description` = :descr, `StartDate` = :start, `EndDate` = :end
              WHERE `ChallengeID` = :id'
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':descr', $description);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->bindValue(':id', $challengeId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Delete one challenge by primary key. The database keeps posts and removes the joins.
    public function delete(int $challengeId): void
    {
        $stmt = $this->db->prepare('DELETE FROM `Challenge` WHERE `ChallengeID` = :id');
        $stmt->bindValue(':id', $challengeId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
