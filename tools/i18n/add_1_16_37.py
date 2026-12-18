# One-off (18 Dec 2026), app 1.16.37: the three licence messages from api/license.php, shown at
# sign-in, which the 1.16.35 review list missed. The address and email stay exactly as in English
# (the app makes them tappable). Run in tools/i18n before split_final/build_po.
import pprint, re

A = "School Connect hasn't been set up for this school yet. Please ask your school's Gibbon administrator: they can start a free trial at portal.highpointedu.com/license/trial.php"
B = "This school's School Connect trial has ended. Please ask your school's Gibbon administrator to contact tieku@highpointedu.com to continue."
C = "School Connect is not currently active for this school. Please ask your school's Gibbon administrator to contact tieku@highpointedu.com."
U = 'portal.highpointedu.com/license/trial.php'
M = 'tieku@highpointedu.com'

D = {
'af_ZA': ("School Connect is nog nie vir hierdie skool opgestel nie. Vra asseblief jou skool se Gibbon-administrateur: hulle kan 'n gratis proeftydperk begin by " + U,
          "Hierdie skool se School Connect-proeftydperk het verstryk. Vra asseblief jou skool se Gibbon-administrateur om " + M + " te kontak om voort te gaan.",
          "School Connect is tans nie vir hierdie skool aktief nie. Vra asseblief jou skool se Gibbon-administrateur om " + M + " te kontak."),
'ar_SA': ("لم يتم إعداد School Connect لهذه المدرسة بعد. يُرجى التواصل مع مسؤول Gibbon في مدرستك: يمكنه بدء فترة تجريبية مجانية على " + U,
          "انتهت الفترة التجريبية لـ School Connect في هذه المدرسة. يُرجى أن تطلب من مسؤول Gibbon في مدرستك التواصل مع " + M + " للمتابعة.",
          "School Connect غير مفعّل حاليًا لهذه المدرسة. يُرجى أن تطلب من مسؤول Gibbon في مدرستك التواصل مع " + M + "."),
'ca_ES': ("School Connect encara no s'ha configurat per a aquesta escola. Demaneu-ho a l'administrador de Gibbon de l'escola: pot començar una prova gratuïta a " + U,
          "La prova de School Connect d'aquesta escola ha acabat. Demaneu a l'administrador de Gibbon de l'escola que contacti amb " + M + " per continuar.",
          "School Connect no està actiu ara mateix per a aquesta escola. Demaneu a l'administrador de Gibbon de l'escola que contacti amb " + M + "."),
'de_DE': ("School Connect ist für diese Schule noch nicht eingerichtet. Bitte wenden Sie sich an die Gibbon-Administration Ihrer Schule: Dort kann eine kostenlose Testphase gestartet werden unter " + U,
          "Die School-Connect-Testphase dieser Schule ist abgelaufen. Bitte bitten Sie die Gibbon-Administration Ihrer Schule, sich an " + M + " zu wenden, um fortzufahren.",
          "School Connect ist für diese Schule derzeit nicht aktiv. Bitte bitten Sie die Gibbon-Administration Ihrer Schule, sich an " + M + " zu wenden."),
'el_GR': ("Το School Connect δεν έχει ρυθμιστεί ακόμα για αυτό το σχολείο. Απευθυνθείτε στον διαχειριστή του Gibbon του σχολείου σας: μπορεί να ξεκινήσει δωρεάν δοκιμή στο " + U,
          "Η δοκιμαστική περίοδος του School Connect για αυτό το σχολείο έληξε. Ζητήστε από τον διαχειριστή του Gibbon του σχολείου σας να επικοινωνήσει με το " + M + " για να συνεχίσετε.",
          "Το School Connect δεν είναι ενεργό αυτή τη στιγμή για αυτό το σχολείο. Ζητήστε από τον διαχειριστή του Gibbon του σχολείου σας να επικοινωνήσει με το " + M + "."),
'es_ES': ("School Connect aún no está configurado para este centro. Pide al administrador de Gibbon de tu centro que empiece una prueba gratuita en " + U,
          "La prueba de School Connect de este centro ha terminado. Pide al administrador de Gibbon de tu centro que escriba a " + M + " para continuar.",
          "School Connect no está activo ahora mismo para este centro. Pide al administrador de Gibbon de tu centro que escriba a " + M + "."),
'fr_FR': ("School Connect n'est pas encore configuré pour cet établissement. Demandez à l'administrateur Gibbon de votre établissement : il peut démarrer un essai gratuit sur " + U,
          "L'essai de School Connect de cet établissement est terminé. Demandez à l'administrateur Gibbon de votre établissement de contacter " + M + " pour continuer.",
          "School Connect n'est pas actif pour cet établissement actuellement. Demandez à l'administrateur Gibbon de votre établissement de contacter " + M + "."),
'he_IL': ("School Connect עדיין לא הוגדר עבור בית הספר הזה. פנו למנהל ה-Gibbon של בית הספר: הוא יכול להתחיל תקופת ניסיון בחינם בכתובת " + U,
          "תקופת הניסיון של School Connect בבית הספר הזה הסתיימה. בקשו ממנהל ה-Gibbon של בית הספר לפנות אל " + M + " כדי להמשיך.",
          "School Connect אינו פעיל כרגע בבית הספר הזה. בקשו ממנהל ה-Gibbon של בית הספר לפנות אל " + M + "."),
'hr_HR': ("School Connect još nije postavljen za ovu školu. Obratite se Gibbon administratoru svoje škole: može pokrenuti besplatno probno razdoblje na " + U,
          "Probno razdoblje za School Connect ove škole je završilo. Zamolite Gibbon administratora svoje škole da se obrati na " + M + " kako biste nastavili.",
          "School Connect trenutačno nije aktivan za ovu školu. Zamolite Gibbon administratora svoje škole da se obrati na " + M + "."),
'it_IT': ("School Connect non è ancora configurato per questa scuola. Chiedi all'amministratore Gibbon della tua scuola: può avviare una prova gratuita su " + U,
          "La prova di School Connect di questa scuola è terminata. Chiedi all'amministratore Gibbon della tua scuola di contattare " + M + " per continuare.",
          "School Connect non è attivo per questa scuola al momento. Chiedi all'amministratore Gibbon della tua scuola di contattare " + M + "."),
'ja_JP': ("この学校では School Connect がまだ設定されていません。学校の Gibbon 管理者にお問い合わせください。管理者は次のページから無料トライアルを開始できます: " + U,
          "この学校の School Connect の無料トライアルは終了しました。続けて利用するには、学校の Gibbon 管理者から " + M + " に連絡するよう依頼してください。",
          "この学校では現在 School Connect が有効になっていません。学校の Gibbon 管理者から " + M + " に連絡するよう依頼してください。"),
'lt_LT': ("School Connect šiai mokyklai dar nenustatytas. Kreipkitės į savo mokyklos Gibbon administratorių: jis gali pradėti nemokamą bandomąjį laikotarpį adresu " + U,
          "Šios mokyklos School Connect bandomasis laikotarpis baigėsi. Paprašykite savo mokyklos Gibbon administratoriaus susisiekti su " + M + ", kad galėtumėte tęsti.",
          "School Connect šiuo metu šiai mokyklai neaktyvus. Paprašykite savo mokyklos Gibbon administratoriaus susisiekti su " + M + "."),
'nl_NL': ("School Connect is nog niet ingesteld voor deze school. Vraag de Gibbon-beheerder van je school: die kan een gratis proefperiode starten op " + U,
          "De proefperiode van School Connect voor deze school is afgelopen. Vraag de Gibbon-beheerder van je school contact op te nemen met " + M + " om verder te gaan.",
          "School Connect is op dit moment niet actief voor deze school. Vraag de Gibbon-beheerder van je school contact op te nemen met " + M + "."),
'pl_PL': ("School Connect nie został jeszcze skonfigurowany dla tej szkoły. Poproś administratora Gibbon w swojej szkole: może rozpocząć bezpłatny okres próbny na stronie " + U,
          "Okres próbny School Connect w tej szkole dobiegł końca. Poproś administratora Gibbon w swojej szkole o kontakt z " + M + ", aby kontynuować.",
          "School Connect nie jest obecnie aktywny w tej szkole. Poproś administratora Gibbon w swojej szkole o kontakt z " + M + "."),
'pt_BR': ("O School Connect ainda não foi configurado para esta escola. Fale com o administrador do Gibbon da sua escola: ele pode iniciar um teste gratuito em " + U,
          "O teste do School Connect desta escola terminou. Peça ao administrador do Gibbon da sua escola que entre em contato com " + M + " para continuar.",
          "O School Connect não está ativo para esta escola no momento. Peça ao administrador do Gibbon da sua escola que entre em contato com " + M + "."),
'pt_PT': ("O School Connect ainda não foi configurado para esta escola. Fale com o administrador do Gibbon da sua escola: pode iniciar um período experimental gratuito em " + U,
          "O período experimental do School Connect desta escola terminou. Peça ao administrador do Gibbon da sua escola que contacte " + M + " para continuar.",
          "O School Connect não está ativo para esta escola neste momento. Peça ao administrador do Gibbon da sua escola que contacte " + M + "."),
'ro_RO': ("School Connect nu a fost încă configurat pentru această școală. Adresați-vă administratorului Gibbon al școlii: poate începe o perioadă de probă gratuită la " + U,
          "Perioada de probă School Connect a acestei școli s-a încheiat. Rugați administratorul Gibbon al școlii să contacteze " + M + " pentru a continua.",
          "School Connect nu este activ în prezent pentru această școală. Rugați administratorul Gibbon al școlii să contacteze " + M + "."),
'sq_AL': ("School Connect nuk është konfiguruar ende për këtë shkollë. Pyetni administratorin e Gibbon të shkollës suaj: ai mund të nisë një provë falas te " + U,
          "Prova e School Connect për këtë shkollë ka mbaruar. Kërkojini administratorit të Gibbon të shkollës suaj të kontaktojë " + M + " për të vazhduar.",
          "School Connect nuk është aktiv aktualisht për këtë shkollë. Kërkojini administratorit të Gibbon të shkollës suaj të kontaktojë " + M + "."),
'th_TH': ("โรงเรียนนี้ยังไม่ได้ตั้งค่า School Connect โปรดติดต่อผู้ดูแลระบบ Gibbon ของโรงเรียน ซึ่งสามารถเริ่มทดลองใช้ฟรีได้ที่ " + U,
          "การทดลองใช้ School Connect ของโรงเรียนนี้สิ้นสุดแล้ว โปรดขอให้ผู้ดูแลระบบ Gibbon ของโรงเรียนติดต่อ " + M + " เพื่อใช้งานต่อ",
          "ขณะนี้ School Connect ไม่ได้เปิดใช้งานสำหรับโรงเรียนนี้ โปรดขอให้ผู้ดูแลระบบ Gibbon ของโรงเรียนติดต่อ " + M),
'tr_TR': ("School Connect bu okul için henüz kurulmadı. Lütfen okulunuzun Gibbon yöneticisine başvurun: ücretsiz denemeyi şu adresten başlatabilir: " + U,
          "Bu okulun School Connect deneme süresi sona erdi. Devam etmek için lütfen okulunuzun Gibbon yöneticisinden " + M + " ile iletişime geçmesini isteyin.",
          "School Connect şu anda bu okul için etkin değil. Lütfen okulunuzun Gibbon yöneticisinden " + M + " ile iletişime geçmesini isteyin."),
'uk_UA': ("School Connect ще не налаштовано для цієї школи. Зверніться до адміністратора Gibbon вашої школи: він може почати безкоштовний пробний період на " + U,
          "Пробний період School Connect для цієї школи завершився. Попросіть адміністратора Gibbon вашої школи звернутися на " + M + ", щоб продовжити.",
          "School Connect зараз не активний для цієї школи. Попросіть адміністратора Gibbon вашої школи звернутися на " + M + "."),
'ur_PK': ("اس اسکول کے لیے School Connect ابھی سیٹ نہیں کیا گیا۔ براہ کرم اپنے اسکول کے Gibbon ایڈمنسٹریٹر سے کہیں: وہ یہاں مفت ٹرائل شروع کر سکتے ہیں: " + U,
          "اس اسکول کا School Connect ٹرائل ختم ہو گیا ہے۔ جاری رکھنے کے لیے براہ کرم اپنے اسکول کے Gibbon ایڈمنسٹریٹر سے کہیں کہ " + M + " سے رابطہ کریں۔",
          "اس اسکول کے لیے School Connect فی الحال فعال نہیں۔ براہ کرم اپنے اسکول کے Gibbon ایڈمنسٹریٹر سے کہیں کہ " + M + " سے رابطہ کریں۔"),
'vi_VN': ("School Connect chưa được thiết lập cho trường này. Vui lòng hỏi quản trị viên Gibbon của trường: họ có thể bắt đầu dùng thử miễn phí tại " + U,
          "Thời gian dùng thử School Connect của trường này đã kết thúc. Vui lòng nhờ quản trị viên Gibbon của trường liên hệ " + M + " để tiếp tục.",
          "School Connect hiện chưa hoạt động cho trường này. Vui lòng nhờ quản trị viên Gibbon của trường liên hệ " + M + "."),
'zh_CN': ("本校尚未设置 School Connect。请联系学校的 Gibbon 管理员：管理员可在此开始免费试用：" + U,
          "本校的 School Connect 试用已结束。请让学校的 Gibbon 管理员联系 " + M + " 以继续使用。",
          "本校目前未启用 School Connect。请让学校的 Gibbon 管理员联系 " + M + "。"),
'zh_HK': ("本校尚未設定 School Connect。請聯絡學校的 Gibbon 管理員：管理員可在此開始免費試用：" + U,
          "本校的 School Connect 試用期已結束。請讓學校的 Gibbon 管理員聯絡 " + M + " 以繼續使用。",
          "本校目前未啟用 School Connect。請讓學校的 Gibbon 管理員聯絡 " + M + "。"),
}
D['es_MX'] = D['es_ES']
D['es_DO'] = D['es_ES']

if __name__ == '__main__':
    pot = open('School Connect.pot', encoding='utf-8').read()
    for k in (A, B, C):
        assert 'msgid "' + k.replace('"', '\\"') + '"' in pot, ('not in pot', k[:40])
    for L, (a, b, c) in sorted(D.items()):
        assert U in a and M in b and M in c, L
        src = open(f'{L}.py', encoding='utf-8').read()
        g = {}; exec(src, g)
        T = dict(g['T']); T.update({A: a, B: b, C: c})
        src, n = re.subn(r'^T = \{.*?\n(?=P = )', lambda _: 'T = ' + pprint.pformat(T, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        chk = {}; exec(src, chk)
        assert chk['T'] == T and chk['P'] == g['P'], L
        open(f'{L}.py', 'w', encoding='utf-8').write(src)
    print(len(D), 'languages')
