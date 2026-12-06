<?php
/*
ChallengeController shows the weekly challenge and its entries to visitors and members.
Without an id it shows the running challenge, or the last ended challenge between weeks.
The join action is a POST for logged-in members, protected by a CSRF token.
*/
class ChallengeController extends BaseController
{
    // Show one challenge, its dates and the posts linked to it.
    public function index(): void
    {
        $challenges = new ChallengeModel($this->db);

        // An id in the address must contain only digits and be at most ten characters.
        $challenge = null;
        if (isset($_GET['id'])) {
            $idFromAddress = $_GET['id'];
            $challengeId = 0;
            if (is_string($idFromAddress) && ctype_digit($idFromAddress) && strlen($idFromAddress) <= 10) {
                $challengeId = (int)$idFromAddress;
            }
            $challenge = $challenges->find($challengeId);
            if ($challenge === null) {
                $this->notFound();
                return;
            }
        } else {
            // With no id, the model finds the current or most recently ended challenge.
            $challenge = $challenges->current();
        }

        // The post origin lets the Back button return to this particular challenge.
        $entries = [];
        $postOrigin = ['page' => 'challenge'];
        if ($challenge !== null) {
            $postModel = new PostModel($this->db);
            $entries = $postModel->forChallenge((int)$challenge['ChallengeID'], 100, $this->viewerId());
            $postOrigin = ['page' => 'challenge', 'id' => (int)$challenge['ChallengeID']];
        }

        // A visitor cannot join; for a member, ask if they have already joined.
        $hasJoined = false;
        if ($challenge !== null && $this->user !== null) {
            $hasJoined = $challenges->hasJoined((int)$this->user['UserID'], (int)$challenge['ChallengeID']);
        }

        // The later admin step uses this to show the edit button to admins only.
        $isAdmin = false;
        if ($this->user !== null && $this->user['RoleName'] === 'admin') {
            $isAdmin = true;
        }

        $title = 'Weekly challenge';
        if ($challenge !== null) {
            $title = $challenge['ChallengeName'];
        }
        $this->render('challenge/show', [
            'title' => $title,
            'challenge' => $challenge,
            'entries' => $entries,
            'hasJoined' => $hasJoined,
            'isAdmin' => $isAdmin,
            'postOrigin' => $postOrigin,
        ]);
    }

    // Join or leave a challenge using the member id from the login.
    public function join(): void
    {
        // Only accept a POST from a form with a valid CSRF token.
        if (!is_post()) {
            redirect_to(url('challenge'));
        }
        if (!csrf_check()) {
            flash_set('error', 'The form expired. Please try again.');
            redirect_to(url('challenge'));
        }

        // Only a valid challenge id from the form may be looked up.
        $challengeId = 0;
        $fromForm = post_str('challenge_id');
        if (ctype_digit($fromForm) && strlen($fromForm) <= 10) {
            $challengeId = (int)$fromForm;
        }
        $challenges = new ChallengeModel($this->db);
        $challenge = null;
        if ($challengeId > 0) {
            $challenge = $challenges->find($challengeId);
        }
        if ($challenge === null) {
            flash_set('error', 'That challenge does not exist.');
            redirect_to(url('challenge'));
        }

        // Joining and leaving are only allowed while this challenge is running.
        if ($challenge['Status'] !== 'running') {
            flash_set('error', 'You can only join or leave a challenge while it is running.');
            redirect_to(url('challenge', ['id' => $challengeId]));
        }

        // The model changes this member's join and reports which state it is in now.
        $myId = (int)$this->user['UserID'];
        $isJoined = $challenges->toggleJoin($myId, $challengeId);
        if ($isJoined) {
            flash_set('success', 'You joined “' . $challenge['ChallengeName'] . '”. Good luck, and have fun making!');
        } else {
            flash_set('info', 'You left “' . $challenge['ChallengeName'] . '”.');
        }
        redirect_to(url('challenge', ['id' => $challengeId]));
    }
}
