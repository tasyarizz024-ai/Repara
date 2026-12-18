DROP TRIGGER IF EXISTS trg_spare_parts_bu_cek_stok;
CREATE TRIGGER trg_spare_parts_bu_cek_stok
BEFORE UPDATE ON spare_parts
FOR EACH ROW
BEGIN
    IF NEW.stock_qty < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_STOCK_NEGATIVE: Stok suku cadang tidak boleh bernilai negatif.';
    END IF;
    IF NEW.reserved_qty < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_RESERVED_NEGATIVE: Jumlah stok ditahan tidak boleh negatif.';
    END IF;
END;

DROP TRIGGER IF EXISTS trg_service_requests_bu_cek_status;
CREATE TRIGGER trg_service_requests_bu_cek_status
BEFORE UPDATE ON service_requests
FOR EACH ROW
BEGIN
    DECLARE v_allowed INT DEFAULT 0;

    IF OLD.status <> NEW.status THEN
        IF OLD.status IN ('lunas_diserahkan', 'batal', 'ditolak_mitra', 'ditolak_pelanggan') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'ERR_STATUS_FINAL: Dokumen dengan status akhir tidak dapat diubah lagi.';
        END IF;

        SELECT COUNT(*) INTO v_allowed
        FROM status_transitions
        WHERE from_status = OLD.status
          AND to_status = NEW.status;

        IF v_allowed = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'ERR_ILLEGAL_TRANSITION: Perpindahan status pesanan tidak diizinkan oleh aturan alur.';
        END IF;
    END IF;
END;
