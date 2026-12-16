-- Add editable "Quick takeaways" support to guides (posts) and VA articles.
-- One takeaway per line; NULL/empty keeps the previous template defaults.
-- Run: mysql -u root talabalita_platform < scripts/add-takeaways-column.sql

ALTER TABLE posts
    ADD COLUMN takeaways TEXT DEFAULT NULL AFTER excerpt;

ALTER TABLE articles
    ADD COLUMN takeaways TEXT DEFAULT NULL AFTER excerpt;
