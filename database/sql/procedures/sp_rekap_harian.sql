DROP PROCEDURE IF EXISTS sp_rekap_harian;
CREATE PROCEDURE sp_rekap_harian(
    IN p_target_date DATE
)
BEGIN
    INSERT INTO summary_daily_revenue (
        organization_id,
        revenue_date,
        total_orders,
        total_revenue,
        created_at,
        updated_at
    )
    SELECT
        sr.organization_id,
        DATE(sr.created_at) AS revenue_date,
        COUNT(*) AS total_orders,
        COALESCE(SUM(sr.total_amount), 0) AS total_revenue,
        NOW(),
        NOW()
    FROM service_requests sr
    WHERE DATE(sr.created_at) = p_target_date
      AND sr.status <> 'batal'
    GROUP BY sr.organization_id, DATE(sr.created_at)
    ON DUPLICATE KEY UPDATE
        total_orders = VALUES(total_orders),
        total_revenue = VALUES(total_revenue),
        updated_at = NOW();
END;
