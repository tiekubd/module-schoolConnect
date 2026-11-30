# One-off (29 Nov 2026): for app 1.16.24 / module 1.16.24. The About & Privacy
# screen's new Status line (replacing "This app is built for module") and
# "App version" in its header. App-only strings, every language but en_US
# (English fallback). Terms follow each language's existing "School Connect
# module" and "app" strings on the same screen.
import pprint, re

KEYS = [
    'App version',
    'Check for an app update',
    'Module update needed',
    'Module update not finished',
    'Update School Connect from the App Store or Google Play.',
]

_es = ['Versión de la aplicación', 'Busque una actualización de la aplicación', 'Se necesita actualizar el módulo',
       'La actualización del módulo no ha terminado', 'Actualice School Connect desde la App Store o Google Play.']

D = {
'af_ZA': ['Toepweergawe', "Kyk of daar 'n toepopdatering is", 'Module-opdatering nodig',
          'Module-opdatering nie voltooi nie', 'Dateer School Connect op via die App Store of Google Play.'],
'ar_SA': ['إصدار التطبيق', 'تحقق من وجود تحديث للتطبيق', 'يلزم تحديث الوحدة',
          'لم يكتمل تحديث الوحدة', 'حدّث School Connect من App Store أو Google Play.'],
'ca_ES': ["Versió de l'aplicació", "Comproveu si hi ha una actualització de l'aplicació", 'Cal actualitzar el mòdul',
          "L'actualització del mòdul no s'ha completat", "Actualitzeu School Connect des de l'App Store o Google Play."],
'de_DE': ['App-Version', 'Nach App-Update suchen', 'Modul-Update erforderlich',
          'Modul-Update nicht abgeschlossen', 'Aktualisieren Sie School Connect im App Store oder bei Google Play.'],
'el_GR': ['Έκδοση εφαρμογής', 'Ελέγξτε για ενημέρωση της εφαρμογής', 'Απαιτείται ενημέρωση της λειτουργίας',
          'Η ενημέρωση της λειτουργίας δεν ολοκληρώθηκε', 'Ενημερώστε το School Connect από το App Store ή το Google Play.'],
'es_DO': _es,
'es_ES': _es,
'es_MX': _es,
'fr_FR': ['Version de l’application', 'Vérifiez s’il existe une mise à jour de l’application', 'Mise à jour du module nécessaire',
          'Mise à jour du module non terminée', 'Mettez à jour School Connect depuis l’App Store ou Google Play.'],
'he_IL': ['גרסת האפליקציה', 'יש לבדוק אם קיים עדכון לאפליקציה', 'נדרש עדכון למודול',
          'עדכון המודול לא הושלם', 'יש לעדכן את School Connect מ-App Store או מ-Google Play.'],
'hr_HR': ['Inačica aplikacije', 'Provjerite ima li ažuriranja aplikacije', 'Potrebno je ažurirati modul',
          'Ažuriranje modula nije dovršeno', 'Ažurirajte School Connect putem App Storea ili Google Playa.'],
'it_IT': ["Versione dell'app", "Verifica se c'è un aggiornamento dell'app", 'Aggiornamento del modulo necessario',
          'Aggiornamento del modulo non completato', "Aggiorna School Connect dall'App Store o da Google Play."],
'ja_JP': ['アプリのバージョン', 'アプリの更新を確認してください', 'モジュールの更新が必要です',
          'モジュールの更新が完了していません', 'App Store または Google Play で School Connect を更新してください。'],
'lt_LT': ['Programėlės versija', 'Patikrinkite, ar yra programėlės atnaujinimas', 'Reikia atnaujinti modulį',
          'Modulio atnaujinimas nebaigtas', 'Atnaujinkite School Connect per App Store arba Google Play.'],
'nl_NL': ['App-versie', 'Controleer op een app-update', 'Module-update nodig',
          'Module-update niet voltooid', 'Werk School Connect bij via de App Store of Google Play.'],
'pl_PL': ['Wersja aplikacji', 'Sprawdź, czy jest aktualizacja aplikacji', 'Wymagana aktualizacja modułu',
          'Aktualizacja modułu nie została dokończona', 'Zaktualizuj School Connect w App Store lub Google Play.'],
'pt_BR': ['Versão do aplicativo', 'Verifique se há atualização do aplicativo', 'Atualização do módulo necessária',
          'Atualização do módulo não concluída', 'Atualize o School Connect pela App Store ou pelo Google Play.'],
'pt_PT': ['Versão da aplicação', 'Verifique se há uma atualização da aplicação', 'É necessário atualizar o módulo',
          'Atualização do módulo não concluída', 'Atualize o School Connect a partir da App Store ou do Google Play.'],
'ro_RO': ['Versiunea aplicației', 'Verificați dacă există o actualizare a aplicației', 'Este necesară actualizarea modulului',
          'Actualizarea modulului nu este finalizată', 'Actualizați School Connect din App Store sau Google Play.'],
'sq_AL': ['Versioni i aplikacionit', 'Kontrolloni për përditësim të aplikacionit', 'Duhet përditësuar moduli',
          'Përditësimi i modulit nuk ka përfunduar', 'Përditësoni School Connect nga App Store ose Google Play.'],
'th_TH': ['เวอร์ชันแอป', 'ตรวจสอบการอัปเดตแอป', 'ต้องอัปเดตโมดูล',
          'การอัปเดตโมดูลยังไม่เสร็จสมบูรณ์', 'อัปเดต School Connect จาก App Store หรือ Google Play'],
'tr_TR': ['Uygulama sürümü', 'Uygulama güncellemesi olup olmadığını kontrol edin', 'Modül güncellemesi gerekli',
          'Modül güncellemesi tamamlanmadı', "School Connect'i App Store'dan veya Google Play'den güncelleyin."],
'uk_UA': ['Версія застосунку', 'Перевірте наявність оновлення застосунку', 'Потрібно оновити модуль',
          'Оновлення модуля не завершено', 'Оновіть School Connect з App Store або Google Play.'],
'ur_PK': ['ایپ کا ورژن', 'ایپ کی اپ ڈیٹ چیک کریں', 'ماڈیول کو اپ ڈیٹ کرنا ضروری ہے',
          'ماڈیول کی اپ ڈیٹ مکمل نہیں ہوئی', 'School Connect کو App Store یا Google Play سے اپ ڈیٹ کریں۔'],
'vi_VN': ['Phiên bản ứng dụng', 'Hãy kiểm tra bản cập nhật ứng dụng', 'Cần cập nhật module',
          'Chưa hoàn tất cập nhật module', 'Hãy cập nhật School Connect từ App Store hoặc Google Play.'],
'zh_CN': ['应用版本', '请检查应用更新', '需要更新模块',
          '模块更新未完成', '请通过 App Store 或 Google Play 更新 School Connect。'],
'zh_HK': ['應用程式版本', '請檢查應用程式更新', '需要更新模組',
          '模組更新未完成', '請透過 App Store 或 Google Play 更新 School Connect。'],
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
