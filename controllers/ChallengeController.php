<?php
/*
ChallengeController shows the weekly challenge and its entries to visitors and members.
Without an id it shows the running challenge, or the last ended challenge between weeks.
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
            'isAdmin' => $isAdmin,
            'postOrigin' => $postOrigin,
        ]);
    }
}
