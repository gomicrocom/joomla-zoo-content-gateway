CREATE TABLE IF NOT EXISTS `#__zoocontentgateway_profiles` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `revision` INT NOT NULL DEFAULT 1,
    `name` VARCHAR(120) NOT NULL,
    `description` VARCHAR(500) NOT NULL,
    `policy_json` TEXT NOT NULL,
    `updated_by` INT NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_zcg_profile_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
