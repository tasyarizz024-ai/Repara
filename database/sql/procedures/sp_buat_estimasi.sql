DROP PROCEDURE IF EXISTS sp_buat_estimasi;
CREATE PROCEDURE sp_buat_estimasi(
    IN p_request_id BIGINT UNSIGNED,
    IN p_creator_id BIGINT UNSIGNED,
    IN p_discount DECIMAL(14,2),
    OUT p_estimate_id BIGINT UNSIGNED,
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
BEGIN
    DECLARE v_status VARCHAR(40) DEFAULT NULL;
    DECLARE v_service_amount DECIMAL(14,2) DEFAULT 0;
    DECLARE v_parts_amount DECIMAL(14,2) DEFAULT 0;
    DECLARE v_total DECIMAL(14,2) DEFAULT 0;
    DECLARE v_next_status VARCHAR(40);

    SELECT status INTO v_status
    FROM service_requests
    WHERE id = p_request_id
    FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_REQUEST_NOT_FOUND: Permintaan servis tidak ditemukan.';
    END IF;

    IF v_status NOT IN ('diperiksa', 'diterima') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_INVALID_STATUS: Estimasi hanya dapat dibuat saat status diterima atau diperiksa.';
    END IF;

    SELECT
        COALESCE(SUM(CASE WHEN item_type = 'service' THEN subtotal ELSE 0 END), 0),
        COALESCE(SUM(CASE WHEN item_type = 'part' THEN subtotal ELSE 0 END), 0)
    INTO v_service_amount, v_parts_amount
    FROM service_request_items
    WHERE service_request_id = p_request_id;

    IF (v_service_amount + v_parts_amount) <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_NO_ITEMS: Rincian biaya estimasi belum diisi.';
    END IF;

    SET v_total = GREATEST(0, (v_service_amount + v_parts_amount) - COALESCE(p_discount, 0));

    -- Estimasi di atas ambang Rp1.000.000 wajib persetujuan pemilik mitra
    IF v_total > 1000000.00 THEN
        SET v_next_status = 'menunggu_approval_pemilik';
    ELSE
        SET v_next_status = 'menunggu_persetujuan_pelanggan';
    END IF;

    INSERT INTO estimates (
        service_request_id,
        created_by,
        service_amount,
        parts_amount,
        discount_amount,
        total_amount,
        status,
        created_at,
        updated_at
    ) VALUES (
        p_request_id,
        p_creator_id,
        v_service_amount,
        v_parts_amount,
        COALESCE(p_discount, 0),
        v_total,
        'pending',
        NOW(),
        NOW()
    );

    SET p_estimate_id = LAST_INSERT_ID();

    UPDATE service_requests
    SET status = v_next_status,
        total_amount = v_total,
        updated_at = NOW()
    WHERE id = p_request_id;

    INSERT INTO service_status_history (
        service_request_id,
        changed_by,
        from_status,
        to_status,
        note,
        changed_at
    ) VALUES (
        p_request_id,
        p_creator_id,
        v_status,
        v_next_status,
        CONCAT('Estimasi dibuat sejumlah ', FORMAT(v_total, 0)),
        NOW()
    );

    SET p_kode = 'OK';
    SET p_pesan = IF(v_next_status = 'menunggu_approval_pemilik',
        'Estimasi melewati ambang dan menunggu persetujuan pemilik.',
        'Estimasi berhasil dibuat dan menunggu persetujuan pelanggan.');
END;
