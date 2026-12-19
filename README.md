# School Connect: an app for Gibbon™

This is the server module for **School Connect**, a mobile app for iPhone and Android. School Connect is a third-party application that is compatible with [Gibbon](https://gibbonedu.org), the free and open-source school management platform. It is not an official Gibbon Foundation release, and it is not affiliated with or endorsed by the Gibbon Foundation.

The app gives staff, students and parents quick access to the things they check most often: timetables, attendance, homework and due dates, grades, the planner, messages, reports and more. This module adds the secure API the app talks to. Install it on your school's Gibbon server, then sign in from the app with your school's web address.

## How it works

- The app connects **only** to your school's own Gibbon server, over HTTPS. Your school's data never passes through High Point Education's systems.
- Sign-in uses your existing Gibbon accounts and permissions, including Google Sign-In if your school uses it.
- Once a day, the module asks High Point's licence server whether your school's licence is active, sending **only your server's web address, the number of students enrolled this school year, and the version of the School Connect module**. No names, records or other personal data are sent.

Full details are in the [School Connect privacy policy](https://highpointedu.com/school-connect/privacy/privacy-policy.html). A GDPR data processing agreement is available on request.

## Requirements

- Gibbon v30.0.01 or later
- PHP with the cURL extension (or `allow_url_fopen` enabled)
- HTTPS on your Gibbon site

## Compatibility

Keep the module up to date: each app release is built for a module version, listed below. An older module still works with a newer app, but features that need newer server code are hidden. In the app, **About & Privacy** shows the school's module version and a Status line that says whether the module or the app needs updating.

| App | Built for module |
|---|---|
| 1.16.38 | 1.16.35 |
| 1.16.37 | 1.16.35 |
| 1.16.36 | 1.16.35 |
| 1.16.35 | 1.16.34 |
| 1.16.34 | 1.16.33 |
| 1.16.33 | 1.16.32 |
| 1.16.32 | 1.16.31 |
| 1.16.31 | 1.16.31 |
| 1.16.30 | 1.16.30 |
| 1.16.29 | 1.16.29 |
| 1.16.28 | 1.16.28 |
| 1.16.27 | 1.16.27 |
| 1.16.26 | 1.16.25 |
| 1.16.25 | 1.16.25 |
| 1.16.24 | 1.16.24 |
| 1.16.23 | 1.16.23 |
| 1.16.22 | 1.16.21 |
| 1.16.21 | 1.16.19 |
| 1.16.20 | 1.16.19 |
| 1.16.19 | 1.16.18 |
| 1.16.18 | 1.16.18 |
| 1.16.17 | 1.16.16 |
| 1.16.16 | 1.16.16 |
| 1.16.15 | 1.16.14 |

## Installation

1. Download the latest `School-Connect-x.y.zz.zip` from [Releases](../../releases).
2. Unzip it into your Gibbon `modules` folder, so the files sit in `modules/School Connect/`. The folder name must be exactly `School Connect`.
3. In Gibbon, go to **System Admin → Manage Modules**, find School Connect and click **Install**.
4. Visit `https://your-gibbon-site/index.php?q=/modules/School%20Connect/index.php` as an administrator. That page shows the licence, confirms the API files are present and shows the address to enter in the app. From module 1.16.36 it is also in Gibbon's main menu, under **Other → School Connect**, for roles with its permission.

## Phone alerts (module 1.16.38 and later)

School Connect can alert the app on people's phones when something new lands in their Gibbon notifications (the bell), when a new message reaches their Message Wall and, if the school chooses, when their child is marked absent (or late) at a time the school sets. Alerts are off until an administrator turns them on in the app.

The alerts carry no names or details ("You have a new notification."); the app loads the details from your Gibbon when the alert is tapped. They are sent through High Point Education's relay and Google Firebase Cloud Messaging (and Apple, for iPhones).

For alerts to go out on time, run the alerts task every 5 minutes:

```
*/5 * * * * cd "/path/to/gibbon/modules/School Connect/cli" && php pushAlerts.php
```

Hosts without cron can call `https://your-gibbon-site/modules/School%20Connect/cli/pushAlerts.php?remoteCLIKey=…` from an outside scheduler, using Gibbon's Remote CLI Key (**System Admin → Privacy Settings**). Without either, alerts only go out while people are using the app. No alerts are sent between 20:00 and 06:30 school time.

## Updating

Replace the files in `modules/School Connect/` with the new release, then go to **System Admin → Manage Modules** and click **Update** next to School Connect.

## Licence

The module code is released under the GNU General Public License v3.0 (see [LICENSE](LICENSE)).

Using School Connect at a school requires an active School Connect subscription. New schools can start a free trial. Contact [tieku@highpointedu.com](mailto:tieku@highpointedu.com).

## Getting the app

- **iPhone and iPad:** [School Connect by High Point on the App Store](https://apps.apple.com/app/id6801255384).
- **Android:** available on Google Play by invitation while the app is in testing. Contact [tieku@highpointedu.com](mailto:tieku@highpointedu.com) for access.

After installing, enter your school's Gibbon web address and sign in with your usual Gibbon account.

---

Developed by [High Point Education](https://highpointedu.com).
Gibbon™ is a trademark of Gibbon Education Ltd. (Hong Kong), used with permission.
