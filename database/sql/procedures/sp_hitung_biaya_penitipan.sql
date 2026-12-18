DROP PROCEDURE IF EXISTS sp_hitung_biaya_penitipan;
CREATE PROCEDURE sp_hitung_biaya_penitipan(
    IN p_daily_fee DECIMAL(14,2),
    OUT p_processed INT,
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
BEGIN
    DECLARE v_done INT DEFAULT 0;
    DECLARE v_req_id BIGINT UNSIGNED;
    DECLARE v_days_overdue INT;
    DECLARE v_fee DECIMAL(14,2);

    DECLARE cur_overdue CURSOR FOR
        SELECT id, GREATEST(0, DATEDIFF(NOW(), updated_at) - 14) AS overdue_days
        FROM service_requests
        WHERE status = 'selesai'
          AND DATEDIFF(NOW(), updated_at) > 14
          AND storage_fee_billed_at IS NULL;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    SET p_processed = 0;

    OPEN cur_overdue;

    read_loop: LOOP
        FETCH cur_overdue INTO v_req_id, v_days_overdue;
        IF v_done = 1 THEN
            LEAVE read_loop;
        END IF;

        IF v_days_overdue > 0 THEN
            SET v_fee = ROUND(v_days_overdue * p_daily_fee, 2);

            INSERT INTO service_request_items (
                service_request_id,
                item_type,
                description,
                qty,
                unit_price,
                subtotal,
                created_at,
                updated_at
            ) VALUES (
                v_req_id,
                'service',
                CONCAT('Biaya penitipan perangkat (', v_days_overdue, ' hari)'),
                v_days_overdue,
                p_daily_fee,
                v_fee,
                NOW(),
                NOW()
            );

            UPDATE service_requests
            SET storage_fee_billed_at = NOW(),
                updated_at = NOW()
            WHERE id = v_req_id;

            SET p_processed = p_processed + 1;
        END IF;
    END LOOP;

    CLOSE cur_overdue;

    SET p_kode = 'OK';
    SET p_pesan = CONCAT('Biaya penitipan dihitung untuk ', p_processed, ' pesanan.');
END;
