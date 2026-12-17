-- Runs once, on first start of an empty data volume.
CREATE DATABASE IF NOT EXISTS payhub_lite_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON payhub_lite_test.* TO 'payhub'@'%';
FLUSH PRIVILEGES;
