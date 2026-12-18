DROP VIEW IF EXISTS v_customer_orders;
CREATE VIEW v_customer_orders AS
SELECT
    sr.id,
    sr.doc_no,
    sr.customer_id,
    sr.organization_id,
    o.name AS organization_name,
    sr.status,
    sr.total_amount,
    sr.created_at,
    sr.updated_at
FROM service_requests sr
INNER JOIN organizations o ON o.id = sr.organization_id;

DROP VIEW IF EXISTS v_partner_orders;
CREATE VIEW v_partner_orders AS
SELECT
    sr.id,
    sr.doc_no,
    sr.organization_id,
    sr.customer_id,
    u.name AS customer_name,
    sr.device_id,
    sr.status,
    sr.complaint,
    sr.total_amount,
    sr.created_at,
    sr.updated_at
FROM service_requests sr
INNER JOIN users u ON u.id = sr.customer_id;
