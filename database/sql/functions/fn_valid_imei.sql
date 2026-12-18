DROP FUNCTION IF EXISTS fn_valid_imei;
CREATE FUNCTION fn_valid_imei(p_imei VARCHAR(32))
RETURNS TINYINT(1)
DETERMINISTIC
BEGIN
    DECLARE v_clean VARCHAR(32);
    DECLARE v_len INT;
    DECLARE v_i INT DEFAULT 1;
    DECLARE v_digit INT;
    DECLARE v_sum INT DEFAULT 0;

    IF p_imei IS NULL THEN
        RETURN 0;
    END IF;

    SET v_clean = TRIM(p_imei);
    SET v_len = CHAR_LENGTH(v_clean);

    IF v_len <> 15 OR v_clean NOT REGEXP '^[0-9]{15}$' THEN
        RETURN 0;
    END IF;

    WHILE v_i <= 15 DO
        SET v_digit = CAST(SUBSTRING(v_clean, v_i, 1) AS UNSIGNED);
        IF MOD(v_i, 2) = 0 THEN
            SET v_digit = v_digit * 2;
            IF v_digit > 9 THEN
                SET v_digit = v_digit - 9;
            END IF;
        END IF;
        SET v_sum = v_sum + v_digit;
        SET v_i = v_i + 1;
    END WHILE;

    RETURN IF(MOD(v_sum, 10) = 0, 1, 0);
END;
