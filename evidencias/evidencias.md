Imagen 1 – Confirmación del corte (P01)
Se realiza el corte de 180 cm de la bobina B y 250 cm de la bobina A. La solicitud queda confirmada y se actualizan los saldos correspondientes.


Imagen 2 – Cortes en una misma bobina (P02)
Se realizan dos cortes de 120 y 80 cm utilizando la bobina B, hasta agotar completamente su saldo disponible.


Imagen 3 – Cable insuficiente (P03)
El sistema rechaza la operación mediante el error HTTP 409, debido a que ninguna bobina dispone de 310 cm continuos.


Imagen 4 – Desempate entre bobinas (P04)
El sistema selecciona la bobina B para realizar el corte de 200 cm, aplicando el criterio de orden alfabético.


Imagen 5 – Acceso denegado (P05)
Se intenta ingresar a una solicitud de otra sede. El sistema restringe el acceso y muestra el error HTTP 403.


Imagen 6 – Simulación de error (P06)
Se provoca un fallo durante la confirmación del corte y el sistema responde con el error HTTP 500.


Imagen 7 – Reporte de auditoría
Se consulta el resumen de los cortes realizados, obteniendo un total de 430 cm, y se descarga el reporte en formato CSV.


Imagen 8 – Comprobante final del corte
Se visualiza el comprobante final de la variación individual, confirmando los cortes de 250 cm de la bobina A y 180 cm de la bobina B, con sus saldos actualizados y el historial de la solicitud.