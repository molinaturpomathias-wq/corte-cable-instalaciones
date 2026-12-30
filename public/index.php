<?php
require dirname(__DIR__).'/vendor/autoload.php';
require_once dirname(__DIR__)."/src/ServicioCorte.php";
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax']);
date_default_timezone_set('America/Lima');
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function ir($url){header("Location: $url",true,303);exit;}
try {
    $r=new RepositorioPDO(require dirname(__DIR__).'/config/local.php');
    $csrf=$_SESSION['csrf']??=bin2hex(random_bytes(16));
    $u=$r->cuenta($_SESSION['uid']??0);
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        exigir(hash_equals($csrf,$_POST['csrf']??''));
        $a=$_POST['accion']??'';
        if ($a==='entrar') {
            $c=$r->consulta('SELECT * FROM cuentas WHERE usuario=?',[$_POST['usuario']])->fetch();
            exigir($c && password_verify($_POST['clave'],$c['clave']),'Usuario o clave incorrectos');
            session_regenerate_id(true);
            $_SESSION=['uid'=>$c['id'],'sede'=>$c['sede']];
            ir('./');
        }
        if ($a==='salir') {session_destroy();ir('./');}
        exigir($u && $u['sede']==$_SESSION['sede']);
        $id=(new ServicioCorte($r))->ejecutar($u['id'],$_POST);
        ir("./?id=$id");
    }
    $s=$comprobante=false;
    if (!$u) exigir(!$_GET);
    else {
        $sede=$u['sede'];
        exigir($sede==$_SESSION['sede'] && ($_GET['sede']??$sede)==$sede);
        $items=$r->consulta('SELECT * FROM solicitudes WHERE sede=? ORDER BY id DESC',[$sede])->fetchAll();
        $bobinas=$r->bobinas($sede);
        if(isset($_GET['id'])){
            $s=$r->corte($_GET['id']);
            exigir($s && $s['sede']==$sede);
            $hist=$r->consulta('SELECT h.*,c.usuario FROM historial h JOIN cuentas c ON c.id=h.cuenta WHERE solicitud=? ORDER BY version',[$s['id']]);
            $comprobante=$r->consulta('SELECT * FROM confirmaciones WHERE solicitud=?',[$s['id']])->fetch();
            if($comprobante) $detalle=$r->consulta('SELECT * FROM detalle WHERE confirmacion=? ORDER BY posicion',[$comprobante['id']]);
        }
        if(isset($_GET['csv'])) exigir($u['rol']==='Auditoría');
        if($u['rol']==='Auditoría'){
            $desde=$_GET['desde']??date('Y-m-01');
            $hasta=$_GET['hasta']??date('Y-m-d');
            foreach([$desde,$hasta] as $f) exigir((($dt=DateTime::createFromFormat('!Y-m-d',$f)) && $dt->format('Y-m-d')===$f),'Fecha incorrecta',409);
            exigir($desde<=$hasta,'Revisa el rango de fechas',409);
            $filas=$r->reporte($sede,$desde,$hasta);
            $filas[]=['bobina'=>'Total','cm'=>array_sum(array_column($filas,'cm'))];
            if(isset($_GET['csv'])){
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename=cortes.csv');
                $out=fopen('php://output','w');
                foreach([['Bobina','Centímetros'],...$filas] as $fila) fputcsv($out,$fila,',','"','');
                exit;
            }
        }
    }
    require dirname(__DIR__).'/vistas/inicio.php';
} catch(Throwable $e){
    $code=$e instanceof DomainException?$e->getCode():500;
    http_response_code($code);
    if($code===500) error_log($e);
    echo "<meta charset=utf-8><h2>HTTP $code</h2>".($code===500?'Error interno. Revisa el registro del servidor.':h($e->getMessage())).'<p><a href="./">Volver al inicio</a>';
}
