<?php
class RepositorioPDO {
    public PDO $db;
    function __construct($c) {
        $this->db=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['db']};charset=utf8mb4",
            $c['user'],$c['pass'],[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        $this->db->exec("SET time_zone='-05:00'");
    }
    function consulta($sql,$args=[]) {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }
    function cuenta($id,$lock=false) {
        return $this->consulta('SELECT c.*,s.nombre FROM cuentas c JOIN sedes s ON s.id=c.sede WHERE c.id=?'.($lock?' FOR UPDATE':''),[$id])->fetch();
    }
    function corte($id,$lock=false) {
        return $this->consulta('SELECT * FROM solicitudes WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->fetch();
    }
    function bobinas($sede,$lock=false) {
        return $this->consulta('SELECT * FROM bobinas WHERE sede=? ORDER BY codigo'.($lock?' FOR UPDATE':''),[$sede])->fetchAll();
    }
    function reporte($sede,$inicio,$fin) {
        $q=$this->consulta('CALL resumen(?,?,?)',[$sede,$inicio,$fin]);
        $filas=$q->fetchAll();
        $q->closeCursor();
        return $filas;
    }
}
