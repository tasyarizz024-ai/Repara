DROP VIEW IF EXISTS v_role_inherited_permissions;
CREATE VIEW v_role_inherited_permissions AS
WITH RECURSIVE role_inheritance (role_id, inherited_role_id) AS (
    SELECT id, id
    FROM roles

    UNION ALL

    SELECT role_inheritance.role_id, child.id
    FROM role_inheritance
    INNER JOIN roles AS child ON child.parent_id = role_inheritance.inherited_role_id
)
SELECT DISTINCT
    role_inheritance.role_id,
    permissions.id AS permission_id,
    permissions.name AS permission_name
FROM role_inheritance
INNER JOIN role_permissions ON role_permissions.role_id = role_inheritance.inherited_role_id
INNER JOIN permissions ON permissions.id = role_permissions.permission_id;