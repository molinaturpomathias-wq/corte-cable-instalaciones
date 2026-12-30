<?php
if(PHP_SAPI!=='cli') exit;
$c=require __DIR__.'/../config/local.php';
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db'],$c['port']);
$db->set_charset('utf8mb4');
$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
$q=$db->prepare('SELECT codigo,saldo FROM bobinas WHERE sede=? ORDER BY codigo');
$sede=1;
$q->bind_param('i',$sede);
$q->execute();
foreach($q->get_result() as $b) echo "{$b['codigo']} = {$b['saldo']} cm\n";
$db->commit();
