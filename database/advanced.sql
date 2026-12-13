DROP VIEW IF EXISTS v_late_equipment_returns;
DROP VIEW IF EXISTS v_public_program;
DROP VIEW IF EXISTS v_equipment_status_summary;
DROP VIEW IF EXISTS v_equipment_inventory;
DROP TRIGGER IF EXISTS trg_equipment_audit_after_insert;
DROP TRIGGER IF EXISTS trg_equipment_audit_after_update;
DROP PROCEDURE IF EXISTS sp_create_equipment;

CREATE VIEW v_equipment_inventory AS
SELECT id, name, quantity, status, created_at
FROM equipment;

CREATE VIEW v_equipment_status_summary AS
SELECT
    status,
    COUNT(*) AS equipment_count,
    COALESCE(SUM(quantity), 0) AS total_quantity
FROM equipment
GROUP BY status;

CREATE VIEW v_public_program AS
SELECT
    e.id AS event_id,
    e.title AS event_title,
    a.id AS activity_id,
    a.title AS activity_title,
    a.description AS activity_description,
    a.location,
    a.starts_at,
    a.ends_at
FROM events AS e
INNER JOIN activities AS a ON a.event_id = e.id
WHERE e.status = 'PUBLISHED'
  AND a.status = 'PUBLISHED';

CREATE VIEW v_late_equipment_returns AS
SELECT
    ea.id AS allocation_id,
    e.name AS equipment_name,
    a.title AS activity_title,
    ea.quantity_requested,
    ea.expected_return_at,
    ea.actual_return_at,
    TIMESTAMPDIFF(
        MINUTE,
        ea.expected_return_at,
        COALESCE(ea.actual_return_at, CURRENT_TIMESTAMP)
    ) AS delay_minutes
FROM equipment_allocations AS ea
INNER JOIN equipment AS e ON e.id = ea.equipment_id
INNER JOIN activities AS a ON a.id = ea.activity_id
WHERE ea.status = 'APPROVED'
  AND ea.expected_return_at IS NOT NULL
  AND (
      (ea.actual_return_at IS NULL AND ea.expected_return_at < CURRENT_TIMESTAMP)
      OR ea.actual_return_at > ea.expected_return_at
  );

DELIMITER //

CREATE TRIGGER trg_equipment_audit_after_insert
AFTER INSERT ON equipment
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (entity_type, entity_id, action, details)
    VALUES (
        'EQUIPMENT',
        NEW.id,
        'CREATED',
        CONCAT('name=', NEW.name, '; quantity=', NEW.quantity, '; status=', NEW.status)
    );
END//

CREATE TRIGGER trg_equipment_audit_after_update
AFTER UPDATE ON equipment
FOR EACH ROW
BEGIN
    IF NOT (OLD.name <=> NEW.name)
       OR NOT (OLD.quantity <=> NEW.quantity)
       OR NOT (OLD.status <=> NEW.status) THEN
        INSERT INTO audit_logs (entity_type, entity_id, action, details)
        VALUES (
            'EQUIPMENT',
            NEW.id,
            'UPDATED',
            CONCAT(
                'name=', OLD.name, ' -> ', NEW.name,
                '; quantity=', OLD.quantity, ' -> ', NEW.quantity,
                '; status=', OLD.status, ' -> ', NEW.status
            )
        );
    END IF;
END//

CREATE PROCEDURE sp_create_equipment(
    IN p_name VARCHAR(150),
    IN p_quantity INT UNSIGNED,
    IN p_status VARCHAR(30)
)
BEGIN
    IF p_name IS NULL OR CHAR_LENGTH(TRIM(p_name)) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le nom du matériel est obligatoire.';
    END IF;

    IF p_quantity IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La quantité du matériel est obligatoire.';
    END IF;

    IF p_status IS NULL
       OR p_status NOT IN ('AVAILABLE', 'MAINTENANCE', 'UNAVAILABLE') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le statut du matériel est invalide.';
    END IF;

    INSERT INTO equipment (name, quantity, status)
    VALUES (TRIM(p_name), p_quantity, p_status);

    SELECT LAST_INSERT_ID() AS id;
END//

DELIMITER ;
