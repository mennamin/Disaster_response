


CREATE TABLE IF NOT EXISTS departments (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
);

INSERT IGNORE INTO departments (name) VALUES
('Police Department'),
('Hospital Department'),
('Fire Department'),
('Rescue Department'),
('Civil Defense Department');

CREATE TABLE IF NOT EXISTS incidents (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id   INT UNSIGNED NOT NULL,   
  type          VARCHAR(50) NOT NULL,
  description   TEXT,
  location      VARCHAR(255),
  severity      ENUM('low','medium','high','critical') NOT NULL DEFAULT 'low',
  status        ENUM('open','assigned','resolved','closed') NOT NULL DEFAULT 'open',
  department_id INT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(ID),
  FOREIGN KEY (department_id) REFERENCES departments(id)
);


ALTER TABLE incidents ADD COLUMN IF NOT EXISTS injured INT NULL;
ALTER TABLE incidents ADD COLUMN IF NOT EXISTS dead INT NULL;
ALTER TABLE incidents ADD COLUMN IF NOT EXISTS note VARCHAR(200) NOT NULL DEFAULT '';