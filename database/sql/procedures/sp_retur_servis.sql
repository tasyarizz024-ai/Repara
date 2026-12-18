DROP PROCEDURE IF EXISTS sp_retur_servis;
CREATE PROCEDURE sp_retur_servis(
    IN p_request_id BIGINT UNSIGNED,
    IN p_item_id BIGINT UNSIGNED,
    IN p_return_qty INT UNSIGNED,
    IN p_actor_id BIGINT UNSIGNED,
    IN p_reason VARCHAR(255),
    OUT p_return_id BIGINT UNSIGNED,
    OUT p_refund_amount DECIMAL(14,2),
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
BEGIN
    DECLARE v_org_id BIGINT UNSIGNED;
    DECLARE v_part_id BIGINT UNSIGNED;
    DECLARE v_bought_qty INT UNSIGNED DEFAULT 0;
    DECLARE v_unit_price DECIMAL(14,2) DEFAULT 0;
    DECLARE v_prev_returned INT UNSIGNED DEFAULT 0;

    IF p_return_qty IS NULL OR p_return_qty <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_INVALID_RETURN_QTY: Jumlah retur harus lebih dari nol.';
    END IF;

    SELECT sr.organization_id, sri.spare_part_id, sri.qty, sri.unit_price
    INTO v_org_id, v_part_id, v_bought_qty, v_unit_price
    FROM service_requests sr
    INNER JOIN service_request_items sri ON sri.service_request_id = sr.id
    WHERE sr.id = p_request_id
      AND sri.id = p_item_id
    FOR UPDATE;

    IF v_org_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_ITEM_NOT_FOUND: Rincian pesanan tidak ditemukan.';
    END IF;

    SELECT COALESCE(SUM(qty_returned), 0)
    INTO v_prev_returned
    FROM service_return_items
    WHERE service_request_item_id = p_item_id;

    IF (v_prev_returned + p_return_qty) > v_bought_qty THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_RETURN_EXCEEDS_QTY: Jumlah retur melebihi jumlah yang dibeli.';
    END IF;

    SET p_refund_amount = ROUND(p_return_qty * v_unit_price, 2);

    INSERT INTO service_returns (
        service_request_id,
        organization_id,
        processed_by,
        total_refund_amount,
        reason,
        created_at,
        updated_at
    ) VALUES (
        p_request_id,
        v_org_id,
        p_actor_id,
        p_refund_amount,
        p_reason,
        NOW(),
        NOW()
    );

    SET p_return_id = LAST_INSERT_ID();

    INSERT INTO service_return_items (
        service_return_id,
        service_request_item_id,
        spare_part_id,
        qty_returned,
        refund_amount,
        created_at,
        updated_at
    ) VALUES (
        p_return_id,
        p_item_id,
        v_part_id,
        p_return_qty,
        p_refund_amount,
        NOW(),
        NOW()
    );

    IF v_part_id IS NOT NULL THEN
        UPDATE spare_parts
        SET stock_qty = stock_qty + p_return_qty,
            updated_at = NOW()
        WHERE id = v_part_id;

        INSERT INTO stock_movements (
            organization_id,
            spare_part_id,
            qty_change,
            movement_type,
            ref_type,
            ref_id,
            notes,
            created_by,
            created_at
        ) VALUES (
            v_org_id,
            v_part_id,
            p_return_qty,
            'return',
            'service_returns',
            p_return_id,
            COALESCE(p_reason, 'Retur sebagian suku cadang'),
            p_actor_id,
            NOW()
        );
    END IF;

    SET p_kode = 'OK';
    SET p_pesan = 'Retur sebagian berhasil diproses.';
END;
