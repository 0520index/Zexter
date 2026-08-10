-- さくらレンタルサーバー phpMyAdmin 用
-- 1. コントロールパネルでデータベースを作成
-- 2. phpMyAdmin でその DB を選び、「SQL」タブにこの内容を貼り付けて実行

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `tel` VARCHAR(40) NOT NULL DEFAULT '',
  `topic` VARCHAR(40) NOT NULL,
  `topic_label` VARCHAR(100) NOT NULL DEFAULT '',
  `message` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(512) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_topic` (`topic`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
