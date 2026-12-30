#!/usr/bin/env python3
"""Локальна перевірка РГР. Використовує лише стандартну бібліотеку Python."""
import html
import http.cookiejar
import re
import sys
import time
from urllib.parse import urlencode, urlsplit
from urllib.request import Request, build_opener, HTTPCookieProcessor
from urllib.error import HTTPError

BASE = (sys.argv[1] if len(sys.argv)>1 else 'http://localhost:8083').rstrip('/')
if urlsplit(BASE).hostname not in ('localhost','127.0.0.1','::1'):
    raise SystemExit('Тест призначено лише для локального стенда.')

class Browser:
    def __init__(self):
        self.jar=http.cookiejar.CookieJar()
        self.opener=build_opener(HTTPCookieProcessor(self.jar))
    def session(self):
        return next((c.value for c in self.jar if c.name=='PHPSESSID'), None)
    def request(self, path, data=None):
        r=Request(BASE+path, data=urlencode(data).encode() if data is not None else None,
                  headers={'User-Agent':'Sportzal-RGR-local-check'})
        try:
            response=self.opener.open(r, timeout=20)
        except HTTPError as e:
            response=e
        with response:
            return response.status, response.read().decode('utf-8','replace'), response.headers, response.geturl()
    def csrf(self, page):
        m=re.search(r'<input[^>]+name="csrf"[^>]+value="([^"]+)"',page)
        if not m: raise AssertionError('CSRF field not found')
        return html.unescape(m[1])
    def post(self,path,source,fields):
        return self.request(path, {'csrf':self.csrf(source), **fields})
    def login(self,login,pw):
        r=self.request('/login.php')
        old=self.session()
        out=self.post('/login.php',r[1],{'login':login,'password':pw})
        check(out[0]==200 and self.session() and self.session()!=old, 'Вхід, ротація ID сесії: '+login)
        return out

results=[]
def check(ok,label):
    results.append(bool(ok))
    print(('[OK]   ' if ok else '[FAIL] ')+label)
    if not ok: raise AssertionError(label)

def row_id(page,marker):
    for row in re.findall(r'<tr>.*?</tr>',page,re.S):
        if marker in row:
            m=re.search(r'/edit\.php\?id=(\d+)',row)
            if m: return m[1]
    raise AssertionError('Test row not found')

def main():
    guest=Browser()
    r=guest.request('/')
    check(r[0]==200 and 'Спортзал' in r[1],'Публічна головна сторінка')
    check(guest.request('/schedule.php')[0]==200 and guest.request('/pricing.php')[0]==200,'Розклад та абонементи без входу')
    check(guest.request('/clients/')[3].endswith('/login.php'),'Неавторизований доступ до CRUD заблоковано')
    check(guest.request('/login.php',{'login':'admin','password':'incorrect'})[0]==419,'POST без CSRF заблоковано')
    r=guest.request('/login.php')
    denied=guest.request('/login.php',{'login':'admin','password':'wrong','csrf':guest.csrf(r[1])})
    check(denied[0]==200 and 'Неправильний логін або пароль' in denied[1],'Некоректний пароль оброблено')
    admin=Browser(); r=admin.login('admin','AdminDemo2026!')
    check('Панель адміністратора' in r[1],'Адміністратор має панель керування')
    check(all(k in r[2] for k in ('Content-Security-Policy','X-Frame-Options','X-Content-Type-Options')),'Захисні HTTP-заголовки')
    cookie=next(c for c in admin.jar if c.name=='PHPSESSID')
    info={k.lower():v for k,v in cookie._rest.items()}
    check('httponly' in info and str(info.get('samesite','')).lower()=='lax','Cookie HttpOnly і SameSite=Lax')
    tables=['clients','trainers','halls','membership_types','memberships','classes','enrollments','visits','payments']
    check(all(admin.request('/'+t+'/')[0]==200 and admin.request('/'+t+'/create.php')[0]==200 for t in tables),'Списки та форми всіх 9 сутностей')
    r=admin.request('/clients/?page=2')
    check('Сторінка 2 з' in r[1],'Пагінація клієнтів')
    # Search can contain quotes; the query must be treated as data and produce no raw SQL errors.
    r=admin.request('/clients/?'+urlencode({'q':"Незнайдене'"}))
    check(r[0]==200 and 'Записів не знайдено' in r[1],'Параметризований пошук з апострофом')
    form=admin.request('/halls/create.php')[1]
    r=admin.post('/halls/create.php',form,{'name':'','capacity':'','floor':'1','description':''})
    check('обов’язкове' in r[1],'Серверна валідація порожньої форми')
    token=str(time.time_ns())[-10:]
    marker='RGR'+token
    # Markup must appear as escaped literal text, not interpreted HTML.
    title=marker+' <b>тест</b>'
    hall=None
    client_row=None
    try:
        form=admin.request('/halls/create.php')[1]
        r=admin.post('/halls/create.php',form,{'name':title,'capacity':'10','floor':'1','description':'Перевірка'})
        check('Запис створено' in r[1],'CREATE: створення залу і PRG')
        r=admin.request('/halls/?'+urlencode({'q':marker}))
        hall=row_id(r[1],marker)
        check('&lt;b&gt;тест&lt;/b&gt;' in r[1] and '<b>тест</b>' not in r[1],'Екранування HTML-виводу')
        form=admin.request('/halls/create.php')[1]
        r=admin.post('/halls/create.php',form,{'name':title,'capacity':'10','floor':'1','description':'Дублікат'})
        check('дублікат' in r[1] or 'вже існує' in r[1] or 'уже існує' in r[1],'Обробка дубліката')
        f=admin.request('/halls/edit.php?id='+hall)[1]
        r=admin.post('/halls/edit.php?id='+hall,f,{'name':marker+' Updated','capacity':'12','floor':'2','description':'Змінено'})
        check('Зміни збережено' in r[1],'UPDATE: редагування залу')
        check(admin.request('/halls/delete.php?id='+hall)[0]==405,'Видалення через GET заблоковано')
        check(admin.request('/halls/delete.php',{'id':hall})[0]==419,'Видалення без CSRF заблоковано')
        client=Browser(); r=client.login('client','ClientDemo2026!')
        check('Мій кабінет' in r[1] and 'Мої платежі' in r[1],'Кабінет клієнта')
        check(client.request('/clients/')[0]==403 and client.request('/reports.php')[0]==403,'Клієнту заборонено CRUD та аналітику')
        trainer=Browser(); r=trainer.login('trainer','TrainerDemo2026!')
        check('Мої заняття' in r[1] and 'Записані клієнти' in r[1] and trainer.request('/clients/')[0]==403,'Кабінет тренера та обмеження доступу')
        reg=Browser(); form=reg.request('/register.php')[1]
        email='rgr'+token+'@example.test'
        regdata={'login':'rgr'+token,'last_name':'Тестовий','first_name':'Клієнт','phone':'+380'+token[-9:],'email':email,'password':'DemoTest2026!','confirm':'DemoTest2026!'}
        r=reg.post('/register.php',form,regdata)
        check(r[0]==200 and 'Реєстрацію завершено' in r[1],'Реєстрація клієнта')
        client_row=row_id(admin.request('/clients/?'+urlencode({'q':email}))[1],email)
        r=reg.request('/schedule.php')
        m=re.search(r'name="class_id" value="(\d+)"',r[1])
        check(m is not None,'Майбутнє заняття доступне для запису')
        class_id=m[1]
        r=reg.post('/booking.php',r[1],{'class_id':class_id,'action':'book'})
        check('Ви записані на заняття' in r[1],'Транзакційний запис на заняття')
        r=reg.post('/booking.php',r[1],{'class_id':class_id,'action':'cancel'})
        check('Запис скасовано' in r[1],'Скасування власного запису')
        r=admin.request('/demo_transaction.php')
        r=admin.post('/demo_transaction.php',r[1],{'id_client':client_row})
        counts=re.findall(r'<tr><td>[^<]+</td><td>(\d+)</td><td>(\d+)</td><td>(\d+)</td></tr>',r[1])
        check(len(counts)==5 and all(a==c and b=='0' for a,b,c in counts),'ROLLBACK: дані відновлено після імітації збою')
        r=admin.request('/reports.php')
        check(r[0]==200 and 'Оплачені надходження' in r[1] and 'Відвідуваність занять' in r[1],'Звіти з агрегатами та JOIN')
        r=admin.request('/reports.php?format=csv')
        check(r[0]==200 and 'text/csv' in r[2].get('Content-Type',''),'Експорт CSV')
        r=admin.request('/halls/?'+urlencode({'q':marker}))
        r=admin.post('/halls/delete.php',r[1],{'id':hall})
        check('Запис видалено' in r[1],'DELETE: видалення тестового залу')
        hall=None
    finally:
        # Clean only rows created by this particular test run.
        if hall:
            f=admin.request('/halls/?'+urlencode({'q':marker}))[1]
            admin.post('/halls/delete.php',f,{'id':hall})
        if client_row:
            f=admin.request('/clients/?'+urlencode({'q':email}))[1]
            admin.post('/clients/delete.php',f,{'id':client_row})
    print(f'Підсумок: {sum(results)}/{len(results)} перевірок успішно.')

if __name__=='__main__':
    try: main()
    except Exception as e:
        print(f'Перевірку зупинено: {e}',file=sys.stderr)
        sys.exit(1)
