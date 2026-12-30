# Registro de pruebas · Caso 06

Versión evaluada en todas las filas del cuadro y la variación, commit ad0bad3. Resultados de ejecución HTTP en PHP 8.4.27 y MariaDB 11.8.9. Falta adjuntar capturas propias de Laragon y verificar en MySQL. Cada caso parte de A 300, B 200, C 200 y solicitud 1 en revisión, versión 1. Saldo expresado en orden A, B, C.

| Prueba | Cuenta y pasos | Esperado | Observado en ensayo | SQL |
|---|---|---|---|---|
| P01 | supervisor confirma 180,250 | B 180 y A 250 | B 180 y A 250, quedan 50,20,200 | Q1 y Q2 |
| P02 | supervisor confirma 120,80 | B entrega ambos | B 200→80→0, quedan 300,0,200 | Q1 y Q2 |
| P03 | supervisor intenta 180,310 | 409 sin cambios | 409, quedan 300,200,200, versión 1 | Q1 y Q3 |
| P04 | supervisor confirma 200 | Gana B por código | B 200, quedan 300,0,200 | Q1 y Q2 |
| P05 | supervisorSur abre ?id=1 y envía POST con sesión propia. Confirmar en Centro y exportar como auditorSur | Dos 403 y ninguna fila de Centro | 403 en ambos, CSV Total 0 | Q3 y Q4 |
| P06 | supervisor confirma con trigger de fallo al actualizar la primera bobina. Retirarlo y repetir la misma clave | 500, reversión, éxito al repetir | 500, saldos originales y cero confirmaciones. Reintento 303 con saldos 50,20,200 | Q1 y Q3 |
| P07 | supervisor repite POST de P01 y luego cambia versión a 2 con igual clave | Mismo comprobante y luego 409 | HTML idéntico, 409, una confirmación | Q2 y Q3 |
| P08 | supervisor y supervisor2 confirman v1 en paralelo con claves diferentes. auditor compara HTML y CSV | Un éxito y un conflicto, 430 cm | 303 y 409, v2, 430 en ambas salidas | Q3 y Q5 |
| Variación | supervisor confirma 250,180 | A 250 y B 180 | A 250 y B 180, quedan 50,20,200 | Q1 y Q2 |

En P01 B y C empatan con 200. Se usa B por orden alfabético. Solo A puede cubrir 250. Al invertir el orden, A entrega primero 250 y sus 50 restantes no alcanzan para 180. B vuelve a ganar el empate. Cambia el orden, cada longitud conserva su bobina. Comprobación de inventario, 270 + 430 = 700 cm.

En P03 después de simular 180 quedan 520 cm en total, pero el mayor saldo individual es 300. No se pueden unir dos cables para formar 310.

## Consultas para las capturas

Ejecutar sobre la base de ensayo en el momento indicado, antes de restaurar. En P06 consultar antes y después del reintento. El script automático utiliza su propia comprobación y restablece el estado al final.

```sql
USE cable06_test;
-- Q1
SELECT codigo,saldo FROM bobinas WHERE sede=1 ORDER BY codigo;
-- Q2
SELECT posicion,codigo,antes,longitud,despues FROM detalle ORDER BY posicion;
-- Q3
SELECT version,estado FROM solicitudes WHERE id=1;
SELECT COUNT(*) AS cantidad FROM confirmaciones WHERE solicitud=1;
-- Q4
CALL resumen(2,'2000-01-01','2099-12-31');
-- Q5
CALL resumen(1,'2000-01-01','2099-12-31');
```

## Uso de IA

La IA propuso filtrar por saldo suficiente antes de ordenar. Se verificó el desempate con P04 y la falta de cable continuo con P03. Se ajustó el cálculo para actualizar saldos en memoria en cada paso y guardar el plan solo cuando todos los tramos tienen una bobina disponible.
