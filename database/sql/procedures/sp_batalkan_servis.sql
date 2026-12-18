DROP PROCEDURE IF EXISTS sp_batalkan_servis;
CREATE PROCEDURE sp_batalkan_servis(
    IN p_request_id BIGINT UNSIGNED,
    IN p_actor_id BIGINT UNSIGNED,
    IN p_reason VARCHAR(255),
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
BEGIN
    DECLARE v_status VARCHAR(40);
    DECLARE v_org_id BIGINT UNSIGNED;

    SELECT status, organization_id
    INTO v_status, v_org_id
    FROM service_requests
    WHERE id = p_request_id
    FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_REQUEST_NOT_FOUND: Pesanan servis tidak ditemukan.';
    END IF;

    IF v_status IN ('batal', 'lunas_diserahkan', 'ditolak_mitra', 'ditolak_pelanggan') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_ALREADY_FINAL: Pesanan sudah dibatalkan atau selesai.';
    END IF;

    -- Catat mutasi pembalik stok untuk semua reservasi yang masih tertahan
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
    )
    SELECT
        sr.organization_id,
        sr.spare_part_id,
        sr.qty,
        'release',
        'service_requests',
        p_request_id,
        CONCAT('Pembalikan pembatalan: ', COALESCE(p_reason, 'Dibatalkan')),
        p_actor_id,
        NOW()
    FROM stock_reservations sr
    INNER JOIN estimates e ON e.id = sr.estimate_id
    WHERE e.service_request_id = p_request_id
      AND sr.status = 'reserved';

    UPDATE spare_parts sp
    INNER JOIN stock_reservations sr ON sr.spare_part_id = sp.id
    INNER JOIN estimates e ON e.id = sr.estimate_id
    SET sp.stock_qty = sp.stock_qty + sr.qty,
        sp.reserved_qty = GREATEST(0, sp.reserved_qty - sr.qty),
        sr.status = 'released',
        sr.released_at = NOW(),
        sr.updated_at = NOW(),
        sp.updated_at = NOW()
    WHERE e.service_request_id = p_request_id
      AND sr.status = 'reserved';

    UPDATE service_requests
    SET status = 'batal',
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
        p_actor_id,
        v_status,
        'batal',
        COALESCE(p_reason, 'Pesanan dibatalkan.'),
        NOW()
    );

    SET p_kode = 'OK';
    SET p_pesan = 'Pesanan berhasil dibatalkan dan stok dikembalikan.';
END;
