<?php
/*
SiteSettingModel reads and changes the site's settings.
There is ONE row (SiteSettingID = 1). Join step 3 and the About page use its texts, the admin edits them.
*/
class SiteSettingModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // A missing row is an error, not empty rules that somebody can agree to.
    public function rules(): ?string
    {
        $stmt = $this->db->prepare('SELECT RulesAndRegulations FROM `SiteSetting` WHERE SiteSettingID = 1');
        $stmt->execute();
        $text = $stmt->fetchColumn();
        if ($text === false || trim((string)$text) === '') {
            error_log('join guidelines: site rules are missing or empty');
            return null;
        }
        return (string)$text;
    }

    // The texts of the one settings row, or null when the row is missing.
    public function get(): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT SiteName, SiteDescription, RulesAndRegulations, ContactEmail, ContactPhone FROM `SiteSetting` WHERE SiteSettingID = 1'
        );
        $stmt->execute();
        $row = $stmt->fetch();
        // fetch() gives false when there is no row. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // Save the four texts the admin may edit. $phone is null when the admin left it empty (the column allows NULL).
    public function updateTexts(string $description, string $rules, string $email, ?string $phone): void
    {
        $stmt = $this->db->prepare(
            'UPDATE `SiteSetting`
                SET SiteDescription = :description, RulesAndRegulations = :rules, ContactEmail = :email, ContactPhone = :phone
              WHERE SiteSettingID = 1'
        );
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':rules', $rules, PDO::PARAM_STR);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        // An empty phone is saved as NULL, not as an empty text.
        if ($phone === null) {
            $stmt->bindValue(':phone', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
        }
        $stmt->execute();
    }
}
