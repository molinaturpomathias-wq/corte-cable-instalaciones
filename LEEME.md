# Caso 06 · Corte de cable para instalaciones

Actividad 07 | Taller de Programación Web | Mathias Miguel Molina Turpo

## 1. Preparar Laragon

Inicia Apache y MySQL. Abre C:\laragon\www\Caso06 en Visual Studio Code. En la terminal PowerShell, comprueba que ves composer.json con Get-ChildItem. Usa PHP 8.2 o superior con pdo_mysql y mysqli, Composer y MySQL 8. Si faltan comandos, abre la terminal de Laragon y entra en esa carpeta.

```powershell
php -v
mysql --version
composer --version
Copy-Item config/ejemplo.php config/local.php
composer install
cmd /c "mysql -u root --default-character-set=utf8mb4 < sql\instalar.sql"
```

Instalar una sola vez en una base nueva. El script crea cable06. Si root usa contraseña, agrega -p después de root y edita pass en config/local.php. Ajusta port si corresponde. En HeidiSQL también puedes abrir y ejecutar el archivo completo. Usa estas cuentas solo en tu equipo de práctica. Mantén config/local.php fuera de Git y del ZIP. En un servidor configura public como raíz web.

## 2. Reproducir P01

Abre http://localhost/Caso06/public/ y usa la clave compartida Cable06! con cualquiera de las cuentas.

| Sede | Operador | Supervisor | Auditoría |
|---|---|---|---|
| Centro | operador | supervisor o supervisor2 | auditor |
| Sur | operadorSur | supervisorSur | auditorSur |

1. Entra como supervisor y abre #1. La solicitud ya fue enviada por operador. Toma la primera captura con los saldos, la versión 1 y el pedido.
2. Pulsa Confirmar corte una vez. Captura el comprobante, los saldos y el historial en versión 2.
3. Sal y entra como auditor. Consulta el rango que contenga la fecha de hoy y descarga el CSV. Captura la pantalla y el archivo con A 250, B 180 y total 430.
4. En PowerShell ejecuta los siguientes comandos y captura el resultado.

```powershell
php pruebas/consulta.php
cmd /c "mysql -u root cable06 < sql\comprobar.sql"
```

Para ensayar la devolución crea otra solicitud como operador, envíala, devuélvela como supervisor con un motivo y vuelve como operador para corregirla. Cada cambio conserva la versión anterior. Los saldos vigentes dependen de los cortes ya confirmados.

## 3. Pruebas independientes

Usa otra base para evitar perder el trabajo de cable06. Crea cable06_test una sola vez con el primer comando. Cambia db en config/local.php a cable06_test. El segundo comando borra las operaciones de esa base de ensayo y repone P01. Repítelo antes de cada prueba manual independiente y vuelve a abrir el expediente.

```powershell
cmd /c "mysql -u root --default-character-set=utf8mb4 < sql\pruebas.sql"
cmd /c "mysql -u root --default-character-set=utf8mb4 < pruebas\restaurar.sql"
```

Para P02, P03, P04 y la variación cambia los datos iniciales en HeidiSQL antes de abrir el expediente. Sustituye [120,80] en ambas líneas según la prueba.

```sql
USE cable06_test;
UPDATE solicitudes SET tramos='[120,80]' WHERE id=1;
UPDATE historial SET tramos='[120,80]' WHERE solicitud=1 AND version=1;
```

Para automatizar las pruebas usa Python 3, MySQL local en el puerto 3306 con root sin contraseña, Apache en localhost y la ruta anterior. Ejecuta desde Caso06 con la base de ensayo configurada. El script restaura los datos entre pruebas y al finalizar. Guarda la salida para tus evidencias. Para ver códigos HTTP en Chrome usa F12, Red y Conservar registro.

```powershell
python pruebas/verificar.py
```

Al terminar vuelve a seleccionar cable06 en config/local.php. El procedimiento resumen suma las longitudes confirmadas por sede y fechas inclusivas. Se reutilizan las mismas filas para HTML y CSV.

## 4. Explicación para exponer

El controlador obtiene el ID de la sesión y contrasta la sede de sesión con la cuenta actual. El servicio compara la sede real de la cuenta con la solicitud y rechaza al supervisor si su ID coincide con autor, incluso si cambió de rol. En ServicioCorte::ejecutar se inicia la transacción. RepositorioPDO aplica SELECT FOR UPDATE al releer la cuenta, el expediente y las bobinas compartidas. El plan conserva el orden del pedido, descarta bobinas insuficientes y ordena por saldo y código. Un error revierte toda la operación.

UNIQUE(solicitud) impide dos confirmaciones del mismo expediente incluso con dos conexiones. UNIQUE(clave) protege la clave de envío. Se compara la huella antes de revisar la versión para devolver el mismo comprobante si el reintento es idéntico. Los saldos antes y después quedan copiados en detalle.

## 5. Entrega

Completa evidencias.md con tus capturas y resultados de MySQL. Para conservar el historial incluido, desde la carpeta Caso06 clona el archivo local en una carpeta nueva. Copia tus evidencias a esa carpeta si ya las agregaste.

```powershell
git clone historial.bundle ../Caso06Git
Set-Location ../Caso06Git
git log --oneline
```

Crea un repositorio vacío en GitHub y reemplaza URL_DEL_REPOSITORIO por su dirección real. Agrega tus cambios antes de publicar. Revisa git status para evitar subir datos privados.

```powershell
git add .
git status
git commit -m "Agregar evidencias de las pruebas en Laragon"
git remote set-url origin URL_DEL_REPOSITORIO
git push -u origin main
git archive --format=zip --output=../Molina_Mathias_Actividad07_Caso06.zip HEAD
```

Entrega el ZIP actualizado y el enlace de GitHub. El archivo historial.bundle es solo para recuperar los commits locales.
