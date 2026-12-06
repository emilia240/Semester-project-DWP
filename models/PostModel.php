<?php
/*
PostModel  =  everything about posts that touches the database: Post, PostImage, PostCategory, PostTag.
All SQL for posts is here. The controller decides WHAT should happen, this class does the reading and writing.

A post is several rows that belong together (the post, its pictures, its categories, its tags), so create(), update()
and delete() use a TRANSACTION: either everything is saved, or nothing is.
*/
class PostModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ---------------------------------------------------------------------
    // Reading
    // ---------------------------------------------------------------------

    // One post with its author, pictures (cover first), categories and tags. null = there is no such post.
    // $viewerId = the logged-in member (0 = a visitor). It is only used to answer "did I like this post?".
    // The three like columns are SUBQUERIES: small SELECTs inside the SELECT.
    //   LikeCount = how many likes, LikedByMe = did the viewer like it (EXISTS gives 1 or 0), AuthorShowLikes = may the number be shown.
    public function find(int $postId, int $viewerId = 0): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.Username AS AuthorUsername, u.FirstName AS AuthorFirstName, u.LastName AS AuthorLastName, u.AvatarFile AS AuthorAvatarFile,
                    u.ShowLikes AS AuthorShowLikes,
                    (SELECT COUNT(*) FROM `PostLike` l WHERE l.PostID = p.PostID) AS LikeCount,
                    EXISTS (SELECT 1 FROM `PostLike` m WHERE m.PostID = p.PostID AND m.UserID = :me) AS LikedByMe
               FROM `Post` p
               JOIN `User` u ON u.UserID = p.UserID
              WHERE p.PostID = :id'
        );
        $stmt->bindValue(':me', $viewerId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $postId, PDO::PARAM_INT);
        $stmt->execute();
        $post = $stmt->fetch();
        if (!$post) {
            return null;
        }

        $img = $this->db->prepare('SELECT ImageID, FileName, Position FROM `PostImage` WHERE PostID = :id ORDER BY Position');
        $img->execute([':id' => $postId]);
        $post['images'] = $img->fetchAll();

        $cat = $this->db->prepare(
            'SELECT c.CategoryID, c.CategoryName
               FROM `PostCategory` pc JOIN `Category` c ON c.CategoryID = pc.CategoryID
              WHERE pc.PostID = :id ORDER BY c.CategoryName'
        );
        $cat->execute([':id' => $postId]);
        $post['categories'] = $cat->fetchAll();

        $tag = $this->db->prepare(
            'SELECT t.TagName FROM `PostTag` pt JOIN `Tag` t ON t.TagID = pt.TagID WHERE pt.PostID = :id ORDER BY t.TagName'
        );
        $tag->execute([':id' => $postId]);
        $post['tags'] = $tag->fetchAll(PDO::FETCH_COLUMN);

        return $post;
    }

    // The front page hides drafts and active bans. An expired temporary ban no longer hides the posts.
    private const FEED_WHERE = 'WHERE p.IsDraft = 0 AND (u.IsBanned = 0 OR u.BannedUntil <= NOW())';

    // The newest published posts, one row per post with its cover picture.
    // $onlyCrafts = the ticked crafts (a list of craft ids). Empty list = no filter.
    // $search = the words typed in the Explore search bar. Empty text = no search.
    public function latest(int $limit, int $offset = 0, int $viewerId = 0, array $onlyCrafts = [], string $search = ''): array
    {
        $filter = $this->craftFilter($onlyCrafts);
        $where  = $filter['where'];
        $params = $filter['params'];

        // A search adds one more AND part to the WHERE, and its own parameters.
        if ($search !== '') {
            $searchFilter = $this->searchFilter($search);
            $where .= $searchFilter['where'];
            foreach ($searchFilter['params'] as $name => $value) {
                $params[$name] = $value;
            }
        }

        return $this->cards($where, $params, $limit, $offset, $viewerId);
    }

    /*
    The search on the Explore page: "posts where the words appear in the title, in a tag, in the maker's name or in a craft".
    It returns an extra piece of WHERE text and its parameters, like craftFilter() does.
    The text comes from the address, so it only travels as a parameter (:search0 ... :search4), never inside the SQL text.
    Every column is checked with LOWER(...), and the text is made lower case too, so "Crochet" and "crochet" find the same posts.
    (The database uses utf8mb4_bin, which is case-sensitive, so without LOWER a search for "crochet" would miss "Crochet".)
    LIKE '%mira%' means: the text mira anywhere inside the value. % stands for "any characters".
    One parameter name for each place, because the same :name may not appear twice in one query.
    The tags, crafts and the maker are checked with EXISTS or on the author row that is already joined (u).
    */
    private function searchFilter(string $search): array
    {
        // mb_strtolower makes the text lower case, also for letters like Æ Ø Å.
        $lower   = mb_strtolower($search);
        $pattern = '%' . $lower . '%';

        $where = ' AND ('
               . 'LOWER(p.PostTitle) LIKE :search0'
               . ' OR EXISTS (SELECT 1 FROM `PostTag` st JOIN `Tag` stg ON stg.TagID = st.TagID WHERE st.PostID = p.PostID AND LOWER(stg.TagName) LIKE :search1)'
               . ' OR LOWER(u.Username) LIKE :search2'
               . " OR LOWER(CONCAT(u.FirstName, ' ', u.LastName)) LIKE :search3"
               . ' OR EXISTS (SELECT 1 FROM `PostCategory` sc JOIN `Category` scat ON scat.CategoryID = sc.CategoryID WHERE sc.PostID = p.PostID AND LOWER(scat.CategoryName) LIKE :search4)'
               . ')';

        $params = [
            ':search0' => $pattern,
            ':search1' => $pattern,
            ':search2' => $pattern,
            ':search3' => $pattern,
            ':search4' => $pattern,
        ];

        return ['where' => $where, 'params' => $params];
    }

    /*
    The craft filter on the Hot feed: "only posts that have at least one of these crafts".
    It returns the WHERE text and the parameters that belong to it, like this:  ['where' => '...', 'params' => [':craft0' => 3]]
    One parameter name for each craft id (:craft0, :craft1 ...), because a list inside IN (...) needs one ? or :name per value.
    The ids come from the address, but the controller has already checked that each one is a real craft id.
    PostCategory is the junction table Post M:N Category. EXISTS = "there is at least one row that fits".
    */
    private function craftFilter(array $craftIds): array
    {
        $where  = self::FEED_WHERE;
        $params = [];

        // No ticked crafts: the normal feed, nothing is added.
        if (count($craftIds) === 0) {
            return ['where' => $where, 'params' => $params];
        }

        $names = [];
        foreach ($craftIds as $position => $craftId) {
            $name          = ':craft' . $position;
            $names[]       = $name;
            $params[$name] = $craftId;
        }
        // implode joins the names with commas:  :craft0,:craft1
        $where .= ' AND EXISTS (SELECT 1 FROM `PostCategory` k WHERE k.PostID = p.PostID AND k.CategoryID IN (' . implode(',', $names) . '))';

        return ['where' => $where, 'params' => $params];
    }

    /*
    The hot feed puts posts with the most likes and comments from the last 3 days first.
    A SQL view is a saved query. hot_posts supplies the score without storing it again.
    LEFT JOIN keeps posts missing from the view; COALESCE gives those posts a score of zero.
    The view uses idx_postlike_post_liked and idx_comment_post_created for recent activity.

    $craftsFirst = true puts the posts in MY crafts (the crafts I ticked on my profile, table UserCategory) before all the others.
    Inside each of the two groups the order stays: hottest first, then newest.
    $onlyCrafts = the ticked crafts (a list of craft ids). Empty list = no filter.
    */
    public function hot(int $limit, int $offset = 0, int $viewerId = 0, bool $craftsFirst = false, array $onlyCrafts = []): array
    {
        $order  = 'COALESCE(h.HotScore, 0) DESC, p.UploadedAt DESC, p.PostID DESC';
        $filter = $this->craftFilter($onlyCrafts);
        $params = $filter['params'];

        // Only a logged-in member (id above 0) has crafts. && means "and also".
        if ($craftsFirst && $viewerId > 0) {
            // EXISTS gives 1 when the post has at least one craft that I also picked, and 0 when not. DESC puts the 1s first.
            // This text is written here in this file (never user input). The member id travels in the parameter :craftuser.
            $myCraftsSql = 'EXISTS (SELECT 1
                                      FROM `PostCategory` pc
                                      JOIN `UserCategory` uc ON uc.CategoryID = pc.CategoryID
                                     WHERE pc.PostID = p.PostID AND uc.UserID = :craftuser)';
            $order = $myCraftsSql . ' DESC, ' . $order;
            $params[':craftuser'] = $viewerId;
        }

        return $this->cards(
            $filter['where'], $params, $limit, $offset, $viewerId,
            'LEFT JOIN `hot_posts` h ON h.PostID = p.PostID',
            $order
        );
    }

    /*
    "More like this": other posts that share a craft (category) or a #tag with this post. The post with the MOST shared crafts and tags comes first;
    when two have the same number, the newest comes first. The post itself is never in the list, and the same hiding rules as the
    front page apply (no drafts, no active bans).
    How it works: the little table "s" lists, for every other post, how many crafts and tags it shares with this one.
    UNION ALL puts the two lists under each other, then GROUP BY counts the rows per post.
    The three names :thisCraft, :thisTag and :thisPost are different on purpose (one name cannot be used twice in a query here).
    The PostCategory and PostTag primary keys find this post's crafts and tags; their category and tag indexes find matching posts.
    */
    public function moreLike(int $postId, int $limit = 4, int $viewerId = 0): array
    {
        $join = 'JOIN (
                    SELECT x.PostID, COUNT(*) AS Shared
                      FROM (
                            SELECT pc.PostID FROM `PostCategory` pc
                             WHERE pc.CategoryID IN (SELECT CategoryID FROM `PostCategory` WHERE PostID = :thisCraft)
                            UNION ALL
                            SELECT pt.PostID FROM `PostTag` pt
                             WHERE pt.TagID IN (SELECT TagID FROM `PostTag` WHERE PostID = :thisTag)
                           ) x
                     GROUP BY x.PostID
                 ) s ON s.PostID = p.PostID';

        $where = self::FEED_WHERE . ' AND p.PostID <> :thisPost';

        $params = [
            ':thisCraft' => $postId,
            ':thisTag'   => $postId,
            ':thisPost'  => $postId,
        ];

        return $this->cards($where, $params, $limit, 0, $viewerId, $join, 's.Shared DESC, p.UploadedAt DESC, p.PostID DESC');
    }

    /*
    The "Following" tab: the newest posts of the members I follow.
    The Follow table has one row per follow (FollowerID follows FollowedID). The JOIN keeps only the posts whose author
    is followed by me (:viewer). The same hiding rules as the rest of the front page (no drafts, no active bans).
    */
    public function following(int $viewerId, int $limit, int $offset = 0): array
    {
        return $this->cards(
            self::FEED_WHERE, [':viewer' => $viewerId], $limit, $offset, $viewerId,
            'JOIN `Follow` f ON f.FollowedID = p.UserID AND f.FollowerID = :viewer'
        );
    }

    /*
    The posts on one board, the one put on the board last first (the page of a board and the "Saved posts" tab).
    The JOIN keeps only the posts that have a row in BoardPost for this board. The same hiding rules as the feed
    (no drafts, no active bans), so a post that was deleted or turned into a draft simply is not shown.
    */
    public function onBoard(int $boardId, int $limit, int $viewerId = 0): array
    {
        return $this->cards(
            self::FEED_WHERE, [':board' => $boardId], $limit, 0, $viewerId,
            'JOIN `BoardPost` bp ON bp.PostID = p.PostID AND bp.BoardID = :board',
            'bp.AddedAt DESC, p.PostID DESC'
        );
    }

    /*
    Published entries of one challenge, newest first, with the same ban rule as the feed.
    The idx_post_challenge index finds the posts linked to the challenge.
    */
    public function forChallenge(int $challengeId, int $limit, int $viewerId = 0): array
    {
        return $this->cards(
            self::FEED_WHERE . ' AND p.ChallengeID = :challenge', [':challenge' => $challengeId], $limit, 0, $viewerId
        );
    }

    // Count this member's new posts, including drafts, for the posting limit.
    // CreatedAt never changes when a draft is published. NOW() uses the same database clock.
    // idx_post_user_created helps the database find this member's recent posts.
    public function countCreatedSince(int $userId, int $seconds): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM `Post` WHERE `UserID` = :u AND `CreatedAt` > (NOW() - INTERVAL :s SECOND)'
        );
        $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':s', $seconds, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    // The posts of one member, newest first. Drafts are only included when the member looks at their OWN list.
    public function forUser(int $userId, bool $includeDrafts, int $viewerId = 0): array
    {
        $where = 'WHERE p.UserID = :u' . ($includeDrafts ? '' : ' AND p.IsDraft = 0');
        return $this->cards($where, [':u' => $userId], 100, 0, $viewerId);
    }

    /*
    "Coolest this week": the (up to) 4 posts with the most likes in the last 7 days. The VIEW sticky_posts does the counting
    and the choosing; here we only join it to get the same card data as the feed (cover picture, author, ...).
    No likes this week = an empty list, and the front page simply leaves the box out.
    */
    public function coolest(int $viewerId = 0): array
    {
        return $this->cards(
            self::FEED_WHERE, [], 4, 0, $viewerId,
            'JOIN `sticky_posts` s ON s.PostID = p.PostID',
            's.LikesThisWeek DESC, p.UploadedAt DESC, p.PostID DESC'
        );
    }

    /*
    The maker of the week, or null when nobody has likes or saves this week.
    The maker_of_the_week view chooses the post; this query adds the maker's name and cover picture.
    The view can use idx_postlike_post_liked and idx_boardpost_post to find activity for each post.
    The cover join can use uq_postimage_position. We prepare even though there are no parameters.
    */
    public function makerOfTheWeek(): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.UserID, m.Username, m.Tagline, m.PostID, m.PostTitle, u.FirstName, u.LastName, u.AvatarFile,
                    p.AltText, i.FileName AS CoverFile
               FROM `maker_of_the_week` m
               JOIN `User` u      ON u.UserID = m.UserID
               JOIN `Post` p      ON p.PostID = m.PostID
               JOIN `PostImage` i ON i.PostID = m.PostID AND i.Position = 1'
        );
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    // The shared query behind the lists: post + author + cover picture + category names and tags.
    // PostTag's primary key finds the tags for each post; Tag's primary key finds each tag name.
    // idx_comment_post_created finds comments for the count; parent and author primary keys find hidden parents.
    // Same three like columns as find(): LikeCount, LikedByMe, AuthorShowLikes. :me appears ONCE, because the PDO setting
    // ATTR_EMULATE_PREPARES = false does not allow the same :name twice in one query.
    // $join and $order are only ever text written in THIS file (never user input), so they are safe to put in the SQL.
    private function cards(string $where, array $params, int $limit, int $offset, int $viewerId = 0,
                           string $join = '', string $order = 'p.UploadedAt DESC, p.PostID DESC'): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.PostID, p.UserID, p.PostTitle, p.PostDescription, p.AltText, p.UploadedAt, p.IsDraft,
                    u.Username AS AuthorUsername, u.FirstName AS AuthorFirstName, u.LastName AS AuthorLastName, u.AvatarFile AS AuthorAvatarFile,
                    u.ShowLikes AS AuthorShowLikes,
                    (SELECT COUNT(*) FROM `PostLike` l WHERE l.PostID = p.PostID) AS LikeCount,
                    EXISTS (SELECT 1 FROM `PostLike` m WHERE m.PostID = p.PostID AND m.UserID = :me) AS LikedByMe,
                    (SELECT COUNT(*)
                       FROM `Comment` c
                       JOIN `User` cu ON cu.UserID = c.UserID
                       LEFT JOIN `Comment` parent ON parent.CommentID = c.ParentCommentID
                       LEFT JOIN `User` pu ON pu.UserID = parent.UserID
                      WHERE c.PostID = p.PostID
                        AND (cu.IsBanned = 0 OR cu.BannedUntil <= NOW())
                        AND (c.ParentCommentID IS NULL OR
                             (parent.PostID = c.PostID AND parent.ParentCommentID IS NULL
                              AND (pu.IsBanned = 0 OR pu.BannedUntil <= NOW())))) AS CommentCount,
                    i.FileName AS CoverFile,
                    (SELECT GROUP_CONCAT(c.CategoryName ORDER BY c.CategoryName SEPARATOR '|')
                       FROM `PostCategory` pc JOIN `Category` c ON c.CategoryID = pc.CategoryID
                      WHERE pc.PostID = p.PostID) AS Categories,
                    (SELECT GROUP_CONCAT(t.TagName ORDER BY t.TagName SEPARATOR '|')
                       FROM `PostTag` pt JOIN `Tag` t ON t.TagID = pt.TagID
                      WHERE pt.PostID = p.PostID) AS Tags
               FROM `Post` p
               JOIN `User` u ON u.UserID = p.UserID
               JOIN `PostImage` i ON i.PostID = p.PostID AND i.Position = 1
               $join
               $where
              ORDER BY $order
              LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':me', $viewerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // The challenge that runs today, or null. The "enter this week's challenge" box is only shown when there is one.
    public function activeChallenge(): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ChallengeID, ChallengeName FROM `Challenge` WHERE CURDATE() BETWEEN StartDate AND EndDate ORDER BY StartDate DESC LIMIT 1'
        );
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    // Which of these category ids really exist? (the form is user input: never trust the ids)
    public function existingCategoryIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT CategoryID FROM `Category` WHERE CategoryID IN ($marks)");
        $stmt->execute(array_values($ids));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // ---------------------------------------------------------------------
    // Writing
    // ---------------------------------------------------------------------

    /*
    create() = save a new post with all its parts. Returns the new PostID.
    $data   title, description, alt, isDraft (bool), humanMade (bool), challengeId (int or null)
    $images file names in order: the first one is the cover (Position 1), the rest are the step photos
    */
    public function create(int $userId, array $data, array $categoryIds, array $tags, array $images): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO `Post` (UserID, ChallengeID, PostTitle, PostDescription, AltText, HumanMadeConfirmedAt, IsDraft)
                 VALUES (:u, :ch, :title, :descr, :alt, :hm, :draft)'
            );
            $stmt->execute([
                ':u'     => $userId,
                ':ch'    => $data['challengeId'],
                ':title' => $data['title'],
                ':descr' => $data['description'],
                ':alt'   => $data['alt'],
                ':hm'    => $data['humanMade'] ? date('Y-m-d H:i:s') : null,
                ':draft' => $data['isDraft'] ? 1 : 0,
            ]);
            $postId = (int)$this->db->lastInsertId();

            $this->writeParts($postId, $categoryIds, $tags, $images);
            $this->db->commit();
            return $postId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /*
    update() = save the changes of an existing post. The categories, tags and pictures are written again from scratch
    inside the transaction (simpler and safer than comparing old and new). $images is the FINAL list of file names, cover first.
    The picture FILES are not touched here: the controller deletes the replaced ones after this has succeeded.
    */
    public function update(int $postId, array $data, array $categoryIds, array $tags, array $images): void
    {
        $this->db->beginTransaction();
        try {
            // Publishing a draft: it counts as posted NOW (so it appears at the top of the feed), and the human-made tick is stamped.
            $stmt = $this->db->prepare(
                'UPDATE `Post`
                    SET ChallengeID = :ch, PostTitle = :title, PostDescription = :descr, AltText = :alt,
                        HumanMadeConfirmedAt = COALESCE(HumanMadeConfirmedAt, :hm),
                        UploadedAt = IF(IsDraft = 1 AND :draft = 0, NOW(), UploadedAt),
                        IsDraft = :draft2
                  WHERE PostID = :id'
            );
            $stmt->execute([
                ':ch'     => $data['challengeId'],
                ':title'  => $data['title'],
                ':descr'  => $data['description'],
                ':alt'    => $data['alt'],
                ':hm'     => $data['humanMade'] ? date('Y-m-d H:i:s') : null,
                ':draft'  => $data['isDraft'] ? 1 : 0,
                ':draft2' => $data['isDraft'] ? 1 : 0,
                ':id'     => $postId,
            ]);

            foreach (['PostImage', 'PostCategory', 'PostTag'] as $table) {
                $del = $this->db->prepare("DELETE FROM `$table` WHERE PostID = :id");
                $del->execute([':id' => $postId]);
            }
            $this->writeParts($postId, $categoryIds, $tags, $images);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /*
    delete() = remove the post. Its picture rows, categories, tags, likes and comments follow by themselves (ON DELETE CASCADE).
    Returns the picture FILE names, so the caller can delete the files AFTER the database row is gone:
    if a step fails, a post never points at a missing picture.
    */
    public function delete(int $postId): array
    {
        $this->db->beginTransaction();
        try {
            $names = $this->db->prepare('SELECT FileName FROM `PostImage` WHERE PostID = :id');
            $names->execute([':id' => $postId]);
            $files = $names->fetchAll(PDO::FETCH_COLUMN);

            $del = $this->db->prepare('DELETE FROM `Post` WHERE PostID = :id');
            $del->execute([':id' => $postId]);
            $this->db->commit();
            return $files;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // The picture file names of ALL posts of one member (used before an account is deleted: the database rows
    // disappear together with the member, but the picture files on the disk must be deleted by us).
    public function imageFilesOfUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT pi.FileName
               FROM `PostImage` pi
               JOIN `Post` p ON p.PostID = pi.PostID
              WHERE p.UserID = :id'
        );
        $stmt->execute([':id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // The three "parts" of a post, written inside the caller's transaction.
    private function writeParts(int $postId, array $categoryIds, array $tags, array $images): void
    {
        $img = $this->db->prepare('INSERT INTO `PostImage` (PostID, FileName, Position) VALUES (:p, :f, :pos)');
        foreach (array_values($images) as $i => $file) {
            $img->execute([':p' => $postId, ':f' => $file, ':pos' => $i + 1]);
        }

        $cat = $this->db->prepare('INSERT INTO `PostCategory` (PostID, CategoryID) VALUES (:p, :c)');
        foreach ($categoryIds as $categoryId) {
            $cat->execute([':p' => $postId, ':c' => $categoryId]);
        }

        // A tag word is shared by all posts: look it up, or create it. LAST_INSERT_ID(TagID) returns the id in both cases.
        $tagStmt = $this->db->prepare('INSERT INTO `Tag` (TagName) VALUES (:n) ON DUPLICATE KEY UPDATE TagID = LAST_INSERT_ID(TagID)');
        $link = $this->db->prepare('INSERT INTO `PostTag` (PostID, TagID) VALUES (:p, :t)');
        foreach ($tags as $tag) {
            $tagStmt->execute([':n' => $tag]);
            $link->execute([':p' => $postId, ':t' => (int)$this->db->lastInsertId()]);
        }
    }
}
