<?php
/*
NotificationModel  =  everything about notifications that touches the database: the table Notification.

One row = one thing that happened to ONE member (the recipient): someone commented on his post, replied to his comment,
or started to follow him. The ROWS ARE MADE BY DATABASE TRIGGERS (sql/03_views_triggers.sql), not by PHP.
That is why this model never has an INSERT: it only reads the rows, marks them as read and deletes them.

Every method gets the id of the logged-in member ($userId) and puts  RecipientID = :me  in its WHERE.
So a member can never read, change or delete the notification of somebody else, even if he types another id in the address bar.
ReadAt = NULL means "not read yet". Once he has read it, ReadAt holds the date and time.
*/
class NotificationModel
{
    // The page shows the newest 50. A safety limit, so the page never becomes huge.
    private const PAGE_LIMIT = 50;

    // The same rule as the comments and the post feed: an author with a running ban is hidden.
    private const ACTOR_OK = '(a.IsBanned = 0 OR a.BannedUntil <= NOW())';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    How many notifications has this member not read yet? The bell in the top bar shows this number.
    COUNT(*) counts the rows. The index idx_notification_recipient_read (RecipientID, ReadAt) makes this fast.
    */
    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
               FROM `Notification` n
               JOIN `User` a ON a.UserID = n.ActorID
              WHERE n.RecipientID = :me AND n.ReadAt IS NULL AND ' . self::ACTOR_OK
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        return $count;
    }

    // Count this member's read rows, including older ones. The recipient/read index supports this filter.
    public function readCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
               FROM `Notification`
              WHERE `RecipientID` = :me AND `ReadAt` IS NOT NULL'
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        return $count;
    }

    /*
    The notifications of one member, the newest first.
    A comment or reply notification also needs the post (to show its title and to open it) -> through the comment.
    CommentText is included for the short quote shown on the Notifications page.
    A follow notification has no comment, so LEFT JOIN is used: the row stays, and the post columns are NULL.
    */
    public function listFor(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.NotificationID, n.NotificationType, n.CreatedAt, n.ReadAt, n.CommentID,
                    a.UserID, a.Username, a.FirstName, a.LastName, a.AvatarFile,
                    c.PostID, c.`CommentText`, p.PostTitle
               FROM `Notification` n
               JOIN `User` a ON a.UserID = n.ActorID
               LEFT JOIN `Comment` c ON c.CommentID = n.CommentID
               LEFT JOIN `Post` p ON p.PostID = c.PostID
              WHERE n.RecipientID = :me AND ' . self::ACTOR_OK . '
              ORDER BY n.CreatedAt DESC, n.NotificationID DESC
              LIMIT ' . self::PAGE_LIMIT
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        return $rows;
    }

    /*
    One notification, but ONLY if it belongs to this member. Returns null when there is no such row or it is somebody else's.
    The controller uses it to find out where the click must lead.
    */
    public function findFor(int $notificationId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT n.NotificationID, n.NotificationType, n.ActorID, n.CommentID, c.PostID
               FROM `Notification` n
               LEFT JOIN `Comment` c ON c.CommentID = n.CommentID
              WHERE n.NotificationID = :id AND n.RecipientID = :me'
        );
        $stmt->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $row;
    }

    /*
    Mark ONE notification as read. "AND ReadAt IS NULL" keeps the first reading time if he clicks it a second time.
    */
    public function markRead(int $notificationId, int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE `Notification`
                SET ReadAt = NOW()
              WHERE NotificationID = :id AND RecipientID = :me AND ReadAt IS NULL'
        );
        $stmt->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Mark ALL the unread notifications of this member as read ("Mark all as read").
    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE `Notification`
                SET ReadAt = NOW()
              WHERE RecipientID = :me AND ReadAt IS NULL'
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /*
    Delete ONE notification, but only a READ one ("AND ReadAt IS NOT NULL"): an unread one must be seen first.
    Returns true when a row was deleted. rowCount() = how many rows the last UPDATE or DELETE changed.
    */
    public function deleteRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM `Notification`
              WHERE NotificationID = :id AND RecipientID = :me AND ReadAt IS NOT NULL'
        );
        $stmt->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $deleted = $stmt->rowCount() > 0;
        return $deleted;
    }

    // Delete this member's read rows. The recipient/read index supports this filter.
    public function deleteAllRead(int $userId): int
    {
        $stmt = $this->db->prepare(
            'DELETE FROM `Notification`
              WHERE `RecipientID` = :me AND `ReadAt` IS NOT NULL'
        );
        $stmt->bindValue(':me', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $deletedCount = $stmt->rowCount();
        return $deletedCount;
    }
}
