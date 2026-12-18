DROP TRIGGER IF EXISTS trg_services_au_master_versions;
CREATE TRIGGER trg_services_au_master_versions
AFTER UPDATE ON services
FOR EACH ROW
BEGIN
    DECLARE v_version_number INT UNSIGNED DEFAULT 1;

    SELECT COALESCE(MAX(version_number), 0) + 1
    INTO v_version_number
    FROM master_versions
    WHERE service_id = OLD.id;

    INSERT INTO master_versions (
        service_id,
        version_number,
        changed_by,
        snapshot,
        created_at
    ) VALUES (
        OLD.id,
        v_version_number,
        NULLIF(@repara_actor_id, 0),
        JSON_OBJECT(
            'organization_id', OLD.organization_id,
            'problem_type_id', OLD.problem_type_id,
            'name', OLD.name,
            'description', OLD.description,
            'base_price', CAST(OLD.base_price AS CHAR),
            'estimated_duration_hours', OLD.estimated_duration_hours,
            'is_active', OLD.is_active
        ),
        CURRENT_TIMESTAMP
    );
END;