-- =====================================================================
-- A board can have a short description (optional), like in the Daisy design of the "New board" window.
-- Shown under the name of the board on the board cards and on the board page.
--
-- Run ONCE on an existing database (phpMyAdmin > select the database > SQL), BEFORE the new PHP files go live.
-- It only ADDS one column: no data is changed or deleted. Old boards simply get no description (NULL).
-- If phpMyAdmin says "Duplicate column name 'Description'", the column is already there: nothing to do.
-- A fresh database gets this column from 01_schema.sql instead.
-- =====================================================================

ALTER TABLE `Board` ADD COLUMN `Description` VARCHAR(200) NULL AFTER `BoardName`;
