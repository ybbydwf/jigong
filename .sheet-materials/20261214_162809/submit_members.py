import json
import urllib.request
import urllib.error

CODE = '223181EF6A'
URL = 'http://192.168.1.118/admin/member_join_api.php?action=submit'
BASE = r'D:\phpstudy_pro\WWW\192.168.1.118\.sheet-materials\20261214_162809'
DATA = BASE + r'\members.json'

with open(DATA, 'r', encoding='utf-8') as f:
    rows = json.load(f)

results = []
for r in rows:
    payload = {
        'code': CODE,
        'name': r['姓名'],
        'phone': r['电话'],
        'job_type': r['工种填写值'],
        'id_card': r['身份证号'],
        'bank_card': '',
        'bank_name': '',
        'bank_code': '',
        'bank_card_photo': '',
        'id_card_front': '',
        'id_card_back': '',
    }
    body = json.dumps(payload, ensure_ascii=False).encode('utf-8')
    req = urllib.request.Request(
        URL,
        data=body,
        headers={'Content-Type': 'application/json; charset=utf-8'},
        method='POST',
    )
    try:
        with urllib.request.urlopen(req, timeout=20) as resp:
            res = json.loads(resp.read().decode('utf-8'))
    except urllib.error.HTTPError as e:
        res = {'code': -1, 'msg': 'HTTP %s' % e.code}
    except Exception as e:
        res = {'code': -1, 'msg': str(e)}
    results.append({
        'row_number': r['row_number'],
        '姓名': r['姓名'],
        '电话': r['电话'],
        '身份证号': r['身份证号'],
        '工种填写值': r['工种填写值'],
        'code': res.get('code'),
        'msg': res.get('msg'),
    })
    print('%s|%s|%s|%s' % (r['row_number'], r['姓名'], res.get('code'), res.get('msg')))

with open(BASE + r'\submit_results.json', 'w', encoding='utf-8') as f:
    json.dump(results, f, ensure_ascii=False, indent=2)

ok = sum(1 for x in results if x['code'] == 0)
print('TOTAL=%d OK=%d FAIL=%d' % (len(results), ok, len(results) - ok))
