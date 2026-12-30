# Casos de uso
```mermaid
flowchart TD
 O[Operador] --> A([CU01 Consultar expediente])
 S[Supervisor] --> A
 U[Auditoría] --> A
 O --> B([CU02 Enviar o corregir])
 S --> C([CU03 Confirmar corte])
 S --> D([CU04 Devolver con motivo])
 U --> E([CU05 Consultar resumen])
 F([CU07 Descargar CSV]) -. extiende .-> E
 A & B & C & D & E -. incluyen .-> G([CU06 Verificar acceso y sede])
 C --> H{Bobinas utilizadas}
 H --> I[Una]
 H --> J[Varias]
```
