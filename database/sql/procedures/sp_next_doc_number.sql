DROP PROCEDURE IF EXISTS sp_next_doc_number;
CREATE PROCEDURE sp_next_doc_number(
    IN p_org_id BIGINT UNSIGNED,
    IN p_doc_type VARCHAR(30),
    OUT p_doc_no VARCHAR(30)
)
BEGIN
    DECLARE v_ym CHAR(6);
    DECLARE v_seq INT UNSIGNED DEFAULT 0;

    SET v_ym = DATE_FORMAT(NOW(), '%Y%m');

    INSERT INTO document_sequences (organization_id, doc_type, period_ym, last_number, created_at, updated_at)
    VALUES (p_org_id, p_doc_type, v_ym, 1, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        last_number = last_number + 1,
        updated_at = NOW();

    SELECT last_number INTO v_seq
    FROM document_sequences
    WHERE organization_id = p_org_id
      AND doc_type = p_doc_type
      AND period_ym = v_ym
    FOR UPDATE;

    SET p_doc_no = CONCAT('RPR-', v_ym, '-', LPAD(v_seq, 4, '0'));
END;
