ALTER TABLE users ADD Email varchar(255) NOT NULL UNIQUE;
ALTER TABLE users ADD Psswd varchar(255) NOT NULL;

/*
ALTER TABLE backup_requests
    ADD CONSTRAINT backup_requests_fk1
    FOREIGN KEY (incident_id)
    REFERENCES incidents (id);


    ALTER TABLE audit_logs
    ADD CONSTRAINT audit_logs_fk1
    FOREIGN KEY (ID)
    REFERENCES users (ID);
*/

    INSERT INTO users (ID,FirstName, LastName, CreatedAt ,Email, Psswd, shift_time, Role, Birthdate, Gender)
VALUES ('2006','Admin', 'menna', '2026-01-01','admin@gmail.com', '$2y$12$SSDynwJaIlS1Xy5hZ6/VquIOfddZGMtBKDxu5FvJUCGHWFgcJDmwO', 'night', 'admin', '2006-01-01', 'female');



ALTER TABLE users MODIFY id INT UNSIGNED AUTO_INCREMENT;

ALTER TABLE users
MODIFY CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;