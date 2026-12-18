DROP PROCEDURE IF EXISTS sp_setujui_estimasi;
CREATE PROCEDURE sp_setujui_estimasi(
    IN p_estimate_id BIGINT UNSIGNED,
    IN p_customer_id BIGINT UNSIGNED,
    OUT p_code INT,
    OUT p_message VARCHAR(255)
)
BEGIN
    DECLARE v_estimate_status VARCHAR(30);
    DECLARE v_request_id BIGINT UNSIGNED;
    DECLARE v_customer_id BIGINT UNSIGNED;
    DECLARE v_organization_id BIGINT UNSIGNED;
    DECLARE v_request_status VARCHAR(40);
    DECLARE v_total_amount DECIMAL(14, 2);
    DECLARE v_not_found TINYINT DEFAULT 0;
    DECLARE v_done TINYINT DEFAULT 0;
    DECLARE v_part_id BIGINT UNSIGNED;
    DECLARE v_item_id BIGINT UNSIGNED;
    DECLARE v_qty INT UNSIGNED;
    DECLARE v_previous_actor_id BIGINT UNSIGNED;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET @repara_actor_id = v_previous_actor_id;
        RESIGNAL;
    END;

    SET p_code = 0;
    SET p_message = 'Estimasi berhasil disetujui.';
    SET v_previous_actor_id = @repara_actor_id;
    START TRANSACTION;

    SELECT service_request_id, status
    INTO v_request_id, v_estimate_status
    FROM estimates
    WHERE id = p_estimate_id
    FOR UPDATE;

    IF v_done = 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Estimasi tidak ditemukan.';
    END IF;

    SET v_done = 0;
    SELECT customer_id, organization_id, status
    INTO v_customer_id, v_organization_id, v_request_status
    FROM service_requests
    WHERE id = v_request_id
    FOR UPDATE;

    IF v_done = 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Permintaan servis tidak ditemukan.';
    END IF;

    IF v_customer_id <> p_customer_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya pelanggan pemilik yang dapat menyetujui estimasi.';
    END IF;

    IF v_estimate_status <> 'pending' OR v_request_status <> 'menunggu_persetujuan_pelanggan' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status estimasi tidak dapat disetujui.';
    END IF;

    SET @repara_actor_id = p_customer_id;
    SET v_total_amount = fn_hitung_biaya(v_request_id);

    BEGIN
        DECLARE v_cursor_done TINYINT DEFAULT 0;
        DECLARE parts_cursor_local CURSOR FOR
            SELECT id, spare_part_id, qty
            FROM service_request_items
            WHERE service_request_id = v_request_id
              AND item_type = 'part'
              AND spare_part_id IS NOT NULL
            ORDER BY spare_part_id, id;
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_cursor_done = 1;

        OPEN parts_cursor_local;
        reserve_loop: LOOP
            FETCH parts_cursor_local INTO v_item_id, v_part_id, v_qty;
            IF v_cursor_done = 1 THEN
                LEAVE reserve_loop;
            END IF;

            UPDATE spare_parts
            SET reserved_qty = reserved_qty + v_qty,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = v_part_id
              AND organization_id = v_organization_id
              AND deleted_at IS NULL
              AND stock_qty - reserved_qty >= v_qty;

            IF ROW_COUNT() <> 1 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok suku cadang tidak mencukupi.';
            END IF;

            INSERT INTO stock_reservations (
                organization_id,
                estimate_id,
                service_request_item_id,
                spare_part_id,
                qty,
                status,
                expires_at,
                created_at,
                updated_at
            ) VALUES (
                v_organization_id,
                p_estimate_id,
                v_item_id,
                v_part_id,
                v_qty,
                'reserved',
                DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 30 MINUTE),
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP
            );
        END LOOP;
        CLOSE parts_cursor_local;
    END;

    UPDATE estimates
    SET status = 'approved',
        approved_by = p_customer_id,
        approved_at = CURRENT_TIMESTAMP,
        service_amount = (
            SELECT COALESCE(SUM(subtotal), 0)
            FROM service_request_items
            WHERE service_request_id = v_request_id AND item_type = 'service'
        ),
        parts_amount = (
            SELECT COALESCE(SUM(subtotal), 0)
            FROM service_request_items
            WHERE service_request_id = v_request_id AND item_type = 'part'
        ),
        total_amount = v_total_amount,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = p_estimate_id;

    UPDATE service_requests
    SET status = 'menunggu_dp',
        total_amount = v_total_amount,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = v_request_id;

    INSERT INTO service_status_history (
        service_request_id,
        changed_by,
        from_status,
        to_status,
        note,
        changed_at
    ) VALUES (
        v_request_id,
        p_customer_id,
        v_request_status,
        'menunggu_dp',
        'Estimasi disetujui pelanggan.',
        CURRENT_TIMESTAMP
    );

    COMMIT;
    SET @repara_actor_id = v_previous_actor_id;
END;