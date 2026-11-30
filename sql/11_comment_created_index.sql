-- =====================================================================
-- Index for the admin list of comments (Admin > Comments).
-- The list is sorted: ORDER BY CreatedAt DESC, CommentID DESC, and shows 12 comments per page.
-- This index lets the database read the comments already in that order,
-- so it does not have to sort the whole table for every page.
-- (The old index idx_comment_post_created starts with PostID, so it cannot help with this sort.)
--
-- Run ONCE on an existing database (phpMyAdmin > select the database > SQL).
-- It only ADDS an index: no data and no column is changed or deleted.
-- It is safe to run while the site is online. The site also works without it (only slower on a big table).
-- If phpMyAdmin says "Duplicate key name 'idx_comment_created'", the index is already there: nothing to do.
-- A fresh database gets this index from 01_schema.sql instead.
-- =====================================================================

ALTER TABLE `Comment` ADD KEY idx_comment_created (`CreatedAt`, `CommentID`);
