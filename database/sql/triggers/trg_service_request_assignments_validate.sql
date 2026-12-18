DROP TRIGGER IF EXISTS trg_service_request_assignments_bi_validate;
CREATE TRIGGER trg_service_request_assignments_bi_validate
BEFORE INSERT ON service_request_assignments
FOR EACH ROW
BEGIN
    DECLARE v_request_org_id BIGINT UNSIGNED;
    DECLARE v_technician_org_id BIGINT UNSIGNED;
    DECLARE v_is_technician INT DEFAULT 0;

    SELECT organization_id INTO v_request_org_id
    FROM service_requests
    WHERE id = NEW.service_request_id;

    SELECT organization_id INTO v_technician_org_id
    FROM users
    WHERE id = NEW.technician_id;

    SELECT COUNT(*) INTO v_is_technician
    FROM user_roles
    INNER JOIN roles ON roles.id = user_roles.role_id
    WHERE user_roles.user_id = NEW.technician_id
      AND roles.name = 'mitra_teknisi'
      AND (user_roles.valid_until IS NULL OR user_roles.valid_until > CURRENT_TIMESTAMP);

     IF NOT (v_request_org_id <=> NEW.organization_id)
       OR NOT (v_technician_org_id <=> NEW.organization_id)
       OR v_is_technician = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penugasan harus memakai teknisi dan permintaan dari organisasi yang sama.';
    END IF;
END;

DROP TRIGGER IF EXISTS trg_service_request_assignments_bu_validate;
CREATE TRIGGER trg_service_request_assignments_bu_validate
BEFORE UPDATE ON service_request_assignments
FOR EACH ROW
BEGIN
    DECLARE v_request_org_id BIGINT UNSIGNED;
    DECLARE v_technician_org_id BIGINT UNSIGNED;
    DECLARE v_is_technician INT DEFAULT 0;

    SELECT organization_id INTO v_request_org_id
    FROM service_requests
    WHERE id = NEW.service_request_id;

    SELECT organization_id INTO v_technician_org_id
    FROM users
    WHERE id = NEW.technician_id;

    SELECT COUNT(*) INTO v_is_technician
    FROM user_roles
    INNER JOIN roles ON roles.id = user_roles.role_id
    WHERE user_roles.user_id = NEW.technician_id
      AND roles.name = 'mitra_teknisi'
      AND (user_roles.valid_until IS NULL OR user_roles.valid_until > CURRENT_TIMESTAMP);

     IF NOT (v_request_org_id <=> NEW.organization_id)
       OR NOT (v_technician_org_id <=> NEW.organization_id)
       OR v_is_technician = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penugasan harus memakai teknisi dan permintaan dari organisasi yang sama.';
    END IF;
END;