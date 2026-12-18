DROP VIEW IF EXISTS v_service_request_rankings;
CREATE VIEW v_service_request_rankings AS
SELECT
    organizations.id AS organization_id,
    organizations.name AS organization_name,
    DATE_FORMAT(service_requests.created_at, '%Y-%m') AS report_month,
    COUNT(*) AS total_requests,
    SUM(service_requests.total_amount) AS total_amount
FROM organizations
INNER JOIN service_requests ON service_requests.organization_id = organizations.id
GROUP BY organizations.id, organizations.name, DATE_FORMAT(service_requests.created_at, '%Y-%m');