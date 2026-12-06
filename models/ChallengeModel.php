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
}
