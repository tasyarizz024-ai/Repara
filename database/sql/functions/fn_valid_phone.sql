DROP FUNCTION IF EXISTS fn_valid_phone;
CREATE FUNCTION fn_valid_phone(p_phone VARCHAR(30))
RETURNS TINYINT(1)
DETERMINISTIC
BEGIN
    DECLARE v_clean VARCHAR(30);

    IF p_phone IS NULL THEN
        RETURN 0;
    END IF;

    SET v_clean = REPLACE(REPLACE(REPLACE(TRIM(p_phone), ' ', ''), '-', ''), '.', '');

    IF v_clean REGEXP '^(08|\\+628|628)[0-9]{8,12}$' THEN
        RETURN 1;
    END IF;

    RETURN 0;
END;
