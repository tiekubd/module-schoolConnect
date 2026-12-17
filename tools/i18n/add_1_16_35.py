# One-off (17 Dec 2026): server messages and the screens before sign-in, for app 1.16.36 / module 1.16.35.
# 137 app-only strings (T) and one plural (P: "at least {count} character"), into LANG.py for every
# language but en_US. The translations are in tr_1_16_35/<lang>.py as {number: text}, numbered as KEYS
# below (134 is the plural). Wording follows each language's existing terms (Markbook, form group, term,
# sign-in) and the module's own server messages (lib/server_messages.dart in the app).
# Run in tools/i18n, then for each language: split_final.py LANG, build_po.py LANG.
import importlib, pprint, re, sys

KEYS = {1: 'A class with this name or short name already exists for this course',
 2: 'A course with this name already exists this year',
 3: 'A server error occurred.',
 4: 'A server error occurred. Please try again later.',
 5: 'A special day already exists on this date',
 6: 'Account is no longer active',
 7: 'App version {version} ({build})',
 8: 'Attendance saved successfully',
 9: 'Class not found',
 10: 'Class not found.',
 11: 'Clear recent schools?',
 12: 'Connect',
 13: 'Could not connect to server',
 14: 'Could not get Google credentials',
 15: 'Could not get join link',
 16: 'Could not load children.',
 17: 'Could not load data updates.',
 18: 'Could not load family data.',
 19: 'Could not load finance data.',
 20: 'Could not load invoice detail.',
 21: 'Could not load invoices.',
 22: 'Could not load medical data.',
 23: 'Could not load message count.',
 24: 'Could not load messages.',
 25: 'Could not load personal data.',
 26: 'Could not load report file.',
 27: 'Could not load reports.',
 28: 'Could not load staff data.',
 29: 'Could not submit family data update.',
 30: 'Could not submit finance data update.',
 31: 'Could not submit medical data update.',
 32: 'Could not submit personal data update.',
 33: 'Could not submit staff data update.',
 34: 'Course not found',
 35: 'Duplicate homework records found — please contact your school admin',
 36: 'Effort is not on the scale',
 37: 'Enrolment not found',
 38: "Enter your school's Gibbon URL to get started",
 39: 'Facility not found',
 40: 'Family not found',
 41: 'First name, surname, preferred name, and role are needed to generate a username',
 42: 'Google email is not verified',
 43: 'Google sign-in failed',
 44: 'Google sign-in failed on this device ({error})',
 45: 'Grade is not on the scale',
 46: 'Invalid credentials',
 47: 'Invalid or expired Google credentials',
 48: 'Lesson not found, or not accessible',
 49: 'Login failed',
 50: 'Login not permitted for this account',
 51: 'Login not permitted for your role',
 52: 'Mark must be a number',
 53: 'More than one account uses this Google email. Please sign in with your username.',
 54: 'No account found',
 55: 'No active school year',
 56: 'No active school year found',
 57: 'No homework record found to update',
 58: 'No matching account found for this Google email',
 59: 'Not a student in this class',
 60: 'Not permitted',
 61: 'Not permitted to change School Connect settings.',
 62: 'Not permitted to enter grades for this class',
 63: 'Not permitted to log behaviour records',
 64: 'Not permitted to search students',
 65: 'Not permitted to view markbook',
 66: 'Not permitted to view the master timetable',
 67: 'Not permitted to view this child',
 68: 'Not permitted to view this markbook',
 69: 'Not permitted to view this student',
 70: 'Only Parent accounts can update family data.',
 71: 'Only Parent accounts can update finance data.',
 72: 'Only Parent accounts can update medical data.',
 73: "Only Parent accounts can view children's reports.",
 74: 'Only Parent accounts can view invoices.',
 75: 'Only Staff accounts can update staff data.',
 76: 'Password must contain {requirements}.',
 77: 'Person not found',
 78: 'Recent',
 79: 'Report file is missing on the server.',
 80: 'Report not found.',
 81: 'Role not found',
 82: 'School URL',
 83: 'School year not found',
 84: 'Session expired, please log in again',
 85: 'Sign In',
 86: 'Sign in with Google',
 87: 'Something went wrong while signing in. Please try again.',
 88: 'Staff member not found',
 89: 'Staff record not found',
 90: 'Student not found',
 91: 'Student not found in this school year',
 92: 'Student not found or not active',
 93: 'Term not found',
 94: 'Thanks — your data is unchanged, so this has been recorded as reviewed and confirmed correct.',
 95: "That Google account isn't linked to a School Connect account yet. Make sure you picked the Google account matching your school email, or sign in with your username and password instead. If "
     "this keeps happening, contact your school's admin office.",
 96: 'That email is already in use',
 97: 'That roll order is already used in this form group',
 98: 'That user could not be found.',
 99: 'That username is already taken',
 100: 'The attendance code "{code}" isn\'t available to your role.',
 101: 'The school server gave an unexpected answer. Please try again later.',
 102: 'The selected student could not be found.',
 103: 'The virtual classroom closed at {time}.',
 104: 'The virtual classroom feature is disabled for this school.',
 105: 'The virtual classroom opens 10 minutes before class starts, at {time}.',
 106: 'This account uses two-step verification, which the app does not support yet. Please sign in on the school website.',
 107: 'This is not an impersonation session.',
 108: 'This person is already linked to this family',
 109: 'This person is already staff, or those initials are taken',
 110: 'This removes every school from the list and signs this device out of them.',
 111: 'This report is not yet available.',
 112: 'This student is already enrolled in this school year',
 113: 'Those initials are already taken',
 114: 'Timetable not found',
 115: "Too many failed logins: please reset your password on the school website (Forgot Password), or ask your school's Gibbon administrator.",
 116: 'Type must be Positive or Negative.',
 117: 'User not found',
 118: 'Virtual classroom is not configured for this school yet',
 119: 'You are already signed in as this user.',
 120: 'You are not enrolled as a student in this lesson',
 121: 'You are not enrolled in this class',
 122: 'You cannot delete your own account',
 123: 'You do not have access to this report.',
 124: "You do not have access to this student's profile.",
 125: "You do not have access to this student's reports.",
 126: 'You do not hold that role',
 127: "You don't have access to this class.",
 128: "You don't have access to this form group.",
 129: "You don't have access to this insight.",
 130: "You're signed in, but this device couldn't save your sign-in. Please try again.",
 131: "Your request was submitted, but the new condition wasn't saved — both a name and a risk level are required to add one.",
 132: 'at least one number',
 133: 'at least one punctuation mark or space',
 134: 'at least {count} character',
 135: 'both an uppercase and a lowercase letter',
 136: 'e.g. {example}',
 137: 'or',
 138: 'or enter a URL'}
PLURAL = 134
LANGS = ['af_ZA', 'ar_SA', 'ca_ES', 'de_DE', 'el_GR', 'es_ES', 'fr_FR', 'he_IL', 'hr_HR', 'it_IT', 'ja_JP', 'lt_LT',
         'nl_NL', 'pl_PL', 'pt_BR', 'pt_PT', 'ro_RO', 'sq_AL', 'th_TH', 'tr_TR', 'uk_UA', 'ur_PK', 'vi_VN', 'zh_CN', 'zh_HK']
SAME = {'es_MX': 'es_ES', 'es_DO': 'es_ES'}


def load(lang):
    m = importlib.import_module(f'tr_1_16_35.{SAME.get(lang, lang)}')
    t, p = m.T, m.P
    assert set(t) == set(KEYS) - {PLURAL}, (lang, sorted(set(KEYS) - {PLURAL} - set(t)), sorted(set(t) - set(KEYS)))
    for n, v in t.items():
        assert set(re.findall(r'\{\w+\}', KEYS[n])) == set(re.findall(r'\{\w+\}', v)), (lang, n, v)
        assert v.strip() == v and v, (lang, n)
    assert any('{count}' in v for v in p), (lang, p)  # 'one'/'two' forms may spell the number out
    return t, p


if __name__ == '__main__':
    only = sys.argv[1:]
    for L in [x for x in LANGS + list(SAME) if not only or x in only]:
        t, p = load(L)
        src = open(f'{L}.py', encoding='utf-8').read()
        b = {}; exec(src, b)
        n_forms = len(b['P']['{count} student'])
        assert len(p) == n_forms, (L, len(p), n_forms)
        T = dict(b['T']); T.update({KEYS[n]: v for n, v in t.items()})
        P = dict(b['P']); P[KEYS[PLURAL]] = tuple(p)
        src, n = re.subn(r'^T = \{.*?\n(?=P = )', lambda _: 'T = ' + pprint.pformat(T, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        src, n = re.subn(r'^P = \{.*?\n(?=(?:EXTRA|GAPS) = )', lambda _: 'P = ' + pprint.pformat(P, width=200, sort_dicts=False) + '\n\n', src, count=1, flags=re.S | re.M)
        assert n == 1, L
        c = {}; exec(src, c)
        assert c['T'] == T and c['P'] == P and c.get('EXTRA') == b.get('EXTRA') and c.get('GAPS') == b.get('GAPS'), L
        open(f'{L}.py', 'w', encoding='utf-8').write(src)
        print(L, 'ok')
