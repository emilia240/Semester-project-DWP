<?php
/*
ReportController lets a member report another person's comment or post.
It validates the reason and speed limit, then asks ReportModel to save the report.
The report page also works without JavaScript.
*/
class ReportController extends BaseController
{
    public const REASONS = [
        'ai'     => 'Looks AI generated',
        'spam'   => 'Spam or ads',
        'unkind' => 'Unkind or hurtful',
        'other'  => 'Something else',
    ];
    public const MAX_DETAILS = 300;
    private const LIMIT_HOUR = 10;

    public function comment(): void
    {
        $raw = is_post() ? post_str('id') : ($_GET['id'] ?? '');
        $comments = new CommentModel($this->db);
        $comment = is_string($raw) && ctype_digit($raw) && $raw !== '0' && strlen($raw) <= 10 ? $comments->find((int)$raw) : null;
        if ($comment === null || $comment['IsDraft']) {
            $this->notFound();
            return;
        }

        $commentId = (int)$comment['CommentID'];
        $back = url_with_post_origin('post', ['id' => $comment['PostID']]) . '#comment-' . $commentId;
        $me = (int)$this->user['UserID'];
        if ((int)$comment['UserID'] === $me) {
            $this->returnToComments((int)$comment['PostID'], 'error', 'You cannot report your own comment.');
        }

        $reports = new ReportModel($this->db);
        $error = null;
        $old = ['reason' => '', 'details' => ''];
        if (is_post()) {
            $old = ['reason' => post_str('reason'), 'details' => post_str('details')];
            if (!csrf_check()) {
                $error = 'The form expired. Please try again.';
            } elseif (!isset(self::REASONS[$old['reason']])) {
                $error = 'Please pick a reason.';
            } elseif (mb_strlen($old['details']) > self::MAX_DETAILS) {
                $error = 'Please keep it to ' . self::MAX_DETAILS . ' characters.';
            } elseif ($old['reason'] === 'other' && $old['details'] === '') {
                $error = 'Please tell us a little more.';
            } elseif ($reports->commentReportedBy($me, $commentId)) {
                $this->returnToComments((int)$comment['PostID'], 'info', 'You already reported this comment. Thank you, a moderator will look at it.');
            } elseif ($reports->countSince($me, 3600) >= self::LIMIT_HOUR) {
                $error = 'You have sent a lot of reports. Please try again later.';
            } else {
                $reason = self::REASONS[$old['reason']] . ($old['details'] !== '' ? ': ' . $old['details'] : '');
                $reports->createForComment($me, $commentId, $reason);
                $this->returnToComments((int)$comment['PostID'], 'success', 'Thank you. A moderator will look at it.');
            }

            // After a POST error, keep the values once and redirect to the normal form page.
            $_SESSION['report_old'] = ['commentId' => $commentId, 'values' => $old, 'error' => $error];
            redirect_to(url_with_post_origin('report-comment', ['id' => $commentId]));
        }

        // Only restore a failed form for the same comment, and only once.
        $saved = $_SESSION['report_old'] ?? null;
        if (is_array($saved) && ($saved['commentId'] ?? null) === $commentId) {
            $old = $saved['values'];
            $error = $saved['error'];
            unset($_SESSION['report_old']);
        }
        $this->render('report/comment', [
            'title'   => 'Report a comment',
            'comment' => $comment,
            'reasons' => self::REASONS,
            'old'     => $old,
            'error'   => $error,
            'back'    => $back,
        ]);
    }

    /*
    Report a POST. GET shows the form, POST saves the report. The same rules as for a comment:
    a reason is needed, not your own post, one report per member per post, at most 10 reports an hour.
    */
    public function post(): void
    {
        // Step 1: read the id of the post. After a POST it comes from the form, otherwise from the address.
        $idText = '';
        if (is_post()) {
            $idText = post_str('id');
        } else {
            $fromAddress = $_GET['id'] ?? '';
            // ?? '' means: when there is no id in the address, use an empty text.
            if (is_string($fromAddress)) {
                $idText = $fromAddress;
            }
        }

        // Step 2: the id must be digits only, not 0 and not too long for an id. Anything else = no post.
        $postId = 0;
        if (ctype_digit($idText) && $idText !== '0' && strlen($idText) <= 9) {
            // (int) turns the text "3" into the number 3.
            $postId = (int)$idText;
        }

        // Step 3: find the post. A draft is not public, so it cannot be reported either.
        $posts = new PostModel($this->db);
        $post  = null;
        if ($postId > 0) {
            $post = $posts->find($postId);
        }
        if ($post === null || (int)$post['IsDraft'] === 1) {
            $this->notFound();
            return;
        }

        $me   = (int)$this->user['UserID'];
        $back = url_with_post_origin('post', ['id' => $postId]);

        // Step 4: you cannot report your own post. (=== means "is exactly the same as".)
        if ((int)$post['UserID'] === $me) {
            flash_set('error', 'You cannot report your own post.');
            redirect_to($back);
        }

        $reports = new ReportModel($this->db);
        $error   = null;
        $old     = ['reason' => '', 'details' => ''];

        if (is_post()) {
            $old = ['reason' => post_str('reason'), 'details' => post_str('details')];

            // Step 5: check everything on the server. The first problem found is shown.
            // isset(self::REASONS[...]) asks: is the chosen reason one of the four in the list? (:: means "from this class".)
            if (!csrf_check()) {
                $error = 'The form expired. Please try again.';
            } elseif (!isset(self::REASONS[$old['reason']])) {
                $error = 'Please pick a reason.';
            } elseif (mb_strlen($old['details']) > self::MAX_DETAILS) {
                $error = 'Please keep it to ' . self::MAX_DETAILS . ' characters.';
            } elseif ($old['reason'] === 'other' && $old['details'] === '') {
                $error = 'Please tell us a little more.';
            } elseif ($reports->postReportedBy($me, $postId)) {
                flash_set('info', 'You already reported this post. Thank you, a moderator will look at it.');
                redirect_to($back);
            } elseif ($reports->countSince($me, 3600) >= self::LIMIT_HOUR) {
                $error = 'You have sent a lot of reports. Please try again later.';
            } else {
                // Step 6: all good. The reason text is the chosen reason, and the details after it when there are some.
                $reason = self::REASONS[$old['reason']];
                if ($old['details'] !== '') {
                    $reason = $reason . ': ' . $old['details'];
                }
                $reports->createForPost($me, $postId, $reason);
                flash_set('success', 'Thank you. A moderator will look at it.');
                redirect_to($back);
            }
        }

        $this->render('report/post', [
            'title'   => 'Report a post',
            'post'    => $post,
            'reasons' => self::REASONS,
            'old'     => $old,
            'error'   => $error,
            'back'    => $back,
        ]);
    }

    // Keep report feedback until the post opens, then land beside the comments instead of below the message.
    private function returnToComments(int $postId, string $type, string $message): void
    {
        $_SESSION['report_notice'] = ['postId' => $postId, 'type' => $type, 'message' => $message];
        redirect_to(url_with_post_origin('post', ['id' => $postId]) . '#comments');
    }
}
