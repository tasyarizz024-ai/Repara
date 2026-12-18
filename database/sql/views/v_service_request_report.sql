DROP VIEW IF EXISTS v_service_request_report;
CREATE VIEW v_service_request_report AS
SELECT
    service_requests.id AS service_request_id,
    service_requests.doc_no,
    service_requests.customer_id,
    users.name AS customer_name,
    service_requests.organization_id,
    organizations.name AS organization_name,
    service_requests.device_id,
    service_requests.problem_type_id,
    service_requests.status,
    service_requests.created_at,
    service_requests.total_amount,
    COALESCE(item_summary.item_count, 0) AS item_count,
    COALESCE(item_summary.item_subtotal, 0.00) AS item_subtotal
FROM service_requests
INNER JOIN users ON users.id = service_requests.customer_id
INNER JOIN organizations ON organizations.id = service_requests.organization_id
LEFT JOIN (
    SELECT
        service_request_id,
        COUNT(*) AS item_count,
        SUM(subtotal) AS item_subtotal
    FROM service_request_items
    GROUP BY service_request_id
) AS item_summary ON item_summary.service_request_id = service_requests.id;