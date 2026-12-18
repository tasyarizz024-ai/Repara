DROP VIEW IF EXISTS v_device_category_tree;
CREATE VIEW v_device_category_tree AS
WITH RECURSIVE category_tree (id, parent_id, name, slug, depth, path) AS (
    SELECT
        id,
        parent_id,
        name,
        slug,
        0,
        CAST(CONCAT('/', id, '/') AS CHAR(2048))
    FROM device_categories
    WHERE parent_id IS NULL
      AND deleted_at IS NULL

    UNION ALL

    SELECT
        child.id,
        child.parent_id,
        child.name,
        child.slug,
        parent.depth + 1,
        CONCAT(parent.path, child.id, '/')
    FROM device_categories AS child
    INNER JOIN category_tree AS parent ON child.parent_id = parent.id
    WHERE child.deleted_at IS NULL
      AND LOCATE(CONCAT('/', child.id, '/'), parent.path) = 0
)
SELECT id, parent_id, name, slug, depth, path
FROM category_tree;