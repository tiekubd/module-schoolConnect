<?php
/*
School Connect - Mobile API Module
Copyright (C) 2026, High Point Education

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

// Basic variables
$name        = "School Connect";
$description = "Mobile app API for School Connect, an app for Gibbon — provides secure REST endpoints for the School Connect Flutter app, enabling teachers, students and parents to access timetables, attendance, markbook, and more from their mobile devices.";
$entryURL    = "index.php";
$type        = "Additional";
$category    = "Other";
$version     = "1.16.38"; // Tracks the Flutter app's marketing version (pubspec.yaml) —
                          // bump this whenever a change on the PHP side ships, matching
                          // whichever app version it was released alongside. Not every
                          // Flutter build number needs a bump here, just PHP module
                          // changes. The patch digit can move independently of the
                          // app's own marketing version when a PHP-only sweep ships
                          // without the app version itself changing.
                          //
                          // KEEP version.php's $moduleVersion IDENTICAL to this. Gibbon
                          // stores THIS value in gibbonModule.version on install, but
                          // its Update page reads version.php — if they differ, the
                          // Update page either errors ("An error has occurred
                          // determining the version") or never offers the update.
                          // Verified against Gibbon core's System Admin
                          // module_manage_installProcess.php / module_manage_update.php.
                          //
                          // 1.16.00: Homework Calendar reads the Academic Calendar
                          // module's settings (Markbook assessment dates alongside
                          // homework), released with app 1.16.0. No schema change,
                          // so no CHANGEDB.php entry.
                          //
                          // 1.16.01: Licence check moved into license.php and cached
                          // for 24 hours on the school's server (new table
                          // gibbonConnectLicenseCache), so High Point's licence server
                          // is contacted at most once a day per school, as the privacy
                          // policy states. Released with app 1.16.1.
                          //
                          // 1.16.02: Company name updated to High Point Education in
                          // the licence message, author line and About text. No
                          // schema change, so no CHANGEDB.php entry.
                          //
                          // 1.16.03: When the licence check refuses a school, the app
                          // now explains why: not set up yet (with a link to start a
                          // free trial), trial ended, or not active. The wording is
                          // in gibbonConnectLicenseMessage() in license.php. No schema
                          // change, so no CHANGEDB.php entry.
                          //
                          // 1.16.04: The daily licence check also sends the number of
                          // students enrolled this school year (one number, counted
                          // as Gibbon core does; see gibbonConnectStudentCount() in
                          // license.php). Minimum Gibbon version raised to v30.0.01,
                          // the version School Connect is tested on. No schema
                          // change, so no CHANGEDB.php entry.
                          //
                          // 1.16.05: New attendance.php action my_form_groups_today
                          // for the app's "My form group" dashboard card (app
                          // 1.16.4): the tutor's form groups with attendance on,
                          // whether attendance is taken today, absent/late counts,
                          // and whether the school is open. Also fixes: (1) re-opening
                          // a class or form group register showed everyone as the
                          // default code, because the query loading saved marks
                          // failed on an ambiguous `direction` column; (2) times
                          // written to Gibbon tables used MySQL NOW() (server clock,
                          // often UTC) instead of Gibbon's local time, now
                          // gibbonConnectNow() in auth.php. No schema change, so no
                          // CHANGEDB.php entry.
                          //
                          // 1.16.06: New endpoint strings.php returns the school's
                          // String Replacements (gibbonString) so the app (1.16.5)
                          // renames its interface text the same way Gibbon does. No
                          // schema change, so no CHANGEDB.php entry.
                          //
                          // 1.16.07: Fix: a register with no marks saved yet failed to
                          // open in the app ("Could not load data"): attendance.php
                          // returned an empty list instead of an empty object. Also:
                          // the Parent Dashboard listed a child twice when the parent
                          // belongs to two families that both include the child
                          // (parent_dashboard.php now returns each child once). No
                          // schema change, so no CHANGEDB.php entry.
                          //
                          // 1.16.08: New module_info.php reports the module version
                          // (uploaded files and installed record) for the app's About
                          // screen, released with app 1.16.7. No schema change, so no
                          // CHANGEDB.php entry.
                          //
                          // 1.16.09: Impersonate User in the app (api/impersonate.php),
                          // with core's own checks including config.php's
                          // $allowImpersonateUser list. New table
                          // gibbonConnectImpersonation (CHANGEDB 1.16.09); auth.php
                          // never extends impersonation tokens (2 hours). Released
                          // with app 1.16.8.
                          //
                          // 1.16.10: Translations for the app (api/i18n.php,
                          // api/i18n_mo.php): the person's Personal Language or the
                          // school default, read from Gibbon's own gibbon.mo plus this
                          // module's i18n/<code>/LC_MESSAGES/School Connect.mo. Module
                          // languages: French (fr_FR), Brazilian Portuguese (pt_BR), Arabic (ar_SA),
                          // AI drafts pending review by native speakers at a school
                          // using each language. i18n/School Connect.pot is the
                          // template for further languages. No schema change, so no
                          // CHANGEDB.php entry.
                          //
                          // 1.16.11: More languages for the app: German (de_DE) and
                          // Spanish (es_ES) for ISU, Traditional Chinese for Hong Kong
                          // (zh_HK) for KIS, Simplified Chinese (zh_CN), Mexican
                          // (es_MX) and Dominican (es_DO) Spanish, European
                          // Portuguese (pt_PT), American English (en_US: only the
                          // strings that change, e.g. Homeroom, Behavior, Enrollment),
                          // Italian (it_IT), Dutch (nl_NL), Turkish (tr_TR) and
                          // Japanese (ja_JP). AI drafts pending review; they follow
                          // Gibbon's own vocabulary for each language (e.g.
                          // Formulargruppe, Curso, Tareas). api/i18n.php now tidies
                          // whitespace in Gibbon's translations the way a browser
                          // shows them (stray line breaks, double spaces, HTML entities
                          // such as it_IT's "Et&agrave", and byte-order marks), and leaves
                          // out any whose placeholders differ from the English (ja_JP
                          // had "{日付}" for "{date}"), so the app shows English instead. Gibbon's
                          // own translations of the strings the app uses were
                          // reviewed line by line for every language: casing made
                          // consistent, mistranslations corrected for the app (e.g.
                          // de "Formulargruppe" -> "Stammgruppe", zh_HK contact 2
                          // labels that said contact 1); see each .po's comments. No schema
                          // change, so no CHANGEDB.php entry.
                          //
                          // Since 1.16.11 (translation files only, so no version change;
                          // the app refetches when a file changes): Gibbon's default
                          // attendance code names corrected where Gibbon's files are wrong
                          // (ja_JP 左 for Left, it_IT Manca, de_DE Verlassen...), and Polish
                          // (pl_PL), Ukrainian (uk_UA), Hebrew (he_IL), Thai (th_TH), Greek (el_GR), Catalan (ca_ES), Afrikaans (af_ZA), Lithuanian (lt_LT), Vietnamese (vi_VN), Albanian (sq_AL), Croatian (hr_HR), Urdu (ur_PK) and Romanian (ro_RO) added, AI drafts
                          // pending review. Also corrected: other
                          // database values the app translates (day names, e.g. ja_JP 太陽 for
                          // Sun; role names, e.g. it_IT Parente for Parent; class roles such as
                          // "Student - Left"; user status filters; module names in notifications). Simplified Chinese (zh_CN) re-reviewed line by line: mainland school terms (班级 form group, 教学班 class, 班主任, 教职工). Brazilian Portuguese (pt_BR) re-reviewed the same way (Turma for the form group, Classe for classes, Disciplina, Perfil) and European Portuguese (pt_PT): Encarregado de Educação, Disciplina, Planificação. Traditional Chinese, Hong Kong (zh_HK) the same way: 科目班 for classes, 教職員, 成績冊. Spanish (es_ES): Tareas, Padre/Madre, Fecha de Entrega, Boletines. Mexican Spanish (es_MX): Grupo and Grado (grado y grupo), Padre de Familia, Boletas. Dominican Spanish (es_DO): Padre/madre, Boletines, Fecha de entrega. German (de_DE): Klasse for the form group, Lerngruppe for classes, Klassenlehrer/in, Zeugnisse. French (fr_FR): France / francophone Africa terms (classe, niveau, trimestre, professeur principal, e-mail). Arabic (ar_SA): رائد الفصل, اسم العائلة, الأبناء, موعد التسليم. Italian (it_IT): Coordinatore di Classe, Pagelle, Consegna. Dutch (nl_NL): leerling, lesgroep, vak, leerjaar, huiswerk. Turkish (tr_TR): Öğretmen, Karne, Teslim Tarihi, Öğrenme Alanı. Japanese (ja_JP): 教員, 通知表, 提出期限, 会計, 疾患, システム管理.
                          //
                          // 1.16.12: Markbook and family data now follow Gibbon's own
                          // rules (Students/src/Profile in core). api/markbook.php takes
                          // access from the role's highest "View Markbook" permission:
                          // parents see only viewableParents columns, students only
                          // viewableStudents, staff all; columns with a future
                          // completeDate stay hidden; the term filter uses the term's
                          // dates; "my classes" roles only see and open their own
                          // classes. api/student_family.php and student_emergency.php
                          // return every family a student belongs to (new 'families'
                          // array; the old keys still hold the first family, so older
                          // apps are unaffected). Released with app 1.16.12. No schema
                          // change, so no CHANGEDB.php entry.
                          //
                          // 1.16.13: The sign-in token is now read by one helper,
                          // gibbonConnectBearerToken() in api/auth.php, which also
                          // checks REDIRECT_HTTP_AUTHORIZATION and a new
                          // X-School-Connect-Token header (sent by app 1.16.14+).
                          // Fixes the app returning to the login screen on hosts
                          // that strip the Authorization header (seen on Nginx in
                          // front of Apache/PHP-CGI). roles.php and school_years.php
                          // now use the token from gibbonConnectRequireAuth(); cors.php
                          // allows the new header. No schema change.
                          //
                          // 1.16.14: Markbook grade entry. New api/markbook_entry.php,
                          // ported from core's Enter Marks (markbook_edit_data.php,
                          // its Process, MarkbookGate and the Academic alert
                          // recalculation); accepts Edit Markbook_* and the proposed
                          // Enter Markbook Data_* actions. The staff class markbook
                          // now lists every column (marked or not) and every student,
                          // as core's staff view does. My Classes and the timetable
                          // treat any staff-category role other than Administrator
                          // as a teacher (classes they teach) instead of returning
                          // nothing for custom-named roles. Released with app
                          // 1.16.15. No schema change.
                          //
                          // 1.16.16: (1.16.15 skipped so module and app match.)
                          // Sign in with username or email, as Gibbon core does
                          // (an email shared by several accounts is refused).
                          // markbook_entry.php: entry_classes / entry_students /
                          // entry_student / entry_save_student — enter marks by
                          // student across their classes (not in core), each
                          // class checked with MarkbookGate's rule, saves through
                          // the same writer as the class page, never changes a
                          // column's Go Live Date. Released with app 1.16.16.
                          // No schema change.
                          //
                          // 1.16.17: The app's sign-ins (login.php, login_google.php)
                          // follow Gibbon core's rules (login_rules.php): failCount
                          // and lockout after 3 wrong passwords, with core's admin
                          // notification; Can Login on the person and on the
                          // primary role; maintenance mode; and every attempt in
                          // View Logs with core's titles and reasons. Accounts with
                          // two-step verification (mfaSecret) are refused, since the
                          // app can't ask for the code. Works with app 1.16.17; no
                          // app change needed. No schema change.
                          //
                          // 1.16.18: Translations for everything added in app
                          // 1.16.13–1.16.17 (marks entry, Enter Marks, attendance
                          // photos, About), in all 28 languages, including a review
                          // of the 15 Gibbon strings those screens use. Apps fetch
                          // the new text by themselves. Also the default Markbook
                          // field names Attainment and Effort (shown translated from
                          // app 1.16.18). Attendance saved from the app is now
                          // also written to View Logs ("Attendance taken", Type
                          // School Connect), so app and website registers can be
                          // told apart. No schema change.
                          //
                          // 1.16.19: The attendance registers send whether the
                          // register was already taken (each time and who) and
                          // Gibbon's own best-guess pre-fill for students with
                          // nothing saved yet: the school's default code, or an
                          // earlier record that day such as an absence set in
                          // advance (same rules as core's Take Attendance pages,
                          // including Count Class Attendance as School Attendance
                          // and Cross-Fill Classes). Shown from app 1.16.20; older
                          // apps ignore it. Attendance codes limited to certain
                          // roles ("Available to Roles") now work as on the
                          // website: the app doesn't offer them to other roles,
                          // and a mark already using one is locked. Saves are
                          // checked on the server too, and future dates are
                          // refused, as core does. Each save now adds a "taken"
                          // row instead of replacing the earlier ones. Who may
                          // take a register now follows the school's Attendance
                          // permissions (By Form Group all / my groups, By Class)
                          // instead of the role names Teacher and Administrator,
                          // so custom roles work; saves are checked too. No
                          // schema change.
                          //
                          // 1.16.20: Fix: adding or editing a user with a staff
                          // record failed on servers with MySQL strict mode
                          // ("1364 Field 'countryOfOrigin' doesn't have a default
                          // value"). The gibbonStaff row now fills every required
                          // column, as the gibbonPerson row already did. No
                          // schema change.
                          //
                          // 1.16.21: attendance.php `calendar`: whether each
                          // register was taken, by date, coloured as Gibbon's
                          // View Daily Attendance Recent History (school days;
                          // classes: timetabled days). For app 1.16.22's
                          // coloured date picker and Attendance menu strips.
                          // "Recent History" added in Romanian, Urdu and Hong
                          // Kong Chinese, where Gibbon has none. The calendar
                          // and Special Days send Gibbon's First Day Of The Week,
                          // and Special Days weeks now start on it.
                          // attendance.php `daily_overview`: View Daily
                          // Attendance for the app's Attendance menu (My Form
                          // Group, My Classes: last 10 school days, today, In /
                          // Out). "In", "Out" and "View Daily Attendance" added
                          // in the same three
                          // languages. No schema change.
                          //
                          // 1.16.22: Fix: a teacher whose classes are spread over
                          // several timetables (e.g. one per year group) saw only
                          // one timetable's lessons in My Timetable and on the
                          // dashboard. Lessons now come from every timetable, as
                          // on the website; the chosen timetable gives the
                          // periods, and its empty periods/breaks that clash with
                          // a lesson are left out. No schema change.
                          //
                          // 1.16.23: the Attendance menu's Other Registers follow
                          // the school's Attendance permissions, as the website
                          // does: courses.php / form_groups.php with scope
                          // 'attendance' list every class that takes attendance
                          // with "Attendance By Class", every form group with
                          // "Attendance By Form Group_all" (else the tutor's own),
                          // and daily_overview says which lists apply. Browsing
                          // Classes / Form Groups is unchanged. Permission helpers
                          // moved to auth.php. N/A explanation translated in
                          // ar_SA, hr_HR, ro_RO, sq_AL, zh_HK. New setting
                          // otherRegistersAdminOnly (app Settings; default N):
                          // Y keeps Other Registers to Administrators in the app.
                          // courses.php marks the person's own classes (mine)
                          // so By Class lists My Classes, then All Classes. The
                          // student attendance and homework calendars now lay
                          // weeks out as Gibbon's Student History: from First Day
                          // Of The Week, school days only (Sun-Thu schools get
                          // Sun-Thu; before, always Mon-Fri), and send dayHeaders.
                          // No schema change.
                          //
                          // 1.16.24: translations only, for app 1.16.24's About &
                          // Privacy screen (App version header; a Status line
                          // replaces "This app is built for module", which stays
                          // translated for older apps). No schema or API change.
                          //
                          // 1.16.25: update notice. check.php's answer carries
                          // latestModuleVersion; when it is newer than these files,
                          // license.php notifies everyone with Manage Modules
                          // permission once per version (Gibbon notification).
                          // Setting updateNotices (app Settings; default Y) turns
                          // it off. index.php shows an update banner and the
                          // store links. No schema change.
                          //
                          // 1.16.27: Insights (api/insights.php), for app 1.16.27's
                          // dashboard Insights: registers taken today, today's
                          // attendance by year group with the absent list, and
                          // weekly attendance rates (school, tutor groups, own
                          // classes). Read-only; follows the Attendance report
                          // permissions. (1.16.26 was app-only.) No schema change.
                          //
                          // 1.16.28: Insights "students to watch" (insights.php
                          // action students): students absent or late most often
                          // in the last 4 weeks or this term, with days absent in
                          // a row. Whole school with Attendance > Consecutive
                          // Absences, else a tutor's own groups. No schema change.
                          //
                          // 1.16.29: Insights "markbook big picture" (insights.php
                          // actions markbook, markbookClass): this term's columns
                          // marked, missing marks and class averages per class,
                          // following Gibbon core's Markbook. Whole school with
                          // View Markbook_allClassesAllData, own classes with
                          // View Markbook_myClasses. Trends also send the number
                          // of students marked each week. No schema change.
                          //
                          // 1.16.30: Insights "behaviour" and "lesson planning"
                          // (insights.php actions behaviour, planning). Behaviour:
                          // records of current students in the last 4 weeks or
                          // this term, by type, week, year group and student, as
                          // core's Find Behaviour Patterns; whole school with
                          // View Behaviour Records_all, else the records they
                          // created. Planning: timetabled lessons with an
                          // overlapping lesson plan, this week and next (in a
                          // holiday the last school week), the term by week, by
                          // class and by teacher; all classes with Lesson
                          // Planner_viewEditAllClasses or _viewOnly, else the
                          // classes they teach. Translations for both in all
                          // languages. No schema change.
                          //
                          // 1.16.31: Insights "enrolment" (insights.php action
                          // enrolment): students today by year group and form
                          // group, new this year, left this year and not returned
                          // from last year, as Gibbon's Age & Gender Summary and
                          // Admissions New/Left Students reports count them;
                          // whole school with Form Group Summary or Age & Gender
                          // Summary, lists with New Students / Left Students.
                          // Translations in all languages. No schema change.
                          //
                          // 1.16.32: features follow Gibbon's permissions, not
                          // role names. New api/access.php tells the app which
                          // the signed-in role may use; behaviour.php (Manage
                          // Behaviour Records), timetable_master.php (View Master
                          // Timetable), the admin_*.php endpoints (Manage Users,
                          // Manage Families, Manage Staff, Manage Courses &
                          // Classes, Course Enrolment, Student Enrolment, School
                          // Admin calendar actions; deleting a user needs Manage
                          // Users_editDelete) and saving School Connect settings
                          // (Manage School Connect) check the same actions. Before,
                          // Administrator / Teacher by role name. No schema change.
                          //
                          // 1.16.33: Insights Admissions tab (Manage Applications):
                          // applications for this or next school year by status,
                          // year group applied for, month received and milestones,
                          // counted as in Manage Applications. Insights Behaviour
                          // returns each record (date, type, descriptor, level,
                          // comment, follow-ups, recorded by) for the app's
                          // records list. Translations in all languages. No
                          // schema change.
                          //
                          // 1.16.34: Insights Parents tab (User Admin > Manage
                          // Families): families of this year's students who
                          // signed in (website or app) this term, earlier,
                          // never, or can't sign in; parent sign-ins each week
                          // over 12 months; by form group; parents who are also
                          // staff left out. Role categories and Gibbon
                          // permissions instead of role names: parent screens
                          // for any Parent role, Student Profile details for any
                          // staff role, every class with Manage Courses &
                          // Classes, every form group with Manage Form Groups,
                          // school-wide My Timetable with View Master Timetable,
                          // Other Registers setting by Manage School Connect;
                          // role switch returns the role's category. Attendance
                          // and homework calendars open on the term that just
                          // ended between terms (#3). No schema change.
                          //
                          // 1.16.35: Messages the app shows from the server
                          // (errors, confirmations, sign-in problems) are
                          // translated in every language. Messages with values
                          // (virtual classroom times, attendance code, password
                          // rules) also send a key and values the app can
                          // translate; the English message stays for older apps.
                          // Four Gibbon-worded messages translated where Gibbon's
                          // own language files don't. No schema change.
                          //
                          // 1.16.36: The module's page shows the licence
                          // (trial end, paid until, or a Start your free trial
                          // button when the site isn't registered) and is now in
                          // the main menu (Other > School Connect) for roles
                          // with Manage School Connect. When the licence server
                          // refuses the site, everyone who can Manage Modules
                          // gets one Gibbon notification (setting licenceNotice).
                          // Licence messages translated. CHANGEDB: menuShow.
                          //
                          // 1.16.37: The daily licence check also sends this
                          // module's version (from version.php), so High Point
                          // can see which schools need an update. Nothing else
                          // is added. No schema change.
                          //
                          // 1.16.38: Phone alerts (api/push_lib.php): new
                          // Gibbon notifications, new Message Wall posts and an
                          // optional daily absence alert to parents, sent to
                          // the app through High Point's relay. Off until a
                          // school turns them on. Sender: cli/pushAlerts.php
                          // (cron every 5 minutes), plus catch-up runs after
                          // app requests. New table gibbonConnectPushDevice
                          // (CHANGEDB.php; also created on first use).
$author      = "Tieku Bortei-Doku / High Point Education";
$url         = "https://highpointedu.com";

// Actions
$count = 0;
$actionRows[$count]['name']                    = 'Manage School Connect';
$actionRows[$count]['precedence']              = 0;
$actionRows[$count]['category']                = 'Admin';
$actionRows[$count]['description']             = 'Install and manage the School Connect mobile API.';
$actionRows[$count]['URLList']                 = 'index.php';
$actionRows[$count]['entryURL']                = 'index.php';
$actionRows[$count]['entrySidebar']            = 'N';
$actionRows[$count]['menuShow']                = 'Y';   // Other > School Connect, for roles with this permission (from 1.16.36)
$actionRows[$count]['defaultPermissionAdmin']  = 'Y';
$actionRows[$count]['defaultPermissionTeacher']= 'N';
$actionRows[$count]['defaultPermissionStudent']= 'N';
$actionRows[$count]['defaultPermissionParent'] = 'N';
$actionRows[$count]['defaultPermissionSupport']= 'N';
$actionRows[$count]['categoryPermissionStaff'] = 'N';
$actionRows[$count]['categoryPermissionStudent']='N';
$actionRows[$count]['categoryPermissionParent']= 'N';
$actionRows[$count]['categoryPermissionOther'] = 'N';
