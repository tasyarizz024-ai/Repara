DROP VIEW IF EXISTS v_service_request_recaps;
CREATE VIEW v_service_request_recaps AS
SELECT
    organization_id,
    DATE_FORMAT(created_at, '%Y-%m') AS report_month,
    status,
    COUNT(*) AS total_requests,
    SUM(total_amount) AS total_amount
FROM service_requests
GROUP BY organization_id, DATE_FORMAT(created_at, '%Y-%m'), status;