CREATE TABLE IF NOT EXISTS backup_requests
(
    id            INT AUTO_INCREMENT PRIMARY KEY,
    incident_id   INT NOT NULL,
    department    VARCHAR(60) NOT NULL,
    requested_by  INT NOT NULL,
    resource_type VARCHAR(30) NOT NULL,
    quantity      INT NOT NULL,
    priority      ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    status        ENUM('waiting','approved','solved') NOT NULL DEFAULT 'waiting',
    reason        TEXT NOT NULL,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS audit_logs
(
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NULL,
    action      VARCHAR(60) NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id   INT NULL,
    details     TEXT NULL,
    ip_address  VARCHAR(45) NULL,
    created_at  DATETIME NOT NULL
);

ALTER TABLE backup_requests
  MODIFY COLUMN status ENUM('waiting','approved','solved','rejected') NOT NULL DEFAULT 'waiting';
