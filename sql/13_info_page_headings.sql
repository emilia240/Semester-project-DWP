-- =====================================================================
-- Admin 13: headings in the four legal pages (like the Daisy design).
-- A line that starts with ## is shown as a heading. This file puts the ## in front of the headings of the four SAMPLE texts.
-- Run ONCE on an existing database (phpMyAdmin > select the database > SQL), after sql/12_info_pages_and_faq.sql.
-- It REPLACES the text of Terms, Privacy, Cookies and Copyright. If you changed one of those texts in the admin and want to keep your
-- version, delete that UPDATE from this file before you run it, and type the ## in front of your headings in the admin instead.
-- (Running it twice does no harm: the texts are the same the second time. The "Last changed" date of the pages becomes today.)
-- A fresh database gets the same texts from 01_schema.sql.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `InfoPage`
SET `PageBody` = '## The short version
Be kind, post only work you made yourself with your own hands, and respect other people''s work.

## Your account
You must give a real e-mail address and confirm it. You are responsible for what you post with your account. A moderator may remove a post or a comment that breaks the rules, and may ban or block a member who breaks them again and again.

## The rules
The community rules are on the Guidelines page. By joining you agreed to them.

This text is a sample written for a school project.'
WHERE `PageSlug` = 'terms';

UPDATE `InfoPage`
SET `PageBody` = '## What we keep
When you join we keep your name, username, e-mail address, birthdate and a scrambled (hashed) version of your password. We also keep what you post: photos, texts, comments, likes and saved boards.

## What we do with it
We use your e-mail only to confirm your account, to reset your password and to tell you when a moderator removes something you posted. We never sell your data and we show no ads.

## Your choices
You can hide your like counts and your follower count in Settings. You can delete your account in Settings; your posts and comments are removed with it.

This text is a sample written for a school project.'
WHERE `PageSlug` = 'privacy';

UPDATE `InfoPage`
SET `PageBody` = '## The short version
We use only what the site needs.

## The session cookie
The session cookie keeps you logged in. It is needed for the site to work, and logging out ends it.

## Your look choices
Your look choices (theme, text size, animations) are remembered in your browser, so the site looks the same next time.

## The sign-up captcha
The sign-up form uses a captcha from Cloudflare (Turnstile) to stop spam bots. We use no tracking and no advertising cookies.

This text is a sample written for a school project.'
WHERE `PageSlug` = 'cookies';

UPDATE `InfoPage`
SET `PageBody` = '## The short version
Your work stays yours.

## What you let us do
When you post a photo you keep the copyright. By posting it you let the site show it in the feed, on your profile and in boards for as long as it is online. You can delete a post at any time.

## Other people''s work
Post only photos of things you made yourself. If you think someone copied your work, use the Report button on the post.

This text is a sample written for a school project.'
WHERE `PageSlug` = 'copyright';

