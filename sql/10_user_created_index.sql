-- =====================================================================
-- Index for the admin list of users (Admin > Users).
-- The list is sorted: ORDER BY CreatedAt DESC, UserID DESC, and shows 12 users per page.
-- This index lets the database read the users already in that order,
-- so it does not have to sort the whole table for every page.
--
-- Run ONCE on an existing database (phpMyAdmin > select the database > SQL).
-- It only ADDS an index: no data and no column is changed or deleted.
-- It is safe to run while the site is online. The site also works without it (only slower on a big table).
-- If phpMyAdmin says "Duplicate key name 'idx_user_created'", the index is already there: nothing to do.
-- A fresh database gets this index from 01_schema.sql instead.
-- =====================================================================

ALTER TABLE `User` ADD KEY idx_user_created (`CreatedAt`, `UserID`);
