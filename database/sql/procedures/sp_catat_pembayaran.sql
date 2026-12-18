DROP PROCEDURE IF EXISTS sp_catat_pembayaran;
CREATE PROCEDURE sp_catat_pembayaran(
    IN p_payment_id BIGINT UNSIGNED,
    IN p_new_status VARCHAR(30),
    IN p_provider_ref VARCHAR(120),
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
proc_main: BEGIN
    DECLARE v_request_id BIGINT UNSIGNED;
    DECLARE v_current_status VARCHAR(30);
    DECLARE v_payment_type VARCHAR(20);
    DECLARE v_req_status VARCHAR(40);
    DECLARE v_next_req_status VARCHAR(40);

    SELECT service_request_id, status, payment_type
    INTO v_request_id, v_current_status, v_payment_type
    FROM payments
    WHERE id = p_payment_id
    FOR UPDATE;

    IF v_request_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_PAYMENT_NOT_FOUND: Data pembayaran tidak ditemukan.';
    END IF;

    IF v_current_status IN ('paid', 'failed', 'expired') THEN
        SET p_kode = 'OK_IDEMPOTENT';
        SET p_pesan = 'Status pembayaran sudah final, webhook diabaikan.';
        LEAVE proc_main;
    END IF;

    UPDATE payments
    SET status = p_new_status,
        provider_ref = COALESCE(p_provider_ref, provider_ref),
        paid_at = IF(p_new_status = 'paid', NOW(), paid_at),
        updated_at = NOW()
    WHERE id = p_payment_id;

    SELECT status INTO v_req_status
    FROM service_requests
    WHERE id = v_request_id
    FOR UPDATE;

    IF p_new_status = 'paid' THEN
        SET v_next_req_status = IF(v_payment_type = 'dp', 'dikerjakan', 'lunas_diserahkan');
    ELSE
        -- Gagal atau kedaluwarsa DP mengembalikan ke menunggu_persetujuan_pelanggan dan melepas stok ditahan
        SET v_next_req_status = IF(v_req_status = 'menunggu_dp', 'menunggu_persetujuan_pelanggan', v_req_status);

        UPDATE spare_parts sp
        INNER JOIN stock_reservations sr ON sr.spare_part_id = sp.id
        INNER JOIN estimates e ON e.id = sr.estimate_id
        SET sp.stock_qty = sp.stock_qty + sr.qty,
            sp.reserved_qty = GREATEST(0, sp.reserved_qty - sr.qty),
            sr.status = 'released',
            sr.released_at = NOW(),
            sr.updated_at = NOW(),
            sp.updated_at = NOW()
        WHERE e.service_request_id = v_request_id
          AND sr.status = 'reserved';
    END IF;

    IF v_next_req_status <> v_req_status THEN
        UPDATE service_requests
        SET status = v_next_req_status,
            updated_at = NOW()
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
            NULL,
            v_req_status,
            v_next_req_status,
            CONCAT('Pembaruan pembayaran (', p_new_status, ')'),
            NOW()
        );
    END IF;

    SET p_kode = 'OK';
    SET p_pesan = 'Pembayaran berhasil dicatat.';
END;
