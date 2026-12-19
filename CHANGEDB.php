<?php
//USE ;end TO SEPARATE SQL STATEMENTS. DON'T USE ;end IN ANY OTHER PLACES!

$sql   = array();
$count = 0;

// v1.0.00 — creates the session table School Connect's login/auth flow
// depends on. Without this, a fresh install has no way to log a user in:
// login.php inserts into this table, auth.php reads from it, and neither
// has any fallback if it doesn't exist.
$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
CREATE TABLE `gibbonConnectSession` (
  `gibbonConnectSessionID` int(11) NOT NULL AUTO_INCREMENT,
  `token` varchar(64) NOT NULL,
  `gibbonPersonID` varchar(20) NOT NULL,
  `role` varchar(50) NOT NULL,
  `selectedSchoolYearID` int(10) unsigned DEFAULT NULL,
  `selectedRoleID` varchar(20) DEFAULT NULL,
  `created` datetime NOT NULL,
  `expires` datetime NOT NULL,
  `lastUsed` datetime NOT NULL,
  PRIMARY KEY (`gibbonConnectSessionID`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_gibbonConnectSession_token` (`token`),
  KEY `idx_gibbonConnectSession_expires` (`expires`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;end
";

// v1.16.01 — caches the licence server's "allowed" answer for 24 hours, so
// High Point's licence server is contacted at most once a day per school
// (see api/license.php). license.php also creates this table itself if it
// is missing, so IF NOT EXISTS keeps this safe on sites where that has
// already happened.
++$count;
$sql[$count][0] = "1.16.01";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `gibbonConnectLicenseCache` (
  `schoolHost` varchar(255) NOT NULL,
  `response` text NOT NULL,
  `checkedAt` datetime NOT NULL,
  PRIMARY KEY (`schoolHost`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;end
";

// v1.16.09 — tracks Impersonate User sessions started from the app (see
// api/impersonate.php): which token belongs to which admin and target, and
// when it ends. auth.php never extends these tokens. impersonate.php also
// creates this table itself if it is missing, so IF NOT EXISTS keeps this
// safe on sites where that has already happened.
++$count;
$sql[$count][0] = "1.16.09";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `gibbonConnectImpersonation` (
  `token` varchar(64) NOT NULL,
  `gibbonPersonIDImpersonator` varchar(20) NOT NULL,
  `gibbonPersonIDTarget` varchar(20) NOT NULL,
  `created` datetime NOT NULL,
  `expires` datetime NOT NULL,
  PRIMARY KEY (`token`),
  KEY `idx_gibbonConnectImpersonation_expires` (`expires`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;end
";

// v1.16.36 — the module's page (Manage School Connect) appears in Gibbon's
// main menu, under Other, for roles that have its permission (by default
// Administrator only). It was hidden before, so admins rarely found the
// licence status and update notice it shows.
++$count;
$sql[$count][0] = "1.16.36";
$sql[$count][1] = "
UPDATE gibbonAction JOIN gibbonModule ON (gibbonModule.gibbonModuleID=gibbonAction.gibbonModuleID) SET gibbonAction.menuShow='Y' WHERE gibbonModule.name='School Connect' AND gibbonAction.name='Manage School Connect';end
";

// v1.16.38 — phone alerts: each device the app registers for alerts (see
// api/push_lib.php and push_register.php). push_lib.php also creates this
// table itself on first use, so IF NOT EXISTS keeps this safe.
++$count;
$sql[$count][0] = "1.16.38";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `gibbonConnectPushDevice` (
  `gibbonConnectPushDeviceID` int(11) NOT NULL AUTO_INCREMENT,
  `token` varchar(255) NOT NULL,
  `gibbonPersonID` varchar(20) NOT NULL,
  `platform` varchar(10) NOT NULL,
  `appVersion` varchar(30) NOT NULL DEFAULT '',
  `bell` enum('Y','N') NOT NULL DEFAULT 'Y',
  `wall` enum('Y','N') NOT NULL DEFAULT 'Y',
  `absence` enum('Y','N') NOT NULL DEFAULT 'Y',
  `created` datetime NOT NULL,
  `lastSeen` datetime NOT NULL,
  PRIMARY KEY (`gibbonConnectPushDeviceID`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_gibbonConnectPushDevice_person` (`gibbonPersonID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;end
";
