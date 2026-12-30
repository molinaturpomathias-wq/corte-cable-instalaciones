CREATE DATABASE IF NOT EXISTS cable06_test CHARACTER SET utf8mb4;
USE cable06_test;
SET NAMES utf8mb4;
CREATE TABLE sedes(id INT PRIMARY KEY,nombre VARCHAR(30)) ENGINE=InnoDB;
CREATE TABLE cuentas(id INT PRIMARY KEY,usuario VARCHAR(40) UNIQUE, clave VARCHAR(255),rol ENUM('Operador','Supervisor','Auditoría'),sede INT NOT NULL, FOREIGN KEY(sede) REFERENCES sedes(id)) ENGINE=InnoDB;
CREATE TABLE bobinas(id INT PRIMARY KEY,sede INT NOT NULL,codigo VARCHAR(20),saldo INT UNSIGNED NOT NULL,UNIQUE(sede,codigo),FOREIGN KEY(sede) REFERENCES sedes(id)) ENGINE=InnoDB;
CREATE TABLE solicitudes(id INT AUTO_INCREMENT PRIMARY KEY,sede INT NOT NULL,autor INT NOT NULL,obra VARCHAR(100),tramos JSON NOT NULL,estado ENUM('En revisión','Devuelta','Confirmada'),version INT NOT NULL,FOREIGN KEY(autor) REFERENCES cuentas(id),FOREIGN KEY(sede) REFERENCES sedes(id)) ENGINE=InnoDB;
CREATE TABLE historial(solicitud INT,version INT,cuenta INT,fecha DATETIME DEFAULT CURRENT_TIMESTAMP,estado VARCHAR(25),obra VARCHAR(100),tramos JSON,motivo VARCHAR(255),PRIMARY KEY(solicitud,version),FOREIGN KEY(solicitud) REFERENCES solicitudes(id),FOREIGN KEY(cuenta) REFERENCES cuentas(id)) ENGINE=InnoDB;
CREATE TABLE confirmaciones(id INT AUTO_INCREMENT PRIMARY KEY,solicitud INT NOT NULL UNIQUE,clave CHAR(32) NOT NULL UNIQUE,huella CHAR(64) NOT NULL,cuenta INT,fecha DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(solicitud) REFERENCES solicitudes(id),FOREIGN KEY(cuenta) REFERENCES cuentas(id)) ENGINE=InnoDB;
CREATE TABLE detalle(confirmacion INT,posicion INT,bobina INT,codigo VARCHAR(20),antes INT,longitud INT,despues INT,PRIMARY KEY(confirmacion,posicion),FOREIGN KEY(confirmacion) REFERENCES confirmaciones(id),FOREIGN KEY(bobina) REFERENCES bobinas(id)) ENGINE=InnoDB;
INSERT INTO sedes VALUES (1,'Centro'),(2,'Sur');
INSERT INTO bobinas VALUES (1,1,'A',300),(2,1,'B',200),(3,1,'C',200),(4,2,'S',500);
SET @p='$2y$12$0yB1oiS6jGfIW19DIKVQb.usamnb7ynZ6koB3q2te3UiTuffVLy5e';
INSERT INTO cuentas VALUES (1,'operador',@p,'Operador',1),(2,'supervisor',@p,'Supervisor',1),(3,'auditor',@p,'Auditoría',1),(4,'supervisorSur',@p,'Supervisor',2),(5,'auditorSur',@p,'Auditoría',2),(6,'supervisor2',@p,'Supervisor',1),(7,'operadorSur',@p,'Operador',2);
INSERT INTO solicitudes VALUES(1,1,1,'Instalación principal','[180,250]','En revisión',1);
INSERT INTO historial(solicitud,version,cuenta,estado,obra,tramos) SELECT id,version,autor,estado,obra,tramos FROM solicitudes;
CREATE PROCEDURE resumen(IN lugar INT,IN desde DATE,IN hasta DATE)
SELECT d.codigo AS bobina,SUM(d.longitud) AS cm FROM detalle d
JOIN confirmaciones c ON c.id=d.confirmacion JOIN solicitudes s ON s.id=c.solicitud
WHERE s.sede=lugar AND DATE(c.fecha) BETWEEN desde AND hasta GROUP BY d.bobina,d.codigo ORDER BY d.codigo;
