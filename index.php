<?php
/*
School Connect - Mobile API Module
Copyright (C) 2026, High Point Education
*/

if (isActionAccessible($guid, $connection2, '/modules/School Connect/index.php') == false) {
    $page->addError(__('You do not have access to this action.'));
} else {
    $page->breadcrumbs->add(__('School Connect'));

    // Version comes from version.php, the same file Gibbon's own Update
    // page reads — so this page can never disagree with Module Admin.
    // (version.php must match manifest.php's $version; see the note there.)
    $moduleVersion = '';
    if (file_exists(__DIR__ . '/version.php')) {
        include __DIR__ . '/version.php';
    }

    $moduleDir = __DIR__ . '/api/';

    // Files the app cannot connect without: every endpoint includes
    // cors.php and auth.php, and login.php creates the session. Checked
    // explicitly so a missing one is flagged, not just absent from the list.
    $requiredFiles = ['cors.php', 'auth.php', 'login.php'];

    // Everything else is listed from what's actually on disk, so this page
    // stays accurate as endpoints are added — a hardcoded list here went
    // stale once already.
    $presentFiles = [];
    foreach (glob($moduleDir . '*.php') ?: [] as $path) {
        $presentFiles[] = basename($path);
    }
    sort($presentFiles, SORT_NATURAL | SORT_FLAG_CASE);

    $missingRequired = array_values(array_diff($requiredFiles, $presentFiles));

    echo '<h2>' . __('School Connect Mobile API') . '</h2>';
    echo '<p>' . __('This module provides REST API endpoints for the School Connect mobile app.') . '</p>';

    if (empty($missingRequired)) {
        echo '<div class="success"><b>✓ ' . sprintf(__('Core API files are present (%1$s endpoint files found).'), count($presentFiles)) . '</b> '
            . __('The School Connect app can connect to this server.') . '</div>';
    } else {
        echo '<div class="error"><b>' . __('Required API files are missing:') . '</b> '
            . htmlspecialchars(implode(', ', $missingRequired)) . '. '
            . __('Please reinstall the module.') . '</div>';
    }

    // ── Licence ──────────────────────────────────────────────────────────────
    // The same check the app makes at sign-in (api/license.php): an
    // "allowed" answer is cached for a day, a refusal is asked again each
    // time, and an unreachable licence server never blocks anything. Shown
    // here so the person who installed the module sees straight away
    // whether this site needs a trial, instead of finding out from a
    // teacher or parent whose sign-in was refused.
    $licenceHost = strtolower(trim($_SERVER['HTTP_HOST'] ?? ''));
    $trialUrl = 'https://portal.highpointedu.com/license/trial.php' . ($licenceHost !== '' ? '?url=' . rawurlencode($licenceHost) : '');
    $contact = '<a href="mailto:tieku@highpointedu.com">tieku@highpointedu.com</a>';
    $niceDate = function ($ymd) {
        $t = is_string($ymd) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) ? strtotime($ymd) : false;
        return $t ? date('j F Y', $t) : '';
    };
    echo '<h3>' . __('Licence') . '</h3>';
    try {
        require_once __DIR__ . '/api/license.php';
        // No notification from here: the admin is already looking at this page.
        [$licenceAllowed, $licence] = gibbonConnectCheckLicense($connection2, false);
        $licence = is_array($licence) ? $licence : [];
        $status = $licence['status'] ?? '';
        $reason = $licence['reason'] ?? '';

        if (!$licenceAllowed && $reason === 'school_not_registered') {
            echo '<div class="warning"><b>' . __('School Connect is not set up for this site yet.') . '</b> '
                . sprintf(__('Until it is, teachers, students and parents who try to sign in to the app are told to ask you. Start a free 30-day trial for %1$s: no payment details are needed.'), '<code>' . htmlspecialchars($licenceHost) . '</code>')
                . '<br><br><a class="button" style="display:inline-block;padding:8px 16px;" href="' . htmlspecialchars($trialUrl) . '" target="_blank" rel="noopener">' . __('Start your free trial') . '</a></div>';
        } elseif (!$licenceAllowed && $reason === 'trial_expired') {
            echo '<div class="error"><b>' . __('The School Connect trial for this site has ended.') . '</b> '
                . ($niceDate($licence['trial_expires'] ?? null) !== '' ? sprintf(__('It ended on %1$s.'), $niceDate($licence['trial_expires'])) . ' ' : '')
                . sprintf(__('The app can no longer sign in. To keep using School Connect, contact %1$s.'), $contact) . '</div>';
        } elseif (!$licenceAllowed && $reason === 'licence_expired') {
            echo '<div class="error"><b>' . __('The School Connect licence for this site has expired.') . '</b> '
                . ($niceDate($licence['paid_until'] ?? null) !== '' ? sprintf(__('It was paid until %1$s.'), $niceDate($licence['paid_until'])) . ' ' : '')
                . sprintf(__('The app can no longer sign in. To renew, contact %1$s.'), $contact) . '</div>';
        } elseif (!$licenceAllowed) {
            echo '<div class="error"><b>' . __('School Connect is not active for this site.') . '</b> '
                . sprintf(__('The app can no longer sign in. Please contact %1$s.'), $contact) . '</div>';
        } elseif ($status === 'trial') {
            $ends = $niceDate($licence['trial_expires'] ?? null);
            $daysLeft = !empty($licence['trial_expires'])
                ? max(0, (int) floor((strtotime($licence['trial_expires']) - strtotime(date('Y-m-d'))) / 86400)) : null;
            echo '<div class="message"><b>' . __('Free trial') . '</b>'
                . ($ends !== '' ? ': ' . sprintf(__('ends on %1$s (%2$s days left).'), $ends, $daysLeft) : '.') . ' '
                . sprintf(__('To keep using School Connect after the trial, contact %1$s.'), $contact) . '</div>';
        } elseif ($status === 'active' && !empty($licence['grace_until'])) {
            echo '<div class="warning"><b>' . __('Licence renewal due') . '</b>: '
                . sprintf(__('paid until %1$s. The app keeps working until %2$s; please renew before then by contacting %3$s.'),
                    $niceDate($licence['paid_until'] ?? null), $niceDate($licence['grace_until']), $contact) . '</div>';
        } elseif ($status === 'active') {
            echo '<div class="success"><b>✓ ' . __('Licence active') . '</b>'
                . (!empty($licence['paid_until']) ? ': ' . sprintf(__('paid until %1$s.'), $niceDate($licence['paid_until'])) : '.') . '</div>';
        } else {
            echo '<div class="message">' . __("The licence server couldn't be reached just now, so the licence couldn't be checked. The app still works; this page will check again next time.") . '</div>';
        }
    } catch (Throwable $e) {
        echo '<div class="message">' . __("The licence couldn't be checked just now. The app still works.") . '</div>';
    }

    // Phone alerts (module 1.16.38): on or off, and whether the sender runs.
    // See api/push_lib.php.
    echo '<h3>' . __('Phone alerts') . '</h3>';
    try {
        require_once __DIR__ . '/api/push_lib.php';
        $pushOn = gibbonConnectPushGet($connection2, 'pushEnabled', 'N') === 'Y';
        $lastCron = (int) gibbonConnectPushGet($connection2, 'pushLastCron', '0');
        $lastResult = json_decode(gibbonConnectPushGet($connection2, 'pushLastResult'), true);
        $cronLine = '*/5 * * * * cd "' . __DIR__ . '/cli" && php pushAlerts.php';

        if (!$pushOn) {
            echo '<div class="message">' . __('Phone alerts are off. An administrator can turn them on in the School Connect app, under Settings › Phone alerts.') . '</div>';
        } else {
            gibbonConnectPushEnsureTables($connection2);
            $devices = (int) $connection2->query("SELECT COUNT(*) FROM gibbonConnectPushDevice")->fetchColumn();
            echo '<div class="success"><b>✓ ' . __('Phone alerts are on.') . '</b> '
                . sprintf(__('%1$s devices are signed up for alerts.'), $devices) . '</div>';
            $lastSend = json_decode(gibbonConnectPushGet($connection2, 'pushLastSend'), true);
            if (is_array($lastSend)) {
                echo '<p>' . sprintf(__('Last alerts sent: %1$s at %2$s (%3$s failed).'),
                    (int) ($lastSend['sent'] ?? 0), htmlspecialchars((string) ($lastSend['time'] ?? '')), (int) ($lastSend['failed'] ?? 0));
                if (!empty($lastSend['error'])) echo ' ' . htmlspecialchars((string) $lastSend['error']);
                echo '</p>';
            } else {
                echo '<p>' . __('No alerts have been sent yet.') . '</p>';
            }
            if (is_array($lastResult) && !empty($lastResult['error'])) {
                echo '<div class="warning">' . sprintf(__('The last alerts could not all be sent (%1$s, %2$s). The next run tries again.'),
                    htmlspecialchars((string) ($lastResult['time'] ?? '')), htmlspecialchars((string) $lastResult['error'])) . '</div>';
            }
        }
        if (time() - $lastCron < 900) {
            echo '<p>' . sprintf(__('The alerts task last ran at %1$s.'), date('H:i', $lastCron)) . '</p>';
        } else {
            echo '<div class="' . ($pushOn ? 'warning' : 'message') . '">'
                . __('For alerts to go out on time, ask whoever manages this server to run the alerts task every 5 minutes (cron):')
                . '<br><code>' . htmlspecialchars($cronLine) . '</code><br>'
                . __("Without it, alerts only go out when someone is using the app, so they can be late.") . '</div>';
        }
    } catch (Throwable $e) {
        echo '<div class="message">' . __("The phone alerts status couldn't be read just now.") . '</div>';
    }

    echo '<h3>' . __('API File Status') . '</h3>';
    echo '<table class="fullWidth colorOdd" cellspacing="0">';
    echo '<tr class="head"><td>' . __('File') . '</td><td>' . __('Status') . '</td></tr>';
    foreach ($missingRequired as $file) {
        echo '<tr>';
        echo '<td><code>' . htmlspecialchars($file) . '</code> <i>(' . __('required') . ')</i></td>';
        echo '<td><span style="color:red">✗ ' . __('Missing') . '</span></td>';
        echo '</tr>';
    }
    foreach ($presentFiles as $file) {
        $isRequired = in_array($file, $requiredFiles, true);
        echo '<tr>';
        echo '<td><code>' . htmlspecialchars($file) . '</code>' . ($isRequired ? ' <i>(' . __('required') . ')</i>' : '') . '</td>';
        echo '<td><span style="color:green">✓ ' . __('Present') . '</span></td>';
        echo '</tr>';
    }
    echo '</table>';

    echo '<br><h3>' . __('App Connection URL') . '</h3>';
    $absoluteURL = $session->get('absoluteURL');
    echo '<p>' . __('Use this URL in the School Connect app:') . '</p>';
    echo '<code style="font-size:16px;background:#f0f0f0;padding:8px 16px;border-radius:4px;">' . htmlspecialchars($absoluteURL) . '</code>';

    echo '<br><br><h3>' . __('About') . '</h3>';
    echo '<p>School Connect' . ($moduleVersion !== '' ? ' v' . htmlspecialchars($moduleVersion) : '')
        . ' — developed by <a href="https://highpointedu.com" target="_blank">High Point Education</a>.</p>';
    // Newer module available? license.php caches the licence server's last
    // answer, which carries latestModuleVersion (module 1.16.25+).
    try {
        $latest = null;
        $cache = $connection2->prepare('SELECT response FROM gibbonConnectLicenseCache WHERE schoolHost = ? LIMIT 1');
        $cache->execute([strtolower(trim($_SERVER['HTTP_HOST'] ?? ''))]);
        $cached = json_decode((string) $cache->fetchColumn(), true);
        if (is_array($cached) && is_string($cached['latestModuleVersion'] ?? null)) {
            $latest = $cached['latestModuleVersion'];
        }
        if ($latest !== null && $moduleVersion !== '' && version_compare($latest, $moduleVersion, '>')) {
            echo '<div class="warning"><b>' . sprintf(__('School Connect %1$s is available.'), htmlspecialchars($latest)) . '</b> '
                . sprintf(__('This server has %1$s.'), htmlspecialchars($moduleVersion)) . ' '
                . '<a href="https://github.com/tiekubd/module-schoolConnect/releases/latest" target="_blank">' . __('Download the update') . '</a>, '
                . __('copy the School Connect folder over the old one, then click Update in System Admin > Manage Modules.') . '</div>';
        }
    } catch (Throwable $e) {
        // No cache table yet (no one has signed in to the app): nothing to show.
    }
    echo '<p>Get the app: <a href="https://apps.apple.com/app/id6801255384" target="_blank">App Store</a> (iPhone) · '
        . '<a href="https://play.google.com/store/apps/details?id=com.highpointedu.gibbon_connect" target="_blank">Google Play</a> (Android). '
        . 'Questions: <a href="mailto:tieku@highpointedu.com">tieku@highpointedu.com</a></p>';
}
