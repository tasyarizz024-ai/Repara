DROP TRIGGER IF EXISTS trg_estimates_bu_separation_of_duty;
CREATE TRIGGER trg_estimates_bu_separation_of_duty
BEFORE UPDATE ON estimates
FOR EACH ROW
BEGIN
    IF NEW.approved_by IS NOT NULL AND NEW.approved_by = OLD.created_by THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ERR_SEPARATION_OF_DUTY: Pembuat estimasi tidak boleh menyetujui estimasi yang sama.';
    END IF;
END;
