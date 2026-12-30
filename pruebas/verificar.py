"""Ejecutar desde Caso06 solo con la aplicación apuntando a cable06_test."""
from urllib import request,parse,error
import re,subprocess,os,concurrent.futures
from pathlib import Path
assert "cable06_test" in Path("config/local.php").read_text(), "Configura cable06_test antes de ejecutar"
url=os.getenv('URL','http://localhost/Caso06/public/')
def sql(q):
    return subprocess.check_output([os.getenv('CLIENTE','mysql'),'-h127.0.0.1','-P'+os.getenv('PUERTO','3306'),'-uroot','--default-character-set=utf8mb4','-NB','cable06_test'],input=q.encode('utf-8')).decode('utf-8').strip()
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