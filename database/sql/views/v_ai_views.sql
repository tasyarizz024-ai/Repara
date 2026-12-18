DROP VIEW IF EXISTS v_ai_orders_summary;
CREATE VIEW v_ai_orders_summary AS
SELECT
    o.name AS organization_name,
    sr.organization_id,
    sr.status,
    DATE_FORMAT(sr.created_at, '%Y-%m') AS report_month,
    COUNT(*) AS total_orders,
    SUM(sr.total_amount) AS total_amount
FROM service_requests sr
INNER JOIN organizations o ON o.id = sr.organization_id
GROUP BY o.name, sr.organization_id, sr.status, DATE_FORMAT(sr.created_at, '%Y-%m');

DROP VIEW IF EXISTS v_ai_failure_stats;
CREATE VIEW v_ai_failure_stats AS
SELECT
    COALESCE(pt.name, 'Umum') AS problem_name,
    DATE_FORMAT(sr.created_at, '%Y-%m') AS report_month,
    COUNT(*) AS total_cases
FROM service_requests sr
LEFT JOIN problem_types pt ON pt.id = sr.problem_type_id
GROUP BY COALESCE(pt.name, 'Umum'), DATE_FORMAT(sr.created_at, '%Y-%m');
