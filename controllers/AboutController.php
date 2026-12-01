<?php
/*
AboutController  =  the three public pages that show the texts the admin edits in Admin > Site info + pages:
  about       the description of the site
  guidelines  the rules, shown as cards (the same rules the members read in join step 3)
  contact     the contact e-mail and phone number
Everybody may open them (route access 'all'). They only SHOW the texts, nothing can be changed here.
*/
class AboutController extends BaseController
{
    // About: the description of the site. A blank line in the text starts a new paragraph.
    public function index(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        // No settings row: there is nothing to show, so it is a "page not found".
        if ($row === null) {
            $this->notFound();
            return;
        }

        // Windows ends a line with two characters. We make it one, so that the blank line between paragraphs is found.
        $text       = str_replace("\r\n", "\n", (string)$row['SiteDescription']);
        $paragraphs = explode("\n\n", $text);

        $this->render('about', [
            'title'      => 'About',
            'paragraphs' => $paragraphs,
        ]);
    }

    // Guidelines: every rule is a card. In the text of the rules a blank line starts a new rule,
    // the first line of a rule is its title and the lines after it explain it.
    public function guidelines(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

        if ($row === null) {
            $this->notFound();
            return;
        }

        $text   = str_replace("\r\n", "\n", (string)$row['RulesAndRegulations']);
        $blocks = explode("\n\n", $text);

        // $rules becomes a list of small lists: [title, explanation].
        $rules = [];
        foreach ($blocks as $block) {
            $block = trim($block);

            // A piece with nothing in it (from an extra blank line) is skipped.
            if ($block === '') {
                continue;
            }

            // Cut the rule into its first line (the title) and the rest (the explanation).
            $parts       = explode("\n", $block, 2);
            $title       = trim($parts[0]);
            $explanation = '';
            if (count($parts) === 2) {
                $explanation = trim($parts[1]);
            }

            $rules[] = [$title, $explanation];
        }

        $this->render('guidelines', [
            'title' => 'Community guidelines',
            'rules' => $rules,
        ]);
    }

    // Contact: the e-mail and the phone number from Site info. There is no contact form (known limit).
    public function contact(): void
    {
        $settings = new SiteSettingModel($this->db);
        $row      = $settings->get();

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

        $this->render('contact', [
            'title'     => 'Contact',
            'email'     => (string)$row['ContactEmail'],
            'phone'     => $phone,
            'phoneLink' => $phoneLink,
        ]);
    }
}
