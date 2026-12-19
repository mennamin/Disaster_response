ALTER TABLE users MODIFY COLUMN Role VARCHAR (40) NOT NULL;
ALTER TABLE users MODIFY Role VARCHAR (40) NOT NULL CHECK (Role IN ('incident_managment', 'department','reporter','admin'));
INSERT INTO users (ID, FirstName,LastName,CreatedAt,URL_ID,Gender,Role,Birthdate,shift_time)
VALUES (344,"menna","alaa","2026-12-17","234","female","incident_managment","2006-12-12","night");

INSERT INTO users (ID, FirstName,LastName,CreatedAt,URL_ID,Gender,Role,Birthdate,shift_time)
VALUES (124,"habeba","alaa","2025-12-17","632","female","incident_managment","2000-12-12","night");

ALTER TABLE users MODIFY shift_time VARCHAR(7) NOT NULL CHECK (shift_time IN ('day', 'night'));