<?php
function exigir($ok,$mensaje='Acceso denegado',$codigo=403) {
    if (!$ok) throw new DomainException($mensaje,$codigo);
}
class ServicioCorte {
    function __construct(private RepositorioPDO $r) {}
    private function validar($u,$s,$accion) {
        exigir($u && $s && $u['sede']==$s['sede']);
        if ($accion==='enviar') exigir($u['rol']==='Operador' && $u['id']==$s['autor']);
        else exigir(in_array($accion,['confirmar','devolver'],true) && $u['rol']==='Supervisor' && $u['id']!=$s['autor']);
    }
    static function plan($bobinas,$tramos) {
        $plan=[];
        foreach ($tramos as $i=>$cm) {
            $aptas=array_filter($bobinas,fn($b)=>$b['saldo'] >= $cm);
            exigir($aptas,"No hay una bobina con $cm cm continuos.",409);
            uasort($aptas,fn($a,$b)=>($a['saldo']<=>$b['saldo']) ?: strcmp($a['codigo'],$b['codigo']));
            $k=array_key_first($aptas);
            $b=$bobinas[$k];
            $fin=$bobinas[$k]['saldo']-=$cm;
            $plan[]=[$i+1,$b['id'],$b['codigo'],$b['saldo'],$cm,$fin];
        }
        return $plan;
    }
    function ejecutar($uid,$p) {
        $r=$this->r;
        $id=filter_var($p['id']??null,FILTER_VALIDATE_INT);
        exigir($id!==false && $id>=0);
        $a=$p['accion']??'';
        $origen=fn($u,$lock)=>$id?$r->corte($id,$lock):['autor'=>$uid,'sede'=>$u['sede'],'version'=>0,'estado'=>'Nueva'];
        $u=$r->cuenta($uid);
        $this->validar($u,$origen($u,false),$a);
        $r->db->beginTransaction();
        try {
            $u=$r->cuenta($uid,true);
            $s=$origen($u,true);
            $this->validar($u,$s,$a);
            $v=$s['version'];
            if ($a==='confirmar') {
                $clave=$p['clave']??'';
                exigir(preg_match('/^[a-f0-9]{32}$/D',$clave),'Clave inválida',409);
                unset($p['csrf']);
                ksort($p);
                $huella=hash('sha256',serialize($p));
                $prev=$r->consulta('SELECT * FROM confirmaciones WHERE clave=? FOR UPDATE',[$clave])->fetch();
                if ($prev) {
                    exigir($prev['cuenta']==$uid && $prev['solicitud']==$id && $prev['huella']===$huella,'Clave reutilizada con cambios',409);
                    $r->db->commit();
                    return $id;
                }
            }
            exigir((string)$v===($p['version']??null),'Versión desactualizada',409);
            $motivo='';
            if ($a==='enviar') {
                exigir(in_array($s['estado'],['Nueva','Devuelta']),'No se puede reenviar',409);
                $obra=trim($p['obra']??'');
                exigir($obra!=='' && strlen($obra)<=100,'Indica una obra de hasta 100 bytes',409);
                $lista=[];
                foreach(explode(',',$p['tramos']??'') as $valor) {
                    $valor=trim($valor);
                    exigir(preg_match('/^[1-9][0-9]{0,9}$/D',$valor) && $valor<=2147483647,'Usa centímetros enteros positivos separados por comas',409);
                    $lista[]=(int)$valor;
                }
                $tramos=json_encode($lista);
                $estado='En revisión';
            } else {
                exigir($s['estado']==='En revisión','La solicitud ya no está en revisión',409);
                $obra=$s['obra'];
                $tramos=$s['tramos'];
                if ($a==='devolver') {
                    $motivo=trim($p['motivo']??'');
                    exigir($motivo!=='' && strlen($motivo)<=255,'Indica el motivo de devolución (máximo 255 bytes)',409);
                    $estado='Devuelta';
                } else {
                    $plan=self::plan($r->bobinas($u['sede'],true),json_decode($tramos,true));
                    $r->consulta('INSERT INTO confirmaciones(solicitud,clave,huella,cuenta) VALUES(?,?,?,?)',[$id,$clave,$huella,$uid]);
                    $cid=$r->db->lastInsertId();
                    foreach($plan as $fila) {
                        $r->consulta('UPDATE bobinas SET saldo=? WHERE id=?',[$fila[5],$fila[1]]);
                        $r->consulta('INSERT INTO detalle VALUES(?,?,?,?,?,?,?)',[$cid,...$fila]);
                    }
                    $estado='Confirmada';
                }
            }
            if (!$id) {
                $r->consulta('INSERT INTO solicitudes(sede,autor,obra,tramos,estado,version) VALUES(?,?,?,?,?,1)',[$u['sede'],$uid,$obra,$tramos,$estado]);
                $id=$r->db->lastInsertId();
            } else {
                $r->consulta('UPDATE solicitudes SET obra=?,tramos=?,estado=?,version=version+1 WHERE id=?',[$obra,$tramos,$estado,$id]);
            }
            $r->consulta('INSERT INTO historial(solicitud,version,cuenta,estado,obra,tramos,motivo) VALUES(?,?,?,?,?,?,?)',[$id,$v+1,$uid,$estado,$obra,$tramos,$motivo]);
            $r->db->commit();
            return $id;
        } catch(Throwable $e) {
            if ($r->db->inTransaction()) $r->db->rollBack();
            if ($e instanceof PDOException && in_array($e->errorInfo[1]??0,[1062,1213,1205])) throw new DomainException('Conflicto de operación',409);
            throw $e;
        }
    }
}
