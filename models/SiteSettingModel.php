<?php
/*
SiteSettingModel reads and changes the site's settings.
There is ONE row (SiteSettingID = 1). Join step 3 and the About page use its texts, the admin edits them.
*/
class SiteSettingModel
{
    // The looks the admin can choose from: the value saved in the database => the name the admin sees.
    // The value is also the name in the CSS (data-accent="sage" in assets-src/input.css). 'default' is the original terracotta.
    // This list is the ONLY place that decides which looks exist, so nothing else from the database can reach the page.
    public const LOOKS = [
        'default' => 'Terracotta',
        'sage'    => 'Sage green',
        'blue'    => 'Ink blue',
        'plum'    => 'Plum',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // The look that is saved now. If the row is missing, or the saved word is not in the list, we use 'default'.
    public function look(): string
    {
        $stmt = $this->db->prepare('SELECT AccentColour FROM `SiteSetting` WHERE SiteSettingID = 1');
        $stmt->execute();
        $saved = $stmt->fetchColumn();
        // fetchColumn() gives false when there is no row.
        if ($saved === false) {
            return 'default';
        }
        // array_key_exists asks: is this word one of the names in the LOOKS list? (self:: means "this class").
        if (!array_key_exists($saved, self::LOOKS)) {
            return 'default';
        }
        return $saved;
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

    // The site name that is saved now (the column SiteName). If the row is missing or the name is empty, we use the constant SITE_NAME.
    public function name(): string
    {
        $stmt = $this->db->prepare('SELECT SiteName FROM `SiteSetting` WHERE SiteSettingID = 1');
        $stmt->execute();
        $saved = $stmt->fetchColumn();
        // fetchColumn() gives false when there is no row.
        if ($saved === false) {
            return SITE_NAME;
        }
        // trim() cuts spaces at the start and the end. A name with nothing in it is not a name.
        if (trim((string)$saved) === '') {
            return SITE_NAME;
        }
        return (string)$saved;
    }

    // Save the look the admin chose. The controller has already checked that $look is one of the names in LOOKS.
    public function updateLook(string $look): void
    {
        $stmt = $this->db->prepare('UPDATE `SiteSetting` SET AccentColour = :look WHERE SiteSettingID = 1');
        $stmt->bindValue(':look', $look, PDO::PARAM_STR);
        $stmt->execute();
    }

    // Save the site name the admin typed. The controller has already checked it (not empty, 30 characters at most, no line breaks).
    public function updateName(string $name): void
    {
        $stmt = $this->db->prepare('UPDATE `SiteSetting` SET SiteName = :name WHERE SiteSettingID = 1');
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();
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
