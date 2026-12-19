-- Allocations migration (new work).
-- Run AFTER Database/Migrations/ResourceSupply.sql, because it references resource_supplies.
--
-- One row = one supplier giving one resource to one incident.
-- An incident that receives the same resource from two departments therefore has two rows.
-- supplier_department is the department that SUPPLIED the stock; it is not the department
-- responsible for the incident (that is incidents.department_id elsewhere in the project).

CREATE TABLE IF NOT EXISTS allocations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    incident_id INT UNSIGNED NOT NULL,
    resource_supply_id INT UNSIGNED NOT NULL,
    supplier_department VARCHAR(80) NOT NULL,
    resource_name VARCHAR(120) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    returned_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('active', 'partially_returned', 'returned') NOT NULL DEFAULT 'active',
    allocated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    returned_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_allocations_incident (incident_id),
    INDEX idx_allocations_supply (resource_supply_id),
    INDEX idx_allocations_status (status),
    CONSTRAINT fk_allocations_supply
        FOREIGN KEY (resource_supply_id) REFERENCES resource_supplies (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_allocations_quantity CHECK (quantity > 0),
    CONSTRAINT chk_allocations_returned CHECK (returned_quantity <= quantity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- OPTIONAL, run separately once you have confirmed the real incidents table on `main`
-- (its name and primary key type must match; adjust if they differ):
--
-- ALTER TABLE allocations
--     ADD CONSTRAINT fk_allocations_incident
--     FOREIGN KEY (incident_id) REFERENCES incidents (id)
--     ON DELETE RESTRICT ON UPDATE CASCADE;
