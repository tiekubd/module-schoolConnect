# One-off (7 Dec 2026): for app 1.16.27 / module 1.16.27, the Insights screen
# (attendance charts for staff: registers taken, the day's attendance by year
# group, weekly trends).
#
# A: app-only strings, into LANG.py T (and P for the two plurals), every
#    language but en_US (English fallback; make_en_US.py handles its words).
#    Terms follow each language's earlier choices: register / taken / not
#    taken as in "Other Registers", "Taken" and "Not Taken"; class as in
#    "Classes"; student as in "{count} student"; the user is addressed as in
#    "You do not have access to this action."
#    Plurals: languages with three or more forms, and Hebrew, use the
#    "Label: {count}" pattern so no agreement is needed.
# G: Gibbon strings the app now uses ("Form Groups", "Year Groups", "Tutors",
#    "Students Not Present"), into LANG_final.py FINAL, matching the singular
#    terms the app already shows. Gibbon's own files are often off here
#    (fr "Groupes-repères", pt_PT "Estudantes", zh_HK 學生不在, ja
#    フォームグループ), so every language sets all four.
#
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    'Insights',
    'Registers',
    'Trends',
    'Registers taken',
    '{taken} of {total}',
    'Not marked',
    'Attendance taken',
    'Attendance not taken',
    'Attendance rate',
    'Average',
    'Latest week',
    'Whole School',
    'Try Again',
    'Could not load Insights',
    "You don't have access to Insights.",
    'No classes are timetabled on this day.',
    'No attendance has been recorded in this period yet.',
    'From class registers: each lesson counts once.',
    'Weekly attendance rate: present out of students marked present or absent. Days the school is closed are left out.',
]
PKEYS = ['{count} not taken', '{count} student in registers not taken']
GKEYS = ['Form Groups', 'Year Groups', 'Tutors', 'Students Not Present']

def es(form_groups, year_groups):
    return {
        'T': ['Estadísticas', 'Registros', 'Tendencias', 'Registros tomados', '{taken} de {total}', 'Sin marcar',
              'Asistencia tomada', 'Asistencia no tomada', 'Tasa de asistencia', 'Promedio', 'Última semana',
              'Toda la escuela', 'Intentar de nuevo', 'No se pudieron cargar las estadísticas',
              'Usted no tiene acceso a las estadísticas.', 'No hay clases en el horario este día.',
              'Aún no se ha registrado asistencia en este período.',
              'De la asistencia de las clases: cada sesión cuenta una vez.',
              'Tasa de asistencia semanal: presentes sobre los estudiantes marcados como presentes o ausentes. '
              'No se cuentan los días en que la escuela está cerrada.'],
        'P': [('{count} no tomado', '{count} no tomados'),
              ('{count} estudiante en registros no tomados', '{count} estudiantes en registros no tomados')],
        'G': [form_groups, year_groups, 'Tutores', 'Estudiantes no presentes'],
    }

D = {
'af_ZA': {
    'T': ['Insigte', 'Registers', 'Tendense', 'Registers geneem', '{taken} van {total}', 'Nie gemerk nie',
          'Bywoning geneem', 'Bywoning nie geneem nie', 'Bywoningskoers', 'Gemiddeld', 'Jongste week',
          'Hele skool', 'Probeer weer', 'Kon nie insigte laai nie', 'Jy het nie toegang tot Insigte nie.',
          'Geen klasse is op hierdie dag op die rooster nie.',
          'Nog geen bywoning is in hierdie tydperk aangeteken nie.',
          'Uit klasregisters: elke les tel een keer.',
          'Weeklikse bywoningskoers: aanwesig uit leerders wat as aanwesig of afwesig gemerk is. '
          'Dae wanneer die skool gesluit is, word uitgelaat.'],
    'P': [('{count} nie geneem nie', '{count} nie geneem nie'),
          ('{count} leerder in registers wat nie geneem is nie', '{count} leerders in registers wat nie geneem is nie')],
    'G': ['Registerklasse', 'Grade', 'Registeronderwysers', 'Leerders nie teenwoordig nie'],
},
'ar_SA': {
    'T': ['رؤى', 'السجلات', 'الاتجاهات', 'سجلات الحضور المُسجَّلة', '{taken} من {total}', 'لم يُسجَّل بعد',
          'تم تسجيل الحضور', 'لم يُسجَّل الحضور', 'نسبة الحضور', 'المتوسط', 'آخر أسبوع',
          'المدرسة كلها', 'حاول مرة أخرى', 'تعذّر تحميل الرؤى', 'ليس لديك إذن الوصول إلى الرؤى.',
          'لا توجد شعب مجدولة في هذا اليوم.', 'لم يُسجَّل أي حضور في هذه الفترة بعد.',
          'من سجلات حضور الشعب: تُحتسب كل حصة مرة واحدة.',
          'نسبة الحضور الأسبوعية: الحاضرون من بين الطلاب المسجلين حاضرين أو غائبين. '
          'تُستثنى الأيام التي تكون فيها المدرسة مغلقة.'],
    'P': [('غير مُسجَّل: {count}',) * 6,
          ('الطلاب في سجلات غير مُسجَّلة: {count}',) * 6],
    'G': ['الصفوف الدراسية', 'المراحل الدراسية', 'رواد الفصول', 'الطلاب غير الحاضرين'],
},
'ca_ES': {
    'T': ['Estadístiques', 'Llistes', 'Tendències', 'Llistes passades', '{taken} de {total}', 'Sense marcar',
          "S'ha passat llista", "No s'ha passat llista", "Taxa d'assistència", 'Mitjana', 'Darrera setmana',
          "Tota l'escola", 'Torneu-ho a provar', "No s'han pogut carregar les estadístiques",
          'No teniu accés a les estadístiques.', "No hi ha classes a l'horari aquest dia.",
          "Encara no s'ha registrat cap assistència en aquest període.",
          'De les llistes de classe: cada sessió compta una vegada.',
          "Taxa d'assistència setmanal: presents respecte dels alumnes marcats com a presents o absents. "
          "No es compten els dies que l'escola és tancada."],
    'P': [('{count} no passada', '{count} no passades'),
          ('{count} alumne en llistes no passades', '{count} alumnes en llistes no passades')],
    'G': ['Grups classe', 'Nivells', 'Tutors', 'Alumnes no presents'],
},
'de_DE': {
    'T': ['Auswertungen', 'Anwesenheitslisten', 'Trends', 'Erfasste Anwesenheitslisten', '{taken} von {total}',
          'Ohne Eintrag', 'Anwesenheit erfasst', 'Anwesenheit nicht erfasst', 'Anwesenheitsquote', 'Durchschnitt',
          'Letzte Woche', 'Ganze Schule', 'Erneut versuchen', 'Auswertungen konnten nicht geladen werden',
          'Sie haben keinen Zugriff auf Auswertungen.', 'An diesem Tag stehen keine Lerngruppen im Stundenplan.',
          'In diesem Zeitraum wurde noch keine Anwesenheit erfasst.',
          'Aus Lerngruppen-Anwesenheitslisten: Jede Stunde zählt einmal.',
          'Wöchentliche Anwesenheitsquote: Anwesende unter den als anwesend oder abwesend erfassten Schüler/innen. '
          'Tage, an denen die Schule geschlossen ist, werden nicht gezählt.'],
    'P': [('{count} nicht erfasst', '{count} nicht erfasst'),
          ('{count} Schüler/in in nicht erfassten Listen', '{count} Schüler/innen in nicht erfassten Listen')],
    'G': ['Klassen', 'Jahrgangsstufen', 'Klassenlehrer/innen', 'Nicht anwesende Schüler/innen'],
},
'el_GR': {
    'T': ['Στατιστικά', 'Παρουσιολόγια', 'Τάσεις', 'Παρουσιολόγια που συμπληρώθηκαν', '{taken} από {total}',
          'Χωρίς σήμανση', 'Ελήφθησαν παρουσίες', 'Δεν ελήφθησαν παρουσίες', 'Ποσοστό παρουσίας', 'Μέσος όρος',
          'Τελευταία εβδομάδα', 'Όλο το σχολείο', 'Δοκιμάστε ξανά', 'Δεν ήταν δυνατή η φόρτωση των στατιστικών',
          'Δεν έχετε πρόσβαση στα Στατιστικά.',
          'Δεν υπάρχουν ομάδες μαθημάτων στο ωρολόγιο πρόγραμμα αυτή την ημέρα.',
          'Δεν έχουν καταγραφεί ακόμη παρουσίες σε αυτή την περίοδο.',
          'Από παρουσιολόγια ομάδων μαθημάτων: κάθε μάθημα μετράει μία φορά.',
          'Εβδομαδιαίο ποσοστό παρουσίας: παρόντες ως προς τους μαθητές που σημειώθηκαν παρόντες ή απόντες. '
          'Οι ημέρες που το σχολείο είναι κλειστό δεν υπολογίζονται.'],
    'P': [('{count} δεν ελήφθη', '{count} δεν ελήφθησαν'),
          ('{count} μαθητής σε παρουσιολόγια που δεν ελήφθησαν', '{count} μαθητές σε παρουσιολόγια που δεν ελήφθησαν')],
    'G': ['Τμήματα', 'Τάξεις', 'Υπεύθυνοι τμημάτων', 'Απόντες μαθητές'],
},
'es_DO': es('Secciones', 'Grados'),
'es_ES': es('Cursos', 'Niveles'),
'es_MX': es('Grupos', 'Grados'),
'fr_FR': {
    'T': ['Statistiques', 'Appels', 'Tendances', 'Appels faits', '{taken} sur {total}', 'Non marqué',
          'Présences prises', 'Présences non prises', 'Taux de présence', 'Moyenne', 'Dernière semaine',
          'Tout l’établissement', 'Réessayer', 'Impossible de charger les statistiques',
          'Vous n’avez pas accès aux statistiques.', 'Aucun cours n’est prévu à l’emploi du temps ce jour-là.',
          'Aucune présence n’a encore été enregistrée sur cette période.',
          'D’après les appels de cours : chaque séance compte une fois.',
          'Taux de présence hebdomadaire : présents parmi les élèves marqués présents ou absents. '
          'Les jours de fermeture de l’établissement ne sont pas comptés.'],
    'P': [('{count} non fait', '{count} non faits'),
          ('{count} élève dans des appels non faits', '{count} élèves dans des appels non faits')],
    'G': ['Classes', 'Niveaux', 'Professeurs principaux', 'Élèves non présents'],
},
'he_IL': {
    'T': ['תובנות', 'רשימות נוכחות', 'מגמות', 'רשימות נוכחות שנבדקו', '{taken} מתוך {total}', 'לא סומן',
          'הנוכחות נבדקה', 'הנוכחות לא נבדקה', 'שיעור נוכחות', 'ממוצע', 'השבוע האחרון',
          'כל בית הספר', 'ניסיון חוזר', 'לא ניתן לטעון את התובנות', 'אין לך הרשאה לתובנות.',
          'אין קבוצות לימוד במערכת השעות ביום זה.', 'עדיין לא נרשמה נוכחות בתקופה זו.',
          'מרשימות נוכחות של קבוצות לימוד: כל שיעור נספר פעם אחת.',
          'שיעור נוכחות שבועי: נוכחים מתוך התלמידים שסומנו כנוכחים או כנעדרים. '
          'ימים שבהם בית הספר סגור אינם נספרים.'],
    'P': [('לא נבדקו: {count}',) * 2,
          ('תלמידים ברשימות שלא נבדקו: {count}',) * 2],
    'G': ['כיתות אם', 'שכבות', 'מחנכים', 'תלמידים לא נוכחים'],
},
'hr_HR': {
    'T': ['Analitika', 'Evidencije', 'Trendovi', 'Unesene evidencije', '{taken} od {total}', 'Nije označeno',
          'Prisutnost evidentirana', 'Prisutnost nije evidentirana', 'Stopa prisutnosti', 'Prosjek',
          'Posljednji tjedan', 'Cijela škola', 'Pokušajte ponovno', 'Učitavanje analitike nije uspjelo',
          'Nemate pristup analitici.', 'Taj dan u rasporedu nema grupa.',
          'U ovom razdoblju prisutnost još nije evidentirana.',
          'Iz evidencija grupa: svaki sat broji se jednom.',
          'Tjedna stopa prisutnosti: prisutni u odnosu na učenike označene kao prisutne ili odsutne. '
          'Dani kada je škola zatvorena ne računaju se.'],
    'P': [('Nije evidentirano: {count}',) * 3,
          ('Učenici u odjelima bez evidencije: {count}',) * 3],
    'G': ['Razredni odjeli', 'Razredi', 'Razrednici', 'Učenici koji nisu prisutni'],
},
'it_IT': {
    'T': ['Statistiche', 'Registri', 'Tendenze', 'Registri rilevati', '{taken} su {total}', 'Non segnato',
          'Presenze rilevate', 'Presenze non rilevate', 'Tasso di presenza', 'Media', 'Ultima settimana',
          'Tutta la scuola', 'Riprova', 'Impossibile caricare le statistiche', 'Non hai accesso alle statistiche.',
          'Nessuna classe in orario in questo giorno.', 'Nessuna presenza ancora registrata in questo periodo.',
          'Dagli appelli di classe: ogni lezione conta una volta.',
          'Tasso di presenza settimanale: presenti sugli studenti segnati come presenti o assenti. '
          'I giorni di chiusura della scuola non sono conteggiati.'],
    'P': [('{count} non rilevato', '{count} non rilevati'),
          ('{count} studente in registri non rilevati', '{count} studenti in registri non rilevati')],
    'G': ['Gruppi Classe', 'Anni di Corso', 'Coordinatori di Classe', 'Studenti Non Presenti'],
},
'ja_JP': {
    'T': ['集計', '出欠記録', '推移', '記録済みの出欠', '{total}件中{taken}件', '未入力',
          '出欠記録済み', '出欠未記録', '出席率', '平均', '直近の週',
          '学校全体', '再試行', '集計を読み込めませんでした', '集計を表示する権限がありません。',
          'この日に時間割に入っているクラスはありません。', 'この期間の出欠はまだ記録されていません。',
          'クラスの出欠から：各授業を1回として数えます。',
          '週ごとの出席率：出席または欠席と記録された生徒のうち出席した割合。学校が休みの日は含みません。'],
    'P': [('未記録 {count}件',),
          ('未記録の出欠の生徒 {count}人',)],
    'G': ['ホームルーム', '学年', '担任', '欠席の生徒'],
},
'lt_LT': {
    'T': ['Įžvalgos', 'Žiniaraščiai', 'Tendencijos', 'Pažymėti žiniaraščiai', '{taken} iš {total}', 'Be žymos',
          'Lankomumas pažymėtas', 'Lankomumas nepažymėtas', 'Lankomumo rodiklis', 'Vidurkis', 'Paskutinė savaitė',
          'Visa mokykla', 'Bandyti dar kartą', 'Nepavyko įkelti įžvalgų', 'Neturite prieigos prie įžvalgų.',
          'Šią dieną tvarkaraštyje nėra grupių.', 'Šiuo laikotarpiu lankomumas dar nepažymėtas.',
          'Iš grupių žiniaraščių: kiekviena pamoka skaičiuojama vieną kartą.',
          'Savaitės lankomumo rodiklis: dalyvavę iš mokinių, pažymėtų kaip dalyvavę arba nedalyvavę. '
          'Dienos, kai mokykla uždaryta, neskaičiuojamos.'],
    'P': [('Nepažymėta: {count}',) * 3,
          ('Mokiniai nepažymėtuose žiniaraščiuose: {count}',) * 3],
    'G': ['Klasės', 'Klasių srautai', 'Klasių vadovai', 'Nedalyvaujantys mokiniai'],
},
'nl_NL': {
    'T': ['Inzichten', 'Registers', 'Trends', 'Ingevulde registers', '{taken} van {total}', 'Niet gemarkeerd',
          'Aanwezigheid geregistreerd', 'Aanwezigheid niet geregistreerd', 'Aanwezigheidspercentage', 'Gemiddeld',
          'Laatste week', 'Hele school', 'Opnieuw proberen', 'Inzichten laden mislukt',
          'Je hebt geen toegang tot Inzichten.', 'Er staan op deze dag geen lesgroepen op het rooster.',
          'In deze periode is nog geen aanwezigheid geregistreerd.',
          'Uit lesgroepregistraties: elke les telt één keer.',
          'Wekelijks aanwezigheidspercentage: aanwezig van de leerlingen die als aanwezig of afwezig zijn gemarkeerd. '
          'Dagen waarop de school gesloten is, tellen niet mee.'],
    'P': [('{count} niet ingevuld', '{count} niet ingevuld'),
          ('{count} leerling in registers die niet zijn ingevuld', '{count} leerlingen in registers die niet zijn ingevuld')],
    'G': ['Klassen', 'Leerjaren', 'Mentoren', 'Afwezige leerlingen'],
},
'pl_PL': {
    'T': ['Statystyki', 'Listy obecności', 'Trendy', 'Sprawdzone listy', '{taken} z {total}', 'Nieoznaczony',
          'Obecność sprawdzona', 'Obecność niesprawdzona', 'Wskaźnik frekwencji', 'Średnia', 'Ostatni tydzień',
          'Cała szkoła', 'Spróbuj ponownie', 'Nie udało się wczytać statystyk', 'Nie masz dostępu do statystyk.',
          'Tego dnia w planie nie ma zajęć.', 'W tym okresie nie odnotowano jeszcze obecności.',
          'Z list obecności na zajęciach: każda lekcja liczy się raz.',
          'Tygodniowa frekwencja: obecni spośród uczniów oznaczonych jako obecni lub nieobecni. '
          'Dni, w które szkoła jest zamknięta, nie są liczone.'],
    'P': [('Niesprawdzone: {count}',) * 4,
          ('Uczniowie na niesprawdzonych listach: {count}',) * 4],
    'G': ['Klasy', 'Roczniki', 'Wychowawcy', 'Nieobecni uczniowie'],
},
'pt_BR': {
    'T': ['Estatísticas', 'Chamadas', 'Tendências', 'Chamadas feitas', '{taken} de {total}', 'Sem marcação',
          'Chamada feita', 'Chamada não feita', 'Taxa de frequência', 'Média', 'Última semana',
          'Escola inteira', 'Tentar novamente', 'Não foi possível carregar as estatísticas',
          'Você não tem acesso às estatísticas.', 'Nenhuma classe na grade horária neste dia.',
          'Ainda não há frequência registrada neste período.',
          'Das chamadas das classes: cada aula conta uma vez.',
          'Taxa de frequência semanal: presentes entre os alunos marcados como presentes ou ausentes. '
          'Os dias em que a escola está fechada não entram na conta.'],
    'P': [('{count} não feita', '{count} não feitas'),
          ('{count} aluno em chamadas não feitas', '{count} alunos em chamadas não feitas')],
    'G': ['Turmas', 'Anos', 'Professores Conselheiros', 'Alunos Ausentes'],
},
'pt_PT': {
    'T': ['Estatísticas', 'Registos', 'Tendências', 'Registos feitos', '{taken} de {total}', 'Sem marcação',
          'Presenças marcadas', 'Presenças não marcadas', 'Taxa de assiduidade', 'Média', 'Última semana',
          'Toda a escola', 'Tentar novamente', 'Não foi possível carregar as estatísticas',
          'Não tem acesso às estatísticas.', 'Não há aulas no horário neste dia.',
          'Ainda não foram registadas presenças neste período.',
          'Dos registos das aulas: cada aula conta uma vez.',
          'Taxa de assiduidade semanal: presentes entre os estudantes marcados como presentes ou ausentes. '
          'Os dias em que a escola está fechada não são contados.'],
    'P': [('{count} não feito', '{count} não feitos'),
          ('{count} estudante em registos não feitos', '{count} estudantes em registos não feitos')],
    'G': ['Turmas', 'Anos de Escolaridade', 'Diretores de Turma', 'Estudantes Ausentes'],
},
'ro_RO': {
    'T': ['Statistici', 'Cataloage', 'Tendințe', 'Prezențe luate', '{taken} din {total}', 'Nemarcat',
          'Prezență luată', 'Prezență neluată', 'Rata de prezență', 'Medie', 'Ultima săptămână',
          'Toată școala', 'Încercați din nou', 'Nu s-au putut încărca statisticile', 'Nu aveți acces la statistici.',
          'Nicio grupă în orar în această zi.', 'Încă nu s-a înregistrat prezența în această perioadă.',
          'Din prezențele grupelor: fiecare oră contează o dată.',
          'Rata săptămânală de prezență: prezenți din elevii marcați prezenți sau absenți. '
          'Zilele în care școala este închisă nu se iau în calcul.'],
    'P': [('Neluate: {count}',) * 3,
          ('Elevi din prezențe neluate: {count}',) * 3],
    'G': ['Clase', 'Ani de studiu', 'Diriginți', 'Elevi absenți'],
},
'sq_AL': {
    'T': ['Statistika', 'Regjistrat', 'Tendencat', 'Regjistra të marrë', '{taken} nga {total}', 'Pa shënuar',
          'Frekuentimi u mor', 'Frekuentimi nuk u mor', 'Shkalla e frekuentimit', 'Mesatarja', 'Java e fundit',
          'Gjithë shkolla', 'Provoni përsëri', 'Statistikat nuk u ngarkuan dot', 'Nuk keni qasje në statistika.',
          'Nuk ka grupe në orar këtë ditë.', 'Ende nuk është regjistruar frekuentim në këtë periudhë.',
          'Nga regjistrat e grupeve: çdo orë mësimi numërohet një herë.',
          'Shkalla javore e frekuentimit: të pranishmit nga nxënësit e shënuar të pranishëm ose që mungojnë. '
          'Ditët kur shkolla është e mbyllur nuk llogariten.'],
    'P': [('{count} i pamarrë', '{count} të pamarrë'),
          ('{count} nxënës në regjistra të pamarrë', '{count} nxënës në regjistra të pamarrë')],
    'G': ['Klasat', 'Nivelet', 'Mësuesit kujdestarë', 'Nxënësit që mungojnë'],
},
'th_TH': {
    'T': ['สรุปข้อมูล', 'การเช็คชื่อ', 'แนวโน้ม', 'เช็คชื่อแล้ว', '{taken} จาก {total}', 'ยังไม่ได้บันทึก',
          'เช็คชื่อแล้ว', 'ยังไม่ได้เช็คชื่อ', 'อัตราการมาเรียน', 'ค่าเฉลี่ย', 'สัปดาห์ล่าสุด',
          'ทั้งโรงเรียน', 'ลองอีกครั้ง', 'โหลดสรุปข้อมูลไม่สำเร็จ', 'คุณไม่มีสิทธิ์ดูสรุปข้อมูล',
          'ไม่มีกลุ่มเรียนในตารางสอนในวันดังกล่าว', 'ยังไม่มีการบันทึกการมาเรียนในช่วงเวลานี้',
          'จากการเช็คชื่อของกลุ่มเรียน: นับคาบละหนึ่งครั้ง',
          'อัตราการมาเรียนรายสัปดาห์: จำนวนที่มาเรียนจากนักเรียนที่ถูกบันทึกว่ามาเรียนหรือขาดเรียน ไม่นับวันที่โรงเรียนปิด'],
    'P': [('ยังไม่ได้เช็คชื่อ {count}',),
          ('นักเรียน {count} คนในห้องที่ยังไม่ได้เช็คชื่อ',)],
    'G': ['ห้องประจำชั้น', 'ระดับชั้น', 'ครูประจำชั้น', 'นักเรียนที่ไม่มาเรียน'],
},
'tr_TR': {
    'T': ['İstatistikler', 'Yoklamalar', 'Eğilimler', 'Alınan yoklamalar', '{total} içinden {taken}', 'İşaretlenmedi',
          'Yoklama alındı', 'Yoklama alınmadı', 'Devam oranı', 'Ortalama', 'Son hafta',
          'Tüm okul', 'Tekrar dene', 'İstatistikler yüklenemedi', 'İstatistiklere erişiminiz yok.',
          'Bu gün ders programında sınıf yok.', 'Bu dönemde henüz yoklama kaydedilmedi.',
          'Sınıf yoklamalarından: her ders bir kez sayılır.',
          'Haftalık devam oranı: mevcut veya devamsız olarak işaretlenen öğrenciler içinde mevcut olanlar. '
          'Okulun kapalı olduğu günler sayılmaz.'],
    'P': [('{count} alınmadı', '{count} alınmadı'),
          ('Alınmayan yoklamalarda {count} öğrenci', 'Alınmayan yoklamalarda {count} öğrenci')],
    'G': ['Şubeler', 'Sınıf Düzeyleri', 'Rehber Öğretmenler', 'Mevcut Olmayan Öğrenciler'],
},
'uk_UA': {
    'T': ['Аналітика', 'Журнали', 'Тенденції', 'Відмічені журнали', '{taken} з {total}', 'Не позначено',
          'Присутність відмічено', 'Присутність не відмічено', 'Рівень відвідуваності', 'Середнє', 'Останній тиждень',
          'Уся школа', 'Спробувати ще раз', 'Не вдалося завантажити аналітику', 'У вас немає доступу до аналітики.',
          'Цього дня в розкладі немає занять.', 'У цей період відвідуваність ще не відмічали.',
          'Із журналів занять: кожен урок рахується один раз.',
          'Тижневий рівень відвідуваності: присутні серед учнів, позначених як присутні або відсутні. '
          'Дні, коли школа зачинена, не враховуються.'],
    'P': [('Не відмічено: {count}',) * 4,
          ('Учні в невідмічених журналах: {count}',) * 4],
    'G': ['Класи', 'Паралелі', 'Класні керівники', 'Відсутні учні'],
},
'ur_PK': {
    'T': ['اعداد و شمار', 'رجسٹر', 'رجحانات', 'لگی ہوئی حاضری', '{total} میں سے {taken}', 'درج نہیں',
          'حاضری لگ گئی', 'حاضری نہیں لگی', 'حاضری کی شرح', 'اوسط', 'تازہ ترین ہفتہ',
          'پورا اسکول', 'دوبارہ کوشش کریں', 'اعداد و شمار لوڈ کرنے میں ناکام', 'آپ کو اعداد و شمار تک رسائی نہیں۔',
          'اس دن ٹائم ٹیبل میں کوئی کلاس نہیں۔', 'اس مدت میں ابھی تک کوئی حاضری درج نہیں ہوئی۔',
          'کلاس رجسٹرز سے: ہر پیریڈ ایک بار گنا جاتا ہے۔',
          'ہفتہ وار حاضری کی شرح: حاضر یا غیر حاضر درج طلبہ میں سے حاضر طلبہ۔ '
          'اسکول بند ہونے کے دن شامل نہیں کیے جاتے۔'],
    'P': [('{count} نہیں لگی', '{count} نہیں لگیں'),
          ('{count} طالب علم ایسے رجسٹرز میں جن کی حاضری نہیں لگی', '{count} طلبہ ایسے رجسٹرز میں جن کی حاضری نہیں لگی')],
    'G': ['سیکشنز', 'جماعتیں', 'کلاس انچارجز', 'غیر حاضر طلبہ'],
},
'vi_VN': {
    'T': ['Thống kê', 'Sổ điểm danh', 'Xu hướng', 'Đã điểm danh', '{taken}/{total}', 'Chưa đánh dấu',
          'Đã điểm danh', 'Chưa điểm danh', 'Tỷ lệ chuyên cần', 'Trung bình', 'Tuần gần nhất',
          'Toàn trường', 'Thử lại', 'Không thể tải thống kê', 'Bạn không có quyền xem thống kê.',
          'Không có lớp học nào trong thời khóa biểu vào ngày này.',
          'Chưa có dữ liệu điểm danh trong khoảng thời gian này.',
          'Từ điểm danh lớp học: mỗi tiết được tính một lần.',
          'Tỷ lệ chuyên cần hằng tuần: số có mặt trên số học sinh được đánh dấu có mặt hoặc vắng mặt. '
          'Không tính những ngày trường nghỉ.'],
    'P': [('{count} chưa điểm danh',),
          ('{count} học sinh thuộc sổ chưa điểm danh',)],
    'G': ['Các lớp chủ nhiệm', 'Các khối', 'Giáo viên chủ nhiệm', 'Học sinh vắng mặt'],
},
'zh_CN': {
    'T': ['统计', '考勤登记', '趋势', '已完成考勤', '{taken}/{total}', '未标记',
          '已考勤', '未考勤', '出勤率', '平均', '最近一周',
          '全校', '重试', '无法加载统计', '您没有权限查看统计。',
          '这一天的课表中没有教学班。', '这段时间还没有考勤记录。',
          '来自教学班考勤：每节课计一次。',
          '每周出勤率：在标记为出勤或缺勤的学生中出勤的比例。学校关闭的日子不计入。'],
    'P': [('{count} 个未考勤',),
          ('未考勤的登记中有 {count} 名学生',)],
    'G': ['班级', '年级', '班主任', '缺勤学生'],
},
'zh_HK': {
    'T': ['統計', '點名紀錄', '趨勢', '已點名', '{taken}/{total}', '未標示',
          '已點名', '未點名', '出席率', '平均', '最近一週',
          '全校', '重試', '無法載入統計', '你沒有權限查看統計。',
          '這一天的時間表沒有科目班。', '這段期間尚未有出席紀錄。',
          '來自科目班點名：每節課計算一次。',
          '每週出席率：在標示為出席或缺席的學生中出席的比例。學校關閉的日子不計算在內。'],
    'P': [('{count} 個未點名',),
          ('未點名的班別中有 {count} 名學生',)],
    'G': ['班別', '年級', '班主任', '缺席學生'],
},
}

if __name__ == '__main__':
    for L in sorted(D):
        d = D[L]
        assert len(d['T']) == len(KEYS) and len(d['P']) == len(PKEYS) and len(d['G']) == len(GKEYS), L
        # A: app-only strings into LANG.py
        src = open(f'{L}.py', encoding='utf-8').read()
        b = {}; exec(src, b)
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
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights (app 1.16.27)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
