<?php
/*
InfoPageController  =  the four legal pages: Terms of service, Privacy, Cookies and Copyright. Everybody may open them (route access 'all').
It only SHOWS the text that the admin edits (Admin > Site info + pages). All four routes use this one method.
*/
class InfoPageController extends BaseController
{
    public function show(): void
    {
        // The route name in the address (page=terms) is the slug. index.php only runs this class for a name from its own route table.
        $slug = '';
        if (isset($_GET['page']) && is_string($_GET['page'])) {
            $slug = $_GET['page'];
        }

        // The model also checks the slug against its own list. A name that is not a page, or a missing row, is a "page not found".
        $pages   = new InfoPageModel($this->db);
        $oneRow  = $pages->find($slug);
        if ($oneRow === null) {
            $this->notFound();
            return;
        }

        // A blank line in the text starts a new paragraph, so we cut the text there. The view skips empty pieces.
        $paragraphs = explode("\n\n", $oneRow['PageBody']);

        // The short sentence under the title (like in the daisy design). It is fixed text written here, not saved in the database.
        $intros = [
            'terms'     => 'The rules of using ' . site_name() . '.',
            'privacy'   => 'What we know about you, and what we do with it.',
            'cookies'   => 'The few small files we use.',
            'copyright' => 'Your work stays yours.',
        ];
        // The slug is one of the four names (the model checked it), so the intro exists.
        $intro = $intros[$slug];

        // The admin gets a button to edit the page. === means "is exactly equal to".
        $isAdmin = false;
        if ($this->user !== null && $this->user['RoleName'] === 'admin') {
            $isAdmin = true;
        }

        $this->render('info_page', [
            'title'      => $oneRow['PageTitle'],
            'legalTitle' => $oneRow['PageTitle'],
            'slug'       => $slug,
            'intro'      => $intro,
            'paragraphs' => $paragraphs,
            'changedOn'  => date('j M Y', strtotime($oneRow['UpdatedAt'])),
            'isAdmin'    => $isAdmin,
        ]);
    }
}
