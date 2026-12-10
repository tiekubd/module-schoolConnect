# One-off (10 Dec 2026): for app 1.16.30 / module 1.16.30, Insights "Behaviour"
# and "Planner" tabs (behaviour records; lessons with a lesson plan).
#
# A: app-only strings, into LANG.py T (and P for the seven plurals), every
#    language but en_US. Footnotes name Gibbon's own pages in that language
#    (Planner, Behaviour, Find Behaviour Patterns), with Gibbon's wording, or a
#    plain one where Gibbon's is wrong (pt_PT "Find Behaviour Patterns" =
#    "Comportamento"). "Term" follows the word earlier insights used in each
#    language ("No columns this term"). Languages with three or more plural
#    forms, and Hebrew, use a "Label: {count}" pattern, as in add_1_16_27..29.
# G: Gibbon strings "Behaviour" (tab) and "Observation" (record type), into
#    LANG_final.py FINAL where Gibbon's is missing or wrong (es_ES
#    "Onservaciones").
#
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    'A lesson on the timetable is planned when its class has a lesson plan in the Planner that day at an overlapping time, '
    'so one plan can cover a double lesson. Closed days and classes off timetable are left out. '
    'A lesson taught by two teachers counts for each of them.',
    "Behaviour records of current students, as in Gibbon's Find Behaviour Patterns.",
    "Behaviour records you created for current students, as in Gibbon's Behaviour module.",
    'Lessons planned each week',
    'Next lesson without a plan',
    'No behaviour records in this period.',
    'No negative records in this period.',
    'No positive records in this period.',
    'No records: {list}',
    'No timetabled lessons this term.',
    'Records each week',
    'This term',
    'This term so far',
    'This week',
    'Next week',
    'Last school week',
]
PKEYS = [
    '{planned} of {count} lesson planned',
    '{count} with homework',
    '{count} record',
    '{count} negative record',
    '{count} positive record',
    'recorded by {count} staff member',
    '{done} of {count} student with a negative record',
]
GKEYS = ['Behaviour', 'Observation']


def labels(n, *texts):
    """Plural strings as labels, the same text for each of the n forms."""
    return [(t,) * n for t in texts]


def es(planner, fbp, behaviour, observation):
    return {
        'T': [f'Una clase del horario está planificada cuando su grupo tiene un plan de clase en el {planner} ese día a una hora que se superpone, '
              'así que un plan puede cubrir una clase doble. Se excluyen los días sin clases y los grupos fuera de horario. '
              'Una clase con dos docentes cuenta para cada uno.',
              f'Registros de comportamiento de los estudiantes actuales, como en {fbp} de Gibbon.',
              f'Registros de comportamiento que usted creó para los estudiantes actuales, como en el módulo {behaviour} de Gibbon.',
              'Clases planificadas cada semana', 'Próxima clase sin plan',
              'No hay registros de comportamiento en este período.', 'No hay registros negativos en este período.',
              'No hay registros positivos en este período.', 'Sin registros: {list}', 'No hay clases en el horario este trimestre.',
              'Registros por semana', 'Este trimestre', 'Este trimestre hasta hoy', 'Esta semana', 'La próxima semana',
              'Última semana de clases'],
        'P': [('{planned} de {count} clase planificada', '{planned} de {count} clases planificadas'),
              ('{count} con tarea', '{count} con tarea'),
              ('{count} registro', '{count} registros'),
              ('{count} registro negativo', '{count} registros negativos'),
              ('{count} registro positivo', '{count} registros positivos'),
              ('registrado por {count} miembro del personal', 'registrados por {count} miembros del personal'),
              ('{done} de {count} estudiante con un registro negativo', '{done} de {count} estudiantes con un registro negativo')],
        'G': [behaviour, observation],
    }


def pt(planner, fbp, student, students, students_pl, observation, term):
    return {
        'T': [f'Uma aula do horário está planeada quando a sua turma tem um plano de aula no {planner} nesse dia a uma hora que se sobrepõe, '
              'por isso um plano pode cobrir uma aula dupla. Os dias sem aulas e as turmas fora do horário são excluídos. '
              'Uma aula com dois professores conta para cada um.',
              f'Registos de comportamento de {students_pl} atuais, como em {fbp} do Gibbon.',
              f'Registos de comportamento que criou para {students_pl} atuais, como no módulo Comportamento do Gibbon.',
              'Aulas planeadas por semana', 'Próxima aula sem plano',
              'Nenhum registo de comportamento neste período.', 'Nenhum registo negativo neste período.',
              'Nenhum registo positivo neste período.', 'Sem registos: {list}', f'Nenhuma aula no horário neste {term}.',
              'Registos por semana', f'Este {term}', f'Este {term} até agora', 'Esta semana', 'Próxima semana',
              'Última semana de aulas'],
        'P': [('{planned} de {count} aula planeada', '{planned} de {count} aulas planeadas'),
              ('{count} com TPC', '{count} com TPC'),
              ('{count} registo', '{count} registos'),
              ('{count} registo negativo', '{count} registos negativos'),
              ('{count} registo positivo', '{count} registos positivos'),
              ('registado por {count} membro do pessoal', 'registados por {count} membros do pessoal'),
              (f'{{done}} de {{count}} {student} com um registo negativo', f'{{done}} de {{count}} {students} com um registo negativo')],
        'G': ['Comportamento', observation],
    }


D = {
'af_ZA': {
    'T': ["'n Les op die rooster is beplan wanneer sy klas daardie dag 'n lesplan in die Beplanner het op 'n tyd wat oorvleuel, "
          "sodat een plan 'n dubbele les kan dek. Dae waarop die skool gesluit is en klasse buite die rooster word uitgelaat. "
          "'n Les wat deur twee onderwysers aangebied word, tel vir elkeen van hulle.",
          'Gedragsrekords van huidige leerders, soos in Gibbon se Vind gedragspatrone.',
          'Gedragsrekords wat jy vir huidige leerders geskep het, soos in Gibbon se Gedrag-module.',
          'Lesse elke week beplan', 'Volgende les sonder ’n plan',
          'Geen gedragsrekords in hierdie tydperk nie.', 'Geen negatiewe rekords in hierdie tydperk nie.',
          'Geen positiewe rekords in hierdie tydperk nie.', 'Geen rekords nie: {list}', 'Geen lesse op die rooster hierdie kwartaal nie.',
          'Rekords elke week', 'Hierdie kwartaal', 'Hierdie kwartaal tot dusver', 'Hierdie week', 'Volgende week',
          'Laaste skoolweek'],
    'P': [('{planned} van {count} les beplan', '{planned} van {count} lesse beplan'),
          ('{count} met huiswerk', '{count} met huiswerk'),
          ('{count} rekord', '{count} rekords'),
          ('{count} negatiewe rekord', '{count} negatiewe rekords'),
          ('{count} positiewe rekord', '{count} positiewe rekords'),
          ('aangeteken deur {count} personeellid', 'aangeteken deur {count} personeellede'),
          ('{done} van {count} leerder met ’n negatiewe rekord', '{done} van {count} leerders met ’n negatiewe rekord')],
    'G': ['Gedrag', 'Waarneming'],
},
'ar_SA': {
    'T': ['تُعدّ الحصة في الجدول مُخطَّطة عندما يكون لشعبتها خطة درس في المُخطِط في ذلك اليوم في وقت يتداخل معها، '
          'لذا يمكن لخطة واحدة أن تغطي حصة مزدوجة. تُستبعد أيام إغلاق المدرسة والشعب الخارجة عن الجدول. '
          'الحصة التي يدرّسها معلمان تُحتسب لكل منهما.',
          'سجلات السلوك للطلاب الحاليين، كما في «البحث عن أنماط السلوك» في Gibbon.',
          'سجلات السلوك التي أنشأتها للطلاب الحاليين، كما في وحدة السلوك في Gibbon.',
          'الحصص المُخطَّطة كل أسبوع', 'الحصة التالية بلا خطة',
          'لا توجد سجلات سلوك في هذه الفترة.', 'لا توجد سجلات سلبية في هذه الفترة.',
          'لا توجد سجلات إيجابية في هذه الفترة.', 'بلا سجلات: {list}', 'لا توجد حصص في الجدول في هذا الفصل الدراسي.',
          'السجلات كل أسبوع', 'هذا الفصل الدراسي', 'هذا الفصل الدراسي حتى الآن', 'هذا الأسبوع', 'الأسبوع القادم',
          'آخر أسبوع دراسي'],
    'P': labels(6, 'حصص مُخطَّطة: {planned} من {count}', 'مع واجب منزلي: {count}', 'السجلات: {count}',
                'سجلات سلبية: {count}', 'سجلات إيجابية: {count}', 'عدد الموظفين المسجِّلين: {count}',
                'طلاب لديهم سجل سلبي: {done} من {count}'),
    'G': ['السلوك', 'ملاحظة'],
},
'ca_ES': {
    'T': ["Una sessió de l'horari està planificada quan la seva classe té un pla de sessió al Planificador aquell dia a una hora que s'hi superposa, "
          "de manera que un pla pot cobrir una sessió doble. S'exclouen els dies sense escola i les classes fora d'horari. "
          'Una sessió amb dos docents compta per a cadascun.',
          "Registres de comportament dels alumnes actuals, com a Cerca patrons de comportament de Gibbon.",
          "Registres de comportament que heu creat per als alumnes actuals, com al mòdul Comportament de Gibbon.",
          'Sessions planificades cada setmana', 'Propera sessió sense pla',
          'Cap registre de comportament en aquest període.', 'Cap registre negatiu en aquest període.',
          'Cap registre positiu en aquest període.', 'Sense registres: {list}', "No hi ha sessions a l'horari aquest trimestre.",
          'Registres per setmana', 'Aquest trimestre', 'Aquest trimestre fins ara', 'Aquesta setmana', 'La setmana vinent',
          'Última setmana lectiva'],
    'P': [('{planned} de {count} sessió planificada', '{planned} de {count} sessions planificades'),
          ('{count} amb deures', '{count} amb deures'),
          ('{count} registre', '{count} registres'),
          ('{count} registre negatiu', '{count} registres negatius'),
          ('{count} registre positiu', '{count} registres positius'),
          ('registrat per {count} membre del personal', 'registrats per {count} membres del personal'),
          ('{done} de {count} alumne amb un registre negatiu', '{done} de {count} alumnes amb un registre negatiu')],
    'G': ['Comportament', 'Observació'],
},
'de_DE': {
    'T': ['Eine Stunde im Stundenplan gilt als geplant, wenn ihre Lerngruppe an diesem Tag im Planer einen Stundenentwurf zu einer überschneidenden Zeit hat, '
          'sodass ein Entwurf eine Doppelstunde abdecken kann. Schließtage und Lerngruppen außerhalb des Stundenplans werden nicht berücksichtigt. '
          'Eine Stunde mit zwei Lehrkräften zählt für jede von ihnen.',
          'Verhaltenseinträge aktueller Schüler/innen, wie in Gibbons „Finden Sie Verhaltensmuster“.',
          'Verhaltenseinträge, die Sie für aktuelle Schüler/innen erstellt haben, wie im Gibbon-Modul Verhalten.',
          'Geplante Stunden pro Woche', 'Nächste Stunde ohne Entwurf',
          'Keine Verhaltenseinträge in diesem Zeitraum.', 'Keine negativen Einträge in diesem Zeitraum.',
          'Keine positiven Einträge in diesem Zeitraum.', 'Keine Einträge: {list}', 'Keine Stunden im Stundenplan in diesem Halbjahr.',
          'Einträge pro Woche', 'Dieses Halbjahr', 'Dieses Halbjahr bisher', 'Diese Woche', 'Nächste Woche',
          'Letzte Schulwoche'],
    'P': [('{planned} von {count} Stunde geplant', '{planned} von {count} Stunden geplant'),
          ('{count} mit Hausaufgaben', '{count} mit Hausaufgaben'),
          ('{count} Eintrag', '{count} Einträge'),
          ('{count} negativer Eintrag', '{count} negative Einträge'),
          ('{count} positiver Eintrag', '{count} positive Einträge'),
          ('erfasst von {count} Mitarbeiter/in', 'erfasst von {count} Mitarbeiter/innen'),
          ('{done} von {count} Schüler/in mit negativem Eintrag', '{done} von {count} Schüler/innen mit negativem Eintrag')],
    'G': ['Verhalten', 'Beobachtung'],
},
'el_GR': {
    'T': ['Ένα μάθημα του ωρολογίου προγράμματος θεωρείται προγραμματισμένο όταν η ομάδα του έχει σχέδιο μαθήματος στον Προγραμματισμό μαθημάτων εκείνη την ημέρα σε ώρα που επικαλύπτεται, '
          'οπότε ένα σχέδιο μπορεί να καλύψει ένα διπλό μάθημα. Οι ημέρες που το σχολείο είναι κλειστό και οι ομάδες εκτός προγράμματος εξαιρούνται. '
          'Ένα μάθημα με δύο εκπαιδευτικούς μετράει για τον καθένα.',
          'Εγγραφές συμπεριφοράς των τρεχόντων μαθητών, όπως στην Εύρεση μοτίβων συμπεριφοράς του Gibbon.',
          'Εγγραφές συμπεριφοράς που δημιουργήσατε για τρέχοντες μαθητές, όπως στην ενότητα Συμπεριφορά του Gibbon.',
          'Προγραμματισμένα μαθήματα κάθε εβδομάδα', 'Επόμενο μάθημα χωρίς σχέδιο',
          'Καμία εγγραφή συμπεριφοράς σε αυτό το διάστημα.', 'Καμία αρνητική εγγραφή σε αυτό το διάστημα.',
          'Καμία θετική εγγραφή σε αυτό το διάστημα.', 'Χωρίς εγγραφές: {list}', 'Κανένα μάθημα στο πρόγραμμα αυτό το τρίμηνο.',
          'Εγγραφές ανά εβδομάδα', 'Αυτό το τρίμηνο', 'Αυτό το τρίμηνο μέχρι τώρα', 'Αυτή την εβδομάδα', 'Την επόμενη εβδομάδα',
          'Τελευταία σχολική εβδομάδα'],
    'P': [('{planned} από {count} μάθημα προγραμματισμένο', '{planned} από {count} μαθήματα προγραμματισμένα'),
          ('{count} με εργασία για το σπίτι', '{count} με εργασία για το σπίτι'),
          ('{count} εγγραφή', '{count} εγγραφές'),
          ('{count} αρνητική εγγραφή', '{count} αρνητικές εγγραφές'),
          ('{count} θετική εγγραφή', '{count} θετικές εγγραφές'),
          ('καταχωρίστηκε από {count} μέλος του προσωπικού', 'καταχωρίστηκαν από {count} μέλη του προσωπικού'),
          ('{done} από {count} μαθητής με αρνητική εγγραφή', '{done} από {count} μαθητές με αρνητική εγγραφή')],
    'G': ['Συμπεριφορά', 'Παρατήρηση'],
},
'es_DO': es('Planificador', 'Encontrar patrones de comportamiento', 'Comportamiento', 'Observación'),
'es_ES': es('Planificador', 'Encontrar Patrones de Comportamiento', 'Comportamiento', 'Observación'),
'es_MX': es('Planificador', 'Encontrar Patrones de Comportamiento', 'Comportamiento', 'Observación'),
'fr_FR': {
    'T': ["Une séance de l’emploi du temps est préparée quand son cours a une séance dans le Cahier de textes ce jour-là à une heure qui la chevauche, "
          "si bien qu’une préparation peut couvrir une séance double. Les jours de fermeture et les cours hors emploi du temps sont exclus. "
          "Une séance assurée par deux enseignants compte pour chacun.",
          "Fiches de comportement des élèves actuels, comme dans « Trouver des modèles de comportement » de Gibbon.",
          "Fiches de comportement que vous avez créées pour les élèves actuels, comme dans le module Comportement de Gibbon.",
          'Séances préparées par semaine', 'Prochaine séance sans préparation',
          'Aucune fiche de comportement sur cette période.', 'Aucune fiche négative sur cette période.',
          'Aucune fiche positive sur cette période.', 'Sans fiche : {list}', 'Aucune séance à l’emploi du temps ce trimestre.',
          'Fiches par semaine', 'Ce trimestre', 'Ce trimestre jusqu’ici', 'Cette semaine', 'La semaine prochaine',
          'Dernière semaine de cours'],
    'P': [('{planned} séance préparée sur {count}', '{planned} séances préparées sur {count}'),
          ('{count} avec devoirs', '{count} avec devoirs'),
          ('{count} fiche', '{count} fiches'),
          ('{count} fiche négative', '{count} fiches négatives'),
          ('{count} fiche positive', '{count} fiches positives'),
          ('saisie par {count} membre du personnel', 'saisies par {count} membres du personnel'),
          ('{done} élève sur {count} avec une fiche négative', '{done} élèves sur {count} avec une fiche négative')],
    'G': ['Comportement', 'Observation'],
},
'he_IL': {
    'T': ['שיעור במערכת נחשב מתוכנן כאשר לקבוצת הלימוד שלו יש מערך שיעור במתכנן השיעורים באותו יום בשעה חופפת, '
          'כך שמערך אחד יכול לכסות שיעור כפול. ימים שבהם בית הספר סגור וקבוצות מחוץ למערכת אינם נכללים. '
          'שיעור עם שני מורים נספר לכל אחד מהם.',
          'רשומות התנהגות של תלמידים נוכחיים, כמו ב״מצא תבניות התנהגות״ ב-Gibbon.',
          'רשומות התנהגות שיצרת עבור תלמידים נוכחיים, כמו במודול ההתנהגות ב-Gibbon.',
          'שיעורים מתוכננים בכל שבוע', 'השיעור הבא ללא מערך',
          'אין רשומות התנהגות בתקופה זו.', 'אין רשומות שליליות בתקופה זו.',
          'אין רשומות חיוביות בתקופה זו.', 'ללא רשומות: {list}', 'אין שיעורים במערכת במחצית זו.',
          'רשומות בכל שבוע', 'המחצית הזו', 'המחצית הזו עד כה', 'השבוע', 'השבוע הבא',
          'שבוע הלימודים האחרון'],
    'P': labels(2, 'שיעורים מתוכננים: {planned} מתוך {count}', 'עם שיעורי בית: {count}', 'רשומות: {count}',
                'רשומות שליליות: {count}', 'רשומות חיוביות: {count}', 'אנשי צוות שרשמו: {count}',
                'תלמידים עם רשומה שלילית: {done} מתוך {count}'),
    'G': ['התנהגות', 'תצפית'],
},
'hr_HR': {
    'T': ['Sat u rasporedu je pripremljen kada njegova grupa toga dana ima pripremu sata u Planeru u vrijeme koje se preklapa, '
          'pa jedna priprema može pokriti dvosat. Neradni dani i grupe izvan rasporeda nisu uključeni. '
          'Sat s dva nastavnika broji se svakome od njih.',
          'Zapisi o ponašanju sadašnjih učenika, kao u Gibbonovoj stranici Pronađi uzorke ponašanja.',
          'Zapisi o ponašanju koje ste izradili za sadašnje učenike, kao u Gibbonovom modulu Ponašanje.',
          'Pripremljeni sati po tjednu', 'Sljedeći sat bez pripreme',
          'Nema zapisa o ponašanju u ovom razdoblju.', 'Nema negativnih zapisa u ovom razdoblju.',
          'Nema pozitivnih zapisa u ovom razdoblju.', 'Bez zapisa: {list}', 'Nema sati u rasporedu u ovom polugodištu.',
          'Zapisi po tjednu', 'Ovo polugodište', 'Ovo polugodište do sada', 'Ovaj tjedan', 'Sljedeći tjedan',
          'Posljednji školski tjedan'],
    'P': labels(3, 'Pripremljeni sati: {planned} od {count}', 'S domaćom zadaćom: {count}', 'Zapisi: {count}',
                'Negativni zapisi: {count}', 'Pozitivni zapisi: {count}', 'Zapisali djelatnici: {count}',
                'Učenici s negativnim zapisom: {done} od {count}'),
    'G': ['Ponašanje', 'Opažanje'],
},
'it_IT': {
    'T': ["Una lezione dell'orario è pianificata quando la sua classe ha un piano di lezione nel Planner quel giorno in un orario che si sovrappone, "
          "così un piano può coprire una lezione doppia. I giorni di chiusura e le classi fuori orario sono esclusi. "
          'Una lezione con due docenti conta per ciascuno.',
          "Note di comportamento degli studenti attuali, come in Trovare modelli di comportamento di Gibbon.",
          "Note di comportamento che hai creato per gli studenti attuali, come nel modulo Comportamento di Gibbon.",
          'Lezioni pianificate ogni settimana', 'Prossima lezione senza piano',
          'Nessuna nota di comportamento in questo periodo.', 'Nessuna nota negativa in questo periodo.',
          'Nessuna nota positiva in questo periodo.', 'Nessuna nota: {list}', "Nessuna lezione nell'orario in questo periodo.",
          'Note ogni settimana', 'Questo periodo', 'Questo periodo finora', 'Questa settimana', 'La prossima settimana',
          'Ultima settimana di scuola'],
    'P': [('{planned} di {count} lezione pianificata', '{planned} di {count} lezioni pianificate'),
          ('{count} con compiti', '{count} con compiti'),
          ('{count} nota', '{count} note'),
          ('{count} nota negativa', '{count} note negative'),
          ('{count} nota positiva', '{count} note positive'),
          ('registrata da {count} membro del personale', 'registrate da {count} membri del personale'),
          ('{done} di {count} studente con una nota negativa', '{done} di {count} studenti con una nota negativa')],
    'G': ['Comportamento', 'Osservazione'],
},
'ja_JP': {
    'T': ['時間割上の授業は、そのクラスにその日、時間が重なる授業計画が「授業計画」にあるとき、計画済みとします。'
          'そのため、1つの計画で連続授業をカバーできます。休校日と時間割外のクラスは除きます。'
          '2人の教員が担当する授業は、それぞれに数えます。',
          '在籍中の生徒の行動記録です（Gibbonの「行動パターンの発見」と同じ）。',
          'あなたが在籍中の生徒について作成した行動記録です（Gibbonの「行動記録」モジュールと同じ）。',
          '週ごとの計画済み授業', '計画のない次の授業',
          'この期間の行動記録はありません。', 'この期間のネガティブな記録はありません。',
          'この期間のポジティブな記録はありません。', '記録なし：{list}', '今学期、時間割に授業はありません。',
          '週ごとの記録', '今学期', '今学期これまで', '今週', '来週',
          '最後の授業週'],
    'P': [('{count}件中{planned}件の授業が計画済み',),
          ('宿題あり {count}件',),
          ('{count}件の記録',),
          ('ネガティブ {count}件',),
          ('ポジティブ {count}件',),
          ('記録した職員 {count}人',),
          ('ネガティブな記録のある生徒 {count}人中{done}人',)],
    'G': ['行動記録', '観察'],
},
'lt_LT': {
    'T': ['Tvarkaraščio pamoka laikoma suplanuota, kai jos grupė tą dieną Pamokų planuoklyje turi pamokos planą persidengiančiu laiku, '
          'todėl vienas planas gali apimti dvigubą pamoką. Nedarbo dienos ir grupės ne pagal tvarkaraštį neįtraukiamos. '
          'Pamoka su dviem mokytojais skaičiuojama kiekvienam iš jų.',
          'Dabartinių mokinių elgesio įrašai, kaip Gibbon puslapyje „Rasti elgsenos šablonus“.',
          'Jūsų sukurti dabartinių mokinių elgesio įrašai, kaip Gibbon modulyje „Elgesys“.',
          'Suplanuotos pamokos kiekvieną savaitę', 'Kita pamoka be plano',
          'Šiuo laikotarpiu elgesio įrašų nėra.', 'Šiuo laikotarpiu neigiamų įrašų nėra.',
          'Šiuo laikotarpiu teigiamų įrašų nėra.', 'Be įrašų: {list}', 'Šį trimestrą tvarkaraštyje pamokų nėra.',
          'Įrašai kiekvieną savaitę', 'Šis trimestras', 'Šis trimestras iki šiol', 'Ši savaitė', 'Kita savaitė',
          'Paskutinė mokslo savaitė'],
    'P': labels(3, 'Suplanuota pamokų: {planned} iš {count}', 'Su namų darbais: {count}', 'Įrašai: {count}',
                'Neigiami įrašai: {count}', 'Teigiami įrašai: {count}', 'Įrašė darbuotojų: {count}',
                'Mokiniai su neigiamu įrašu: {done} iš {count}'),
    'G': ['Elgesys', 'Stebėjimas'],
},
'nl_NL': {
    'T': ['Een les in het rooster is gepland als de lesgroep die dag in de Planner een lesplan heeft op een tijd die overlapt, '
          'zodat één plan een dubbele les kan dekken. Dagen dat de school dicht is en lesgroepen buiten het rooster tellen niet mee. '
          'Een les met twee docenten telt voor elk van hen.',
          'Gedragsregistraties van huidige leerlingen, zoals in Vind gedragspatronen in Gibbon.',
          'Gedragsregistraties die je voor huidige leerlingen hebt gemaakt, zoals in de module Gedrag van Gibbon.',
          'Geplande lessen per week', 'Volgende les zonder plan',
          'Geen gedragsregistraties in deze periode.', 'Geen negatieve registraties in deze periode.',
          'Geen positieve registraties in deze periode.', 'Geen registraties: {list}', 'Geen lessen in het rooster deze periode.',
          'Registraties per week', 'Deze periode', 'Deze periode tot nu toe', 'Deze week', 'Volgende week',
          'Laatste schoolweek'],
    'P': [('{planned} van {count} les gepland', '{planned} van {count} lessen gepland'),
          ('{count} met huiswerk', '{count} met huiswerk'),
          ('{count} registratie', '{count} registraties'),
          ('{count} negatieve registratie', '{count} negatieve registraties'),
          ('{count} positieve registratie', '{count} positieve registraties'),
          ('vastgelegd door {count} medewerker', 'vastgelegd door {count} medewerkers'),
          ('{done} van {count} leerling met een negatieve registratie', '{done} van {count} leerlingen met een negatieve registratie')],
    'G': ['Gedrag', 'Observatie'],
},
'pl_PL': {
    'T': ['Lekcja w planie zajęć jest zaplanowana, gdy jej zajęcia mają tego dnia w Planerze lekcji konspekt w nakładającym się czasie, '
          'więc jeden konspekt może objąć lekcję podwójną. Dni wolne i zajęcia poza planem są pomijane. '
          'Lekcja prowadzona przez dwóch nauczycieli liczy się każdemu z nich.',
          'Wpisy o zachowaniu obecnych uczniów, jak w „Znajdź wzorce zachowań” w Gibbon.',
          'Wpisy o zachowaniu, które utworzyłeś dla obecnych uczniów, jak w module Zachowanie w Gibbon.',
          'Zaplanowane lekcje w każdym tygodniu', 'Następna lekcja bez konspektu',
          'Brak wpisów o zachowaniu w tym okresie.', 'Brak negatywnych wpisów w tym okresie.',
          'Brak pozytywnych wpisów w tym okresie.', 'Bez wpisów: {list}', 'Brak lekcji w planie w tym semestrze.',
          'Wpisy w każdym tygodniu', 'Ten semestr', 'Ten semestr do tej pory', 'Ten tydzień', 'Następny tydzień',
          'Ostatni tydzień nauki'],
    'P': labels(4, 'Zaplanowane lekcje: {planned} z {count}', 'Z zadaniem domowym: {count}', 'Wpisy: {count}',
                'Wpisy negatywne: {count}', 'Wpisy pozytywne: {count}', 'Wpisujący pracownicy: {count}',
                'Uczniowie z negatywnym wpisem: {done} z {count}'),
    'G': ['Zachowanie', 'Obserwacja'],
},
'pt_BR': {
    'T': ['Uma aula do horário está planejada quando a sua classe tem um plano de aula no Planejamento naquele dia em um horário que se sobrepõe, '
          'então um plano pode cobrir uma aula dupla. Dias sem aula e classes fora do horário ficam de fora. '
          'Uma aula com dois professores conta para cada um.',
          'Registros de comportamento dos alunos atuais, como em Localizar padrões de comportamento do Gibbon.',
          'Registros de comportamento que você criou para alunos atuais, como no módulo Comportamento do Gibbon.',
          'Aulas planejadas por semana', 'Próxima aula sem plano',
          'Nenhum registro de comportamento neste período.', 'Nenhum registro negativo neste período.',
          'Nenhum registro positivo neste período.', 'Sem registros: {list}', 'Nenhuma aula no horário neste período.',
          'Registros por semana', 'Este período', 'Este período até agora', 'Esta semana', 'Próxima semana',
          'Última semana de aulas'],
    'P': [('{planned} de {count} aula planejada', '{planned} de {count} aulas planejadas'),
          ('{count} com dever de casa', '{count} com dever de casa'),
          ('{count} registro', '{count} registros'),
          ('{count} registro negativo', '{count} registros negativos'),
          ('{count} registro positivo', '{count} registros positivos'),
          ('registrado por {count} membro da equipe', 'registrados por {count} membros da equipe'),
          ('{done} de {count} aluno com um registro negativo', '{done} de {count} alunos com um registro negativo')],
    'G': ['Comportamento', 'Observação'],
},
'pt_PT': pt('Planificação', 'Encontrar padrões de comportamento', 'estudante', 'estudantes', 'estudantes', 'Observação', 'período'),
'ro_RO': {
    'T': ['O oră din orar este planificată când grupa ei are în acea zi un plan de lecție în Planificare la o oră care se suprapune, '
          'astfel încât un plan poate acoperi o oră dublă. Zilele libere și grupele în afara orarului sunt excluse. '
          'O oră cu doi profesori contează pentru fiecare dintre ei.',
          'Înregistrări de comportament ale elevilor actuali, ca în „Caută modele comportament” din Gibbon.',
          'Înregistrări de comportament create de dvs. pentru elevii actuali, ca în modulul Comportament din Gibbon.',
          'Ore planificate în fiecare săptămână', 'Următoarea oră fără plan',
          'Nicio înregistrare de comportament în această perioadă.', 'Nicio înregistrare negativă în această perioadă.',
          'Nicio înregistrare pozitivă în această perioadă.', 'Fără înregistrări: {list}', 'Nicio oră în orar în acest semestru.',
          'Înregistrări în fiecare săptămână', 'Acest semestru', 'Acest semestru până acum', 'Săptămâna aceasta', 'Săptămâna viitoare',
          'Ultima săptămână de școală'],
    'P': labels(3, 'Ore planificate: {planned} din {count}', 'Cu temă: {count}', 'Înregistrări: {count}',
                'Înregistrări negative: {count}', 'Înregistrări pozitive: {count}', 'Înregistrate de personal: {count}',
                'Elevi cu o înregistrare negativă: {done} din {count}'),
    'G': ['Comportament', 'Observație'],
},
'sq_AL': {
    'T': ['Një orë mësimi në orar është e planifikuar kur grupi i saj ka atë ditë një plan mësimi në Planifikuesin e mësimit në një kohë që mbivendoset, '
          'kështu që një plan mund të mbulojë një orë të dyfishtë. Ditët pushim dhe grupet jashtë orarit nuk përfshihen. '
          'Një orë me dy mësues llogaritet për secilin prej tyre.',
          'Të dhënat e sjelljes së nxënësve aktualë, si te Gjej modelet e sjelljes në Gibbon.',
          'Të dhënat e sjelljes që keni krijuar për nxënësit aktualë, si te moduli Sjellja në Gibbon.',
          'Orë të planifikuara çdo javë', 'Ora tjetër pa plan',
          'Asnjë e dhënë sjelljeje në këtë periudhë.', 'Asnjë e dhënë negative në këtë periudhë.',
          'Asnjë e dhënë pozitive në këtë periudhë.', 'Pa të dhëna: {list}', 'Asnjë orë në orar këtë periudhë.',
          'Të dhëna çdo javë', 'Kjo periudhë', 'Kjo periudhë deri tani', 'Kjo javë', 'Java tjetër',
          'Java e fundit e mësimit'],
    'P': [('{planned} nga {count} orë e planifikuar', '{planned} nga {count} orë të planifikuara'),
          ('{count} me detyrë shtëpie', '{count} me detyrë shtëpie'),
          ('{count} e dhënë', '{count} të dhëna'),
          ('{count} e dhënë negative', '{count} të dhëna negative'),
          ('{count} e dhënë pozitive', '{count} të dhëna pozitive'),
          ('regjistruar nga {count} punonjës', 'regjistruar nga {count} punonjës'),
          ('{done} nga {count} nxënës me një të dhënë negative', '{done} nga {count} nxënës me një të dhënë negative')],
    'G': ['Sjellja', 'Vëzhgim'],
},
'th_TH': {
    'T': ['คาบในตารางสอนถือว่าวางแผนแล้วเมื่อกลุ่มเรียนของคาบนั้นมีแผนการสอนใน "แผนการสอน" ในวันนั้นในช่วงเวลาที่ทับซ้อนกัน '
          'แผนเดียวจึงครอบคลุมคาบคู่ได้ ไม่นับวันที่โรงเรียนปิดและกลุ่มเรียนที่งดตามตาราง '
          'คาบที่มีครูสองคนนับให้ครูแต่ละคน',
          'บันทึกพฤติกรรมของนักเรียนปัจจุบัน ตาม "ค้นหารูปแบบพฤติกรรม" ใน Gibbon',
          'บันทึกพฤติกรรมที่คุณสร้างให้นักเรียนปัจจุบัน ตามโมดูลพฤติกรรมใน Gibbon',
          'คาบที่วางแผนแล้วแต่ละสัปดาห์', 'คาบถัดไปที่ยังไม่มีแผน',
          'ไม่มีบันทึกพฤติกรรมในช่วงนี้', 'ไม่มีบันทึกเชิงลบในช่วงนี้',
          'ไม่มีบันทึกเชิงบวกในช่วงนี้', 'ไม่มีบันทึก: {list}', 'ไม่มีคาบในตารางสอนในภาคเรียนนี้',
          'บันทึกแต่ละสัปดาห์', 'ภาคเรียนนี้', 'ภาคเรียนนี้จนถึงตอนนี้', 'สัปดาห์นี้', 'สัปดาห์หน้า',
          'สัปดาห์เรียนสุดท้าย'],
    'P': [('วางแผนแล้ว {planned} จาก {count} คาบ',),
          ('มีการบ้าน {count}',),
          ('{count} บันทึก',),
          ('เชิงลบ {count} บันทึก',),
          ('เชิงบวก {count} บันทึก',),
          ('บันทึกโดยบุคลากร {count} คน',),
          ('นักเรียนที่มีบันทึกเชิงลบ {done} จาก {count} คน',)],
    'G': ['พฤติกรรม', 'การสังเกต'],
},
'tr_TR': {
    'T': ['Ders programındaki bir ders, sınıfının o gün Planlayıcı’da çakışan bir saatte ders planı olduğunda planlanmış sayılır; '
          'böylece bir plan blok dersi kapsayabilir. Okulun kapalı olduğu günler ve program dışı sınıflar sayılmaz. '
          'İki öğretmenli bir ders her biri için sayılır.',
          'Mevcut öğrencilerin davranış kayıtları, Gibbon’daki Davranış Örüntülerini Bul sayfasındaki gibi.',
          'Mevcut öğrenciler için oluşturduğunuz davranış kayıtları, Gibbon’un Davranış modülündeki gibi.',
          'Her hafta planlanan dersler', 'Planı olmayan sonraki ders',
          'Bu dönemde davranış kaydı yok.', 'Bu dönemde olumsuz kayıt yok.',
          'Bu dönemde olumlu kayıt yok.', 'Kaydı olmayanlar: {list}', 'Bu dönem ders programında ders yok.',
          'Her hafta kayıtlar', 'Bu dönem', 'Bu dönem şimdiye kadar', 'Bu hafta', 'Gelecek hafta',
          'Son okul haftası'],
    'P': [('{count} dersten {planned} planlandı', '{count} dersten {planned} planlandı'),
          ('{count} ödevli', '{count} ödevli'),
          ('{count} kayıt', '{count} kayıt'),
          ('{count} olumsuz kayıt', '{count} olumsuz kayıt'),
          ('{count} olumlu kayıt', '{count} olumlu kayıt'),
          ('{count} personel tarafından kaydedildi', '{count} personel tarafından kaydedildi'),
          ('{count} öğrenciden {done} olumsuz kayıtlı', '{count} öğrenciden {done} olumsuz kayıtlı')],
    'G': ['Davranış', 'Gözlem'],
},
'uk_UA': {
    'T': ['Урок у розкладі вважається запланованим, коли його заняття того дня має план уроку в Планувальнику уроків на час, що перетинається, '
          'тож один план може охопити здвоєний урок. Неробочі дні та заняття поза розкладом не враховуються. '
          'Урок із двома вчителями рахується кожному з них.',
          'Записи про поведінку поточних учнів, як у розділі Gibbon «Знайдіть схеми поведінки».',
          'Записи про поведінку, які ви створили для поточних учнів, як у модулі Gibbon «Поведінка».',
          'Заплановані уроки щотижня', 'Наступний урок без плану',
          'У цей період немає записів про поведінку.', 'У цей період немає негативних записів.',
          'У цей період немає позитивних записів.', 'Без записів: {list}', 'У цьому семестрі в розкладі немає уроків.',
          'Записи щотижня', 'Цей семестр', 'Цей семестр досі', 'Цього тижня', 'Наступного тижня',
          'Останній навчальний тиждень'],
    'P': labels(4, 'Заплановано уроків: {planned} з {count}', 'З домашнім завданням: {count}', 'Записи: {count}',
                'Негативні записи: {count}', 'Позитивні записи: {count}', 'Записали працівники: {count}',
                'Учні з негативним записом: {done} з {count}'),
    'G': ['Поведінка', 'Спостереження'],
},
'ur_PK': {
    'T': ['ٹائم ٹیبل کا پیریڈ اس وقت منصوبہ بند مانا جاتا ہے جب اس کی کلاس کا اس دن پلانر میں ایسے وقت کا سبق کا منصوبہ ہو جو اس سے ملتا ہو، '
          'اس لیے ایک منصوبہ ڈبل پیریڈ کا احاطہ کر سکتا ہے۔ اسکول بند ہونے کے دن اور ٹائم ٹیبل سے باہر کلاسیں شامل نہیں۔ '
          'دو اساتذہ کا پیریڈ ہر ایک کے لیے گنا جاتا ہے۔',
          'موجودہ طلبہ کے رویے کے ریکارڈ، جیسے Gibbon کے «طرز عمل/بیہیویر کے پیٹرن تلاش کریں» میں۔',
          'موجودہ طلبہ کے لیے آپ کے بنائے ہوئے رویے کے ریکارڈ، جیسے Gibbon کے رویہ ماڈیول میں۔',
          'ہر ہفتے منصوبہ بند پیریڈ', 'بغیر منصوبے کا اگلا پیریڈ',
          'اس مدت میں رویے کا کوئی ریکارڈ نہیں۔', 'اس مدت میں کوئی منفی ریکارڈ نہیں۔',
          'اس مدت میں کوئی مثبت ریکارڈ نہیں۔', 'بغیر ریکارڈ: {list}', 'اس ٹرم میں ٹائم ٹیبل میں کوئی پیریڈ نہیں۔',
          'ہر ہفتے کے ریکارڈ', 'یہ ٹرم', 'یہ ٹرم اب تک', 'اس ہفتے', 'اگلے ہفتے',
          'اسکول کا آخری ہفتہ'],
    'P': [('{count} میں سے {planned} پیریڈ منصوبہ بند', '{count} میں سے {planned} پیریڈ منصوبہ بند'),
          ('{count} ہوم ورک کے ساتھ', '{count} ہوم ورک کے ساتھ'),
          ('{count} ریکارڈ', '{count} ریکارڈز'),
          ('{count} منفی ریکارڈ', '{count} منفی ریکارڈز'),
          ('{count} مثبت ریکارڈ', '{count} مثبت ریکارڈز'),
          ('{count} عملہ رکن نے درج کیا', '{count} عملہ ارکان نے درج کیے'),
          ('{count} میں سے {done} طالب علم کا منفی ریکارڈ', '{count} میں سے {done} طلبہ کا منفی ریکارڈ')],
    'G': ['رویہ', 'مشاہدہ'],
},
'vi_VN': {
    'T': ['Một tiết trong thời khóa biểu được coi là đã có kế hoạch khi lớp học đó có giáo án trong Kế hoạch bài dạy vào ngày đó ở khung giờ trùng nhau, '
          'nên một giáo án có thể bao gồm một tiết đôi. Ngày trường nghỉ và lớp học ngoài thời khóa biểu không được tính. '
          'Tiết có hai giáo viên được tính cho mỗi người.',
          'Bản ghi hành vi của học sinh hiện tại, như trong Tìm Hành vi của các Học viên của Gibbon.',
          'Bản ghi hành vi bạn đã tạo cho học sinh hiện tại, như trong mô-đun Hành vi của Gibbon.',
          'Số tiết có kế hoạch mỗi tuần', 'Tiết tiếp theo chưa có kế hoạch',
          'Không có bản ghi hành vi nào trong khoảng thời gian này.', 'Không có bản ghi tiêu cực nào trong khoảng thời gian này.',
          'Không có bản ghi tích cực nào trong khoảng thời gian này.', 'Không có bản ghi: {list}', 'Không có tiết nào trong thời khóa biểu học kỳ này.',
          'Bản ghi mỗi tuần', 'Học kỳ này', 'Học kỳ này đến nay', 'Tuần này', 'Tuần sau',
          'Tuần học cuối cùng'],
    'P': [('{planned}/{count} tiết đã có kế hoạch',),
          ('{count} có bài tập về nhà',),
          ('{count} bản ghi',),
          ('{count} bản ghi tiêu cực',),
          ('{count} bản ghi tích cực',),
          ('do {count} nhân viên ghi nhận',),
          ('{done}/{count} học sinh có bản ghi tiêu cực',)],
    'G': ['Hành vi', 'Quan sát'],
},
'zh_CN': {
    'T': ['当一个教学班当天在“教学计划”中有与课时时间重叠的教案时，课表上的该节课即视为已备课，'
          '因此一份教案可以覆盖连堂课。学校关闭的日子和停课的教学班不计入。'
          '两位教师共同任教的课分别计入每位教师。',
          '在读学生的表现记录，与 Gibbon 的“查找表现模式”相同。',
          '您为在读学生创建的表现记录，与 Gibbon 的“表现”模块相同。',
          '每周已备课节数', '下一节未备课的课',
          '这段时间没有表现记录。', '这段时间没有负面记录。',
          '这段时间没有正面记录。', '无记录：{list}', '本学期课表上没有课。',
          '每周记录', '本学期', '本学期至今', '本周', '下周',
          '最后一个教学周'],
    'P': [('{count} 节课中 {planned} 节已备课',),
          ('{count} 节有作业',),
          ('{count} 条记录',),
          ('{count} 条负面记录',),
          ('{count} 条正面记录',),
          ('由 {count} 名教职员记录',),
          ('{count} 名学生中 {done} 名有负面记录',)],
    'G': ['表现', '观察'],
},
'zh_HK': {
    'T': ['當一個科目班當天在「計劃表」中有與課節時間重疊的教案時，時間表上的該節課即視為已備課，'
          '因此一份教案可以涵蓋連堂。學校關閉的日子及停課的科目班不計算在內。'
          '由兩位老師任教的課節分別計入每位老師。',
          '在讀學生的行為記錄，與 Gibbon 的「尋找行為的模式」相同。',
          '你為在讀學生建立的行為記錄，與 Gibbon 的「行為」模組相同。',
          '每週已備課節數', '下一節未備課的課',
          '這段期間沒有行為記錄。', '這段期間沒有負面記錄。',
          '這段期間沒有正面記錄。', '沒有記錄：{list}', '本學期時間表上沒有課。',
          '每週記錄', '本學期', '本學期至今', '本週', '下週',
          '最後一個上課週'],
    'P': [('{count} 節課中 {planned} 節已備課',),
          ('{count} 節有家課',),
          ('{count} 項記錄',),
          ('{count} 項負面記錄',),
          ('{count} 項正面記錄',),
          ('由 {count} 名教職員記錄',),
          ('{count} 名學生中 {done} 名有負面記錄',)],
    'G': ['行為', '觀察'],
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
        add = {k: v for k, v in zip(GKEYS, d['G']) if ns['FINAL'].get(k) != v}
        if add:
            assert f.rstrip().endswith('}'), L
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights Behaviour (app 1.16.30)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
