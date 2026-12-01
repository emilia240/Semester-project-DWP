<?php
/*
InfoPageModel reads and changes the four legal pages (the table InfoPage): terms, privacy, cookies and copyright.
Everybody may read them (InfoPageController), only the admin changes them (AdminController).
*/
class InfoPageModel
{
    // The pages that exist. This list is the ONLY place that decides it, so a made-up name in the address can never reach the table.
    public const SLUGS = ['terms', 'privacy', 'cookies', 'copyright'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Read the four page titles in one query for the admin list. The PageSlug primary key helps find them.
    public function listPages(): array
    {
        $stmt = $this->db->prepare(
            'SELECT PageSlug, PageTitle FROM `InfoPage` WHERE PageSlug IN (:terms, :privacy, :cookies, :copyright) LIMIT 4'
        );
        // Use the same fixed list as find(), so only the four known pages can appear.
        $stmt->bindValue(':terms', self::SLUGS[0], PDO::PARAM_STR);
        $stmt->bindValue(':privacy', self::SLUGS[1], PDO::PARAM_STR);
        $stmt->bindValue(':cookies', self::SLUGS[2], PDO::PARAM_STR);
        $stmt->bindValue(':copyright', self::SLUGS[3], PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // One page (slug, title, body, when it was changed), or null when the name is not in the list or the row is missing.
    public function find(string $slug): ?array
    {
        // in_array asks: is this word one of the four names? The last "true" means "compare exactly".
        if (!in_array($slug, self::SLUGS, true)) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT PageSlug, PageTitle, PageBody, UpdatedAt FROM `InfoPage` WHERE PageSlug = :slug');
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();

        // fetch() gives false when there is no row. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // Save a new title and text for one page. The controller has already checked the slug and the lengths.
    public function update(string $slug, string $title, string $body): void
    {
        $stmt = $this->db->prepare('UPDATE `InfoPage` SET PageTitle = :title, PageBody = :body WHERE PageSlug = :slug');
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);
        $stmt->bindValue(':body', $body, PDO::PARAM_STR);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();
    }
}
