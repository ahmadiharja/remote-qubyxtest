-- Structure only from remote.qbx.info, for LOCAL DEVELOPMENT. No data rows.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE `activity_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `log_name` varchar(191) DEFAULT NULL,
  `description` text NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `subject_type` varchar(191) DEFAULT NULL,
  `causer_id` int(11) DEFAULT NULL,
  `causer_type` varchar(191) DEFAULT NULL,
  `properties` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_log_log_name_index` (`log_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `alerts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `actived` tinyint(1) NOT NULL DEFAULT 1,
  `facility_id` int(11) DEFAULT NULL,
  `alert_status` int(11) DEFAULT NULL,
  `daily_report` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(191) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  UNIQUE KEY `cache_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `display_hours` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `display_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `start` (`start`,`display_id`),
  KEY `idx_display_hours_display_start_id` (`display_id`,`start`,`id`),
  KEY `idx_display_hours_display_duration` (`display_id`,`duration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `display_preferences` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `value` varchar(191) DEFAULT NULL,
  `display_id` varchar(191) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sync` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_display_preferences_name_value_display` (`name`,`value`,`display_id`),
  KEY `idx_display_preferences_display_name_value` (`display_id`,`name`,`value`),
  KEY `wdbi_display_id_name_value_id_685f0478eb69` (`display_id`,`name`,`value`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `displays` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `model` varchar(191) DEFAULT NULL,
  `manufacturer` varchar(191) DEFAULT NULL,
  `serial` varchar(191) DEFAULT NULL,
  `width` varchar(191) DEFAULT NULL,
  `height` varchar(191) DEFAULT NULL,
  `commode` varchar(191) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `connected` tinyint(1) NOT NULL DEFAULT 1,
  `client_id` int(11) DEFAULT NULL,
  `workstation_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `errors` varchar(191) NOT NULL DEFAULT '{}',
  `status` int(11) NOT NULL DEFAULT 1,
  `sync` tinyint(4) NOT NULL DEFAULT 0,
  `purchase_date` date DEFAULT NULL,
  `initial_value` double(8,2) DEFAULT NULL,
  `expected_value` double(8,2) DEFAULT NULL,
  `annual_straight_line` double(8,2) DEFAULT NULL,
  `monthly_straight_line` double(8,2) DEFAULT NULL,
  `current_value` double(8,2) DEFAULT NULL,
  `expected_replacement_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `app` varchar(191) DEFAULT '',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_displays_workstation_status_updated` (`workstation_id`,`status`,`updated_at`,`id`),
  KEY `workstation_id` (`workstation_id`),
  KEY `wdbi_deleted_at_updated_at_id_780a7e53020b` (`deleted_at`,`updated_at`,`id`),
  KEY `wdbi_deleted_at_workstation_id_7d1821ea073c` (`deleted_at`,`workstation_id`),
  KEY `wdbi_deleted_at_updated_at_id_workstation_id_45b3897e1b60` (`deleted_at`,`updated_at`,`id`,`workstation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `title` varchar(191) NOT NULL,
  `value` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `error_limits` (
  `id` varchar(191) NOT NULL,
  `name` varchar(191) NOT NULL,
  `value` varchar(191) DEFAULT NULL,
  `prefix` varchar(191) DEFAULT NULL,
  `suffix` varchar(191) DEFAULT NULL,
  `operator` varchar(191) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `facilities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `description` mediumtext DEFAULT NULL,
  `location` varchar(191) DEFAULT NULL,
  `timezone` varchar(191) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `wdbi_id_name_21e61b37ab66` (`id`,`name`),
  KEY `wdbi_id_deleted_at_37a7f22ffaca` (`id`,`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `histories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `time` varchar(191) NOT NULL,
  `display_id` int(11) NOT NULL,
  `type` int(11) NOT NULL,
  `result` int(11) NOT NULL,
  `header` mediumtext NOT NULL,
  `levels` mediumtext NOT NULL,
  `steps` mediumtext NOT NULL,
  `disabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `regulation` varchar(191) DEFAULT NULL,
  `classification` varchar(191) DEFAULT NULL,
  `measurements` mediumtext NOT NULL,
  `scores` mediumtext NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_histories_display_time` (`display_id`,`time`),
  KEY `idx_histories_display_result` (`display_id`,`result`),
  KEY `display_id` (`display_id`),
  KEY `wdbi_deleted_at_display_id_updated_at_935238a19312` (`deleted_at`,`display_id`,`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `history_sync_resolutions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `history_id` bigint(20) unsigned NOT NULL,
  `workstation_id` bigint(20) unsigned DEFAULT NULL,
  `requested_client_id` varchar(64) DEFAULT NULL,
  `resolved_display_id` bigint(20) unsigned DEFAULT NULL,
  `method` varchar(64) NOT NULL DEFAULT 'exact',
  `confidence` varchar(32) NOT NULL DEFAULT 'high',
  `notes` text DEFAULT NULL,
  `context` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `history_sync_resolutions_history_id_unique` (`history_id`),
  KEY `history_sync_resolutions_workstation_id_index` (`workstation_id`),
  KEY `history_sync_resolutions_requested_client_id_index` (`requested_client_id`),
  KEY `history_sync_resolutions_resolved_display_id_index` (`resolved_display_id`),
  KEY `history_sync_resolutions_method_index` (`method`),
  KEY `history_sync_resolutions_confidence_index` (`confidence`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `licenses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `serial_number` varchar(191) NOT NULL,
  `autogenerated_id` varchar(191) NOT NULL DEFAULT '1',
  `activation_code` varchar(191) DEFAULT NULL,
  `max_connections` int(11) NOT NULL DEFAULT 0,
  `status` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_permissions` (
  `permission_id` int(10) unsigned NOT NULL,
  `model_type` varchar(191) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_type_model_id_index` (`model_type`,`model_id`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_roles` (
  `role_id` int(10) unsigned NOT NULL,
  `model_type` varchar(191) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_type_model_id_index` (`model_type`,`model_id`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(191) NOT NULL,
  `notifiable_type` varchar(191) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `email` varchar(191) NOT NULL,
  `token` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `guard_name` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `qa_tasks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `display_id` int(11) NOT NULL,
  `name` varchar(191) NOT NULL,
  `taskKey` varchar(191) NOT NULL,
  `freq` varchar(191) DEFAULT NULL,
  `freqCodes` varchar(191) DEFAULT NULL,
  `lastrundate` date DEFAULT NULL,
  `nextdate` varchar(191) DEFAULT NULL,
  `nextdateFixed` varchar(191) DEFAULT NULL,
  `stepsIds` varchar(191) DEFAULT NULL,
  `exceptions` varchar(191) DEFAULT NULL,
  `taskStatus` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `sync` tinyint(4) NOT NULL DEFAULT 0,
  `deleted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_qa_tasks_display_id` (`display_id`),
  KEY `idx_qa_tasks_display_deleted_nextdate` (`display_id`,`deleted`,`nextdate`),
  KEY `qa_tasks_deleted_nextdate_display_idx` (`deleted`,`nextdate`,`display_id`),
  KEY `idx_deleted_nextdate` (`deleted`,`nextdate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_has_permissions` (
  `permission_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `guard_name` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedule_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `client_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `title` varchar(191) NOT NULL,
  `value` varchar(191) DEFAULT NULL,
  `type` varchar(191) NOT NULL,
  `description` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings_names` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_name` varchar(191) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `workstation_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `setting_name` (`setting_name`,`workstation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smtp_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `driver` varchar(191) DEFAULT NULL,
  `host` varchar(191) DEFAULT NULL,
  `port` varchar(191) DEFAULT NULL,
  `username` varchar(191) DEFAULT NULL,
  `password` varchar(191) DEFAULT NULL,
  `encryption` varchar(191) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `senderemail` varchar(191) DEFAULT NULL,
  `sendername` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sync_display_mappings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workstation_id` bigint(20) unsigned NOT NULL,
  `requested_client_id` varchar(64) NOT NULL,
  `signal_name` varchar(191) DEFAULT NULL,
  `signal_regulation` varchar(191) DEFAULT NULL,
  `signal_classification` varchar(191) DEFAULT NULL,
  `signal_hash` char(40) NOT NULL,
  `resolved_display_id` bigint(20) unsigned NOT NULL,
  `confidence` varchar(32) NOT NULL DEFAULT 'medium',
  `hit_count` int(10) unsigned NOT NULL DEFAULT 1,
  `last_matched_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sync_display_map_unique` (`workstation_id`,`requested_client_id`,`signal_hash`),
  KEY `sync_display_mappings_workstation_id_index` (`workstation_id`),
  KEY `sync_display_mappings_requested_client_id_index` (`requested_client_id`),
  KEY `sync_display_mappings_signal_hash_index` (`signal_hash`),
  KEY `sync_display_mappings_resolved_display_id_index` (`resolved_display_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `client_id` int(11) NOT NULL,
  `ord` int(11) NOT NULL,
  `key` varchar(191) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tasks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `display_id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `type` varchar(191) DEFAULT NULL,
  `testpattern` varchar(191) DEFAULT NULL,
  `schtype` int(11) DEFAULT NULL,
  `startdate` varchar(191) DEFAULT NULL,
  `starttime` varchar(191) DEFAULT NULL,
  `dayofmonth` int(11) DEFAULT NULL,
  `daysofweek` varchar(191) DEFAULT NULL,
  `everynday` varchar(191) DEFAULT NULL,
  `everynweek` int(11) DEFAULT NULL,
  `monthes` varchar(191) DEFAULT NULL,
  `nthflag` tinyint(1) DEFAULT NULL,
  `weekofmonth` varchar(191) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  `nextrun` int(11) DEFAULT 0,
  `lastrun` int(11) DEFAULT 0,
  `deleted` tinyint(1) NOT NULL DEFAULT 0,
  `disabled` tinyint(1) NOT NULL DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `sync` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `displayId` bigint(20) unsigned DEFAULT 0,
  `serverTaskId` bigint(20) unsigned DEFAULT 0,
  `taskId` mediumint(8) unsigned DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_tasks_display_id` (`display_id`),
  KEY `idx_tasks_display_deleted_disabled_nextrun` (`display_id`,`deleted`,`disabled`,`nextrun`),
  KEY `tasks_deleted_disabled_nextrun_idx` (`deleted`,`disabled`,`nextrun`),
  KEY `type` (`type`),
  KEY `idx_deleted_disabled_nextrun` (`deleted`,`disabled`,`nextrun`),
  KEY `idx_tasks_displayid` (`displayId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `test_pattern_images` (
  `id` int(10) unsigned NOT NULL,
  `name` varchar(191) NOT NULL,
  `url` varchar(500) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `test_patterns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `value` varchar(191) NOT NULL,
  `title` varchar(191) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `fullname` varchar(191) DEFAULT NULL,
  `email` varchar(191) NOT NULL,
  `platform` varchar(255) NOT NULL DEFAULT 'perfectlum' COMMENT 'perfectlum, perfectchroma, or both',
  `password` varchar(191) NOT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  `validTo` timestamp NULL DEFAULT NULL,
  `facility_id` smallint(6) DEFAULT NULL,
  `sync_user` varchar(191) DEFAULT NULL,
  `sync_password` varchar(191) DEFAULT NULL,
  `sync_password_raw` varchar(191) DEFAULT NULL,
  `facility_name` varchar(191) DEFAULT NULL,
  `timezone` varchar(191) DEFAULT NULL,
  `workgroup_name` varchar(191) DEFAULT NULL,
  `activation_code` varchar(191) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `last_password_changed` datetime DEFAULT NULL,
  `profile_image` varchar(400) DEFAULT NULL,
  `sidebar` varchar(100) NOT NULL DEFAULT 'wide',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `workgroups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `address` varchar(991) DEFAULT NULL,
  `city` varchar(191) DEFAULT NULL,
  `state` varchar(191) DEFAULT NULL,
  `postcode` varchar(191) DEFAULT NULL,
  `phone` varchar(191) DEFAULT NULL,
  `fax` varchar(191) DEFAULT NULL,
  `facility_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_workgroups_facility_name_id` (`facility_id`,`name`,`id`),
  KEY `facility_id` (`facility_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `workstation_preferences` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `value` text DEFAULT NULL,
  `workstation_id` varchar(191) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sync` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `workstations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `workstation_key` varchar(191) DEFAULT NULL,
  `workgroup_id` int(11) DEFAULT NULL,
  `ip_address` varchar(191) DEFAULT NULL,
  `computer_name` varchar(191) DEFAULT NULL,
  `department` varchar(191) DEFAULT NULL,
  `location` varchar(191) DEFAULT NULL,
  `last_connected` timestamp NOT NULL DEFAULT current_timestamp(),
  `sleep_time` tinyint(4) NOT NULL DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `sync` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `app` varchar(191) NOT NULL DEFAULT '',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `last_send` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_workstations_last_connected` (`last_connected`),
  KEY `idx_workstations_workgroup_name_id` (`workgroup_id`,`name`,`id`),
  KEY `workgroup_id` (`workgroup_id`),
  KEY `wdbi_deleted_at_id_0b10a440e3a4` (`deleted_at`,`id`),
  KEY `wdbi_deleted_at_workgroup_id_683a8f6b0bfc` (`deleted_at`,`workgroup_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
