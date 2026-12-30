# Confirmar un corte
```mermaid
sequenceDiagram
 participant N as Navegador
 participant C as Controlador
 participant S as ServicioCorte
 participant R as RepositorioPDO
 participant M as MySQL
 N->>C: POST con versión, clave y token
 C->>S: Cuenta y datos
 S->>R: Leer cuenta y expediente
 break Acceso inválido
 S-->>N: 403
 end
 S->>M: BEGIN
 S->>R: Bloquear cuenta y solicitud, validar otra vez
 R->>M: SELECT FOR UPDATE
 S->>R: Buscar clave y comparar huella
 alt Repetición exacta
 S->>M: COMMIT
 S-->>N: 303 al comprobante original
 else Conflicto de clave, versión o estado
 S->>M: ROLLBACK
 S-->>N: 409
 else Nueva confirmación
 S->>R: Bloquear bobinas de la sede
 S->>S: Resolver cada tramo en orden
 alt Falta un tramo
 S->>M: ROLLBACK
 S-->>N: 409
 else Una o varias bobinas
 S->>R: Guardar confirmación, saldos, detalle, versión e historial
 alt Error de escritura
 S->>M: ROLLBACK
 S-->>N: 500
 else Éxito
 S->>M: COMMIT
 S-->>N: 303 al expediente
 end
 end
 end
```
