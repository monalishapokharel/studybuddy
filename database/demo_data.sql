-- StudyBuddy demo data
-- Example accounts and groups so you can try the app right after importing.
-- Import AFTER schema.sql. All people and emails here are made up (example.com).
-- Sign-in is through Google, so to use these groups yourself, log in once with
-- Google and then join "Database Systems" with invite code DBSYS2026.

SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `email`, `bio`, `interests`, `is_verified`) VALUES
(1, 'Demo', 'Student', 'demo.student@example.com', 'Demo account for StudyBuddy.', 'Databases, Web Development', 1),
(2, 'Sample', 'Learner', 'sample.learner@example.com', 'Second demo account.', 'Statistics, Databases', 1),
(3, 'Test', 'User', 'test.user@example.com', 'Third demo account.', 'Web Development', 1);

INSERT INTO `groups` (`group_id`, `group_name`, `description`, `created_by`, `privacy`, `invite_code`) VALUES
(1, 'Web Dev Lab', 'HTML, CSS, JavaScript and PHP practice together.', 1, 'public', NULL),
(2, 'Database Systems', 'ER diagrams, normalization and SQL queries.', 2, 'private', 'DBSYS2026'),
(3, 'Statistics', 'Weekly problem sets and exam prep.', 3, 'public', NULL);

INSERT INTO `group_members` (`id`, `group_id`, `user_id`, `role`) VALUES
(1, 1, 1, 'admin'),
(2, 1, 3, 'member'),
(3, 2, 2, 'admin'),
(4, 2, 1, 'member'),
(5, 3, 3, 'admin'),
(6, 3, 2, 'member');

INSERT INTO `messages` (`message_id`, `group_id`, `user_id`, `message`) VALUES
(1, 2, 2, 'Welcome to Database Systems! Share your ER diagrams here.'),
(2, 2, 1, 'Thanks! I will upload my notes for chapter 3 tonight.'),
(3, 1, 1, 'Anyone want to review each other''s CSS layouts this weekend?'),
(4, 1, 3, 'Yes, Saturday works for me. Let''s do a video call.');

SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE `users` AUTO_INCREMENT = 4;
ALTER TABLE `groups` AUTO_INCREMENT = 4;
ALTER TABLE `group_members` AUTO_INCREMENT = 7;
ALTER TABLE `messages` AUTO_INCREMENT = 5;
