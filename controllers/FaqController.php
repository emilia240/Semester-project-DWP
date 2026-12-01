<?php
/*
FaqController  =  the public FAQ page (questions and answers). Everybody may open it (route access 'all').
It only SHOWS the questions that the admin edits (Admin > Site info + pages > FAQ).
*/
class FaqController extends BaseController
{
    public function index(): void
    {
        $faq   = new FaqModel($this->db);
        $items = $faq->listAll();

        // The admin gets a button to edit the questions. === means "is exactly equal to".
        $isAdmin = false;
        if ($this->user !== null && $this->user['RoleName'] === 'admin') {
            $isAdmin = true;
        }

        $this->render('faq', [
            'title'   => 'Frequently asked questions',
            'items'   => $items,
            'isAdmin' => $isAdmin,
        ]);
    }
}
