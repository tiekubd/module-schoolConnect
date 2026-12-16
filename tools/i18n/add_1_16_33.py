# One-off (15 Dec 2026): for app 1.16.34 / module 1.16.33, Insights "Admissions" tab
# (applications by status, year group applied for, month received and milestone).
#
# A: app-only strings, into LANG.py T (and P for the three plurals), every language
#    but en_US. Languages with 3+ plural forms and Hebrew/Arabic use "Label: {count}".
# G: Gibbon strings now used by the app (application statuses, Milestones), set in
#    LANG_final.py FINAL only where Gibbon's is wrong or unsuited: fr Pending "En cours
#    de traitement" / Milestones untranslated; it "in attesa di"; ja Accepted 認証
#    (authenticated), Withdrawn 退学 (dropped out); pl Pending = an invoice status;
#    he Withdrawn מסולסל (curly); tr Withdrawn "repealed"; th Withdrawn "impeachment";
#    ur Pending "arrears"; zh_HK Withdrawn 推出 ("launch"); sq trailing spaces;
#    hr/th Milestones missing or untranslated. pt_BR: Enrolment -> "Número de alunos"
#    so the Enrolment and Admissions tabs aren't "Matrícula"/"Matrículas".
#    None = keep Gibbon's.
#
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    "Counted as in Gibbon's Manage Applications: applications for this school year, by the year they apply for, "
    "or the year they were received in when none was chosen. Applications started but not submitted are only counted.",
    'No applications for this school year yet.',
    'No year group',
    'Received each month',
]
PKEYS = [
    '{count} application',
    '{count} more started but not submitted',
    'Ticked on {count} open application (Pending or Waiting List)',
]
GKEYS = ['Pending', 'Waiting List', 'Accepted', 'Rejected', 'Withdrawn', 'Milestones', 'Enrolment']
N = [None] * 7


def labels(n, *texts):
    return [(t,) * n for t in texts]


def g(**kw):
    m = {'Pending': 0, 'WaitingList': 1, 'Accepted': 2, 'Rejected': 3, 'Withdrawn': 4, 'Milestones': 5, 'Enrolment': 6}
    out = [None] * 7
    for k, v in kw.items():
        out[m[k]] = v
    return out


def es():
    return {
        'T': ['Contado como en «Gestionar solicitudes» de Gibbon: solicitudes para este año escolar, según el año al que postulan, '
              'o el año en que se recibieron si no se eligió ninguno. Las solicitudes iniciadas pero no enviadas solo se cuentan.',
              'Aún no hay solicitudes para este año escolar.', 'Sin nivel', 'Recibidas cada mes'],
        'P': [('{count} solicitud', '{count} solicitudes'),
              ('{count} más iniciada pero no enviada', '{count} más iniciadas pero no enviadas'),
              ('Marcado en {count} solicitud abierta (pendiente o en lista de espera)',
               'Marcado en {count} solicitudes abiertas (pendientes o en lista de espera)')],
        'G': N,
    }


D = {
'af_ZA': {
    'T': ['Getel soos in Gibbon se Bestuur Aansoeke: aansoeke vir hierdie skooljaar, volgens die jaar waarvoor hulle aansoek doen, '
          'of die jaar waarin hulle ontvang is as geen gekies is nie. Aansoeke wat begin maar nie ingedien is nie, word slegs getel.',
          'Nog geen aansoeke vir hierdie skooljaar nie.', 'Geen jaargroep', 'Elke maand ontvang'],
    'P': [('{count} aansoek', '{count} aansoeke'),
          ('nog {count} begin maar nie ingedien nie', 'nog {count} begin maar nie ingedien nie'),
          ('Gemerk op {count} oop aansoek (Hangende of Waglys)', 'Gemerk op {count} oop aansoeke (Hangende of Waglys)')],
    'G': N,
},
'ar_SA': {
    'T': ['محسوبة كما في صفحة إدارة الطلبات في Gibbon: طلبات هذا العام الدراسي، حسب العام الذي يُتقدَّم إليه، أو العام الذي استُلمت فيه إن لم يُحدَّد عام. '
          'الطلبات التي بدأت ولم تُرسَل تُعَدّ فقط.',
          'لا توجد طلبات لهذا العام الدراسي بعد.', 'دون صف دراسي', 'المستلمة كل شهر'],
    'P': labels(6, 'الطلبات: {count}', 'بدأت ولم تُرسَل: {count}', 'محدد في الطلبات المفتوحة (معلق أو قائمة الانتظار): {count}'),
    'G': g(Milestones='المراحل'),
},
'ca_ES': {
    'T': ["Comptat com a «Gestiona les sol·licituds» de Gibbon: sol·licituds per a aquest curs, segons el curs al qual opten, "
          "o el curs en què es van rebre si no se'n va triar cap. Les sol·licituds començades però no enviades només es compten.",
          'Encara no hi ha sol·licituds per a aquest curs.', 'Sense nivell', 'Rebudes cada mes'],
    'P': [('{count} sol·licitud', '{count} sol·licituds'),
          ('{count} més començada però no enviada', '{count} més començades però no enviades'),
          ("Marcada en {count} sol·licitud oberta (pendent o en llista d'espera)",
           "Marcada en {count} sol·licituds obertes (pendents o en llista d'espera)")],
    'G': N,
},
'de_DE': {
    'T': ['Gezählt wie in Gibbons „Bewerbungen verwalten“: Bewerbungen für dieses Schuljahr, nach dem Schuljahr, für das sie sich bewerben, '
          'oder dem Schuljahr ihres Eingangs, wenn keines gewählt wurde. Begonnene, aber nicht abgeschickte Bewerbungen werden nur gezählt.',
          'Noch keine Bewerbungen für dieses Schuljahr.', 'Keine Jahrgangsstufe', 'Eingang pro Monat'],
    'P': [('{count} Bewerbung', '{count} Bewerbungen'),
          ('{count} weitere begonnen, aber nicht abgeschickt', '{count} weitere begonnen, aber nicht abgeschickt'),
          ('Abgehakt bei {count} offenen Bewerbung (ausstehend oder Warteliste)',
           'Abgehakt bei {count} offenen Bewerbungen (ausstehend oder Warteliste)')],
    'G': N,
},
'el_GR': {
    'T': ['Μετρημένες όπως στη «Διαχείριση αιτήσεων» του Gibbon: αιτήσεις για αυτό το σχολικό έτος, με βάση το έτος για το οποίο υποβάλλονται '
          'ή το έτος παραλαβής τους, αν δεν επιλέχθηκε έτος. Οι αιτήσεις που ξεκίνησαν αλλά δεν υποβλήθηκαν απλώς μετρώνται.',
          'Δεν υπάρχουν ακόμη αιτήσεις για αυτό το σχολικό έτος.', 'Χωρίς τάξη', 'Παραλαβές ανά μήνα'],
    'P': [('{count} αίτηση', '{count} αιτήσεις'),
          ('{count} ακόμη ξεκίνησε αλλά δεν υποβλήθηκε', '{count} ακόμη ξεκίνησαν αλλά δεν υποβλήθηκαν'),
          ('Επιλεγμένο σε {count} ανοιχτή αίτηση (σε εκκρεμότητα ή σε λίστα αναμονής)',
           'Επιλεγμένο σε {count} ανοιχτές αιτήσεις (σε εκκρεμότητα ή σε λίστα αναμονής)')],
    'G': g(Accepted='Εγκρίθηκε', Milestones='Ορόσημα'),
},
'es_DO': es(), 'es_ES': es(), 'es_MX': es(),
'fr_FR': {
    'T': ["Compté comme dans « Gérer les candidatures » de Gibbon : candidatures pour cette année scolaire, selon l'année visée, "
          "ou l'année de réception si aucune n'a été choisie. Les candidatures commencées mais non envoyées sont seulement comptées.",
          "Aucune candidature pour cette année scolaire pour l'instant.", 'Sans niveau', 'Reçues chaque mois'],
    'P': [('{count} candidature', '{count} candidatures'),
          ('{count} autre commencée mais non envoyée', '{count} autres commencées mais non envoyées'),
          ("Cochée sur {count} candidature ouverte (en attente ou liste d'attente)",
           "Cochée sur {count} candidatures ouvertes (en attente ou liste d'attente)")],
    'G': g(Pending='En attente', Milestones='Étapes'),
},
'he_IL': {
    'T': ['נספר כמו בדף "ניהול בקשות" של Gibbon: בקשות לשנת הלימודים הזו, לפי השנה שאליה מגישים, או לפי השנה שבה התקבלו אם לא נבחרה שנה. '
          'בקשות שהתחילו ולא נשלחו רק נספרות.',
          'אין עדיין בקשות לשנת הלימודים הזו.', 'ללא שכבה', 'התקבלו בכל חודש'],
    'P': labels(2, 'בקשות: {count}', 'התחילו ולא נשלחו: {count}', 'מסומן בבקשות פתוחות (בהמתנה או ברשימת המתנה): {count}'),
    'G': g(Withdrawn='בוטל'),
},
'hr_HR': {
    'T': ['Brojano kao u Gibbonovom „Upravljanju prijavama”: prijave za ovu školsku godinu, prema godini za koju se prijavljuju '
          'ili godini kad su zaprimljene ako godina nije odabrana. Prijave započete, ali ne poslane samo se broje.',
          'Još nema prijava za ovu školsku godinu.', 'Bez razreda', 'Zaprimljeno po mjesecima'],
    'P': labels(3, 'Prijave: {count}', 'Započete, a ne poslane: {count}',
                'Označeno na otvorenim prijavama (na čekanju ili lista čekanja): {count}'),
    'G': g(Milestones='Prekretnice'),
},
'it_IT': {
    'T': ["Contate come in «Gestisci domande» di Gibbon: domande per questo anno scolastico, in base all'anno per cui si candidano, "
          "o all'anno in cui sono state ricevute se non ne è stato scelto uno. Le domande iniziate ma non inviate sono solo contate.",
          'Ancora nessuna domanda per questo anno scolastico.', 'Nessuna classe', 'Ricevute ogni mese'],
    'P': [('{count} domanda', '{count} domande'),
          ('altra {count} iniziata ma non inviata', 'altre {count} iniziate ma non inviate'),
          ("Spuntata su {count} domanda aperta (in attesa o lista d'attesa)",
           "Spuntata su {count} domande aperte (in attesa o lista d'attesa)")],
    'G': g(Pending='In attesa', Milestones='Tappe'),
},
'ja_JP': {
    'T': ['Gibbonの「出願の管理」と同じ数え方です：この学年度の出願（出願先の学年度、未選択の場合は受付日の学年度）。'
          '開始したが未提出の出願は件数のみ表示します。',
          'この学年度の出願はまだありません。', '学年なし', '月別の受付数'],
    'P': [('出願 {count}件',), ('ほかに開始・未提出 {count}件',), ('未決の出願 {count}件（審査中・補欠）のうち',)],
    'G': g(Pending='審査中', WaitingList='補欠', Accepted='合格', Rejected='不合格', Withdrawn='辞退'),
},
'lt_LT': {
    'T': ['Skaičiuojama kaip Gibbon „Tvarkyti prašymus“: prašymai šiems mokslo metams pagal metus, į kuriuos teikiama, '
          'arba metus, kuriais gauti, jei metai nepasirinkti. Pradėti, bet nepateikti prašymai tik suskaičiuojami.',
          'Šiems mokslo metams prašymų dar nėra.', 'Be klasės', 'Gauta kiekvieną mėnesį'],
    'P': labels(3, 'Prašymai: {count}', 'Pradėti, bet nepateikti: {count}',
                'Pažymėta atviruose prašymuose (laukiama arba laukiančiųjų sąraše): {count}'),
    'G': N,
},
'nl_NL': {
    'T': ['Geteld zoals in Gibbons ‘Aanmeldingen beheren’: aanmeldingen voor dit schooljaar, volgens het schooljaar waarvoor ze zich aanmelden, '
          'of het schooljaar waarin ze zijn ontvangen als er geen is gekozen. Begonnen maar niet ingediende aanmeldingen worden alleen geteld.',
          'Nog geen aanmeldingen voor dit schooljaar.', 'Geen jaargroep', 'Ontvangen per maand'],
    'P': [('{count} aanmelding', '{count} aanmeldingen'),
          ('nog {count} begonnen maar niet ingediend', 'nog {count} begonnen maar niet ingediend'),
          ('Aangevinkt bij {count} open aanmelding (in behandeling of wachtlijst)',
           'Aangevinkt bij {count} open aanmeldingen (in behandeling of wachtlijst)')],
    'G': N,
},
'pl_PL': {
    'T': ['Liczone jak w „Zarządzaj wnioskami” w Gibbonie: wnioski na ten rok szkolny, według roku, na który są składane, '
          'lub roku ich wpłynięcia, jeśli rok nie został wybrany. Wnioski rozpoczęte, ale niewysłane są tylko liczone.',
          'Brak jeszcze wniosków na ten rok szkolny.', 'Bez klasy', 'Wpłynęło w każdym miesiącu'],
    'P': labels(4, 'Wnioski: {count}', 'Rozpoczęte, niewysłane: {count}',
                'Zaznaczone w otwartych wnioskach (oczekujące lub lista oczekujących): {count}'),
    'G': g(Pending='Oczekujące'),
},
'pt_BR': {
    'T': ['Contado como em "Gerenciar inscrições" do Gibbon: inscrições para este ano letivo, pelo ano ao qual se candidatam, '
          'ou pelo ano em que foram recebidas se nenhum foi escolhido. Inscrições iniciadas mas não enviadas são apenas contadas.',
          'Ainda não há inscrições para este ano letivo.', 'Sem série', 'Recebidas por mês'],
    'P': [('{count} inscrição', '{count} inscrições'),
          ('mais {count} iniciada mas não enviada', 'mais {count} iniciadas mas não enviadas'),
          ('Marcado em {count} inscrição aberta (pendente ou lista de espera)',
           'Marcado em {count} inscrições abertas (pendentes ou lista de espera)')],
    'G': g(Milestones='Etapas', Enrolment='Número de alunos'),
},
'pt_PT': {
    'T': ['Contado como em «Gerir candidaturas» do Gibbon: candidaturas para este ano letivo, pelo ano a que se candidatam, '
          'ou pelo ano em que foram recebidas se nenhum foi escolhido. As candidaturas iniciadas mas não submetidas são apenas contadas.',
          'Ainda não há candidaturas para este ano letivo.', 'Sem ano de escolaridade', 'Recebidas por mês'],
    'P': [('{count} candidatura', '{count} candidaturas'),
          ('mais {count} iniciada mas não submetida', 'mais {count} iniciadas mas não submetidas'),
          ('Assinalado em {count} candidatura aberta (pendente ou lista de espera)',
           'Assinalado em {count} candidaturas abertas (pendentes ou lista de espera)')],
    'G': N,
},
'ro_RO': {
    'T': ['Numărate ca în „Gestionare cereri” din Gibbon: cereri pentru acest an școlar, după anul pentru care se aplică '
          'sau anul în care au fost primite, dacă nu s-a ales niciunul. Cererile începute, dar netrimise sunt doar numărate.',
          'Încă nu există cereri pentru acest an școlar.', 'Fără clasă', 'Primite în fiecare lună'],
    'P': labels(3, 'Cereri: {count}', 'Începute, dar netrimise: {count}',
                'Bifate în cererile deschise (în așteptare sau listă de așteptare): {count}'),
    'G': g(Withdrawn='Retrase'),
},
'sq_AL': {
    'T': ['Numëruar si te «Menaxho aplikimet» e Gibbon: aplikimet për këtë vit shkollor, sipas vitit për të cilin aplikojnë, '
          'ose vitit kur u morën nëse nuk u zgjodh asnjë. Aplikimet e nisura por të padërguara vetëm numërohen.',
          'Ende nuk ka aplikime për këtë vit shkollor.', 'Pa klasë', 'Të marra çdo muaj'],
    'P': [('{count} aplikim', '{count} aplikime'),
          ('edhe {count} i nisur por i padërguar', 'edhe {count} të nisura por të padërguara'),
          ('Shënuar në {count} aplikim të hapur (në pritje ose në listën e pritjes)',
           'Shënuar në {count} aplikime të hapura (në pritje ose në listën e pritjes)')],
    'G': g(Pending='Në pritje', WaitingList='Lista e pritjes', Accepted='Pranuar', Rejected='Refuzuar',
           Withdrawn='Tërhequr', Milestones='Arritjet'),
},
'th_TH': {
    'T': ['นับแบบเดียวกับหน้า "จัดการใบสมัคร" ของ Gibbon: ใบสมัครสำหรับปีการศึกษานี้ ตามปีที่สมัคร หรือปีที่ได้รับหากไม่ได้เลือกปี '
          'ใบสมัครที่เริ่มแต่ยังไม่ส่งจะนับไว้เท่านั้น',
          'ยังไม่มีใบสมัครสำหรับปีการศึกษานี้', 'ไม่ระบุระดับชั้น', 'ได้รับในแต่ละเดือน'],
    'P': [('ใบสมัคร {count} ฉบับ',), ('เริ่มแต่ยังไม่ส่งอีก {count} ฉบับ',),
          ('จากใบสมัครที่ยังเปิดอยู่ {count} ฉบับ (รอดำเนินการหรือรายการรอ)',)],
    'G': g(Withdrawn='ถอนตัว', Milestones='ขั้นตอนสำคัญ'),
},
'tr_TR': {
    'T': ["Gibbon'daki “Başvuruları Yönet” gibi sayılır: bu öğretim yılı için başvurular, başvurulan yıla göre "
          "ya da yıl seçilmediyse alındıkları yıla göre. Başlanmış ama gönderilmemiş başvurular yalnızca sayılır.",
          'Bu öğretim yılı için henüz başvuru yok.', 'Sınıf seviyesi yok', 'Aylık alınan'],
    'P': [('{count} başvuru', '{count} başvuru'),
          ('{count} tane daha başlanmış ama gönderilmemiş', '{count} tane daha başlanmış ama gönderilmemiş'),
          ('{count} açık başvuruda işaretli (beklemede veya bekleme listesinde)',
           '{count} açık başvuruda işaretli (beklemede veya bekleme listesinde)')],
    'G': g(Withdrawn='Geri Çekildi'),
},
'uk_UA': {
    'T': ['Пораховано як у «Керуванні заявами» Gibbon: заяви на цей навчальний рік за роком, на який подають, '
          'або за роком отримання, якщо рік не вибрано. Розпочаті, але не надіслані заяви лише враховуються.',
          'Ще немає заяв на цей навчальний рік.', 'Без класу', 'Отримано щомісяця'],
    'P': labels(4, 'Заяви: {count}', 'Розпочаті, не надіслані: {count}',
                'Позначено у відкритих заявах (очікують або в листі очікування): {count}'),
    'G': g(Withdrawn='Відкликано'),
},
'ur_PK': {
    'T': ['Gibbon کے "درخواستوں کا انتظام" کی طرح شمار: اس تعلیمی سال کی درخواستیں، جس سال کے لیے درخواست دی گئی، '
          'یا اگر کوئی سال منتخب نہ ہو تو جس سال موصول ہوئیں۔ شروع کی گئی مگر جمع نہ کرائی گئی درخواستیں صرف گنی جاتی ہیں۔',
          'اس تعلیمی سال کے لیے ابھی کوئی درخواست نہیں۔', 'کوئی جماعت نہیں', 'ہر ماہ موصول'],
    'P': [('{count} درخواست', '{count} درخواستیں'),
          ('مزید {count} شروع کی گئی مگر جمع نہیں ہوئی', 'مزید {count} شروع کی گئیں مگر جمع نہیں ہوئیں'),
          ('{count} کھلی درخواست پر نشان لگا (زیر التواء یا انتظار کی فہرست)',
           '{count} کھلی درخواستوں پر نشان لگا (زیر التواء یا انتظار کی فہرست)')],
    'G': g(Pending='زیر التواء'),
},
'vi_VN': {
    'T': ['Đếm như trang "Quản lý hồ sơ" của Gibbon: hồ sơ cho năm học này, theo năm học đăng ký, '
          'hoặc năm nhận hồ sơ nếu không chọn năm. Hồ sơ đã bắt đầu nhưng chưa nộp chỉ được đếm.',
          'Chưa có hồ sơ cho năm học này.', 'Không có khối lớp', 'Nhận theo tháng'],
    'P': [('{count} hồ sơ',), ('thêm {count} hồ sơ đã bắt đầu nhưng chưa nộp',),
          ('Đã đánh dấu trên {count} hồ sơ đang mở (đang chờ hoặc danh sách chờ)',)],
    'G': g(Pending='Đang chờ', Withdrawn='Rút hồ sơ'),
},
'zh_CN': {
    'T': ['按 Gibbon“管理申请”的方式统计：本学年的申请，按申请就读的学年；未选择学年的，按收到申请的学年。已开始但未提交的申请只计数。',
          '本学年暂无申请。', '未选年级', '每月收到'],
    'P': [('{count} 份申请',), ('另有 {count} 份已开始但未提交',), ('在 {count} 份未结申请中勾选（待处理或候补名单）',)],
    'G': g(Accepted='已录取', Rejected='未录取', Withdrawn='已撤回'),
},
'zh_HK': {
    'T': ['按 Gibbon「管理申請」的方式統計：本學年的申請，按申請就讀的學年；未選學年的，按收到申請的學年。已開始但未提交的申請只計數。',
          '本學年暫無申請。', '未選年級', '每月收到'],
    'P': [('{count} 份申請',), ('另有 {count} 份已開始但未提交',), ('在 {count} 份未完成申請中勾選（待處理或候補名單）',)],
    'G': g(Pending='待處理', WaitingList='候補名單', Accepted='已取錄', Rejected='不取錄', Withdrawn='已撤回'),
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
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights Admissions (app 1.16.34)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
