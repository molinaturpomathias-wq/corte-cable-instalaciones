SELECT codigo,saldo FROM bobinas WHERE sede=1 ORDER BY codigo;
SELECT posicion,codigo,antes,longitud,despues FROM detalle ORDER BY confirmacion,posicion;
SELECT solicitud,version,estado,cuenta,fecha,motivo,tramos FROM historial ORDER BY solicitud,version;
SELECT id,solicitud,cuenta,fecha FROM confirmaciones;
CALL resumen(1,'2000-01-01','2099-12-31');
