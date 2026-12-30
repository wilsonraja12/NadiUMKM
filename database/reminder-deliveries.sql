CREATE TABLE IF NOT EXISTS team_reminder_deliveries (
  owner_id BIGINT UNSIGNED NOT NULL,
  scheduled_at DATETIME NOT NULL,
  email_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  status ENUM('claimed','sent','unconfirmed') NOT NULL DEFAULT 'claimed',
  PRIMARY KEY (owner_id, scheduled_at, email_hash),
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
