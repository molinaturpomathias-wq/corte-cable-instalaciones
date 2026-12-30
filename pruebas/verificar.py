"""Ejecutar desde Caso06 solo con la aplicación apuntando a cable06_test."""
from urllib import request,parse,error
import re,subprocess,os,concurrent.futures
from pathlib import Path
assert "cable06_test" in Path("config/local.php").read_text(), "Configura cable06_test antes de ejecutar"
url=os.getenv('URL','http://localhost/Caso06/public/')
def sql(q):
    return subprocess.check_output([os.getenv('CLIENTE','mysql'),'-h127.0.0.1','-P'+os.getenv('PUERTO','3306'),'-uroot','-NB','cable06_test'],input=q.encode(),stderr=subprocess.PIPE).decode().strip()
def reset(data='180,250'):
    sql(open('pruebas/restaurar.sql',encoding='utf8').read()+f"UPDATE solicitudes SET tramos='[{data}]';UPDATE historial SET tramos='[{data}]';")
def saldo():
    return sql("SELECT GROUP_CONCAT(saldo ORDER BY codigo) FROM bobinas WHERE sede=1")
class Directo(request.HTTPRedirectHandler):
    def redirect_request(self,*args):return None
class Sesion:
    def __init__(self,user,base=url):
        self.base=base
        self.client=request.build_opener(request.HTTPCookieProcessor(),Directo())
        self.get()
        self.post(dict(accion='entrar',usuario=user,clave='Cable06!'))
        self.get()
    def enviar(self,path,data,code):
        try:r=self.client.open(self.base+path,data)
        except error.HTTPError as e:r=e
        body=r.read().decode()
        assert r.code==code,(r.code,code,body[:250])
        for token in re.findall('name="csrf" value="(.*?)"',body):self.token=token
        return body
    def get(self,path='',code=200):return self.enviar(path,None,code)
    def post(self,p,code=303):return self.enviar('',parse.urlencode(dict(p,csrf=self.token)).encode(),code)
def pedido():
    return dict(id=1,version=1,accion='confirmar',clave=os.urandom(16).hex())
def origen():
    assert saldo()=='300,200,200' and sql('SELECT COUNT(*) FROM confirmaciones')=='0' and sql('SELECT version FROM solicitudes')=='1'
def detalle():
    return sql("SELECT GROUP_CONCAT(CONCAT(codigo,longitud) ORDER BY posicion) FROM detalle")
s=Sesion('supervisor')
for n,data,fin,cortes in [('P01','180,250','50,20,200','B180,A250'),('P02','120,80','300,0,200','B120,B80'),('P03','180,310','300,200,200',''),('P04','200','300,0,200','B200'),('Variación','250,180','50,20,200','A250,B180')]:
    reset(data)
    s.post(pedido(),303 if cortes else 409)
    assert saldo()==fin
    if cortes:assert detalle()==cortes and 'Comprobante' in s.get('?id=1')
    else:origen()
    print(n,saldo(),cortes or '409')
reset()
sur=Sesion('supervisorSur')
sur.get('?id=1',403)
sur.post(pedido(),403)
origen()
s.post(pedido())
audsur=Sesion('auditorSur')
assert audsur.get('?csv=1').splitlines()[1:]==['Total,0']
audsur.get('?csv=1&sede=1',403)
print('P05 403, 403, Total 0')
reset()
p=pedido()
sql("CREATE TRIGGER fallo BEFORE UPDATE ON bobinas FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Prueba P06'")
try:
    s.post(p,500)
    origen()
finally:sql('DROP TRIGGER fallo')
s.post(p)
assert saldo()=='50,20,200'
print('P06 500, rollback y reintento 303')
reset()
p=pedido()
s.post(p)
antes=s.get('?id=1')
s.post(p)
assert s.get('?id=1')==antes
s.post(dict(p,version=2),409)
assert saldo()=='50,20,200' and sql('SELECT COUNT(*) FROM confirmaciones')=='1'
print('P07 comprobante idéntico y 409')
reset()
otro=Sesion('supervisor2',os.getenv('URL2',url))
def competir(c):
    try:c.post(pedido());return 303
    except AssertionError as e:
        if e.args[0][0]!=409:raise
        return 409
with concurrent.futures.ThreadPoolExecutor(2) as pool:
    assert sorted(pool.map(competir,[s,otro]))==[303,409]
assert sql('SELECT version FROM solicitudes')=='2' and saldo()=='50,20,200'
aud=Sesion('auditor')
assert aud.get('?csv=1').splitlines()[1:]==['A,250','B,180','Total,430']
assert '430 cm' in aud.get()
print('P08 303 y 409, v2, HTML y CSV 430 cm')
reset()
p=pedido()
s.post(dict(p,accion='devolver',motivo='Corregir longitud'))
op=Sesion('operador')
op.post(dict(id=1,version=2,accion='enviar',obra='Red',tramos='0'),409)
op.post(dict(id=1,version=2,accion='enviar',obra='Red',tramos='80,120'))
s.post(dict(pedido(),version=3))
assert sql('SELECT COUNT(*) FROM historial')=='4'
print('Devolución y reenvío correctos')
reset()
