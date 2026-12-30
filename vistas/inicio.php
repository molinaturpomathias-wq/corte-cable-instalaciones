<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Corte de cable</title><link rel="stylesheet" href="estilos.css">
<main><header><div><small>ALMACÉN &nbsp; / &nbsp; CASO 06</small><h1>Corte de cable</h1></div>
<?php function token(){echo '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';}
if(!$u): ?></header>
<section><h2>Iniciar sesión</h2><form method="post"><?php token() ?>
<label>Usuario<input name="usuario" required></label><label>Contraseña<input type="password" name="clave" required></label><button name="accion" value="entrar">Ingresar</button></form></section>
<?php else: ?>
<form method="post"><?php token() ?><?=h($u['nombre'].' · '.$u['usuario'])?> <button name="accion" value="salir">Salir</button></form></header>
<div class="stock"><?php foreach($bobinas as $b): ?><div>Bobina <?=h($b['codigo'])?><strong><?=$b['saldo']?> cm</strong></div><?php endforeach ?></div>
<section><h2>Solicitudes de <?=h($u['nombre'])?></h2>
<?php foreach($items as $i): ?><p><a href="?id=<?=$i['id']?>">#<?=$i['id']?> · <?=h($i['obra'])?></a> &nbsp; <?=h($i['estado'])?> · v<?=$i['version']?></p><?php endforeach ?>
<?php if(!$items) echo 'Sin solicitudes.'; if($u['rol']==='Operador'): ?><a href="./">+ Nueva solicitud</a><?php endif ?></section>
<?php if($s): ?><section><small>EXPEDIENTE #<?=$s['id']?> · AUTOR #<?=$s['autor']?></small>
<h2><?=h($s['obra'])?> · <?=h($s['estado'])?></h2><p>Tramos en orden &nbsp; <?=implode(' cm → ',json_decode($s['tramos']))?> cm</p>
<?php if($u['rol']==='Supervisor' && $s['autor']!=$u['id'] && $s['estado']==='En revisión'): ?>
<form method="post"><?php token() ?><input type="hidden" name="id" value="<?=$s['id']?>"><input type="hidden" name="version" value="<?=$s['version']?>"><input type="hidden" name="clave" value="<?=bin2hex(random_bytes(16))?>">
<button name="accion" value="confirmar">Confirmar corte</button><input name="motivo" placeholder="Motivo para devolver"><button class="sec" name="accion" value="devolver">Devolver</button></form>
<?php endif; if($comprobante): ?><h2>Comprobante #<?=$comprobante['id']?></h2>
<table><tr><th>Orden</th><th>Bobina</th><th>Antes</th><th>Corte</th><th>Saldo</th></tr>
<?php foreach($detalle as $d): ?><tr><td><?=$d['posicion']?></td><td><?=h($d['codigo'])?></td><td><?=$d['antes']?></td><td><?=$d['longitud']?></td><td><?=$d['despues']?></td></tr><?php endforeach ?></table>
<?php endif ?><h2>Historial</h2><?php foreach($hist as $v): ?><p>v<?=$v['version']?> · <?=h($v['estado'].' · '.$v['usuario'].' · '.$v['fecha'])?><br><?=h($v['obra'].' · '.$v['tramos'].' cm '.$v['motivo'])?></p><?php endforeach ?></section><?php endif ?>
<?php if($u['rol']==='Operador' && (!$s || ($s['estado']==='Devuelta' && $s['autor']==$u['id']))): ?>
<section><h2><?=$s?'Corregir solicitud':'Nueva solicitud'?></h2><form method="post"><?php token() ?>
<input type="hidden" name="id" value="<?=$s['id']??0?>"><input type="hidden" name="version" value="<?=$s['version']??0?>">
<label>Obra<input name="obra" required value="<?=h($s['obra']??'')?>"></label><label>Tramos en cm, separados por comas<input name="tramos" placeholder="180, 250" required value="<?=$s?implode(', ',json_decode($s['tramos'])):''?>"></label><button name="accion" value="enviar">Enviar a revisión</button></form></section>
<?php endif; if($u['rol']==='Auditoría'): ?><section><h2>Centímetros por bobina</h2><form method="get"><label>Desde<input type="date" name="desde" value="<?=$desde?>"></label><label>Hasta<input type="date" name="hasta" value="<?=$hasta?>"></label><button>Consultar</button><button name="csv" value="1">Descargar CSV</button></form>
<table><?php foreach($filas as $f): ?><tr><th><?=h($f['bobina'])?></th><td><?=$f['cm']?> cm</td></tr><?php endforeach ?></table></section><?php endif; endif ?></main></html>
