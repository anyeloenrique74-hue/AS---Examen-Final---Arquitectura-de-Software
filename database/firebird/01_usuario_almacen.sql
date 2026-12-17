-- Usuario de prueba con rol ALMACEN. Su clave es "almacen1", cifrada como en cifrado.pas.
-- Ejecutar una sola vez y siempre sobre una COPIA de STORE.FDB.
INSERT INTO FBUSERSV4 (NICK, CATEGORIA, CLAVE, NOMBRE)
VALUES ('ALMACEN', 'ALMACEN', '6h76:L;j', 'Usuario de almacen');
COMMIT;
