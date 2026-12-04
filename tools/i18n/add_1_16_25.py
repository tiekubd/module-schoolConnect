# One-off (4 Dec 2026): for app 1.16.25 / module 1.16.25. The Settings
# screen's new Updates switch (Gibbon notifications to module administrators
# about new module versions). App-only strings, every language but en_US
# (English fallback). Terms follow each language's existing "module" and
# "administrators" strings.
import pprint, re

KEYS = [
    'Updates',
    'Notify administrators about module updates',
    'Everyone who can manage modules in Gibbon gets a notification when a new School Connect module is released.',
    'No notifications about new School Connect module versions.',
]

_es = ['Actualizaciones', 'Avisar a los administradores de las actualizaciones del módulo',
       'Quienes pueden gestionar módulos en Gibbon reciben una notificación cuando se publica un nuevo módulo de School Connect.',
       'Sin notificaciones sobre nuevas versiones del módulo de School Connect.']

D = {
'af_ZA': ['Opdaterings', 'Stel administrateurs in kennis van module-opdaterings',
          "Almal wat modules in Gibbon kan bestuur, kry 'n kennisgewing wanneer 'n nuwe School Connect-module vrygestel word.",
          'Geen kennisgewings oor nuwe weergawes van die School Connect-module nie.'],
'ar_SA': ['التحديثات', 'إشعار المسؤولين بتحديثات الوحدة',
          'يتلقى كل من يمكنه إدارة الوحدات في Gibbon إشعارًا عند إصدار وحدة School Connect جديدة.',
          'لا إشعارات بشأن الإصدارات الجديدة من وحدة School Connect.'],
'ca_ES': ['Actualitzacions', "Avisa els administradors de les actualitzacions del mòdul",
          'Qui pot gestionar mòduls a Gibbon rep una notificació quan es publica un nou mòdul de School Connect.',
          'Sense notificacions sobre noves versions del mòdul de School Connect.'],
'de_DE': ['Updates', 'Administrator/innen über Modul-Updates benachrichtigen',
          'Alle, die in Gibbon Module verwalten dürfen, erhalten eine Benachrichtigung, wenn ein neues School Connect-Modul erscheint.',
          'Keine Benachrichtigungen über neue Versionen des School Connect-Moduls.'],
'el_GR': ['Ενημερώσεις', 'Ειδοποίηση διαχειριστών για ενημερώσεις της λειτουργίας',
          'Όσοι μπορούν να διαχειρίζονται λειτουργίες στο Gibbon λαμβάνουν ειδοποίηση όταν κυκλοφορεί νέα λειτουργία School Connect.',
          'Χωρίς ειδοποιήσεις για νέες εκδόσεις της λειτουργίας School Connect.'],
'es_DO': _es, 'es_ES': _es, 'es_MX': _es,
'fr_FR': ['Mises à jour', 'Avertir les administrateurs des mises à jour du module',
          'Les personnes qui peuvent gérer les modules dans Gibbon reçoivent une notification à la sortie d’un nouveau module School Connect.',
          'Aucune notification sur les nouvelles versions du module School Connect.'],
'he_IL': ['עדכונים', 'הודעה למנהלי מערכת על עדכוני המודול',
          'כל מי שיכול לנהל מודולים ב-Gibbon יקבל התראה כאשר יוצא מודול School Connect חדש.',
          'ללא התראות על גרסאות חדשות של מודול School Connect.'],
'hr_HR': ['Ažuriranja', 'Obavijesti administratore o ažuriranjima modula',
          'Svi koji mogu upravljati modulima u Gibbonu dobivaju obavijest kada izađe novi modul School Connect.',
          'Bez obavijesti o novim inačicama modula School Connect.'],
'it_IT': ['Aggiornamenti', 'Avvisa gli amministratori degli aggiornamenti del modulo',
          'Chi può gestire i moduli in Gibbon riceve una notifica quando esce un nuovo modulo School Connect.',
          'Nessuna notifica sulle nuove versioni del modulo School Connect.'],
'ja_JP': ['更新', 'モジュールの更新を管理者に通知',
          'Gibbon でモジュールを管理できるユーザーに、新しい School Connect モジュールの公開時に通知が届きます。',
          'School Connect モジュールの新しいバージョンについて通知しません。'],
'lt_LT': ['Atnaujinimai', 'Pranešti administratoriams apie modulio atnaujinimus',
          'Visi, galintys valdyti modulius Gibbon sistemoje, gauna pranešimą, kai išleidžiamas naujas School Connect modulis.',
          'Jokių pranešimų apie naujas School Connect modulio versijas.'],
'nl_NL': ['Updates', 'Beheerders informeren over module-updates',
          'Iedereen die in Gibbon modules mag beheren, krijgt een melding als er een nieuwe School Connect-module uitkomt.',
          'Geen meldingen over nieuwe versies van de School Connect-module.'],
'pl_PL': ['Aktualizacje', 'Powiadamiaj administratorów o aktualizacjach modułu',
          'Każdy, kto może zarządzać modułami w Gibbonie, dostaje powiadomienie, gdy ukaże się nowy moduł School Connect.',
          'Brak powiadomień o nowych wersjach modułu School Connect.'],
'pt_BR': ['Atualizações', 'Avisar os administradores sobre atualizações do módulo',
          'Quem pode gerenciar módulos no Gibbon recebe uma notificação quando um novo módulo do School Connect é lançado.',
          'Sem notificações sobre novas versões do módulo do School Connect.'],
'pt_PT': ['Atualizações', 'Avisar os administradores sobre atualizações do módulo',
          'Quem pode gerir módulos no Gibbon recebe uma notificação quando é lançado um novo módulo do School Connect.',
          'Sem notificações sobre novas versões do módulo do School Connect.'],
'ro_RO': ['Actualizări', 'Anunțați administratorii despre actualizările modulului',
          'Toți cei care pot gestiona module în Gibbon primesc o notificare când apare un nou modul School Connect.',
          'Fără notificări despre versiunile noi ale modulului School Connect.'],
'sq_AL': ['Përditësime', 'Njoftoni administratorët për përditësimet e modulit',
          'Kushdo që mund të menaxhojë modulet në Gibbon merr një njoftim kur del një modul i ri School Connect.',
          'Pa njoftime për versione të reja të modulit School Connect.'],
'th_TH': ['การอัปเดต', 'แจ้งผู้ดูแลระบบเมื่อมีการอัปเดตโมดูล',
          'ผู้ที่จัดการโมดูลใน Gibbon ได้จะได้รับการแจ้งเตือนเมื่อมีโมดูล School Connect ใหม่',
          'ไม่แจ้งเตือนเกี่ยวกับโมดูล School Connect เวอร์ชันใหม่'],
'tr_TR': ['Güncellemeler', 'Modül güncellemelerini yöneticilere bildir',
          "Gibbon'da modülleri yönetebilen herkes, yeni bir School Connect modülü yayımlandığında bildirim alır.",
          'Yeni School Connect modülü sürümleri hakkında bildirim yok.'],
'uk_UA': ['Оновлення', 'Сповіщати адміністраторів про оновлення модуля',
          'Усі, хто може керувати модулями в Gibbon, отримують сповіщення, коли виходить новий модуль School Connect.',
          'Без сповіщень про нові версії модуля School Connect.'],
'ur_PK': ['اپ ڈیٹس', 'منتظمین کو ماڈیول اپ ڈیٹس کی اطلاع دیں',
          'Gibbon میں ماڈیولز کا انتظام کرنے والے ہر فرد کو نیا School Connect ماڈیول جاری ہونے پر اطلاع ملتی ہے۔',
          'School Connect ماڈیول کے نئے ورژنز کی کوئی اطلاع نہیں۔'],
'vi_VN': ['Cập nhật', 'Thông báo cho quản trị viên về bản cập nhật module',
          'Những người quản lý module trong Gibbon sẽ nhận thông báo khi có module School Connect mới.',
          'Không thông báo về phiên bản module School Connect mới.'],
'zh_CN': ['更新', '通知管理员模块更新',
          '可在 Gibbon 中管理模块的用户会在新的 School Connect 模块发布时收到通知。',
          '不通知 School Connect 模块的新版本。'],
'zh_HK': ['更新', '通知管理員模組更新',
          '可在 Gibbon 管理模組的用戶，會在新的 School Connect 模組推出時收到通知。',
          '不會通知 School Connect 模組的新版本。'],
}

if __name__ == '__main__':
    for L in sorted(D):
        assert len(D[L]) == len(KEYS), L
        src = open(f'{L}.py', encoding='utf-8').read()
        b = {}; exec(src, b)
        T = dict(b['T']); T.update(zip(KEYS, D[L]))
        src, n = re.subn(r'^T = \{.*?\n(?=P = )', lambda _: 'T = ' + pprint.pformat(T, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        open(f'{L}.py', 'w', encoding='utf-8').write(src)
        c = {}; exec(src, c)
        assert c['T'] == T and c['P'] == b['P'], L
        print(L, 'ok')

