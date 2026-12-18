DROP TRIGGER IF EXISTS trg_device_categories_bi_prevent_cycle;
CREATE TRIGGER trg_device_categories_bi_prevent_cycle
BEFORE INSERT ON device_categories
FOR EACH ROW
BEGIN
    DECLARE v_cycle INT DEFAULT 0;

    IF NEW.parent_id IS NOT NULL THEN
        WITH RECURSIVE parent_chain (id, parent_id) AS (
            SELECT id, parent_id FROM device_categories WHERE id = NEW.parent_id
            UNION DISTINCT
            SELECT parent.id, parent.parent_id
            FROM device_categories AS parent
            INNER JOIN parent_chain ON parent.id = parent_chain.parent_id
        )
        SELECT COUNT(*) INTO v_cycle
        FROM parent_chain
        WHERE id = NEW.id;

        IF v_cycle > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kategori tidak boleh membentuk siklus.';
        END IF;
    END IF;
END;

DROP TRIGGER IF EXISTS trg_device_categories_bu_prevent_cycle;
CREATE TRIGGER trg_device_categories_bu_prevent_cycle
BEFORE UPDATE ON device_categories
FOR EACH ROW
BEGIN
    DECLARE v_cycle INT DEFAULT 0;

    IF NEW.parent_id IS NOT NULL THEN
        WITH RECURSIVE parent_chain (id, parent_id) AS (
            SELECT id, parent_id FROM device_categories WHERE id = NEW.parent_id
            UNION DISTINCT
            SELECT parent.id, parent.parent_id
            FROM device_categories AS parent
            INNER JOIN parent_chain ON parent.id = parent_chain.parent_id
        )
        SELECT COUNT(*) INTO v_cycle
        FROM parent_chain
        WHERE id = NEW.id;

        IF v_cycle > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kategori tidak boleh membentuk siklus.';
        END IF;
    END IF;
END;