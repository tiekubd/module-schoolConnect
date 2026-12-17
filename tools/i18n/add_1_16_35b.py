# One-off (17 Dec 2026), with add_1_16_35.py: four server messages worded as Gibbon's own, which the
# app now keeps in its template (KEEP_ANYWAY in the app's tools/extract_strings.py) because Gibbon
# leaves them untranslated in some languages. Translated here only for those languages; the others
# fall back to Gibbon's translation on the server. Run in tools/i18n before split_final/build_po.
import pprint, re

S1 = 'The selected column does not exist, or you do not have access to it.'
S2 = 'Your request was completed successfully. An administrator will process your request as soon as possible. You will not see the updated data in the system until it has been processed.'
S3 = 'Cannot login during maintenance mode.'
S4 = 'The specified date is in the future: it must be today or earlier.'

D = {
'ar_SA': {S1: 'العمود المحدد غير موجود، أو ليس لديك صلاحية الوصول إليه.',
          S2: 'تم إكمال طلبك بنجاح. سيعالج أحد المسؤولين طلبك في أقرب وقت ممكن. لن ترى البيانات المحدّثة في النظام حتى تتم معالجتها.'},
'de_DE': {S2: 'Ihre Anfrage wurde erfolgreich übermittelt. Ein Administrator bearbeitet sie so bald wie möglich. Die geänderten Daten sehen Sie im System erst, wenn sie bearbeitet wurden.',
          S3: 'Während der Wartung ist keine Anmeldung möglich.'},
'es_MX': {S2: 'Su solicitud se completó con éxito. Un administrador procesará su solicitud lo antes posible. No verá los datos actualizados en el sistema hasta que se hayan procesado.',
          S3: 'No se puede iniciar sesión durante el modo de mantenimiento.'},
'he_IL': {S2: 'הבקשה שלכם הושלמה בהצלחה. מנהל יטפל בה בהקדם האפשרי. הנתונים המעודכנים לא יופיעו במערכת עד שהבקשה תטופל.'},
'hr_HR': {S2: 'Vaš je zahtjev uspješno poslan. Administrator će ga obraditi što je prije moguće. Ažurirane podatke nećete vidjeti u sustavu dok se zahtjev ne obradi.',
          S3: 'Prijava nije moguća tijekom održavanja.',
          S4: 'Navedeni datum je u budućnosti: mora biti današnji ili raniji.'},
'it_IT': {S2: 'La tua richiesta è stata inviata. Un amministratore la elaborerà il prima possibile. Non vedrai i dati aggiornati nel sistema finché non sarà stata elaborata.',
          S3: 'Non è possibile accedere durante la manutenzione.'},
'pl_PL': {S3: 'Nie można się zalogować w trybie konserwacji.'},
'pt_PT': {S4: 'A data indicada é no futuro: tem de ser hoje ou anterior.'},
'ro_RO': {S1: 'Coloana selectată nu există sau nu aveți acces la ea.',
          S2: 'Cererea dvs. a fost trimisă cu succes. Un administrator o va procesa cât mai curând. Nu veți vedea datele actualizate în sistem până când nu sunt procesate.',
          S3: 'Nu vă puteți conecta în timpul mentenanței.'},
'sq_AL': {S1: 'Kolona e zgjedhur nuk ekziston, ose nuk keni akses në të.',
          S2: "Kërkesa juaj u dërgua me sukses. Një administrator do ta përpunojë sa më shpejt. Të dhënat e përditësuara nuk do t'i shihni në sistem derisa të përpunohen.",
          S3: 'Nuk mund të hyni gjatë mirëmbajtjes.'},
'th_TH': {S3: 'เข้าสู่ระบบไม่ได้ระหว่างการปรับปรุงระบบ'},
'uk_UA': {S2: "Ваш запит успішно надіслано. Адміністратор опрацює його якомога швидше. Оновлені дані з'являться в системі лише після опрацювання.",
          S3: 'Під час технічного обслуговування увійти неможливо.'},
'ur_PK': {S2: 'آپ کی درخواست کامیابی سے جمع ہو گئی۔ ایک ایڈمنسٹریٹر جلد از جلد اس پر کارروائی کرے گا۔ کارروائی مکمل ہونے تک آپ کو سسٹم میں اپ ڈیٹ شدہ ڈیٹا نظر نہیں آئے گا۔',
          S3: 'مینٹیننس کے دوران لاگ اِن نہیں ہو سکتا۔'},
'vi_VN': {S1: 'Cột đã chọn không tồn tại, hoặc bạn không có quyền truy cập.',
          S2: 'Yêu cầu của bạn đã được gửi thành công. Quản trị viên sẽ xử lý sớm nhất có thể. Bạn sẽ không thấy dữ liệu đã cập nhật trong hệ thống cho đến khi yêu cầu được xử lý.',
          S3: 'Không thể đăng nhập trong thời gian bảo trì.'},
'zh_HK': {S1: '所選的欄目不存在，或你無權存取。',
          S2: '你的申請已成功提交。管理員會盡快處理。處理完成前，你不會在系統中看到更新後的資料。'},
}

if __name__ == '__main__':
    pot = open('School Connect.pot', encoding='utf-8').read()
    for k in (S1, S2, S3, S4):
        assert f'msgid "{k}"' in pot, ('not in pot', k)
    for L, d in sorted(D.items()):
        src = open(f'{L}.py', encoding='utf-8').read()
        b = {}; exec(src, b)
        T = dict(b['T']); T.update(d)
        src, n = re.subn(r'^T = \{.*?\n(?=P = )', lambda _: 'T = ' + pprint.pformat(T, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        c = {}; exec(src, c)
        assert c['T'] == T and c['P'] == b['P'], L
        open(f'{L}.py', 'w', encoding='utf-8').write(src)
        print(L, 'ok', len(d))
