-- =====================================================================
-- Admin: Site info and pages. Adds the table InfoPage (the four legal pages) and the first FAQ questions.
-- Run ONCE on an existing database (phpMyAdmin > select the database > SQL).
-- It ADDS one table and some rows. Nothing that is there already is changed or deleted.
-- If phpMyAdmin says "Table 'InfoPage' already exists", this file was run before: do not run it again.
-- A fresh database gets all of this from 01_schema.sql instead.
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- InfoPage: the text of the four legal pages (Terms, Privacy, Cookies, Copyright). Edited by the admin. Stands alone.
-- The slug is the short name in the address (page=terms), so it is the primary key. No ENUM: the PHP code decides which slugs exist.
-- The body is plain text; a blank line starts a new paragraph.
-- ---------------------------------------------------------------------
CREATE TABLE `InfoPage` (
    -- terms, privacy, cookies or copyright
    `PageSlug`  VARCHAR(30)  NOT NULL PRIMARY KEY,
    `PageTitle` VARCHAR(80)  NOT NULL,
    `PageBody`  TEXT         NOT NULL,
    -- filled by the database every time the row is changed
    `UpdatedAt` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_bin;

-- The first texts. They are samples for the school project; the admin edits them in Admin > Site info and pages.
INSERT INTO `InfoPage` (`PageSlug`, `PageTitle`, `PageBody`) VALUES
    ('terms', 'Terms of service',
     'The short version
Be kind, post only work you made yourself with your own hands, and respect other people''s work.

Your account
You must give a real e-mail address and confirm it. You are responsible for what you post with your account. A moderator may remove a post or a comment that breaks the rules, and may ban or block a member who breaks them again and again.

The rules
The community rules are on the About page. By joining you agreed to them.

This text is a sample written for a school project.'),
    ('privacy', 'Privacy',
     'What we keep
When you join we keep your name, username, e-mail address, birthdate and a scrambled (hashed) version of your password. We also keep what you post: photos, texts, comments, likes and saved boards.

What we do with it
We use your e-mail only to confirm your account, to reset your password and to tell you when a moderator removes something you posted. We never sell your data and we show no ads.

Your choices
You can hide your like counts and your follower count in Settings. You can delete your account in Settings; your posts and comments are removed with it.

This text is a sample written for a school project.'),
    ('cookies', 'Cookies',
     'We use only what the site needs.

The session cookie keeps you logged in. It is needed for the site to work, and logging out ends it.

Your look choices (theme, text size, animations) are remembered in your browser, so the site looks the same next time.

The sign-up form uses a captcha from Cloudflare (Turnstile) to stop spam bots. We use no tracking and no advertising cookies.

This text is a sample written for a school project.'),
    ('copyright', 'Copyright',
     'Your work stays yours.

When you post a photo you keep the copyright. By posting it you let the site show it in the feed, on your profile and in boards for as long as it is online. You can delete a post at any time.

Post only photos of things you made yourself. If you think someone copied your work, use the Report button on the post.

This text is a sample written for a school project.');

-- The first questions and answers of the FAQ page. The admin edits them in Admin > Site info and pages > FAQ.
INSERT INTO `FaqItem` (`Question`, `Answer`, `SortOrder`) VALUES
    ('Is everything on this site really made by hand?',
     'Yes. Every photo shows something a person made. Generative AI images, AI fills and AI upscaling are not allowed. If you spot something suspicious, press Report on the post and a moderator will take a look.', 1),
    ('Is it free?',
     'Yes, and there are no ads.', 2),
    ('I am a beginner. Can I still post?',
     'Please do. Your first crooked hoop is exactly what this place is for. Say how you made it, even the mistakes.', 3),
    ('Why can''t I see profiles when I am not logged in?',
     'Profiles are shared with members only, so shy makers can relax. Posts you can open as a visitor.', 4),
    ('How do I report something?',
     'Open the post and press Report, or press Report under a comment. Pick a reason. A moderator looks at every report.', 5),
    ('How do I delete my account?',
     'Open Settings, then Account, then Delete account. Your posts and comments are removed with it.', 6);
