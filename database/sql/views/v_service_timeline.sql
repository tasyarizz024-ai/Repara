DROP VIEW IF EXISTS v_service_timeline;
CREATE VIEW v_service_timeline AS
SELECT
    ssh.id,
    ssh.service_request_id,
    sr.doc_no,
    ssh.from_status,
    ssh.to_status,
    ssh.note,
    ssh.changed_by,
    u.name AS actor_name,
    ssh.changed_at
FROM service_status_history ssh
INNER JOIN service_requests sr ON sr.id = ssh.service_request_id
LEFT JOIN users u ON u.id = ssh.changed_by;
