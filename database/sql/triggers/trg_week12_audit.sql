DROP TRIGGER IF EXISTS trg_service_requests_ai_audit;
CREATE TRIGGER trg_service_requests_ai_audit
AFTER INSERT ON service_requests
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'insert', 'service_requests', NEW.id,
        NULL,
        JSON_OBJECT('doc_no', NEW.doc_no, 'customer_id', NEW.customer_id, 'organization_id', NEW.organization_id, 'device_id', NEW.device_id, 'status', NEW.status, 'total_amount', NEW.total_amount),
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_service_requests_au_audit;
CREATE TRIGGER trg_service_requests_au_audit
AFTER UPDATE ON service_requests
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'update', 'service_requests', NEW.id,
        JSON_OBJECT('doc_no', OLD.doc_no, 'customer_id', OLD.customer_id, 'organization_id', OLD.organization_id, 'device_id', OLD.device_id, 'status', OLD.status, 'total_amount', OLD.total_amount),
        JSON_OBJECT('doc_no', NEW.doc_no, 'customer_id', NEW.customer_id, 'organization_id', NEW.organization_id, 'device_id', NEW.device_id, 'status', NEW.status, 'total_amount', NEW.total_amount),
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_service_requests_ad_audit;
CREATE TRIGGER trg_service_requests_ad_audit
AFTER DELETE ON service_requests
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'delete', 'service_requests', OLD.id,
        JSON_OBJECT('doc_no', OLD.doc_no, 'customer_id', OLD.customer_id, 'organization_id', OLD.organization_id, 'device_id', OLD.device_id, 'status', OLD.status, 'total_amount', OLD.total_amount),
        NULL,
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_spare_parts_ai_audit;
CREATE TRIGGER trg_spare_parts_ai_audit
AFTER INSERT ON spare_parts
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'insert', 'spare_parts', NEW.id,
        NULL,
        JSON_OBJECT('organization_id', NEW.organization_id, 'sku', NEW.sku, 'name', NEW.name, 'stock_qty', NEW.stock_qty, 'reserved_qty', NEW.reserved_qty, 'unit_price', NEW.unit_price),
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_spare_parts_au_audit;
CREATE TRIGGER trg_spare_parts_au_audit
AFTER UPDATE ON spare_parts
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'update', 'spare_parts', NEW.id,
        JSON_OBJECT('organization_id', OLD.organization_id, 'sku', OLD.sku, 'name', OLD.name, 'stock_qty', OLD.stock_qty, 'reserved_qty', OLD.reserved_qty, 'unit_price', OLD.unit_price),
        JSON_OBJECT('organization_id', NEW.organization_id, 'sku', NEW.sku, 'name', NEW.name, 'stock_qty', NEW.stock_qty, 'reserved_qty', NEW.reserved_qty, 'unit_price', NEW.unit_price),
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_spare_parts_ad_audit;
CREATE TRIGGER trg_spare_parts_ad_audit
AFTER DELETE ON spare_parts
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'delete', 'spare_parts', OLD.id,
        JSON_OBJECT('organization_id', OLD.organization_id, 'sku', OLD.sku, 'name', OLD.name, 'stock_qty', OLD.stock_qty, 'reserved_qty', OLD.reserved_qty, 'unit_price', OLD.unit_price),
        NULL,
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_users_ai_audit;
CREATE TRIGGER trg_users_ai_audit
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'insert', 'users', NEW.id,
        NULL,
        JSON_OBJECT('organization_id', NEW.organization_id, 'name', NEW.name, 'username', NEW.username, 'email', NEW.email, 'status', NEW.status),
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_users_au_audit;
CREATE TRIGGER trg_users_au_audit
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'update', 'users', NEW.id,
        JSON_OBJECT('organization_id', OLD.organization_id, 'name', OLD.name, 'username', OLD.username, 'email', OLD.email, 'status', OLD.status),
        JSON_OBJECT('organization_id', NEW.organization_id, 'name', NEW.name, 'username', NEW.username, 'email', NEW.email, 'status', NEW.status),
        CURRENT_TIMESTAMP
    );
END;

DROP TRIGGER IF EXISTS trg_users_ad_audit;
CREATE TRIGGER trg_users_ad_audit
AFTER DELETE ON users
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (actor_id, action, table_name, row_id, old_values, new_values, created_at)
    VALUES (
        NULLIF(@repara_actor_id, 0), 'delete', 'users', OLD.id,
        JSON_OBJECT('organization_id', OLD.organization_id, 'name', OLD.name, 'username', OLD.username, 'email', OLD.email, 'status', OLD.status),
        NULL,
        CURRENT_TIMESTAMP
    );
END;