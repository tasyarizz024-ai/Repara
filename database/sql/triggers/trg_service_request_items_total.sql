DROP TRIGGER IF EXISTS trg_service_request_items_ai_total;
CREATE TRIGGER trg_service_request_items_ai_total
AFTER INSERT ON service_request_items
FOR EACH ROW
BEGIN
    UPDATE service_requests
    SET total_amount = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM service_request_items
        WHERE service_request_id = NEW.service_request_id
    ),
    updated_at = NOW()
    WHERE id = NEW.service_request_id;
END;

DROP TRIGGER IF EXISTS trg_service_request_items_au_total;
CREATE TRIGGER trg_service_request_items_au_total
AFTER UPDATE ON service_request_items
FOR EACH ROW
BEGIN
    UPDATE service_requests
    SET total_amount = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM service_request_items
        WHERE service_request_id = NEW.service_request_id
    ),
    updated_at = NOW()
    WHERE id = NEW.service_request_id;
END;

DROP TRIGGER IF EXISTS trg_service_request_items_ad_total;
CREATE TRIGGER trg_service_request_items_ad_total
AFTER DELETE ON service_request_items
FOR EACH ROW
BEGIN
    UPDATE service_requests
    SET total_amount = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM service_request_items
        WHERE service_request_id = OLD.service_request_id
    ),
    updated_at = NOW()
    WHERE id = OLD.service_request_id;
END;
