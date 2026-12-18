DROP PROCEDURE IF EXISTS sp_alokasi_stok_savepoint;
CREATE PROCEDURE sp_alokasi_stok_savepoint(
    IN p_estimate_id BIGINT UNSIGNED,
    OUT p_processed_count INT,
    OUT p_skipped_count INT,
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
BEGIN
    DECLARE v_done INT DEFAULT 0;
    DECLARE v_item_id BIGINT UNSIGNED;
    DECLARE v_part_id BIGINT UNSIGNED;
    DECLARE v_qty INT UNSIGNED;
    DECLARE v_org_id BIGINT UNSIGNED;
    DECLARE v_request_id BIGINT UNSIGNED;
    DECLARE v_stock INT;

    DECLARE cur_items CURSOR FOR
        SELECT sri.id, sri.spare_part_id, sri.qty
        FROM service_request_items sri
        INNER JOIN estimates e ON e.service_request_id = sri.service_request_id
        WHERE e.id = p_estimate_id
          AND sri.item_type = 'part'
          AND sri.spare_part_id IS NOT NULL;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    SET p_processed_count = 0;
    SET p_skipped_count = 0;

    SELECT e.service_request_id, sr.organization_id
    INTO v_request_id, v_org_id
    FROM estimates e
    INNER JOIN service_requests sr ON sr.id = e.service_request_id
    WHERE e.id = p_estimate_id
    LIMIT 1;

    IF v_request_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_ESTIMATE_NOT_FOUND: Estimasi tidak ditemukan.';
    END IF;

    OPEN cur_items;

    item_loop: LOOP
        FETCH cur_items INTO v_item_id, v_part_id, v_qty;
        IF v_done = 1 THEN
            LEAVE item_loop;
        END IF;

        SAVEPOINT sp_item_reserve;

        SELECT stock_qty INTO v_stock
        FROM spare_parts
        WHERE id = v_part_id
        FOR UPDATE;

        IF v_stock IS NULL OR v_stock < v_qty THEN
            ROLLBACK TO SAVEPOINT sp_item_reserve;
            RELEASE SAVEPOINT sp_item_reserve;
            SET p_skipped_count = p_skipped_count + 1;
        ELSE
            UPDATE spare_parts
            SET stock_qty = stock_qty - v_qty,
                reserved_qty = reserved_qty + v_qty,
                updated_at = NOW()
            WHERE id = v_part_id;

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
                v_org_id,
                p_estimate_id,
                v_item_id,
                v_part_id,
                v_qty,
                'reserved',
                DATE_ADD(NOW(), INTERVAL 30 MINUTE),
                NOW(),
                NOW()
            );

            RELEASE SAVEPOINT sp_item_reserve;
            SET p_processed_count = p_processed_count + 1;
        END IF;
    END LOOP;

    CLOSE cur_items;

    IF p_skipped_count > 0 THEN
        SET p_kode = 'PARTIAL_OK';
        SET p_pesan = CONCAT(p_processed_count, ' item dialokasikan, ', p_skipped_count, ' item dilewati karena stok kurang.');
    ELSE
        SET p_kode = 'OK';
        SET p_pesan = CONCAT(p_processed_count, ' item suku cadang berhasil dialokasikan.');
    END IF;
END;
