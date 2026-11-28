<?php
/*
AboutController  =  the public page "About, rules and contact". Everybody may open it (route access 'all').
It only SHOWS the texts that the admin edits (Admin > Site texts): the description, the rules and the contact information.
*/
class AboutController extends BaseController
{
    public function index(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        // No settings row: there is nothing to show, so it is a "page not found".
        if ($row === null) {
            $this->notFound();
            return;
        }

        // The phone number is optional (NULL when empty). For the link tel:... only digits and + are kept.
        $phone     = '';
        $phoneLink = '';
        if ($row['ContactPhone'] !== null) {
            $phone     = (string)$row['ContactPhone'];
            $phoneLink = preg_replace('/[^0-9+]/', '', $phone);
        }

        $this->render('about', [
            'title'       => 'About, rules and contact',
            'description' => (string)$row['SiteDescription'],
            'rules'       => (string)$row['RulesAndRegulations'],
            'email'       => (string)$row['ContactEmail'],
            'phone'       => $phone,
            'phoneLink'   => $phoneLink,
        ]);
    }
}
