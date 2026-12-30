-- Solo en cable06_test. Borra las operaciones de ensayo.
USE cable06_test;
START TRANSACTION;
DELETE FROM detalle;
DELETE FROM confirmaciones;
DELETE FROM historial;
DELETE FROM solicitudes;
UPDATE bobinas SET saldo=CASE id WHEN 1 THEN 300 WHEN 4 THEN 500 ELSE 200 END;
INSERT INTO solicitudes VALUES(1,1,1,'Instalación principal','[180,250]','En revisión',1);
INSERT INTO historial(solicitud,version,cuenta,estado,obra,tramos) SELECT id,version,autor,estado,obra,tramos FROM solicitudes;
COMMIT;
