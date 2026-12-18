DROP EVENT IF EXISTS ev_lepas_penahanan_stok;
CREATE EVENT ev_lepas_penahanan_stok
ON SCHEDULE EVERY 1 MINUTE
DO
BEGIN
    UPDATE spare_parts sp
    INNER JOIN stock_reservations sr ON sr.spare_part_id = sp.id
    SET sp.stock_qty = sp.stock_qty + sr.qty,
        sp.reserved_qty = GREATEST(0, sp.reserved_qty - sr.qty),
        sr.status = 'released',
        sr.released_at = NOW(),
        sr.updated_at = NOW(),
        sp.updated_at = NOW()
    WHERE sr.status = 'reserved'
      AND sr.expires_at IS NOT NULL
      AND sr.expires_at < NOW();
END;
