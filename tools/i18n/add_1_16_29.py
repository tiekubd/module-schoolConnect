# One-off (9 Dec 2026): for app 1.16.29 / module 1.16.29, Insights "Markbook"
# tab (markbook big picture: columns marked, missing marks, class averages).
#
# A: app-only strings, into LANG.py T (and P for the four plurals), every
#    language but en_US. The footnote names the Markbook as Gibbon does in
#    that language (Gibbon's own word for "Markbook"). Languages with three or
#    more plural forms, and Hebrew, use a "Label: {count}" pattern, as in
#    add_1_16_27.py and add_1_16_28.py.
# G: Gibbon strings "Columns" and "Weighting" (column details), into
#    LANG_final.py FINAL where Gibbon's is missing or wrong (ja/zh "Columns"
#    = a newspaper column; it "Weighting" = evaluation, vi = body weight).
#
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    'Nothing marked',
    'Missing marks',
    'Nothing marked yet',
    'No columns this term',
    'Last marked',
    'Marked {date}',
    'Class average',
    'Students missing marks',
    'No classes to show.',
    'No classes match this filter.',
    'All marks are entered in the marked columns.',
    "This term's columns. A missing mark is a student in the class with no mark in a column marked complete. "
    "Averages are worked out as in Gibbon's Markbook: the default assessment scale, numeric marks, and each column's weighting.",
]
PKEYS = ['{count} class with nothing marked', '{count} missing mark', '{done} of {count} class fully marked',
         '{marked} of {count} column marked']
GKEYS = ['Columns', 'Weighting']


def labels(n, nothing, missing, fully, marked):
    """Plural strings as labels, the same text for each of the n forms."""
    return [(nothing,) * n, (missing,) * n, (fully,) * n, (marked,) * n]


def es(book):
    return {
        'T': ['Sin calificar', 'Calificaciones faltantes', 'Aún sin calificar', 'Sin columnas este trimestre',
              'Última calificación', 'Calificado el {date}', 'Promedio de la clase', 'Estudiantes con calificaciones faltantes',
              'No hay clases para mostrar.', 'Ninguna clase coincide con este filtro.',
              'Todas las calificaciones están ingresadas en las columnas completadas.',
              'Columnas de este trimestre. Una calificación faltante es un estudiante de la clase sin calificación en una columna marcada como completa. '
              f'Los promedios se calculan como en el {book} de Gibbon: la escala de evaluación predeterminada, las calificaciones numéricas y la ponderación de cada columna.'],
        'P': [('{count} clase sin calificar', '{count} clases sin calificar'),
              ('{count} calificación faltante', '{count} calificaciones faltantes'),
              ('{done} de {count} clase completamente calificada', '{done} de {count} clases completamente calificadas'),
              ('{marked} de {count} columna calificada', '{marked} de {count} columnas calificadas')],
        'G': ['Columnas', 'Ponderación'],
    }


D = {
'af_ZA': {
    'T': ['Niks gemerk nie', 'Ontbrekende punte', 'Nog niks gemerk nie', 'Geen kolomme hierdie kwartaal nie',
          'Laas gemerk', 'Gemerk {date}', 'Klasgemiddeld', 'Leerders met ontbrekende punte',
          'Geen klasse om te wys nie.', 'Geen klasse pas by hierdie filter nie.',
          'Alle punte is in die gemerkte kolomme ingevul.',
          "Hierdie kwartaal se kolomme. 'n Ontbrekende punt is 'n leerder in die klas sonder 'n punt in 'n kolom wat as voltooi gemerk is. "
          "Gemiddeldes word bereken soos in Gibbon se Puntestaat: die standaard assesseringskaal, numeriese punte en elke kolom se gewig."],
    'P': [('{count} klas met niks gemerk nie', '{count} klasse met niks gemerk nie'),
          ('{count} ontbrekende punt', '{count} ontbrekende punte'),
          ('{done} van {count} klas volledig gemerk', '{done} van {count} klasse volledig gemerk'),
          ('{marked} van {count} kolom gemerk', '{marked} van {count} kolomme gemerk')],
    'G': ['Kolomme', 'Gewig'],
},
'ar_SA': {
    'T': ['لم يُرصد شيء', 'درجات ناقصة', 'لم يُرصد شيء بعد', 'لا أعمدة في هذا الفصل الدراسي',
          'آخر رصد', 'رُصد في {date}', 'متوسط الصف', 'طلاب لديهم درجات ناقصة',
          'لا توجد صفوف لعرضها.', 'لا توجد صفوف تطابق هذا التصفية.',
          'كل الدرجات مُدخلة في الأعمدة المكتملة.',
          'أعمدة هذا الفصل الدراسي. الدرجة الناقصة هي طالب في الصف ليس له درجة في عمود مُعلَّم كمكتمل. '
          'تُحسب المتوسطات كما في سجل الدرجات في Gibbon: مقياس التقييم الافتراضي، والدرجات الرقمية، ووزن كل عمود.'],
    'P': labels(6, 'صفوف لم يُرصد فيها شيء: {count}', 'درجات ناقصة: {count}',
                'صفوف مكتملة الرصد: {done} من {count}', 'أعمدة مرصودة: {marked} من {count}'),
    'G': ['الأعمدة', 'الوزن'],
},
'ca_ES': {
    'T': ['Res qualificat', 'Notes que falten', 'Encara res qualificat', 'Cap columna aquest trimestre',
          'Última qualificació', 'Qualificat el {date}', 'Mitjana de la classe', 'Alumnes amb notes que falten',
          'No hi ha classes per mostrar.', 'Cap classe coincideix amb aquest filtre.',
          'Totes les notes estan introduïdes a les columnes completades.',
          "Columnes d'aquest trimestre. Una nota que falta és un alumne de la classe sense nota en una columna marcada com a feta. "
          "Les mitjanes es calculen com al Quadern de notes de Gibbon: l'escala d'avaluació per defecte, les notes numèriques i el pes de cada columna."],
    'P': [('{count} classe sense res qualificat', '{count} classes sense res qualificat'),
          ('{count} nota que falta', '{count} notes que falten'),
          ('{done} de {count} classe totalment qualificada', '{done} de {count} classes totalment qualificades'),
          ('{marked} de {count} columna qualificada', '{marked} de {count} columnes qualificades')],
    'G': ['Columnes', 'Pes'],
},
'de_DE': {
    'T': ['Nichts bewertet', 'Fehlende Noten', 'Noch nichts bewertet', 'Keine Spalten in diesem Halbjahr',
          'Zuletzt bewertet', 'Bewertet am {date}', 'Klassendurchschnitt', 'Schüler/innen mit fehlenden Noten',
          'Keine Klassen anzuzeigen.', 'Keine Klassen passen zu diesem Filter.',
          'Alle Noten in den abgeschlossenen Spalten sind eingetragen.',
          'Spalten dieses Halbjahres. Eine fehlende Note ist ein/e Schüler/in der Klasse ohne Note in einer als abgeschlossen markierten Spalte. '
          'Die Durchschnitte werden wie im Notenbuch von Gibbon berechnet: Standard-Bewertungsskala, numerische Noten und die Gewichtung jeder Spalte.'],
    'P': [('{count} Klasse ohne Bewertung', '{count} Klassen ohne Bewertung'),
          ('{count} fehlende Note', '{count} fehlende Noten'),
          ('{done} von {count} Klasse vollständig bewertet', '{done} von {count} Klassen vollständig bewertet'),
          ('{marked} von {count} Spalte bewertet', '{marked} von {count} Spalten bewertet')],
    'G': ['Spalten', 'Gewichtung'],
},
'el_GR': {
    'T': ['Τίποτα βαθμολογημένο', 'Βαθμοί που λείπουν', 'Τίποτα βαθμολογημένο ακόμα', 'Καμία στήλη αυτό το τρίμηνο',
          'Τελευταία βαθμολόγηση', 'Βαθμολογήθηκε {date}', 'Μέσος όρος τάξης', 'Μαθητές με βαθμούς που λείπουν',
          'Δεν υπάρχουν τάξεις για εμφάνιση.', 'Καμία τάξη δεν ταιριάζει με αυτό το φίλτρο.',
          'Όλοι οι βαθμοί έχουν καταχωριστεί στις ολοκληρωμένες στήλες.',
          'Οι στήλες αυτού του τριμήνου. Βαθμός που λείπει είναι ένας μαθητής της τάξης χωρίς βαθμό σε στήλη σημειωμένη ως ολοκληρωμένη. '
          'Οι μέσοι όροι υπολογίζονται όπως στο Βαθμολόγιο του Gibbon: η προεπιλεγμένη κλίμακα αξιολόγησης, οι αριθμητικοί βαθμοί και η βαρύτητα κάθε στήλης.'],
    'P': [('{count} τάξη χωρίς βαθμολόγηση', '{count} τάξεις χωρίς βαθμολόγηση'),
          ('{count} βαθμός που λείπει', '{count} βαθμοί που λείπουν'),
          ('{done} από {count} τάξη πλήρως βαθμολογημένη', '{done} από {count} τάξεις πλήρως βαθμολογημένες'),
          ('{marked} από {count} στήλη βαθμολογημένη', '{marked} από {count} στήλες βαθμολογημένες')],
    'G': ['Στήλες', 'Βαρύτητα'],
},
'es_DO': es('Libro de calificaciones'),
'es_ES': es('Libro de Calificaciones'),
'es_MX': es('Libro de Calificaciones'),
'fr_FR': {
    'T': ['Rien de noté', 'Notes manquantes', 'Rien de noté pour l’instant', 'Aucune colonne ce trimestre',
          'Dernière notation', 'Noté le {date}', 'Moyenne de la classe', 'Élèves avec des notes manquantes',
          'Aucune classe à afficher.', 'Aucune classe ne correspond à ce filtre.',
          'Toutes les notes sont saisies dans les colonnes terminées.',
          'Colonnes de ce trimestre. Une note manquante est un élève de la classe sans note dans une colonne marquée comme terminée. '
          'Les moyennes sont calculées comme dans le Carnet de notes de Gibbon : l’échelle d’évaluation par défaut, les notes numériques et la pondération de chaque colonne.'],
    'P': [('{count} classe sans aucune note', '{count} classes sans aucune note'),
          ('{count} note manquante', '{count} notes manquantes'),
          ('{done} classe sur {count} entièrement notée', '{done} classes sur {count} entièrement notées'),
          ('{marked} colonne notée sur {count}', '{marked} colonnes notées sur {count}')],
    'G': ['Colonnes', 'Pondération'],
},
'he_IL': {
    'T': ['לא נוזנו ציונים', 'ציונים חסרים', 'עדיין לא נוזנו ציונים', 'אין עמודות במחצית זו',
          'הוזנו לאחרונה', 'הוזנו ב-{date}', 'ממוצע כיתה', 'תלמידים עם ציונים חסרים',
          'אין כיתות להצגה.', 'אין כיתות שמתאימות למסנן זה.',
          'כל הציונים הוזנו בעמודות שהושלמו.',
          'עמודות המחצית הזו. ציון חסר הוא תלמיד בכיתה ללא ציון בעמודה שסומנה כהושלמה. '
          'הממוצעים מחושבים כמו ביומן הציונים של Gibbon: סולם ההערכה ברירת המחדל, ציונים מספריים והשקילה של כל עמודה.'],
    'P': labels(2, 'כיתות ללא ציונים: {count}', 'ציונים חסרים: {count}',
                'כיתות שהוזנו במלואן: {done} מתוך {count}', 'עמודות שהוזנו: {marked} מתוך {count}'),
    'G': ['עמודות', 'שקילה'],
},
'hr_HR': {
    'T': ['Ništa ocijenjeno', 'Ocjene koje nedostaju', 'Još ništa ocijenjeno', 'Nema stupaca u ovom polugodištu',
          'Zadnje ocjenjivanje', 'Ocijenjeno {date}', 'Prosjek razreda', 'Učenici kojima nedostaju ocjene',
          'Nema razreda za prikaz.', 'Nijedan razred ne odgovara ovom filtru.',
          'Sve ocjene su unesene u dovršene stupce.',
          'Stupci ovog polugodišta. Ocjena koja nedostaje je učenik u razredu bez ocjene u stupcu označenom kao dovršen. '
          'Prosjeci se računaju kao u Imeniku ocjena u Gibbonu: zadana skala za procjenu, brojčane ocjene i težina svakog stupca.'],
    'P': labels(3, 'Razredi bez ocjena: {count}', 'Ocjene koje nedostaju: {count}',
                'Potpuno ocijenjeni razredi: {done} od {count}', 'Ocijenjeni stupci: {marked} od {count}'),
    'G': ['Stupci', 'Težina'],
},
'it_IT': {
    'T': ['Niente valutato', 'Voti mancanti', 'Ancora niente valutato', 'Nessuna colonna in questo periodo',
          'Ultima valutazione', 'Valutato il {date}', 'Media della classe', 'Studenti con voti mancanti',
          'Nessuna classe da mostrare.', 'Nessuna classe corrisponde a questo filtro.',
          'Tutti i voti sono inseriti nelle colonne completate.',
          'Colonne di questo periodo. Un voto mancante è uno studente della classe senza voto in una colonna segnata come completa. '
          'Le medie sono calcolate come nel Registro Voti di Gibbon: la scala di valutazione predefinita, i voti numerici e la ponderazione di ogni colonna.'],
    'P': [('{count} classe senza valutazioni', '{count} classi senza valutazioni'),
          ('{count} voto mancante', '{count} voti mancanti'),
          ('{done} di {count} classe valutata del tutto', '{done} di {count} classi valutate del tutto'),
          ('{marked} di {count} colonna valutata', '{marked} di {count} colonne valutate')],
    'G': ['Colonne', 'Ponderazione'],
},
'ja_JP': {
    'T': ['評価なし', '未入力の評価', 'まだ評価なし', '今学期の列なし',
          '最終評価日', '{date}に評価', 'クラス平均', '評価が未入力の生徒',
          '表示するクラスはありません。', 'このフィルターに一致するクラスはありません。',
          '完了した列の評価はすべて入力済みです。',
          '今学期の列です。未入力の評価とは、完了とした列に評価がないクラスの生徒です。'
          '平均はGibbonの成績簿と同じ方法で計算します：デフォルトの評価尺度、数値の評価、各列の重み付け。'],
    'P': [('評価なしのクラス {count}',),
          ('未入力の評価 {count}件',),
          ('全評価済みのクラス {done} / {count}',),
          ('評価済みの列 {marked} / {count}',)],
    'G': ['列', '重み付け'],
},
'lt_LT': {
    'T': ['Nieko neįvertinta', 'Trūkstami pažymiai', 'Dar nieko neįvertinta', 'Šį trimestrą stulpelių nėra',
          'Paskutinį kartą vertinta', 'Įvertinta {date}', 'Klasės vidurkis', 'Mokiniai, kuriems trūksta pažymių',
          'Nėra klasių, kurias būtų galima rodyti.', 'Nė viena klasė neatitinka šio filtro.',
          'Visi pažymiai užbaigtuose stulpeliuose įrašyti.',
          'Šio trimestro stulpeliai. Trūkstamas pažymys – klasės mokinys be pažymio stulpelyje, pažymėtame kaip atliktas. '
          'Vidurkiai skaičiuojami kaip Gibbon Pažymių dienyne: numatytoji vertinimo skalė, skaitiniai pažymiai ir kiekvieno stulpelio svoris.'],
    'P': labels(3, 'Klasės be pažymių: {count}', 'Trūkstami pažymiai: {count}',
                'Visiškai įvertintos klasės: {done} iš {count}', 'Įvertinti stulpeliai: {marked} iš {count}'),
    'G': ['Stulpeliai', 'Svoris'],
},
'nl_NL': {
    'T': ['Niets beoordeeld', 'Ontbrekende cijfers', 'Nog niets beoordeeld', 'Geen kolommen deze periode',
          'Laatst beoordeeld', 'Beoordeeld op {date}', 'Klasgemiddelde', 'Leerlingen met ontbrekende cijfers',
          'Geen klassen om te tonen.', 'Geen klassen voldoen aan dit filter.',
          'Alle cijfers in de voltooide kolommen zijn ingevuld.',
          'Kolommen van deze periode. Een ontbrekend cijfer is een leerling van de klas zonder cijfer in een kolom die als voltooid is gemarkeerd. '
          'Gemiddelden worden berekend zoals in de Cijferlijst van Gibbon: de standaard beoordelingsschaal, numerieke cijfers en de weging van elke kolom.'],
    'P': [('{count} klas zonder cijfers', '{count} klassen zonder cijfers'),
          ('{count} ontbrekend cijfer', '{count} ontbrekende cijfers'),
          ('{done} van {count} klas volledig beoordeeld', '{done} van {count} klassen volledig beoordeeld'),
          ('{marked} van {count} kolom beoordeeld', '{marked} van {count} kolommen beoordeeld')],
    'G': ['Kolommen', 'Weging'],
},
'pl_PL': {
    'T': ['Nic nie ocenione', 'Brakujące oceny', 'Jeszcze nic nie ocenione', 'Brak kolumn w tym semestrze',
          'Ostatnio oceniono', 'Ocenione {date}', 'Średnia klasy', 'Uczniowie z brakującymi ocenami',
          'Brak klas do wyświetlenia.', 'Żadna klasa nie pasuje do tego filtra.',
          'Wszystkie oceny w ukończonych kolumnach są wpisane.',
          'Kolumny z tego semestru. Brakująca ocena to uczeń klasy bez oceny w kolumnie oznaczonej jako wykonana. '
          'Średnie są liczone jak w Dzienniku ocen w Gibbonie: domyślna skala oceny, oceny liczbowe i waga każdej kolumny.'],
    'P': labels(4, 'Klasy bez ocen: {count}', 'Brakujące oceny: {count}',
                'Klasy w pełni ocenione: {done} z {count}', 'Ocenione kolumny: {marked} z {count}'),
    'G': ['Kolumny', 'Ważenie'],
},
'pt_BR': {
    'T': ['Nada avaliado', 'Notas faltando', 'Nada avaliado ainda', 'Nenhuma coluna neste período',
          'Última avaliação', 'Avaliado em {date}', 'Média da turma', 'Alunos com notas faltando',
          'Nenhuma turma para mostrar.', 'Nenhuma turma corresponde a este filtro.',
          'Todas as notas estão lançadas nas colunas concluídas.',
          'Colunas deste período. Uma nota faltando é um aluno da turma sem nota em uma coluna marcada como concluída. '
          'As médias são calculadas como no Diário de Notas do Gibbon: a escala padrão de avaliação, as notas numéricas e a ponderação de cada coluna.'],
    'P': [('{count} turma sem notas', '{count} turmas sem notas'),
          ('{count} nota faltando', '{count} notas faltando'),
          ('{done} de {count} turma totalmente avaliada', '{done} de {count} turmas totalmente avaliadas'),
          ('{marked} de {count} coluna avaliada', '{marked} de {count} colunas avaliadas')],
    'G': ['Colunas', 'Ponderação'],
},
'pt_PT': {
    'T': ['Nada classificado', 'Classificações em falta', 'Ainda nada classificado', 'Nenhuma coluna neste período',
          'Última classificação', 'Classificado a {date}', 'Média da turma', 'Estudantes com classificações em falta',
          'Nenhuma turma para mostrar.', 'Nenhuma turma corresponde a este filtro.',
          'Todas as classificações estão lançadas nas colunas concluídas.',
          'Colunas deste período. Uma classificação em falta é um estudante da turma sem classificação numa coluna marcada como concluída. '
          'As médias são calculadas como no Livro de Classificações do Gibbon: a escala de avaliação padrão, as classificações numéricas e a ponderação de cada coluna.'],
    'P': [('{count} turma sem classificações', '{count} turmas sem classificações'),
          ('{count} classificação em falta', '{count} classificações em falta'),
          ('{done} de {count} turma totalmente classificada', '{done} de {count} turmas totalmente classificadas'),
          ('{marked} de {count} coluna classificada', '{marked} de {count} colunas classificadas')],
    'G': ['Colunas', 'Ponderação'],
},
'ro_RO': {
    'T': ['Nimic notat', 'Note lipsă', 'Încă nimic notat', 'Nicio coloană în acest semestru',
          'Ultima notare', 'Notat pe {date}', 'Media clasei', 'Elevi cu note lipsă',
          'Nicio clasă de afișat.', 'Nicio clasă nu corespunde acestui filtru.',
          'Toate notele sunt introduse în coloanele finalizate.',
          'Coloanele acestui semestru. O notă lipsă este un elev al clasei fără notă într-o coloană marcată ca finalizată. '
          'Mediile se calculează ca în Catalogul din Gibbon: scala de evaluare implicită, notele numerice și ponderea fiecărei coloane.'],
    'P': labels(3, 'Clase fără note: {count}', 'Note lipsă: {count}',
                'Clase notate complet: {done} din {count}', 'Coloane notate: {marked} din {count}'),
    'G': ['Coloane', 'Pondere'],
},
'sq_AL': {
    'T': ['Asgjë e vlerësuar', 'Nota që mungojnë', 'Ende asgjë e vlerësuar', 'Asnjë kolonë këtë periudhë',
          'Vlerësimi i fundit', 'Vlerësuar më {date}', 'Mesatarja e klasës', 'Nxënës me nota që mungojnë',
          'Nuk ka klasa për të shfaqur.', 'Asnjë klasë nuk përputhet me këtë filtër.',
          'Të gjitha notat janë vendosur në kolonat e kryera.',
          'Kolonat e kësaj periudhe. Një notë që mungon është një nxënës i klasës pa notë në një kolonë të shënuar si e kryer. '
          'Mesataret llogariten si në Regjistrin e notave të Gibbon: shkalla standarde e vlerësimit, notat numerike dhe ponderimi i çdo kolone.'],
    'P': [('{count} klasë pa asgjë të vlerësuar', '{count} klasa pa asgjë të vlerësuar'),
          ('{count} notë që mungon', '{count} nota që mungojnë'),
          ('{done} nga {count} klasë e vlerësuar plotësisht', '{done} nga {count} klasa të vlerësuara plotësisht'),
          ('{marked} nga {count} kolonë e vlerësuar', '{marked} nga {count} kolona të vlerësuara')],
    'G': ['Kolonat', 'Ponderimi'],
},
'th_TH': {
    'T': ['ยังไม่ได้ให้คะแนน', 'คะแนนที่ขาด', 'ยังไม่ได้ให้คะแนนเลย', 'ไม่มีคอลัมน์ในภาคเรียนนี้',
          'ให้คะแนนล่าสุด', 'ให้คะแนนเมื่อ {date}', 'คะแนนเฉลี่ยของชั้น', 'นักเรียนที่ขาดคะแนน',
          'ไม่มีชั้นเรียนที่จะแสดง', 'ไม่มีชั้นเรียนที่ตรงกับตัวกรองนี้',
          'ใส่คะแนนครบในคอลัมน์ที่เสร็จแล้ว',
          'คอลัมน์ของภาคเรียนนี้ คะแนนที่ขาดคือนักเรียนในชั้นที่ไม่มีคะแนนในคอลัมน์ที่ทำเครื่องหมายว่าเสร็จแล้ว '
          'คะแนนเฉลี่ยคำนวณเหมือนในสมุดบันทึกคะแนนของ Gibbon: ใช้ระดับการประเมินค่าเริ่มต้น คะแนนที่เป็นตัวเลข และน้ำหนักของแต่ละคอลัมน์'],
    'P': [('ชั้นเรียนที่ยังไม่ได้ให้คะแนน {count} ชั้น',),
          ('คะแนนที่ขาด {count} รายการ',),
          ('ให้คะแนนครบ {done} จาก {count} ชั้น',),
          ('ให้คะแนนแล้ว {marked} จาก {count} คอลัมน์',)],
    'G': ['คอลัมน์', 'น้ำหนัก'],
},
'tr_TR': {
    'T': ['Not girilmedi', 'Eksik notlar', 'Henüz not girilmedi', 'Bu dönem sütun yok',
          'Son not girişi', '{date} tarihinde not girildi', 'Sınıf ortalaması', 'Eksik notu olan öğrenciler',
          'Gösterilecek sınıf yok.', 'Bu filtreye uyan sınıf yok.',
          'Tamamlanan sütunlardaki tüm notlar girildi.',
          'Bu dönemin sütunları. Eksik not, tamamlandı olarak işaretlenmiş bir sütunda notu olmayan sınıftaki bir öğrencidir. '
          "Ortalamalar Gibbon'un Puan Defteri'ndeki gibi hesaplanır: varsayılan değerlendirme ölçeği, sayısal notlar ve her sütunun ağırlığı."],
    'P': [('Not girilmeyen {count} sınıf', 'Not girilmeyen {count} sınıf'),
          ('{count} eksik not', '{count} eksik not'),
          ('{count} sınıfın {done} tanesi tamamen notlandı', '{count} sınıfın {done} tanesi tamamen notlandı'),
          ('{count} sütunun {marked} tanesi notlandı', '{count} sütunun {marked} tanesi notlandı')],
    'G': ['Sütunlar', 'Ağırlık'],
},
'uk_UA': {
    'T': ['Нічого не оцінено', 'Пропущені оцінки', 'Ще нічого не оцінено', 'Немає стовпців у цьому семестрі',
          'Востаннє оцінено', 'Оцінено {date}', 'Середнє класу', 'Учні з пропущеними оцінками',
          'Немає класів для показу.', 'Жоден клас не відповідає цьому фільтру.',
          'Усі оцінки у виконаних стовпцях внесено.',
          'Стовпці цього семестру. Пропущена оцінка — це учень класу без оцінки у стовпці, позначеному як виконаний. '
          'Середні обчислюються як у Журналі оцінок Gibbon: шкала оцінки за замовчуванням, числові оцінки та вага кожного стовпця.'],
    'P': labels(4, 'Класи без оцінок: {count}', 'Пропущені оцінки: {count}',
                'Повністю оцінені класи: {done} з {count}', 'Оцінені стовпці: {marked} з {count}'),
    'G': ['Стовпці', 'Вага'],
},
'ur_PK': {
    'T': ['کچھ نمبر نہیں لگے', 'غائب نمبر', 'ابھی تک کچھ نمبر نہیں لگے', 'اس ٹرم میں کوئی کالم نہیں',
          'آخری بار نمبر لگے', '{date} کو نمبر لگے', 'کلاس کی اوسط', 'غائب نمبروں والے طلبہ',
          'دکھانے کے لیے کوئی کلاس نہیں۔', 'کوئی کلاس اس فلٹر سے میل نہیں کھاتی۔',
          'مکمل کالموں میں تمام نمبر درج ہیں۔',
          'اس ٹرم کے کالم۔ غائب نمبر کلاس کا وہ طالب علم ہے جس کا مکمل نشان زد کالم میں کوئی نمبر نہیں۔ '
          'اوسط Gibbon کی مارک بک کی طرح نکالی جاتی ہے: پہلے سے طے شدہ تشخیصی پیمانہ، عددی نمبر، اور ہر کالم کا وزن۔'],
    'P': [('{count} کلاس جس میں کچھ نمبر نہیں لگے', '{count} کلاسیں جن میں کچھ نمبر نہیں لگے'),
          ('{count} غائب نمبر', '{count} غائب نمبر'),
          ('{count} میں سے {done} کلاس کے مکمل نمبر لگے', '{count} میں سے {done} کلاسوں کے مکمل نمبر لگے'),
          ('{count} میں سے {marked} کالم کے نمبر لگے', '{count} میں سے {marked} کالموں کے نمبر لگے')],
    'G': ['کالمز', 'وزن'],
},
'vi_VN': {
    'T': ['Chưa chấm điểm', 'Điểm còn thiếu', 'Chưa chấm điểm gì', 'Không có cột nào trong học kỳ này',
          'Chấm lần cuối', 'Đã chấm {date}', 'Điểm trung bình lớp', 'Học sinh còn thiếu điểm',
          'Không có lớp nào để hiển thị.', 'Không có lớp nào khớp với bộ lọc này.',
          'Đã nhập đủ điểm trong các cột đã hoàn thành.',
          'Các cột của học kỳ này. Điểm còn thiếu là học sinh trong lớp chưa có điểm ở một cột đã đánh dấu hoàn thành. '
          'Điểm trung bình được tính như trong Sổ điểm của Gibbon: thang đánh giá mặc định, điểm dạng số và trọng số của từng cột.'],
    'P': [('{count} lớp chưa chấm điểm',),
          ('{count} điểm còn thiếu',),
          ('{done}/{count} lớp đã chấm đủ',),
          ('Đã chấm {marked}/{count} cột',)],
    'G': ['Các cột', 'Trọng số'],
},
'zh_CN': {
    'T': ['未评分', '缺少的成绩', '尚未评分', '本学期没有列',
          '最近评分', '评分于 {date}', '班级平均', '缺少成绩的学生',
          '没有可显示的班级。', '没有符合此筛选条件的班级。',
          '已完成的列中所有成绩都已录入。',
          '本学期的列。缺少的成绩指班级中某学生在标记为完成的列中没有成绩。'
          '平均分按 Gibbon 成绩册的方式计算：默认评估量表、数字成绩以及每列的权重。'],
    'P': [('{count} 个班级未评分',),
          ('缺少 {count} 个成绩',),
          ('{done}/{count} 个班级已全部评分',),
          ('已评分 {marked}/{count} 列',)],
    'G': ['列', '权重'],
},
'zh_HK': {
    'T': ['未評分', '缺少的成績', '尚未評分', '本學期沒有欄',
          '最近評分', '評分於 {date}', '班級平均', '缺少成績的學生',
          '沒有可顯示的班級。', '沒有符合此篩選條件的班級。',
          '已完成的欄中所有成績都已輸入。',
          '本學期的欄。缺少的成績指班級中某學生在標記為完成的欄中沒有成績。'
          '平均分按 Gibbon 成績冊的方式計算：預設評估量表、數字成績以及每欄的比重。'],
    'P': [('{count} 個班級未評分',),
          ('缺少 {count} 個成績',),
          ('{done}/{count} 個班級已全部評分',),
          ('已評分 {marked}/{count} 欄',)],
    'G': ['欄', '比重'],
},
}

if __name__ == '__main__':
    for L in sorted(D):
        d = D[L]
        assert len(d['T']) == len(KEYS) and len(d['P']) == len(PKEYS) and len(d['G']) == len(GKEYS), L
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
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights Markbook (app 1.16.29)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
