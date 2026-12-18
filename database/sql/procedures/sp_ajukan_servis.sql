DROP PROCEDURE IF EXISTS sp_ajukan_servis;
CREATE PROCEDURE sp_ajukan_servis(
    IN p_customer_id BIGINT UNSIGNED,
    IN p_org_id BIGINT UNSIGNED,
    IN p_device_id BIGINT UNSIGNED,
    IN p_problem_type_id BIGINT UNSIGNED,
    IN p_complaint TEXT,
    IN p_idempotency_key VARCHAR(100),
    OUT p_request_id BIGINT UNSIGNED,
    OUT p_doc_no VARCHAR(30),
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
proc_main: BEGIN
    DECLARE v_existing_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_existing_doc VARCHAR(30) DEFAULT NULL;
    DECLARE v_org_exists INT DEFAULT 0;
    DECLARE v_device_owner BIGINT UNSIGNED DEFAULT NULL;

    IF p_idempotency_key IS NOT NULL AND p_idempotency_key <> '' THEN
        SELECT id, doc_no INTO v_existing_id, v_existing_doc
        FROM service_requests
        WHERE idempotency_key = p_idempotency_key
        LIMIT 1;

        IF v_existing_id IS NOT NULL THEN
            SET p_request_id = v_existing_id;
            SET p_doc_no = v_existing_doc;
            SET p_kode = 'OK_IDEMPOTENT';
            SET p_pesan = 'Permintaan duplikat mengembalikan dokumen yang sudah ada.';
            LEAVE proc_main;
        END IF;
    END IF;

    SELECT COUNT(*) INTO v_org_exists
    FROM organizations
    WHERE id = p_org_id AND deleted_at IS NULL;

    IF v_org_exists = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_ORG_NOT_FOUND: Mitra servis tidak ditemukan.';
    END IF;

    SELECT user_id INTO v_device_owner
    FROM devices
    WHERE id = p_device_id AND deleted_at IS NULL
    LIMIT 1;

    IF v_device_owner IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_DEVICE_NOT_FOUND: Perangkat tidak ditemukan.';
    END IF;

    IF v_device_owner <> p_customer_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_DEVICE_FORBIDDEN: Perangkat bukan milik pelanggan ini.';
    END IF;

    CALL sp_next_doc_number(p_org_id, 'service_request', p_doc_no);

    INSERT INTO service_requests (
        doc_no,
        customer_id,
        organization_id,
        device_id,
        problem_type_id,
        status,
        complaint,
        total_amount,
        idempotency_key,
        created_at,
        updated_at
    ) VALUES (
        p_doc_no,
        p_customer_id,
        p_org_id,
        p_device_id,
        p_problem_type_id,
        'diajukan',
        p_complaint,
        0.00,
        NULLIF(p_idempotency_key, ''),
        NOW(),
        NOW()
    );

    SET p_request_id = LAST_INSERT_ID();

    INSERT INTO service_status_history (
        service_request_id,
        changed_by,
        from_status,
        to_status,
        note,
        changed_at
    ) VALUES (
        p_request_id,
        p_customer_id,
        NULL,
        'diajukan',
        'Permintaan servis diajukan melalui sp_ajukan_servis.',
        NOW()
    );

    SET p_kode = 'OK';
    SET p_pesan = 'Permintaan servis berhasil diajukan.';
END;
