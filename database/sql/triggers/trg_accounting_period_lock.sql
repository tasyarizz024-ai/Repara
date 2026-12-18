DROP TRIGGER IF EXISTS trg_service_requests_bu_periode_terkunci;
CREATE TRIGGER trg_service_requests_bu_periode_terkunci
BEFORE UPDATE ON service_requests
FOR EACH ROW
BEGIN
    DECLARE v_closed INT DEFAULT 0;

    SELECT COUNT(*) INTO v_closed
    FROM accounting_periods
    WHERE organization_id = OLD.organization_id
      AND period_ym = DATE_FORMAT(OLD.created_at, '%Y-%m')
      AND status = 'closed';

    IF v_closed > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_PERIOD_LOCKED: Data pesanan pada periode akuntansi yang sudah ditutup tidak dapat diubah.';
    END IF;
END;

DROP TRIGGER IF EXISTS trg_payments_bu_periode_terkunci;
CREATE TRIGGER trg_payments_bu_periode_terkunci
BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
    DECLARE v_org_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_closed INT DEFAULT 0;

    SELECT organization_id INTO v_org_id
    FROM service_requests
    WHERE id = OLD.service_request_id
    LIMIT 1;

    IF v_org_id IS NOT NULL THEN
        SELECT COUNT(*) INTO v_closed
        FROM accounting_periods
        WHERE organization_id = v_org_id
          AND period_ym = DATE_FORMAT(OLD.created_at, '%Y-%m')
          AND status = 'closed';

        IF v_closed > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'ERR_PERIOD_LOCKED: Pembayaran pada periode yang sudah ditutup tidak dapat diubah.';
        END IF;
    END IF;
END;
