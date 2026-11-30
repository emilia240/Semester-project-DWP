<?php
/*
ReportModel contains the database queries for reports.
Reports about a comment and about a post are built; the database also allows a report about a user.
*/
class ReportModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // idx_report_comment or idx_report_reporter helps find an earlier report.
    public function commentReportedBy(int $reporterId, int $commentId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `Report` WHERE `ReporterID` = :r AND `CommentID` = :c');
        $stmt->execute([':r' => $reporterId, ':c' => $commentId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // Save an open report. The database CHECK allows exactly one target.
    public function createForComment(int $reporterId, int $commentId, string $reason): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `Report` (`ReporterID`, `CommentID`, `Reason`, `Status`) VALUES (:r, :c, :reason, \'open\')'
        );
        $stmt->bindValue(':r', $reporterId, PDO::PARAM_INT);
        $stmt->bindValue(':c', $commentId, PDO::PARAM_INT);
        $stmt->bindValue(':reason', $reason, PDO::PARAM_STR);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    // Did this member already report this post? (idx_report_post helps find it.)
    public function postReportedBy(int $reporterId, int $postId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `Report` WHERE `ReporterID` = :r AND `PostID` = :p');
        $stmt->execute([':r' => $reporterId, ':p' => $postId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // Save an open report about a post. The database CHECK allows exactly one target, so CommentID and ReportedUserID stay empty.
    public function createForPost(int $reporterId, int $postId, string $reason): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `Report` (`ReporterID`, `PostID`, `Reason`, `Status`) VALUES (:r, :p, :reason, \'open\')'
        );
        $stmt->bindValue(':r', $reporterId, PDO::PARAM_INT);
        $stmt->bindValue(':p', $postId, PDO::PARAM_INT);
        $stmt->bindValue(':reason', $reason, PDO::PARAM_STR);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    // idx_report_reporter helps count reports for this member's hourly limit.
    public function countSince(int $reporterId, int $seconds): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM `Report` WHERE `ReporterID` = :r AND `CreatedAt` > (NOW() - INTERVAL :s SECOND)'
        );
        $stmt->bindValue(':r', $reporterId, PDO::PARAM_INT);
        $stmt->bindValue(':s', $seconds, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }
}
