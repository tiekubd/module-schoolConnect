# One-off (16 Dec 2026): Insights Parents tab (parent engagement), for app 1.16.35 / module 1.16.34.
# T: 16 app-only strings, P: 3 plurals, into LANG.py, every language but en_US.
# G: Gibbon's "Parents" (the tab name), set in LANG_final.py FINAL only where Gibbon's is wrong:
#    it "Parente" (= relative) -> "Genitori"; sq "Prindi " (singular, trailing space) -> "Prindërit".
# Wording follows each language's existing "Form Group" (Gibbon), "This term", sign-in words and
# "{count} student". Languages with 3+ plural forms and Hebrew/Arabic use "Label: {count}".
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import pprint, re

KEYS = [
    'App',
    "Can't sign in",
    'End of term',
    "Families of this year's students. A family has signed in when a parent signed in to Gibbon or School Connect, or used the app. Parents who are also staff are left out, as they sign in for work. Sign-ins each week come from Gibbon's log.",
    'Families using the app',
    'Last signed in {date}',
    'Never signed in',
    'No form group',
    'No parent can sign in',
    'Parents are staff',
    'Parents signing in each week',
    'Signed in before this school year',
    'Signed in before this term',
    'Signed in this school year',
    'Signed in this term',
    'uses the app',
]
PKEYS = [
    '{count} family uses the app',
    '{count} parent',
    '{count} student this year is not in a family, so their parents are not counted.',
]
GKEYS = ['Parents']
N = [None]


def lab(n, *labels):
    return [(t,) * n for t in labels]


D = {
'af_ZA': {
    'T': ['App', 'Kan nie aanmeld nie', 'Einde van kwartaal',
          "Gesinne van hierdie jaar se leerders. 'n Gesin het aangemeld wanneer 'n ouer by Gibbon of School Connect aangemeld het, "
          "of die app gebruik het. Ouers wat ook personeel is, word uitgelaat, aangesien hulle vir werk aanmeld. "
          "Aanmeldings per week kom uit Gibbon se log.",
          'Gesinne wat die app gebruik', 'Laas aangemeld {date}', 'Nog nooit aangemeld nie', 'Geen registerklas nie',
          'Geen ouer kan aanmeld nie', 'Ouers is personeel', 'Ouers wat elke week aanmeld',
          'Aangemeld voor hierdie skooljaar', 'Aangemeld voor hierdie kwartaal', 'Aangemeld hierdie skooljaar',
          'Aangemeld hierdie kwartaal', 'gebruik die app'],
    'P': [('{count} gesin gebruik die app', '{count} gesinne gebruik die app'), ('{count} ouer', '{count} ouers'),
          ("{count} leerder hierdie jaar is nie in 'n gesin nie, dus word hul ouers nie getel nie.",
           "{count} leerders hierdie jaar is nie in 'n gesin nie, dus word hul ouers nie getel nie.")],
    'G': N,
},
'ar_SA': {
    'T': ['التطبيق', 'لا يمكنه تسجيل الدخول', 'نهاية الفصل الدراسي',
          'عائلات طلاب هذا العام. تُعدّ العائلة قد سجّلت الدخول عندما يسجّل أحد الوالدين الدخول إلى Gibbon أو School Connect، '
          'أو يستخدم التطبيق. يُستبعد الوالدان الذين هم من الموظفين أيضًا، لأنهم يسجّلون الدخول للعمل. '
          'تسجيلات الدخول الأسبوعية مأخوذة من سجل Gibbon.',
          'عائلات تستخدم التطبيق', 'آخر تسجيل دخول: {date}', 'لم يسجّل الدخول قط', 'بدون صف دراسي',
          'لا يمكن لأي من الوالدين تسجيل الدخول', 'الوالدان من الموظفين', 'تسجيل دخول الوالدين كل أسبوع',
          'سجّل الدخول قبل هذا العام الدراسي', 'سجّل الدخول قبل هذا الفصل الدراسي', 'سجّل الدخول هذا العام الدراسي',
          'سجّل الدخول هذا الفصل الدراسي', 'يستخدم التطبيق'],
    'P': lab(6, 'عائلات تستخدم التطبيق: {count}', 'الوالدان: {count}',
             'طلاب هذا العام غير المرتبطين بعائلة: {count}، لذا لا يُحتسب والداهم.'),
    'G': N,
},
'ca_ES': {
    'T': ['App', 'No pot iniciar la sessió', 'Final de trimestre',
          "Famílies de l'alumnat d'aquest curs. Una família ha iniciat la sessió quan un responsable ha iniciat la sessió a Gibbon "
          "o a School Connect, o ha fet servir l'app. Els responsables que també són personal del centre no es compten, ja que "
          "inicien la sessió per feina. Els inicis de sessió de cada setmana surten del registre de Gibbon.",
          "Famílies que fan servir l'app", 'Última sessió: {date}', 'Mai no ha iniciat la sessió', 'Sense grup classe',
          'Cap responsable pot iniciar la sessió', 'Els responsables són personal', 'Responsables que inicien la sessió cada setmana',
          "Sessió iniciada abans d'aquest curs", "Sessió iniciada abans d'aquest trimestre", 'Sessió iniciada aquest curs',
          'Sessió iniciada aquest trimestre', "fa servir l'app"],
    'P': [("{count} família fa servir l'app", "{count} famílies fan servir l'app"), ('{count} responsable', '{count} responsables'),
          ("{count} alumne d'aquest curs no és en cap família, així que no se'n compten els responsables.",
           "{count} alumnes d'aquest curs no són en cap família, així que no se'n compten els responsables.")],
    'G': N,
},
'de_DE': {
    'T': ['App', 'Kann sich nicht anmelden', 'Halbjahresende',
          'Familien der Schüler/innen dieses Schuljahres. Eine Familie hat sich angemeldet, wenn sich ein Elternteil bei Gibbon '
          'oder School Connect angemeldet oder die App benutzt hat. Eltern, die auch Mitarbeiter/innen sind, werden nicht gezählt, '
          'da sie sich für die Arbeit anmelden. Die Anmeldungen pro Woche stammen aus dem Protokoll von Gibbon.',
          'Familien, die die App nutzen', 'Zuletzt angemeldet am {date}', 'Nie angemeldet', 'Keine Klasse',
          'Kein Elternteil kann sich anmelden', 'Eltern sind Mitarbeiter/innen', 'Eltern-Anmeldungen pro Woche',
          'Vor diesem Schuljahr angemeldet', 'Vor diesem Halbjahr angemeldet', 'In diesem Schuljahr angemeldet',
          'In diesem Halbjahr angemeldet', 'nutzt die App'],
    'P': [('{count} Familie nutzt die App', '{count} Familien nutzen die App'), ('{count} Elternteil', '{count} Elternteile'),
          ('{count} Schüler/in dieses Schuljahres gehört zu keiner Familie, daher werden die Eltern nicht gezählt.',
           '{count} Schüler/innen dieses Schuljahres gehören zu keiner Familie, daher werden ihre Eltern nicht gezählt.')],
    'G': N,
},
'el_GR': {
    'T': ['Εφαρμογή', 'Δεν μπορεί να συνδεθεί', 'Τέλος τριμήνου',
          'Οικογένειες των μαθητών αυτής της χρονιάς. Μια οικογένεια έχει συνδεθεί όταν ένας γονέας συνδέθηκε στο Gibbon ή στο '
          'School Connect ή χρησιμοποίησε την εφαρμογή. Οι γονείς που είναι και μέλη του προσωπικού δεν μετρούν, αφού συνδέονται '
          'για τη δουλειά τους. Οι συνδέσεις ανά εβδομάδα προέρχονται από το αρχείο καταγραφής του Gibbon.',
          'Οικογένειες που χρησιμοποιούν την εφαρμογή', 'Τελευταία σύνδεση {date}', 'Δεν έχει συνδεθεί ποτέ', 'Χωρίς τμήμα',
          'Κανένας γονέας δεν μπορεί να συνδεθεί', 'Οι γονείς είναι προσωπικό', 'Συνδέσεις γονέων ανά εβδομάδα',
          'Σύνδεση πριν από αυτή τη σχολική χρονιά', 'Σύνδεση πριν από αυτό το τρίμηνο', 'Σύνδεση αυτή τη σχολική χρονιά',
          'Σύνδεση αυτό το τρίμηνο', 'χρησιμοποιεί την εφαρμογή'],
    'P': [('{count} οικογένεια χρησιμοποιεί την εφαρμογή', '{count} οικογένειες χρησιμοποιούν την εφαρμογή'),
          ('{count} γονέας', '{count} γονείς'),
          ('{count} μαθητής αυτής της χρονιάς δεν ανήκει σε οικογένεια, οπότε οι γονείς του δεν μετρούν.',
           '{count} μαθητές αυτής της χρονιάς δεν ανήκουν σε οικογένεια, οπότε οι γονείς τους δεν μετρούν.')],
    'G': N,
},
'fr_FR': {
    'T': ['Appli', 'Ne peut pas se connecter', 'Fin de trimestre',
          "Familles des élèves de cette année. Une famille s'est connectée quand un parent s'est connecté à Gibbon ou à School Connect, "
          "ou a utilisé l'application. Les parents qui font aussi partie du personnel ne sont pas comptés, car ils se connectent pour "
          "leur travail. Les connexions par semaine viennent du journal de Gibbon.",
          "Familles qui utilisent l'application", 'Dernière connexion le {date}', 'Jamais connecté', 'Sans classe',
          'Aucun parent ne peut se connecter', 'Parents membres du personnel', 'Parents connectés chaque semaine',
          'Connecté avant cette année scolaire', 'Connecté avant ce trimestre', 'Connecté cette année scolaire',
          'Connecté ce trimestre', "utilise l'application"],
    'P': [("{count} famille utilise l'application", "{count} familles utilisent l'application"), ('{count} parent', '{count} parents'),
          ("{count} élève de cette année n'est dans aucune famille : ses parents ne sont donc pas comptés.",
           "{count} élèves de cette année ne sont dans aucune famille : leurs parents ne sont donc pas comptés.")],
    'G': N,
},
'he_IL': {
    'T': ['אפליקציה', 'לא יכול להתחבר', 'סוף המחצית',
          'משפחות של תלמידי השנה. משפחה נחשבת כמחוברת כאשר הורה התחבר ל-Gibbon או ל-School Connect, או השתמש באפליקציה. '
          'הורים שהם גם אנשי צוות אינם נספרים, כי הם מתחברים לצורך עבודה. ההתחברויות בכל שבוע נלקחות מהיומן של Gibbon.',
          'משפחות שמשתמשות באפליקציה', 'התחבר לאחרונה ב-{date}', 'מעולם לא התחבר', 'ללא כיתת אם',
          'אף הורה לא יכול להתחבר', 'ההורים הם אנשי צוות', 'הורים שהתחברו בכל שבוע',
          'התחבר לפני שנת הלימודים הזו', 'התחבר לפני המחצית הזו', 'התחבר בשנת הלימודים הזו',
          'התחבר במחצית הזו', 'משתמש באפליקציה'],
    'P': lab(2, 'משפחות שמשתמשות באפליקציה: {count}', 'הורים: {count}',
             'תלמידי השנה שאינם במשפחה: {count}, ולכן הוריהם אינם נספרים.'),
    'G': N,
},
'hr_HR': {
    'T': ['Aplikacija', 'Ne može se prijaviti', 'Kraj polugodišta',
          'Obitelji ovogodišnjih učenika. Obitelj se prijavila kada se roditelj prijavio u Gibbon ili School Connect, ili je koristio '
          'aplikaciju. Roditelji koji su ujedno i djelatnici ne broje se jer se prijavljuju zbog posla. Prijave po tjednima '
          'preuzete su iz Gibbonova zapisnika.',
          'Obitelji koje koriste aplikaciju', 'Zadnja prijava {date}', 'Nikada se nije prijavio', 'Bez razrednog odjela',
          'Nijedan roditelj se ne može prijaviti', 'Roditelji su djelatnici', 'Prijave roditelja po tjednima',
          'Prijava prije ove školske godine', 'Prijava prije ovog polugodišta', 'Prijava ove školske godine',
          'Prijava ovog polugodišta', 'koristi aplikaciju'],
    'P': lab(3, 'Obitelji koje koriste aplikaciju: {count}', 'Roditelji: {count}',
             'Ovogodišnji učenici bez obitelji: {count}, pa se njihovi roditelji ne broje.'),
    'G': N,
},
'it_IT': {
    'T': ['App', 'Non può accedere', 'Fine periodo',
          "Famiglie degli studenti di quest'anno. Una famiglia ha effettuato l'accesso quando un genitore ha effettuato l'accesso a "
          "Gibbon o School Connect, o ha usato l'app. I genitori che fanno parte anche del personale non sono contati, perché "
          "accedono per lavoro. Gli accessi settimanali provengono dal registro di Gibbon.",
          "Famiglie che usano l'app", 'Ultimo accesso il {date}', 'Mai effettuato l\'accesso', 'Nessun gruppo classe',
          'Nessun genitore può accedere', 'Genitori del personale', 'Genitori che accedono ogni settimana',
          "Accesso prima di quest'anno scolastico", 'Accesso prima di questo periodo', "Accesso in quest'anno scolastico",
          'Accesso in questo periodo', "usa l'app"],
    'P': [("{count} famiglia usa l'app", "{count} famiglie usano l'app"), ('{count} genitore', '{count} genitori'),
          ("{count} studente di quest'anno non è in nessuna famiglia, quindi i suoi genitori non sono contati.",
           "{count} studenti di quest'anno non sono in nessuna famiglia, quindi i loro genitori non sono contati.")],
    'G': ['Genitori'],
},
'ja_JP': {
    'T': ['アプリ', 'ログインできません', '学期末',
          '今年度の生徒の家族です。保護者が Gibbon または School Connect にログインした場合、またはアプリを使った場合に、'
          'その家族はログインしたものとします。職員でもある保護者は、仕事のためにログインするため数えません。'
          '週ごとのログイン数は Gibbon のログから取得しています。',
          'アプリを使っている家族', '最終ログイン {date}', '一度もログインしていない', 'ホームルームなし',
          'ログインできる保護者がいない', '保護者が職員', '週ごとの保護者のログイン',
          '今年度より前にログイン', '今学期より前にログイン', '今年度にログイン', '今学期にログイン', 'アプリを使用'],
    'P': [('アプリを使っている家族 {count}',), ('保護者 {count}人',),
          ('今年度の生徒 {count}人が家族に登録されていないため、その保護者は数えていません。',)],
    'G': N,
},
'lt_LT': {
    'T': ['Programėlė', 'Negali prisijungti', 'Trimestro pabaiga',
          'Šių metų mokinių šeimos. Šeima laikoma prisijungusia, kai vienas iš tėvų prisijungė prie Gibbon ar School Connect arba '
          'naudojosi programėle. Tėvai, kurie kartu yra ir darbuotojai, neskaičiuojami, nes jie prisijungia darbo reikalais. '
          'Prisijungimai kiekvieną savaitę imami iš Gibbon žurnalo.',
          'Šeimos, naudojančios programėlę', 'Paskutinį kartą prisijungė {date}', 'Niekada neprisijungė', 'Be klasės',
          'Nė vienas iš tėvų negali prisijungti', 'Tėvai yra darbuotojai', 'Tėvų prisijungimai kiekvieną savaitę',
          'Prisijungė iki šių mokslo metų', 'Prisijungė iki šio trimestro', 'Prisijungė šiais mokslo metais',
          'Prisijungė šį trimestrą', 'naudojasi programėle'],
    'P': lab(3, 'Šeimos, naudojančios programėlę: {count}', 'Tėvai: {count}',
             'Šių metų mokiniai be šeimos: {count}, todėl jų tėvai neskaičiuojami.'),
    'G': N,
},
'nl_NL': {
    'T': ['App', 'Kan niet inloggen', 'Einde periode',
          'Gezinnen van de leerlingen van dit schooljaar. Een gezin heeft ingelogd als een ouder heeft ingelogd bij Gibbon of '
          'School Connect, of de app heeft gebruikt. Ouders die ook medewerker zijn, tellen niet mee, omdat ze inloggen voor hun '
          'werk. De inlogs per week komen uit het logboek van Gibbon.',
          'Gezinnen die de app gebruiken', 'Laatst ingelogd op {date}', 'Nooit ingelogd', 'Geen klas',
          'Geen ouder kan inloggen', 'Ouders zijn medewerkers', 'Ouders die elke week inloggen',
          'Ingelogd vóór dit schooljaar', 'Ingelogd vóór deze periode', 'Ingelogd dit schooljaar',
          'Ingelogd deze periode', 'gebruikt de app'],
    'P': [('{count} gezin gebruikt de app', '{count} gezinnen gebruiken de app'), ('{count} ouder', '{count} ouders'),
          ('{count} leerling van dit schooljaar hoort bij geen gezin, dus de ouders tellen niet mee.',
           '{count} leerlingen van dit schooljaar horen bij geen gezin, dus hun ouders tellen niet mee.')],
    'G': N,
},
'pl_PL': {
    'T': ['Aplikacja', 'Nie może się zalogować', 'Koniec semestru',
          'Rodziny uczniów z tego roku. Rodzina się zalogowała, gdy rodzic zalogował się do Gibbon lub School Connect albo '
          'korzystał z aplikacji. Rodzice, którzy są też pracownikami, nie są liczeni, bo logują się do pracy. Logowania w '
          'kolejnych tygodniach pochodzą z dziennika Gibbon.',
          'Rodziny korzystające z aplikacji', 'Ostatnie logowanie {date}', 'Nigdy się nie zalogował', 'Bez klasy',
          'Żaden rodzic nie może się zalogować', 'Rodzice są pracownikami', 'Logowania rodziców w kolejnych tygodniach',
          'Logowanie przed tym rokiem szkolnym', 'Logowanie przed tym semestrem', 'Logowanie w tym roku szkolnym',
          'Logowanie w tym semestrze', 'korzysta z aplikacji'],
    'P': lab(4, 'Rodziny korzystające z aplikacji: {count}', 'Rodzice: {count}',
             'Uczniowie z tego roku bez rodziny: {count}, więc ich rodzice nie są liczeni.'),
    'G': N,
},
'pt_BR': {
    'T': ['App', 'Não pode entrar', 'Fim do período',
          'Famílias dos alunos deste ano. Uma família entrou quando um responsável entrou no Gibbon ou no School Connect, ou usou '
          'o app. Responsáveis que também fazem parte da equipe não são contados, pois entram para trabalhar. Os acessos de cada '
          'semana vêm do registro do Gibbon.',
          'Famílias que usam o app', 'Último acesso em {date}', 'Nunca entrou', 'Sem turma',
          'Nenhum responsável pode entrar', 'Responsáveis da equipe', 'Responsáveis que entraram em cada semana',
          'Entrou antes deste ano letivo', 'Entrou antes deste período', 'Entrou neste ano letivo',
          'Entrou neste período', 'usa o app'],
    'P': [('{count} família usa o app', '{count} famílias usam o app'), ('{count} responsável', '{count} responsáveis'),
          ('{count} aluno deste ano não está em nenhuma família, então seus responsáveis não são contados.',
           '{count} alunos deste ano não estão em nenhuma família, então seus responsáveis não são contados.')],
    'G': N,
},
'pt_PT': {
    'T': ['App', 'Não pode iniciar sessão', 'Fim do período',
          'Famílias dos estudantes deste ano. Uma família iniciou sessão quando um encarregado de educação iniciou sessão no Gibbon '
          'ou no School Connect, ou usou a app. Os encarregados que também fazem parte do pessoal não são contados, porque iniciam '
          'sessão para trabalhar. Os inícios de sessão de cada semana vêm do registo do Gibbon.',
          'Famílias que usam a app', 'Última sessão a {date}', 'Nunca iniciou sessão', 'Sem turma',
          'Nenhum encarregado pode iniciar sessão', 'Encarregados do pessoal', 'Encarregados que iniciaram sessão em cada semana',
          'Sessão iniciada antes deste ano letivo', 'Sessão iniciada antes deste período', 'Sessão iniciada neste ano letivo',
          'Sessão iniciada neste período', 'usa a app'],
    'P': [('{count} família usa a app', '{count} famílias usam a app'), ('{count} encarregado', '{count} encarregados'),
          ('{count} estudante deste ano não está em nenhuma família, por isso os seus encarregados não são contados.',
           '{count} estudantes deste ano não estão em nenhuma família, por isso os seus encarregados não são contados.')],
    'G': N,
},
'ro_RO': {
    'T': ['Aplicație', 'Nu se poate conecta', 'Sfârșit de semestru',
          'Familiile elevilor din acest an. O familie s-a conectat atunci când un părinte s-a conectat la Gibbon sau School Connect '
          'ori a folosit aplicația. Părinții care fac parte și din personal nu sunt numărați, pentru că se conectează pentru muncă. '
          'Conectările din fiecare săptămână provin din jurnalul Gibbon.',
          'Familii care folosesc aplicația', 'Ultima conectare: {date}', 'Nu s-a conectat niciodată', 'Fără clasă',
          'Niciun părinte nu se poate conecta', 'Părinții fac parte din personal', 'Conectările părinților în fiecare săptămână',
          'Conectat înainte de acest an școlar', 'Conectat înainte de acest semestru', 'Conectat în acest an școlar',
          'Conectat în acest semestru', 'folosește aplicația'],
    'P': lab(3, 'Familii care folosesc aplicația: {count}', 'Părinți: {count}',
             'Elevi din acest an fără familie: {count}, deci părinții lor nu sunt numărați.'),
    'G': N,
},
'sq_AL': {
    'T': ['Aplikacioni', 'Nuk mund të hyjë', 'Fundi i periudhës',
          'Familjet e nxënësve të këtij viti. Një familje ka hyrë kur një prind ka hyrë në Gibbon ose School Connect, ose ka '
          'përdorur aplikacionin. Prindërit që janë edhe punonjës nuk numërohen, sepse hyjnë për punë. Hyrjet çdo javë vijnë nga '
          'regjistri i Gibbon.',
          'Familjet që përdorin aplikacionin', 'Hyrja e fundit më {date}', 'Nuk ka hyrë kurrë', 'Pa klasë',
          'Asnjë prind nuk mund të hyjë', 'Prindërit janë punonjës', 'Prindërit që hyjnë çdo javë',
          'Ka hyrë para këtij viti shkollor', 'Ka hyrë para kësaj periudhe', 'Ka hyrë këtë vit shkollor',
          'Ka hyrë këtë periudhë', 'përdor aplikacionin'],
    'P': [('{count} familje përdor aplikacionin', '{count} familje përdorin aplikacionin'), ('{count} prind', '{count} prindër'),
          ('{count} nxënës i këtij viti nuk është në asnjë familje, prandaj prindërit e tij nuk numërohen.',
           '{count} nxënës të këtij viti nuk janë në asnjë familje, prandaj prindërit e tyre nuk numërohen.')],
    'G': ['Prindërit'],
},
'th_TH': {
    'T': ['แอป', 'เข้าสู่ระบบไม่ได้', 'สิ้นภาคเรียน',
          'ครอบครัวของนักเรียนในปีนี้ ครอบครัวจะนับว่าเข้าสู่ระบบแล้วเมื่อผู้ปกครองเข้าสู่ระบบ Gibbon หรือ School Connect '
          'หรือใช้แอป ผู้ปกครองที่เป็นบุคลากรด้วยจะไม่นับ เพราะเข้าสู่ระบบเพื่อทำงาน จำนวนการเข้าสู่ระบบแต่ละสัปดาห์มาจากบันทึกของ Gibbon',
          'ครอบครัวที่ใช้แอป', 'เข้าสู่ระบบล่าสุด {date}', 'ไม่เคยเข้าสู่ระบบ', 'ไม่มีห้องประจำชั้น',
          'ไม่มีผู้ปกครองที่เข้าสู่ระบบได้', 'ผู้ปกครองเป็นบุคลากร', 'ผู้ปกครองที่เข้าสู่ระบบแต่ละสัปดาห์',
          'เข้าสู่ระบบก่อนปีการศึกษานี้', 'เข้าสู่ระบบก่อนภาคเรียนนี้', 'เข้าสู่ระบบในปีการศึกษานี้',
          'เข้าสู่ระบบในภาคเรียนนี้', 'ใช้แอป'],
    'P': [('ครอบครัวที่ใช้แอป {count} ครอบครัว',), ('ผู้ปกครอง {count} คน',),
          ('นักเรียนปีนี้ {count} คนไม่ได้อยู่ในครอบครัวใด จึงไม่นับผู้ปกครองของนักเรียนเหล่านี้',)],
    'G': N,
},
'tr_TR': {
    'T': ['Uygulama', 'Giriş yapamaz', 'Dönem sonu',
          'Bu yılın öğrencilerinin aileleri. Bir veli Gibbon veya School Connect\'e giriş yaptığında ya da uygulamayı kullandığında '
          'aile giriş yapmış sayılır. Aynı zamanda personel olan veliler sayılmaz, çünkü iş için giriş yaparlar. Haftalık girişler '
          'Gibbon\'un kayıtlarından alınır.',
          'Uygulamayı kullanan aileler', 'Son giriş: {date}', 'Hiç giriş yapmadı', 'Şube yok',
          'Hiçbir veli giriş yapamaz', 'Veliler personel', 'Her hafta giriş yapan veliler',
          'Bu öğretim yılından önce giriş yaptı', 'Bu dönemden önce giriş yaptı', 'Bu öğretim yılı giriş yaptı',
          'Bu dönem giriş yaptı', 'uygulamayı kullanıyor'],
    'P': [('{count} aile uygulamayı kullanıyor', '{count} aile uygulamayı kullanıyor'), ('{count} veli', '{count} veli'),
          ('Bu yılın {count} öğrencisi hiçbir ailede değil, bu yüzden velileri sayılmıyor.',
           'Bu yılın {count} öğrencisi hiçbir ailede değil, bu yüzden velileri sayılmıyor.')],
    'G': N,
},
'uk_UA': {
    'T': ['Застосунок', 'Не може увійти', 'Кінець семестру',
          'Сім’ї учнів цього року. Сім’я вважається такою, що входила, якщо хтось із батьків увійшов у Gibbon чи School Connect '
          'або користувався застосунком. Батьки, які також є працівниками, не враховуються, бо входять у справах роботи. '
          'Входи щотижня взято з журналу Gibbon.',
          'Сім’ї, що користуються застосунком', 'Останній вхід {date}', 'Ніколи не входив', 'Без класу',
          'Ніхто з батьків не може увійти', 'Батьки — працівники', 'Входи батьків щотижня',
          'Входив до цього навчального року', 'Входив до цього семестру', 'Входив цього навчального року',
          'Входив цього семестру', 'користується застосунком'],
    'P': lab(4, 'Сім’ї, що користуються застосунком: {count}', 'Батьки: {count}',
             'Учні цього року без сім’ї: {count}, тому їхніх батьків не враховано.'),
    'G': N,
},
'ur_PK': {
    'T': ['ایپ', 'لاگ اِن نہیں کر سکتا', 'ٹرم کا اختتام',
          'اس سال کے طلبہ کے خاندان۔ کسی خاندان کو لاگ اِن شمار کیا جاتا ہے جب کوئی والدین Gibbon یا School Connect میں لاگ اِن ہوں، '
          'یا ایپ استعمال کریں۔ جو والدین عملے کے رکن بھی ہیں انہیں شمار نہیں کیا جاتا، کیونکہ وہ کام کے لیے لاگ اِن کرتے ہیں۔ '
          'ہر ہفتے کے لاگ اِن Gibbon کے لاگ سے لیے گئے ہیں۔',
          'ایپ استعمال کرنے والے خاندان', 'آخری لاگ اِن {date}', 'کبھی لاگ اِن نہیں کیا', 'کوئی سیکشن نہیں',
          'کوئی والدین لاگ اِن نہیں کر سکتے', 'والدین عملے کے رکن ہیں', 'ہر ہفتے لاگ اِن کرنے والے والدین',
          'اس تعلیمی سال سے پہلے لاگ اِن کیا', 'اس ٹرم سے پہلے لاگ اِن کیا', 'اس تعلیمی سال لاگ اِن کیا',
          'اس ٹرم لاگ اِن کیا', 'ایپ استعمال کرتا ہے'],
    'P': [('{count} خاندان ایپ استعمال کرتا ہے', '{count} خاندان ایپ استعمال کرتے ہیں'), ('{count} والد/والدہ', '{count} والدین'),
          ('اس سال کا {count} طالب علم کسی خاندان میں نہیں، اس لیے اس کے والدین شمار نہیں کیے گئے۔',
           'اس سال کے {count} طلبہ کسی خاندان میں نہیں، اس لیے ان کے والدین شمار نہیں کیے گئے۔')],
    'G': N,
},
'vi_VN': {
    'T': ['Ứng dụng', 'Không thể đăng nhập', 'Cuối học kỳ',
          'Các gia đình của học sinh năm nay. Một gia đình được tính là đã đăng nhập khi phụ huynh đăng nhập Gibbon hoặc '
          'School Connect, hoặc dùng ứng dụng. Phụ huynh đồng thời là nhân viên không được tính, vì họ đăng nhập để làm việc. '
          'Số lượt đăng nhập mỗi tuần lấy từ nhật ký của Gibbon.',
          'Gia đình dùng ứng dụng', 'Đăng nhập gần nhất {date}', 'Chưa từng đăng nhập', 'Không có lớp chủ nhiệm',
          'Không phụ huynh nào đăng nhập được', 'Phụ huynh là nhân viên', 'Phụ huynh đăng nhập mỗi tuần',
          'Đăng nhập trước năm học này', 'Đăng nhập trước học kỳ này', 'Đăng nhập trong năm học này',
          'Đăng nhập trong học kỳ này', 'dùng ứng dụng'],
    'P': [('{count} gia đình dùng ứng dụng',), ('{count} phụ huynh',),
          ('{count} học sinh năm nay không thuộc gia đình nào, nên phụ huynh của các em không được tính.',)],
    'G': N,
},
'zh_CN': {
    'T': ['App', '无法登录', '学期结束',
          '本学年学生的家庭。家长登录 Gibbon 或 School Connect，或使用 App，即视为该家庭已登录。同时是教职员的家长不计算在内，'
          '因为他们登录是为了工作。每周登录数据来自 Gibbon 的日志。',
          '使用 App 的家庭', '最近登录：{date}', '从未登录', '未分班级', '没有家长可以登录', '家长是教职员',
          '每周登录的家长', '本学年之前登录', '本学期之前登录', '本学年已登录', '本学期已登录', '使用 App'],
    'P': [('{count} 个家庭使用 App',), ('{count} 名家长',), ('本学年有 {count} 名学生不属于任何家庭，因此其家长未计算在内。',)],
    'G': N,
},
'zh_HK': {
    'T': ['App', '無法登入', '學期結束',
          '本學年學生的家庭。家長登入 Gibbon 或 School Connect，或使用 App，即視為該家庭已登入。同時是教職員的家長不計算在內，'
          '因為他們登入是為了工作。每週登入數據來自 Gibbon 的記錄。',
          '使用 App 的家庭', '最近登入：{date}', '從未登入', '未分班別', '沒有家長可以登入', '家長是教職員',
          '每週登入的家長', '本學年之前登入', '本學期之前登入', '本學年已登入', '本學期已登入', '使用 App'],
    'P': [('{count} 個家庭使用 App',), ('{count} 名家長',), ('本學年有 {count} 名學生不屬於任何家庭，因此其家長未計算在內。',)],
    'G': N,
},
}


def es(term, fam_app, last, never, nofg, noparent, staff, weekly, sb_y, sb_t, s_y, s_t, uses, parent, footnote, students):
    return {'T': ['App', 'No puede iniciar sesión', 'Fin del trimestre', footnote, fam_app, last, never, nofg, noparent, staff,
                  weekly, sb_y, sb_t, s_y, s_t, uses],
            'P': [('{count} familia usa la app', '{count} familias usan la app'), parent, students], 'G': N}


_es = es(None, 'Familias que usan la app', 'Último inicio de sesión: {date}', 'Nunca ha iniciado sesión', 'Sin curso',
         'Ningún responsable puede iniciar sesión', 'Responsables del personal', 'Responsables que inician sesión cada semana',
         'Sesión iniciada antes de este curso escolar', 'Sesión iniciada antes de este trimestre',
         'Sesión iniciada este curso escolar', 'Sesión iniciada este trimestre', 'usa la app',
         ('{count} responsable', '{count} responsables'),
         'Familias de los estudiantes de este curso. Una familia ha iniciado sesión cuando un responsable ha iniciado sesión en '
         'Gibbon o School Connect, o ha usado la app. Los responsables que también son personal del centro no se cuentan, ya que '
         'inician sesión por trabajo. Los inicios de sesión de cada semana proceden del registro de Gibbon.',
         ('{count} estudiante de este curso no está en ninguna familia, así que sus responsables no se cuentan.',
          '{count} estudiantes de este curso no están en ninguna familia, así que sus responsables no se cuentan.'))
D['es_ES'] = _es
D['es_MX'] = dict(_es)
D['es_DO'] = dict(_es)


if __name__ == '__main__':
    import sys
    pot = open(sys.argv[1] if len(sys.argv) > 1 else 'School Connect.pot', encoding='utf-8').read().replace('\\"', '"')
    for k in KEYS + PKEYS:
        assert f'msgid "{k}"' in pot, ('not in pot', k)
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
            f = f.rstrip()[:-1] + ''.join(f'    {k!r}: {v!r},   # Insights Parents tab (app 1.16.35)\n' for k, v in add.items()) + '}\n'
            open(f'{L}_final.py', 'w', encoding='utf-8').write(f)
        print(L, 'ok', len(d['T']) + len(d['P']), 'app strings,', len(add), 'Gibbon strings set')
