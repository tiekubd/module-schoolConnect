# One-off (8 Dec 2026): for app 1.16.28 / module 1.16.28, Insights "Students"
# tab (students to watch: most absences or lates in the last 4 weeks / term).
#
# A: app-only strings, into LANG.py T (and P for the four plurals), every
#    language but en_US. The footnote names the "Left" attendance code as the
#    app shows it in that language. Plural strings pick their form from
#    {count} (days marked, days in a row, absences). Languages with three or
#    more forms, and Hebrew, use a "Label: {count}" pattern so no agreement is
#    needed, as in add_1_16_27.py.
# G: the Gibbon string "Absences" (the Absences / Lates switch), into
#    LANG_final.py FINAL. Gibbon's lt_LT says "absences from work"; he_IL,
#    ro_RO, ur_PK and zh_HK have none.
#
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    '4 Weeks',
    'Lates',
    'Last absent',
    'since {date}',
    'No students were absent in this period.',
    'No students were late in this period.',
    'A day counts as absent when the last mark that day is absent; Left counts as present. '
    'A late day is counted once, however many late marks it has. Days the school is closed are left out.',
]
PKEYS = ['Absent {absent} of {count} day ({rate})', 'Late {late} of {count} day', '{count} day in a row', '{count} absence']
GKEYS = ['Absences']


def es():
    return {
        'T': ['4 semanas', 'Tardanzas', 'Última ausencia', 'desde el {date}',
              'Ningún estudiante faltó en este período.', 'Ningún estudiante llegó tarde en este período.',
              'Un día cuenta como ausencia cuando la última marca del día es de ausencia; Retirado cuenta como presente. '
              'Un día con tardanza se cuenta una sola vez, tenga las marcas de tardanza que tenga. '
              'No se cuentan los días en que la escuela está cerrada.'],
        'P': [('Ausente {absent} de {count} día ({rate})', 'Ausente {absent} de {count} días ({rate})'),
              ('Tarde {late} de {count} día', 'Tarde {late} de {count} días'),
              ('{count} día seguido', '{count} días seguidos'),
              ('{count} ausencia', '{count} ausencias')],
        'G': ['Ausencias'],
    }


def labels(n, absent_of, late_of, in_a_row, absences):
    """Plural strings as labels, the same text for each of the n forms."""
    return [(absent_of,) * n, (late_of,) * n, (in_a_row,) * n, (absences,) * n]


D = {
'af_ZA': {
    'T': ['4 weke', 'Laatkomings', 'Laaste afwesig', 'sedert {date}',
          'Geen leerders was in hierdie tydperk afwesig nie.', 'Geen leerders was in hierdie tydperk laat nie.',
          "'n Dag tel as afwesig wanneer die laaste merk daardie dag afwesig is; Vertrek tel as aanwesig. "
          "'n Laat dag tel een keer, hoeveel laat-merke dit ook al het. Dae wanneer die skool gesluit is, word uitgelaat."],
    'P': [('Afwesig {absent} van {count} dag ({rate})', 'Afwesig {absent} van {count} dae ({rate})'),
          ('Laat {late} van {count} dag', 'Laat {late} van {count} dae'),
          ('{count} dag aaneen', '{count} dae aaneen'),
          ('{count} afwesigheid', '{count} afwesighede')],
    'G': ['Afwesighede'],
},
'ar_SA': {
    'T': ['4 أسابيع', 'التأخرات', 'آخر غياب', 'منذ {date}',
          'لم يتغيب أي طالب في هذه الفترة.', 'لم يتأخر أي طالب في هذه الفترة.',
          'يُحتسب اليوم غيابًا إذا كان آخر تسجيل فيه غيابًا، ويُحتسب «غادر» حضورًا. '
          'ويُحتسب يوم التأخر مرة واحدة مهما تعددت تسجيلات التأخر فيه. لا تُحتسب الأيام التي تكون فيها المدرسة مغلقة.'],
    'P': labels(6, 'أيام الغياب: {absent} من {count} ({rate})', 'أيام التأخر: {late} من {count}',
                'أيام غياب متتالية: {count}', 'الغيابات: {count}'),
    'G': ['الغيابات'],
},
'ca_ES': {
    'T': ['4 setmanes', 'Retards', 'Última absència', 'des del {date}',
          'Cap alumne no ha faltat en aquest període.', 'Cap alumne no ha arribat tard en aquest període.',
          "Un dia compta com a absència quan l'última marca del dia és d'absència; Sortida compta com a present. "
          "Un dia amb retard es compta una vegada, tingui les marques de retard que tingui. "
          "No es compten els dies que l'escola és tancada."],
    'P': [('Absent {absent} de {count} dia ({rate})', 'Absent {absent} de {count} dies ({rate})'),
          ('Retard {late} de {count} dia', 'Retard {late} de {count} dies'),
          ('{count} dia seguit', '{count} dies seguits'),
          ('{count} absència', '{count} absències')],
    'G': ['Absències'],
},
'de_DE': {
    'T': ['4 Wochen', 'Verspätungen', 'Zuletzt abwesend', 'seit {date}',
          'In diesem Zeitraum hat niemand gefehlt.', 'In diesem Zeitraum war niemand verspätet.',
          'Ein Tag zählt als abwesend, wenn der letzte Eintrag des Tages abwesend ist; Gegangen zählt als anwesend. '
          'Ein Tag mit Verspätung zählt einmal, egal wie viele Verspätungen eingetragen sind. '
          'Tage, an denen die Schule geschlossen ist, werden nicht berücksichtigt.'],
    'P': [('Abwesend an {absent} von {count} Tag ({rate})', 'Abwesend an {absent} von {count} Tagen ({rate})'),
          ('Verspätet an {late} von {count} Tag', 'Verspätet an {late} von {count} Tagen'),
          ('{count} Tag in Folge', '{count} Tage in Folge'),
          ('{count} Abwesenheit', '{count} Abwesenheiten')],
    'G': ['Abwesenheiten'],
},
'el_GR': {
    'T': ['4 εβδομάδες', 'Καθυστερήσεις', 'Τελευταία απουσία', 'από {date}',
          'Κανένας μαθητής δεν απουσίασε σε αυτό το διάστημα.', 'Κανένας μαθητής δεν καθυστέρησε σε αυτό το διάστημα.',
          'Μια μέρα μετράει ως απουσία όταν η τελευταία καταχώριση της μέρας είναι απουσία· η Αποχώρηση μετράει ως παρουσία. '
          'Μια μέρα καθυστέρησης μετράει μία φορά, όσες καταχωρίσεις καθυστέρησης κι αν έχει. '
          'Οι μέρες που το σχολείο είναι κλειστό δεν υπολογίζονται.'],
    'P': [('Απών {absent} από {count} μέρα ({rate})', 'Απών {absent} από {count} μέρες ({rate})'),
          ('Καθυστέρηση {late} από {count} μέρα', 'Καθυστέρηση {late} από {count} μέρες'),
          ('{count} μέρα συνεχόμενα', '{count} μέρες συνεχόμενα'),
          ('{count} απουσία', '{count} απουσίες')],
    'G': ['Απουσίες'],
},
'es_DO': es(),
'es_ES': es(),
'es_MX': es(),
'fr_FR': {
    'T': ['4 semaines', 'Retards', 'Dernière absence', 'depuis le {date}',
          'Aucun élève n’a été absent sur cette période.', 'Aucun élève n’a été en retard sur cette période.',
          'Un jour compte comme absence quand la dernière saisie du jour est une absence ; Parti compte comme présent. '
          'Un jour de retard compte une fois, quel que soit le nombre de retards saisis. '
          'Les jours où l’établissement est fermé ne sont pas comptés.'],
    'P': [('Absent {absent} sur {count} jour ({rate})', 'Absent {absent} sur {count} jours ({rate})'),
          ('En retard {late} sur {count} jour', 'En retard {late} sur {count} jours'),
          ('{count} jour d’affilée', '{count} jours d’affilée'),
          ('{count} absence', '{count} absences')],
    'G': ['Absences'],
},
'he_IL': {
    'T': ['4 שבועות', 'איחורים', 'היעדרות אחרונה', 'מאז {date}',
          'אף תלמיד לא נעדר בתקופה זו.', 'אף תלמיד לא איחר בתקופה זו.',
          'יום נחשב היעדרות כשהסימון האחרון באותו יום הוא היעדרות; יציאה נחשבת נוכחות. '
          'יום עם איחור נספר פעם אחת, גם אם יש בו כמה סימוני איחור. ימים שבית הספר סגור בהם אינם נכללים.'],
    'P': labels(2, 'ימי היעדרות: {absent} מתוך {count} ({rate})', 'ימי איחור: {late} מתוך {count}',
                'ימים ברצף: {count}', 'היעדרויות: {count}'),
    'G': ['היעדרויות'],
},
'hr_HR': {
    'T': ['4 tjedna', 'Kašnjenja', 'Zadnji izostanak', 'od {date}',
          'Nijedan učenik nije izostao u ovom razdoblju.', 'Nijedan učenik nije kasnio u ovom razdoblju.',
          'Dan se broji kao izostanak kada je zadnja oznaka tog dana izostanak; Otišao se broji kao prisutan. '
          'Dan s kašnjenjem broji se jednom, bez obzira na broj oznaka kašnjenja. Dani kada škola ne radi nisu uključeni.'],
    'P': labels(3, 'Dani izostanka: {absent} od {count} ({rate})', 'Dani kašnjenja: {late} od {count}',
                'Uzastopni dani: {count}', 'Izostanci: {count}'),
    'G': ['Izostanci'],
},
'it_IT': {
    'T': ['4 settimane', 'Ritardi', 'Ultima assenza', 'dal {date}',
          'Nessuno studente è stato assente in questo periodo.', 'Nessuno studente è arrivato in ritardo in questo periodo.',
          'Un giorno conta come assenza quando l’ultima rilevazione del giorno è un’assenza; Uscito conta come presente. '
          'Un giorno di ritardo conta una volta, qualunque sia il numero di ritardi rilevati. '
          'I giorni di chiusura della scuola non sono conteggiati.'],
    'P': [('Assente {absent} su {count} giorno ({rate})', 'Assente {absent} su {count} giorni ({rate})'),
          ('In ritardo {late} su {count} giorno', 'In ritardo {late} su {count} giorni'),
          ('{count} giorno di fila', '{count} giorni di fila'),
          ('{count} assenza', '{count} assenze')],
    'G': ['Assenze'],
},
'ja_JP': {
    'T': ['4週間', '遅刻', '最終欠席日', '{date}から',
          'この期間に欠席した生徒はいません。', 'この期間に遅刻した生徒はいません。',
          'その日の最後の記録が欠席の場合、その日を欠席として数えます。退出は出席として数えます。'
          '遅刻の記録が複数あっても、遅刻の日は1日として数えます。学校が休みの日は含みません。'],
    'P': [('欠席 {absent}日 / {count}日 ({rate})',),
          ('遅刻 {late}日 / {count}日',),
          ('{count}日連続',),
          ('欠席 {count}日',)],
    'G': ['欠席'],
},
'lt_LT': {
    'T': ['4 savaitės', 'Vėlavimai', 'Paskutinį kartą neatvyko', 'nuo {date}',
          'Šiuo laikotarpiu nė vienas mokinys nepraleido pamokų.', 'Šiuo laikotarpiu nė vienas mokinys nevėlavo.',
          'Diena laikoma praleista, kai paskutinė tos dienos žyma yra „neatvyko“; Išėjo laikoma atvykimu. '
          'Diena su vėlavimu skaičiuojama vieną kartą, kiek vėlavimo žymų ji beturėtų. Dienos, kai mokykla uždaryta, neįskaičiuojamos.'],
    'P': labels(3, 'Praleistos dienos: {absent} iš {count} ({rate})', 'Dienos su vėlavimu: {late} iš {count}',
                'Dienos iš eilės: {count}', 'Neatvykimai: {count}'),
    'G': ['Neatvykimai'],
},
'nl_NL': {
    'T': ['4 weken', 'Te laat', 'Laatst afwezig', 'sinds {date}',
          'Geen leerlingen waren afwezig in deze periode.', 'Geen leerlingen waren te laat in deze periode.',
          'Een dag telt als afwezig als de laatste registratie van die dag afwezig is; Vertrokken telt als aanwezig. '
          'Een dag met te laat komen telt één keer, hoeveel registraties te laat hij ook heeft. '
          'Dagen waarop de school gesloten is, tellen niet mee.'],
    'P': [('Afwezig {absent} van {count} dag ({rate})', 'Afwezig {absent} van {count} dagen ({rate})'),
          ('Te laat {late} van {count} dag', 'Te laat {late} van {count} dagen'),
          ('{count} dag op rij', '{count} dagen op rij'),
          ('{count} keer afwezig', '{count} keer afwezig')],
    'G': ['Afwezigheden'],
},
'pl_PL': {
    'T': ['4 tygodnie', 'Spóźnienia', 'Ostatnia nieobecność', 'od {date}',
          'W tym okresie żaden uczeń nie był nieobecny.', 'W tym okresie żaden uczeń się nie spóźnił.',
          'Dzień liczy się jako nieobecność, gdy ostatni wpis tego dnia to nieobecność; Wyjście liczy się jako obecność. '
          'Dzień ze spóźnieniem liczy się raz, niezależnie od liczby wpisów spóźnienia. Dni, w które szkoła jest zamknięta, są pomijane.'],
    'P': labels(4, 'Dni nieobecności: {absent} z {count} ({rate})', 'Dni ze spóźnieniem: {late} z {count}',
                'Dni z rzędu: {count}', 'Nieobecności: {count}'),
    'G': ['Nieobecności'],
},
'pt_BR': {
    'T': ['4 semanas', 'Atrasos', 'Última falta', 'desde {date}',
          'Nenhum aluno faltou neste período.', 'Nenhum aluno chegou atrasado neste período.',
          'Um dia conta como falta quando a última marcação do dia é de ausência; Saiu conta como presente. '
          'Um dia com atraso conta uma vez, não importa quantas marcações de atraso tenha. '
          'Os dias em que a escola está fechada não são contados.'],
    'P': [('Ausente {absent} de {count} dia ({rate})', 'Ausente {absent} de {count} dias ({rate})'),
          ('Atrasado {late} de {count} dia', 'Atrasado {late} de {count} dias'),
          ('{count} dia seguido', '{count} dias seguidos'),
          ('{count} falta', '{count} faltas')],
    'G': ['Faltas'],
},
'pt_PT': {
    'T': ['4 semanas', 'Atrasos', 'Última falta', 'desde {date}',
          'Nenhum estudante faltou neste período.', 'Nenhum estudante chegou atrasado neste período.',
          'Um dia conta como falta quando o último registo do dia é de ausência; Saiu conta como presente. '
          'Um dia com atraso conta uma vez, independentemente do número de registos de atraso. '
          'Os dias em que a escola está fechada não são contados.'],
    'P': [('Ausente {absent} de {count} dia ({rate})', 'Ausente {absent} de {count} dias ({rate})'),
          ('Atrasado {late} de {count} dia', 'Atrasado {late} de {count} dias'),
          ('{count} dia seguido', '{count} dias seguidos'),
          ('{count} falta', '{count} faltas')],
    'G': ['Faltas'],
},
'ro_RO': {
    'T': ['4 săptămâni', 'Întârzieri', 'Ultima absență', 'din {date}',
          'Niciun elev nu a absentat în această perioadă.', 'Niciun elev nu a întârziat în această perioadă.',
          'O zi contează ca absență când ultimul marcaj din acea zi este absență; Plecat contează ca prezent. '
          'O zi cu întârziere se numără o dată, oricâte marcaje de întârziere ar avea. Zilele în care școala este închisă nu se numără.'],
    'P': labels(3, 'Zile de absență: {absent} din {count} ({rate})', 'Zile cu întârziere: {late} din {count}',
                'Zile la rând: {count}', 'Absențe: {count}'),
    'G': ['Absențe'],
},
'sq_AL': {
    'T': ['4 javë', 'Vonesa', 'Mungesa e fundit', 'që nga {date}',
          'Asnjë nxënës nuk ka munguar në këtë periudhë.', 'Asnjë nxënës nuk ka ardhur me vonesë në këtë periudhë.',
          'Një ditë llogaritet mungesë kur shënimi i fundit i asaj dite është mungesë; Larguar llogaritet si i pranishëm. '
          'Një ditë me vonesë llogaritet një herë, sado shënime vonese të ketë. Ditët kur shkolla është e mbyllur nuk llogariten.'],
    'P': [('Mungon {absent} nga {count} ditë ({rate})', 'Mungon {absent} nga {count} ditë ({rate})'),
          ('Me vonesë {late} nga {count} ditë', 'Me vonesë {late} nga {count} ditë'),
          ('{count} ditë rresht', '{count} ditë rresht'),
          ('{count} mungesë', '{count} mungesa')],
    'G': ['Mungesa'],
},
'th_TH': {
    'T': ['4 สัปดาห์', 'มาสาย', 'ขาดเรียนล่าสุด', 'ตั้งแต่ {date}',
          'ไม่มีนักเรียนขาดเรียนในช่วงนี้', 'ไม่มีนักเรียนมาสายในช่วงนี้',
          'วันหนึ่งนับเป็นขาดเรียนเมื่อการบันทึกล่าสุดของวันนั้นเป็นขาดเรียน ส่วน ออก นับเป็นมาเรียน '
          'วันที่มาสายนับเพียงครั้งเดียว ไม่ว่าจะมีการบันทึกมาสายกี่ครั้ง ไม่นับวันที่โรงเรียนปิด'],
    'P': [('ขาดเรียน {absent} จาก {count} วัน ({rate})',),
          ('มาสาย {late} จาก {count} วัน',),
          ('ติดต่อกัน {count} วัน',),
          ('ขาดเรียน {count} ครั้ง',)],
    'G': ['ขาดเรียน'],
},
'tr_TR': {
    'T': ['4 hafta', 'Geç kalmalar', 'Son devamsızlık', '{date} tarihinden beri',
          'Bu dönemde devamsızlık yapan öğrenci yok.', 'Bu dönemde geç kalan öğrenci yok.',
          'Günün son kaydı devamsız ise o gün devamsız sayılır; Ayrıldı mevcut sayılır. '
          'Geç kalınan bir gün, kaç geç kalma kaydı olursa olsun bir kez sayılır. Okulun kapalı olduğu günler sayılmaz.'],
    'P': [('{count} günün {absent} günü devamsız ({rate})', '{count} günün {absent} günü devamsız ({rate})'),
          ('{count} günün {late} günü geç', '{count} günün {late} günü geç'),
          ('Üst üste {count} gün', 'Üst üste {count} gün'),
          ('{count} devamsızlık', '{count} devamsızlık')],
    'G': ['Devamsızlıklar'],
},
'uk_UA': {
    'T': ['4 тижні', 'Запізнення', 'Остання відсутність', 'з {date}',
          'У цей період жоден учень не був відсутній.', 'У цей період жоден учень не запізнювався.',
          'День вважається пропущеним, якщо останнє позначення за цей день — відсутність; Вибуття вважається присутністю. '
          'День із запізненням рахується один раз, скільки б позначень запізнення він не мав. Дні, коли школа зачинена, не враховуються.'],
    'P': labels(4, 'Дні відсутності: {absent} з {count} ({rate})', 'Дні із запізненням: {late} з {count}',
                'Днів поспіль: {count}', 'Пропуски: {count}'),
    'G': ['Пропуски'],
},
'ur_PK': {
    'T': ['4 ہفتے', 'تاخیر', 'آخری غیر حاضری', '{date} سے',
          'اس مدت میں کوئی طالب علم غیر حاضر نہیں رہا۔', 'اس مدت میں کوئی طالب علم دیر سے نہیں آیا۔',
          'اگر کسی دن کا آخری اندراج غیر حاضر ہو تو وہ دن غیر حاضری شمار ہوتا ہے؛ چلا گیا حاضر شمار ہوتا ہے۔ '
          'تاخیر والا دن ایک ہی بار گنا جاتا ہے، چاہے اس میں تاخیر کے کتنے ہی اندراج ہوں۔ اسکول بند ہونے کے دن شامل نہیں کیے جاتے۔'],
    'P': [('{count} دن میں سے {absent} دن غیر حاضر ({rate})', '{count} دنوں میں سے {absent} دن غیر حاضر ({rate})'),
          ('{count} دن میں سے {late} دن تاخیر', '{count} دنوں میں سے {late} دن تاخیر'),
          ('مسلسل {count} دن', 'مسلسل {count} دن'),
          ('{count} غیر حاضری', '{count} غیر حاضریاں')],
    'G': ['غیر حاضریاں'],
},
'vi_VN': {
    'T': ['4 tuần', 'Đi muộn', 'Vắng gần nhất', 'từ {date}',
          'Không có học sinh nào vắng mặt trong khoảng thời gian này.', 'Không có học sinh nào đi muộn trong khoảng thời gian này.',
          'Một ngày được tính là vắng khi lần đánh dấu cuối cùng trong ngày là vắng; Rời trường được tính là có mặt. '
          'Một ngày đi muộn chỉ tính một lần, dù có bao nhiêu lần đánh dấu đi muộn. Không tính những ngày trường nghỉ.'],
    'P': [('Vắng {absent}/{count} ngày ({rate})',),
          ('Đi muộn {late}/{count} ngày',),
          ('{count} ngày liên tiếp',),
          ('{count} lần vắng',)],
    'G': ['Vắng mặt'],
},
'zh_CN': {
    'T': ['4 周', '迟到', '最近缺勤', '自 {date} 起',
          '这段时间没有学生缺勤。', '这段时间没有学生迟到。',
          '当天最后一次记录为缺勤时，该日计为缺勤；离校计为出勤。迟到的日子只计一次，无论有几条迟到记录。学校关闭的日子不计入。'],
    'P': [('缺勤 {absent}/{count} 天（{rate}）',),
          ('迟到 {late}/{count} 天',),
          ('连续 {count} 天',),
          ('缺勤 {count} 次',)],
    'G': ['缺勤'],
},
'zh_HK': {
    'T': ['4 週', '遲到', '最近缺席', '自 {date} 起',
          '這段期間沒有學生缺席。', '這段期間沒有學生遲到。',
          '當天最後一次紀錄為缺席時，該日計為缺席；離校計為出席。遲到的日子只計算一次，無論有幾條遲到紀錄。學校關閉的日子不計算在內。'],
    'P': [('缺席 {absent}/{count} 天（{rate}）',),
          ('遲到 {late}/{count} 天',),
          ('連續 {count} 天',),
          ('缺席 {count} 次',)],
    'G': ['缺席'],
},
}

if __name__ == '__main__':
    for L in sorted(D):
        d = D[L]
        assert len(d['T']) == len(KEYS) and len(d['P']) == len(PKEYS) and len(d['G']) == len(GKEYS), L
        # A: app-only strings into LANG.py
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
        # G: Gibbon strings into LANG_final.py FINAL, as the app should show them
        f = open(f'{L}_final.py', encoding='utf-8').read()
        ns = {}; exec(f, ns)
        add = {k: v for k, v in zip(GKEYS, d['G']) if ns['FINAL'].get(k) != v}
        if add:
            assert f.rstrip().endswith('}'), L
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights Students (app 1.16.28)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
