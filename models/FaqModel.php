<?php
/*
FaqModel reads and changes the questions and answers of the FAQ page (the table FaqItem).
Everybody may read them (FaqController), only the admin changes them (AdminController).
*/
class FaqModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // All questions in the order of the page: the lowest SortOrder first. Two with the same number: the older one first.
    // LIMIT keeps the list to the 50 questions allowed by the admin form.
    public function listAll(): array
    {
        $stmt = $this->db->prepare('SELECT FaqID, Question, Answer, SortOrder FROM `FaqItem` ORDER BY SortOrder ASC, FaqID ASC LIMIT 50');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // One question, or null when the number does not exist (for example it was deleted a second ago).
    public function find(int $faqId): ?array
    {
        $stmt = $this->db->prepare('SELECT FaqID, Question, Answer, SortOrder FROM `FaqItem` WHERE FaqID = :id');
        $stmt->bindValue(':id', $faqId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        // fetch() gives false when there is no row. We turn that into null.
        if ($row === false) {
            return null;
        }
        return $row;
    }

    // How many questions there are.
    public function countAll(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `FaqItem`');
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    // The next position after the highest number. The controller keeps it within the allowed limit.
    // COALESCE(x, 0) means "use x, but when it is empty (no rows yet) use 0".
    public function nextOrder(): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(SortOrder), 0) + 1 FROM `FaqItem`');
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    // Add a question. The controller has already checked the lengths.
    public function create(string $question, string $answer, int $sortOrder): void
    {
        $stmt = $this->db->prepare('INSERT INTO `FaqItem` (Question, Answer, SortOrder) VALUES (:question, :answer, :sort)');
        $stmt->bindValue(':question', $question, PDO::PARAM_STR);
        $stmt->bindValue(':answer', $answer, PDO::PARAM_STR);
        $stmt->bindValue(':sort', $sortOrder, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Change a question. The controller has already checked the lengths and the number.
    public function update(int $faqId, string $question, string $answer, int $sortOrder): void
    {
        $stmt = $this->db->prepare('UPDATE `FaqItem` SET Question = :question, Answer = :answer, SortOrder = :sort WHERE FaqID = :id');
        $stmt->bindValue(':question', $question, PDO::PARAM_STR);
        $stmt->bindValue(':answer', $answer, PDO::PARAM_STR);
        $stmt->bindValue(':sort', $sortOrder, PDO::PARAM_INT);
        $stmt->bindValue(':id', $faqId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Delete a question for good. Nothing else in the database points to it.
    public function delete(int $faqId): void
    {
        $stmt = $this->db->prepare('DELETE FROM `FaqItem` WHERE FaqID = :id');
        $stmt->bindValue(':id', $faqId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
