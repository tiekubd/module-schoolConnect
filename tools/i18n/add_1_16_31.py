# One-off (11 Dec 2026): for app 1.16.31 / module 1.16.31, Insights "Enrolment" tab
# (students today by year group and home room/form group, new this year, left this
# year, did not return from last year; lists of new students and leavers).
#
# A: app-only strings, into LANG.py T (and P for the three plurals), every language
#    but en_US. The footnote describes Gibbon's statuses in plain words instead of
#    naming them: Gibbon's own "Full"/"Left" are wrong in several languages
#    (ja/he/uk/lt "Left" = left-hand side).
# G: Gibbon strings now used by the app: "Enrolment" (tab), "Female", "Male". Set in
#    LANG_final.py FINAL only where Gibbon's is wrong or unsuited to a tab title
#    (fr Inscription -> Effectifs, ja 入会のご案内, zh 報名/注册, pl Rekrutacja,
#    vi Đăng ký nhập học, lt Registracija; sq trailing spaces).
#    None = keep Gibbon's.
#
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    "Counted as in Gibbon's reports: students today are enrolled this year with status Full; "
    "new students were not enrolled last year; students who left are enrolled this year with status Left.",
    'Did not return from {year}',
    'Left this year',
    'New this year',
]
PKEYS = [
    '{count} left',
    '{count} new',
    '{count} student enrolled in {year}',
]
GKEYS = ['Enrolment', 'Female', 'Male']


def labels(n, *texts):
    return [(t,) * n for t in texts]


def es():
    return {
        'T': ['Contado como en los informes de Gibbon: los estudiantes de hoy están matriculados este año y activos; '
              'los nuevos no estaban matriculados el año pasado; los que se retiraron están matriculados este año pero marcados como retirados.',
              'No regresaron de {year}', 'Retirados este año', 'Nuevos este año'],
        'P': [('{count} retirado', '{count} retirados'), ('{count} nuevo', '{count} nuevos'),
              ('{count} estudiante matriculado en {year}', '{count} estudiantes matriculados en {year}')],
        'G': [None, None, None],
    }


D = {
'af_ZA': {
    'T': ["Getel soos in Gibbon se verslae: leerders vandag is hierdie jaar ingeskryf en aktief; nuwe leerders was verlede jaar nie ingeskryf nie; "
          "leerders wat vertrek het, is hierdie jaar ingeskryf maar gemerk as vertrek.",
          'Nie teruggekeer van {year} nie', 'Hierdie jaar vertrek', 'Nuut hierdie jaar'],
    'P': [('{count} vertrek', '{count} vertrek'), ('{count} nuut', '{count} nuut'),
          ('{count} leerder ingeskryf in {year}', '{count} leerders ingeskryf in {year}')],
    'G': [None, None, None],
},
'ar_SA': {
    'T': ['محسوبة كما في تقارير Gibbon: طلاب اليوم مسجلون هذا العام وحاليون؛ الطلاب الجدد لم يكونوا مسجلين العام الماضي؛ '
          'الطلاب الذين غادروا مسجلون هذا العام لكنهم مُعلَّمون بأنهم غادروا.',
          'لم يعودوا من {year}', 'غادروا هذا العام', 'جدد هذا العام'],
    'P': labels(6, 'غادروا: {count}', 'جدد: {count}', 'المسجلون في {year}: {count}'),
    'G': [None, None, None],
},
'ca_ES': {
    'T': ["Comptat com als informes de Gibbon: els alumnes d'avui estan matriculats aquest curs i actius; els nous no estaven matriculats el curs passat; "
          "els que han marxat estan matriculats aquest curs però marcats com a retirats.",
          'No han tornat de {year}', 'Han marxat aquest curs', 'Nous aquest curs'],
    'P': [('{count} ha marxat', '{count} han marxat'), ('{count} nou', '{count} nous'),
          ('{count} alumne matriculat el {year}', '{count} alumnes matriculats el {year}')],
    'G': [None, None, None],
},
'de_DE': {
    'T': ['Gezählt wie in Gibbons Berichten: Schüler/innen heute sind dieses Schuljahr eingeschrieben und aktiv; neue waren letztes Schuljahr nicht eingeschrieben; '
          'Abgänge sind dieses Schuljahr eingeschrieben, aber als abgegangen markiert.',
          'Nicht zurückgekehrt aus {year}', 'Abgänge dieses Schuljahr', 'Neu dieses Schuljahr'],
    'P': [('{count} Abgang', '{count} Abgänge'), ('{count} neu', '{count} neu'),
          ('{count} Schüler/in eingeschrieben {year}', '{count} Schüler/innen eingeschrieben {year}')],
    'G': [None, None, None],
},
'el_GR': {
    'T': ['Μετρημένα όπως στις αναφορές του Gibbon: οι σημερινοί μαθητές είναι εγγεγραμμένοι φέτος και ενεργοί· οι νέοι δεν ήταν εγγεγραμμένοι πέρσι· '
          'όσοι αποχώρησαν είναι εγγεγραμμένοι φέτος αλλά σημειωμένοι ως αποχωρήσαντες.',
          'Δεν επέστρεψαν από {year}', 'Αποχώρησαν φέτος', 'Νέοι φέτος'],
    'P': [('{count} αποχώρησε', '{count} αποχώρησαν'), ('{count} νέος', '{count} νέοι'),
          ('{count} μαθητής εγγεγραμμένος το {year}', '{count} μαθητές εγγεγραμμένοι το {year}')],
    'G': [None, None, None],
},
'es_DO': es(), 'es_ES': es(), 'es_MX': es(),
'fr_FR': {
    'T': ["Compté comme dans les rapports de Gibbon : les élèves d’aujourd’hui sont inscrits cette année et actifs ; les nouveaux n’étaient pas inscrits l’an dernier ; "
          "les départs sont inscrits cette année mais marqués comme partis.",
          'Non revenus de {year}', 'Départs cette année', 'Nouveaux cette année'],
    'P': [('{count} départ', '{count} départs'), ('{count} nouveau', '{count} nouveaux'),
          ('{count} élève inscrit en {year}', '{count} élèves inscrits en {year}')],
    'G': ['Effectifs', None, None],
},
'he_IL': {
    'T': ['נספר כמו בדוחות של Gibbon: התלמידים היום רשומים השנה ופעילים; תלמידים חדשים לא היו רשומים בשנה שעברה; '
          'תלמידים שעזבו רשומים השנה אך מסומנים כעוזבים.',
          'לא חזרו מ־{year}', 'עזבו השנה', 'חדשים השנה'],
    'P': labels(2, 'עזבו: {count}', 'חדשים: {count}', 'רשומים ב־{year}: {count}'),
    'G': [None, None, None],
},
'hr_HR': {
    'T': ['Brojano kao u Gibbonovim izvješćima: današnji učenici upisani su ove godine i aktivni; novi nisu bili upisani prošle godine; '
          'oni koji su otišli upisani su ove godine, ali označeni kao ispisani.',
          'Nisu se vratili iz {year}', 'Ispisani ove godine', 'Novi ove godine'],
    'P': labels(3, 'Ispisani: {count}', 'Novi: {count}', 'Upisani {year}: {count}'),
    'G': [None, None, None],
},
'it_IT': {
    'T': ["Contati come nei report di Gibbon: gli studenti di oggi sono iscritti quest'anno e attivi; i nuovi non erano iscritti l'anno scorso; "
          "chi è uscito è iscritto quest'anno ma segnato come ritirato.",
          'Non rientrati da {year}', "Usciti quest'anno", "Nuovi quest'anno"],
    'P': [('{count} uscito', '{count} usciti'), ('{count} nuovo', '{count} nuovi'),
          ('{count} studente iscritto nel {year}', '{count} studenti iscritti nel {year}')],
    'G': [None, None, None],
},
'ja_JP': {
    'T': ['Gibbonのレポートと同じ数え方です：現在の生徒は今年度在籍中の生徒、新入生は前年度に在籍していなかった生徒、'
          '退学者は今年度在籍し退学済みとされた生徒です。',
          '{year}から戻らなかった生徒', '今年度の退学者', '今年度の新入生'],
    'P': [('退学 {count}人',), ('新入 {count}人',), ('{year}の在籍者 {count}人',)],
    'G': ['在籍', None, None],
},
'lt_LT': {
    'T': ['Skaičiuojama kaip Gibbon ataskaitose: šiandienos mokiniai šiais metais įregistruoti ir aktyvūs; nauji pernai nebuvo įregistruoti; '
          'išvykę šiais metais įregistruoti, bet pažymėti kaip išvykę.',
          'Negrįžo iš {year}', 'Išvyko šiais metais', 'Nauji šiais metais'],
    'P': labels(3, 'Išvyko: {count}', 'Nauji: {count}', 'Įregistruota {year}: {count}'),
    'G': ['Mokinių skaičius', None, None],
},
'nl_NL': {
    'T': ['Geteld zoals in de rapporten van Gibbon: leerlingen van vandaag zijn dit schooljaar ingeschreven en actief; nieuwe leerlingen waren vorig jaar niet ingeschreven; '
          'vertrokken leerlingen zijn dit jaar ingeschreven maar gemarkeerd als vertrokken.',
          'Niet teruggekomen uit {year}', 'Vertrokken dit jaar', 'Nieuw dit jaar'],
    'P': [('{count} vertrokken', '{count} vertrokken'), ('{count} nieuw', '{count} nieuw'),
          ('{count} leerling ingeschreven in {year}', '{count} leerlingen ingeschreven in {year}')],
    'G': [None, None, None],
},
'pl_PL': {
    'T': ['Liczone jak w raportach Gibbon: dzisiejsi uczniowie są zapisani w tym roku i aktywni; nowi nie byli zapisani w zeszłym roku; '
          'ci, którzy odeszli, są zapisani w tym roku, ale oznaczeni jako skreśleni.',
          'Nie wrócili z {year}', 'Odeszli w tym roku', 'Nowi w tym roku'],
    'P': labels(4, 'Odeszli: {count}', 'Nowi: {count}', 'Zapisani w {year}: {count}'),
    'G': ['Liczba uczniów', None, None],
},
'pt_BR': {
    'T': ['Contado como nos relatórios do Gibbon: os alunos de hoje estão matriculados este ano e ativos; os novos não estavam matriculados no ano passado; '
          'os que saíram estão matriculados este ano, mas marcados como desligados.',
          'Não voltaram de {year}', 'Saíram este ano', 'Novos este ano'],
    'P': [('{count} saiu', '{count} saíram'), ('{count} novo', '{count} novos'),
          ('{count} aluno matriculado em {year}', '{count} alunos matriculados em {year}')],
    'G': [None, None, None],
},
'pt_PT': {
    'T': ['Contado como nos relatórios do Gibbon: os estudantes de hoje estão matriculados este ano e ativos; os novos não estavam matriculados no ano passado; '
          'os que saíram estão matriculados este ano, mas marcados como tendo saído.',
          'Não regressaram de {year}', 'Saíram este ano', 'Novos este ano'],
    'P': [('{count} saiu', '{count} saíram'), ('{count} novo', '{count} novos'),
          ('{count} estudante matriculado em {year}', '{count} estudantes matriculados em {year}')],
    'G': [None, None, None],
},
'ro_RO': {
    'T': ['Numărat ca în rapoartele Gibbon: elevii de azi sunt înscriși anul acesta și activi; elevii noi nu erau înscriși anul trecut; '
          'cei plecați sunt înscriși anul acesta, dar marcați ca plecați.',
          'Nu s-au întors din {year}', 'Plecați anul acesta', 'Noi anul acesta'],
    'P': labels(3, 'Plecați: {count}', 'Noi: {count}', 'Înscriși în {year}: {count}'),
    'G': [None, None, None],
},
'sq_AL': {
    'T': ['Numëruar si në raportet e Gibbon: nxënësit e sotëm janë të regjistruar këtë vit dhe aktivë; të rinjtë nuk ishin të regjistruar vitin e kaluar; '
          'ata që janë larguar janë të regjistruar këtë vit, por të shënuar si të larguar.',
          'Nuk u kthyen nga {year}', 'Të larguar këtë vit', 'Të rinj këtë vit'],
    'P': [('{count} i larguar', '{count} të larguar'), ('{count} i ri', '{count} të rinj'),
          ('{count} nxënës i regjistruar në {year}', '{count} nxënës të regjistruar në {year}')],
    'G': ['Regjistrimi', 'Femër', 'Mashkull'],
},
'th_TH': {
    'T': ['นับตามรายงานของ Gibbon: นักเรียนวันนี้คือผู้ที่ลงทะเบียนปีนี้และยังเรียนอยู่ นักเรียนใหม่คือผู้ที่ไม่ได้ลงทะเบียนปีที่แล้ว '
          'ผู้ที่ออกคือผู้ที่ลงทะเบียนปีนี้แต่ถูกระบุว่าออกแล้ว',
          'ไม่กลับมาจาก {year}', 'ออกในปีนี้', 'ใหม่ในปีนี้'],
    'P': [('ออก {count} คน',), ('ใหม่ {count} คน',), ('นักเรียนที่ลงทะเบียนใน {year} {count} คน',)],
    'G': [None, None, None],
},
'tr_TR': {
    'T': ['Gibbon raporlarındaki gibi sayılır: bugünkü öğrenciler bu yıl kayıtlı ve etkin; yeni öğrenciler geçen yıl kayıtlı değildi; '
          'ayrılanlar bu yıl kayıtlı ama ayrıldı olarak işaretli.',
          '{year} yılından dönmeyenler', 'Bu yıl ayrılanlar', 'Bu yıl yeni'],
    'P': [('{count} ayrıldı', '{count} ayrıldı'), ('{count} yeni', '{count} yeni'),
          ('{year} yılında {count} kayıtlı öğrenci', '{year} yılında {count} kayıtlı öğrenci')],
    'G': [None, None, None],
},
'uk_UA': {
    'T': ['Пораховано як у звітах Gibbon: сьогоднішні учні зараховані цього року й навчаються; нові учні не були зараховані минулого року; '
          'ті, хто вибув, зараховані цього року, але позначені як вибулі.',
          'Не повернулися з {year}', 'Вибули цього року', 'Нові цього року'],
    'P': labels(4, 'Вибули: {count}', 'Нові: {count}', 'Зараховані у {year}: {count}'),
    'G': [None, None, None],
},
'ur_PK': {
    'T': ['Gibbon کی رپورٹس کی طرح گنا گیا: آج کے طلبہ اس سال داخل اور موجود ہیں؛ نئے طلبہ پچھلے سال داخل نہیں تھے؛ '
          'جو چھوڑ گئے وہ اس سال داخل ہیں مگر چھوڑ جانے والے درج ہیں۔',
          '{year} سے واپس نہیں آئے', 'اس سال چھوڑ گئے', 'اس سال نئے'],
    'P': [('{count} چھوڑ گیا', '{count} چھوڑ گئے'), ('{count} نیا', '{count} نئے'),
          ('{year} میں {count} طالب علم داخل', '{year} میں {count} طلبہ داخل')],
    'G': [None, None, None],
},
'vi_VN': {
    'T': ['Đếm như trong báo cáo của Gibbon: học sinh hôm nay là những em đăng ký năm nay và đang học; học sinh mới là những em không đăng ký năm ngoái; '
          'học sinh đã nghỉ là những em đăng ký năm nay nhưng được đánh dấu là đã nghỉ.',
          'Không quay lại từ {year}', 'Nghỉ trong năm nay', 'Mới trong năm nay'],
    'P': [('{count} nghỉ',), ('{count} mới',), ('{count} học sinh đăng ký năm {year}',)],
    'G': ['Sĩ số', None, None],
},
'zh_CN': {
    'T': ['按 Gibbon 报告的方式统计：今日学生为本学年注册且在读的学生；新生为上学年未注册的学生；离校学生为本学年注册但已标记离校的学生。',
          '{year} 未返校', '本学年离校', '本学年新生'],
    'P': [('{count} 名离校',), ('{count} 名新生',), ('{year} 注册学生 {count} 名',)],
    'G': ['学生人数', None, None],
},
'zh_HK': {
    'T': ['按 Gibbon 報告的方式計算：今日學生為本學年註冊且在讀的學生；新生為上學年未註冊的學生；離校學生為本學年註冊但已標記離校的學生。',
          '{year} 未有回校', '本學年離校', '本學年新生'],
    'P': [('{count} 名離校',), ('{count} 名新生',), ('{year} 註冊學生 {count} 名',)],
    'G': ['學生人數', None, None],
},
}


if __name__ == '__main__':
    import sys
    pot = open(sys.argv[1] if len(sys.argv) > 1 else 'School Connect.pot', encoding='utf-8').read()
    for k in KEYS + PKEYS:
        assert f'msgid "{k}"' in pot.replace('\\"', '"'), ('not in pot', k)
    for L in sorted(D):
        d = D[L]
        assert len(d['T']) == len(KEYS) and len(d['P']) == len(PKEYS) and len(d['G']) == len(GKEYS), L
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
        f = open(f'{L}_final.py', encoding='utf-8').read()
        ns = {}; exec(f, ns)
        add = {k: v for k, v in zip(GKEYS, d['G']) if v is not None and ns['FINAL'].get(k) != v}
        if add:
            assert f.rstrip().endswith('}'), L
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights Enrolment (app 1.16.31)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
