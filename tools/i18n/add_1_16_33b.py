# One-off (16 Dec 2026): for app 1.16.34 / module 1.16.33, Insights Behaviour records list
# ("View records" link, bottom sheet "Recorded by {name}" and follow-up count).
# App-only strings into LANG.py T and P, every language but en_US. Wording follows each
# language's existing "Follow Up" (Gibbon), "View Planner" and "recorded by {count} staff member".
# Languages with 3+ plural forms and Hebrew/Arabic use "Label: {count}".
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = ['View records', 'Recorded by {name}']
PKEYS = ['{count} follow-up']


def labels(n, t):
    return [(t,) * n]


def es():
    return {'T': ['Ver registros', 'Registrado por {name}'], 'P': [('{count} seguimiento', '{count} seguimientos')]}


def pt(rec, by):
    return {'T': [rec, by], 'P': [('{count} acompanhamento', '{count} acompanhamentos')]}


D = {
'af_ZA': {'T': ['Bekyk rekords', 'Aangeteken deur {name}'], 'P': [('{count} opvolg', '{count} opvolge')]},
'ar_SA': {'T': ['عرض السجلات', 'سجّله: {name}'], 'P': labels(6, 'المتابعات: {count}')},
'ca_ES': {'T': ['Mostra els registres', 'Registrat per {name}'], 'P': [('{count} seguiment', '{count} seguiments')]},
'de_DE': {'T': ['Einträge anzeigen', 'Erfasst von {name}'], 'P': [('{count} Nachverfolgung', '{count} Nachverfolgungen')]},
'el_GR': {'T': ['Προβολή καταχωρίσεων', 'Καταχωρίστηκε από {name}'], 'P': [('{count} ενέργεια συνέχειας', '{count} ενέργειες συνέχειας')]},
'es_DO': es(), 'es_ES': es(), 'es_MX': es(),
'fr_FR': {'T': ['Voir les saisies', 'Saisie par {name}'], 'P': [('{count} suivi', '{count} suivis')]},
'he_IL': {'T': ['הצגת הרשומות', 'נרשם על ידי {name}'], 'P': labels(2, 'פעולות המשך: {count}')},
'hr_HR': {'T': ['Prikaži zapise', 'Zapisao/la: {name}'], 'P': labels(3, 'Daljnja praćenja: {count}')},
'it_IT': {'T': ['Visualizza le note', 'Registrata da {name}'], 'P': [('{count} azione successiva', '{count} azioni successive')]},
'ja_JP': {'T': ['記録を見る', '記録者: {name}'], 'P': [('フォローアップ {count}件',)]},
'lt_LT': {'T': ['Peržiūrėti įrašus', 'Įrašė: {name}'], 'P': labels(3, 'Tolesni veiksmai: {count}')},
'nl_NL': {'T': ['Registraties bekijken', 'Vastgelegd door {name}'], 'P': [('{count} opvolging', '{count} opvolgingen')]},
'pl_PL': {'T': ['Zobacz wpisy', 'Wpisał(a): {name}'], 'P': labels(4, 'Dalsze działania: {count}')},
'pt_BR': pt('Ver registros', 'Registrado por {name}'),
'pt_PT': pt('Ver registos', 'Registado por {name}'),
'ro_RO': {'T': ['Vezi înregistrările', 'Înregistrat de {name}'], 'P': labels(3, 'Urmăriri: {count}')},
'sq_AL': {'T': ['Shiko regjistrimet', 'Regjistruar nga {name}'], 'P': [('{count} ndjekje', '{count} ndjekje')]},
'th_TH': {'T': ['ดูบันทึก', 'บันทึกโดย {name}'], 'P': [('การติดตามผล {count} ครั้ง',)]},
'tr_TR': {'T': ['Kayıtları görüntüle', 'Kaydeden: {name}'], 'P': [('{count} takip', '{count} takip')]},
'uk_UA': {'T': ['Переглянути записи', 'Записав(ла): {name}'], 'P': labels(4, 'Подальші дії: {count}')},
'ur_PK': {'T': ['ریکارڈ دیکھیں', 'درج کنندہ: {name}'], 'P': [('{count} فالو اپ', '{count} فالو اپ')]},
'vi_VN': {'T': ['Xem các bản ghi', 'Người ghi: {name}'], 'P': [('{count} lần theo dõi tiếp',)]},
'zh_CN': {'T': ['查看记录', '记录人：{name}'], 'P': [('{count} 条跟进',)]},
'zh_HK': {'T': ['查看記錄', '記錄人：{name}'], 'P': [('{count} 項跟進',)]},
}


if __name__ == '__main__':
    import sys
    pot = open(sys.argv[1] if len(sys.argv) > 1 else 'School Connect.pot', encoding='utf-8').read()
    for k in KEYS + PKEYS:
        assert f'msgid "{k}"' in pot, ('not in pot', k)
    for L in sorted(D):
        d = D[L]
        assert len(d['T']) == len(KEYS) and len(d['P']) == len(PKEYS), L
        for k, v in zip(KEYS, d['T']):
            assert set(re.findall(r'\{\w+\}', k)) == set(re.findall(r'\{\w+\}', v)), (L, k)
        for k, forms in zip(PKEYS, d['P']):
            for v in forms:
                assert set(re.findall(r'\{\w+\}', k)) == set(re.findall(r'\{\w+\}', v)), (L, k, v)
        src = open(f'{L}.py', encoding='utf-8').read()
        b = {}; exec(src, b)
        n_forms = len(b['P']['{count} student'])
        for k, forms in zip(PKEYS, d['P']):
            assert len(forms) == n_forms, (L, k, len(forms), n_forms)
        T = dict(b['T']); T.update(zip(KEYS, d['T']))
        P = dict(b['P']); P.update(zip(PKEYS, d['P']))
        src, n = re.subn(r'^T = \{.*?\n(?=P = )', lambda _: 'T = ' + pprint.pformat(T, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        src, n = re.subn(r'^P = \{.*?\n(?=(?:EXTRA|GAPS) = )', lambda _: 'P = ' + pprint.pformat(P, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        c = {}; exec(src, c)
        assert c['T'] == T and c['P'] == P and c.get('EXTRA') == b.get('EXTRA') and c.get('GAPS') == b.get('GAPS'), L
        open(f'{L}.py', 'w', encoding='utf-8').write(src)
        print(L, 'ok')
