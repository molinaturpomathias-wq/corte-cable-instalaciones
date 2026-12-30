# Clases y entidades persistidas
El controlador está en public/index.php. Las entidades se leen como filas asociativas de PDO.
```mermaid
classDiagram
 Controlador --> ServicioCorte
 Controlador --> RepositorioPDO
 ServicioCorte --> RepositorioPDO
 class ServicioCorte {
   validar()
   plan()
   ejecutar()
 }
 class RepositorioPDO {
   PDO db
   cuenta()
   corte()
   bobinas()
   consulta()
   reporte()
 }
 RepositorioPDO ..> Solicitud
 RepositorioPDO ..> Bobina
 Sede "1" -- "*" Cuenta
 Sede "1" -- "*" Bobina
 Cuenta "1" -- "*" Solicitud : autor
 Solicitud "1" -- "1..*" Historial
 Solicitud "1" -- "0..1" Confirmacion
 Cuenta "1" -- "*" Confirmacion : supervisor
 Confirmacion "1" -- "1..*" Detalle
 Detalle "*" -- "1" Bobina
 class Solicitud {
   int version
   string estado
   JSON tramos
 }
 class Confirmacion {
   string clave
   string huella
 }
 class Detalle {
   int posicion
   int antes
   int longitud
   int despues
 }
 class Bobina {
   string codigo
   int saldo
 }
```
