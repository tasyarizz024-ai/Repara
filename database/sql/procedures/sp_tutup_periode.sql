DROP PROCEDURE IF EXISTS sp_tutup_periode;
CREATE PROCEDURE sp_tutup_periode(
    IN p_org_id BIGINT UNSIGNED,
    IN p_period_ym CHAR(7),
    IN p_actor_id BIGINT UNSIGNED,
    OUT p_kode VARCHAR(30),
    OUT p_pesan VARCHAR(255)
)
BEGIN
    INSERT INTO accounting_periods (organization_id, period_ym, status, closed_by, closed_at, created_at, updated_at)
    VALUES (p_org_id, p_period_ym, 'closed', p_actor_id, NOW(), NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        status = 'closed',
        closed_by = p_actor_id,
        closed_at = NOW(),
        updated_at = NOW();

    SET p_kode = 'OK';
    SET p_pesan = CONCAT('Periode ', p_period_ym, ' berhasil ditutup.');
END;
