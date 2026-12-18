DROP FUNCTION IF EXISTS fn_hitung_biaya;
CREATE FUNCTION fn_hitung_biaya(p_request_id BIGINT UNSIGNED)
RETURNS DECIMAL(14, 2)
READS SQL DATA
BEGIN
    DECLARE v_service_amount DECIMAL(14, 2) DEFAULT 0;
    DECLARE v_parts_amount DECIMAL(14, 2) DEFAULT 0;
    DECLARE v_discount_amount DECIMAL(14, 2) DEFAULT 0;

    SELECT
        COALESCE(SUM(CASE WHEN item_type = 'service' THEN subtotal ELSE 0 END), 0),
        COALESCE(SUM(CASE WHEN item_type = 'part' THEN subtotal ELSE 0 END), 0)
    INTO v_service_amount, v_parts_amount
    FROM service_request_items
    WHERE service_request_id = p_request_id;

    SELECT COALESCE((
        SELECT discount_amount
        FROM estimates
        WHERE service_request_id = p_request_id
        ORDER BY id DESC
        LIMIT 1
    ), 0)
    INTO v_discount_amount;

    RETURN GREATEST(0, v_service_amount + v_parts_amount - v_discount_amount);
END;