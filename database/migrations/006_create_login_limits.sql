CREATE TABLE `login_limits` (
  `bucket` char(64) NOT NULL,
  `attempts` int unsigned NOT NULL,
  `started_at` datetime NOT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
