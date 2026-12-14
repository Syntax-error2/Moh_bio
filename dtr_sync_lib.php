<?php
/**
 * MOB BIO - DTR Synchronization & Anti-Duplication Library
 * Supports infirmary-to-new-server synchronization, auto-export to spare folder,
 * and duplicate-proof importing.
 */

require_once __DIR__ . '/dtr_day_status.php';

const DTR_PACKAGE_JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

if (!defined('DTR_EXPORTS_DIR')) {
    define('DTR_EXPORTS_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'dtr_exports');
}
if (!defined('DTR_IMPORTED_DIR')) {
    define('DTR_IMPORTED_DIR', DTR_EXPORTS_DIR . DIRECTORY_SEPARATOR . 'imported');
}

/**
 * Ensure the spare export folders exist.
 */
function ensureDtrFoldersExist() {
    if (!is_dir(DTR_EXPORTS_DIR)) {
        @mkdir(DTR_EXPORTS_DIR, 0777, true);
    }
    if (!is_dir(DTR_IMPORTED_DIR)) {
        @mkdir(DTR_IMPORTED_DIR, 0777, true);
    }
}

/**
 * Build and archive the export package before marking the saved records.
 * Returns array with package info, json payload, and record counts.
 */
function buildDtrExportPackage($conn, $options = []) {
    $filterType = $options['filter_type'] ?? 'unexported';
    if (!in_array($filterType, ['unexported', 'first_15', 'second_15', 'whole_month', 'last_15_days', 'custom'], true)) {
        throw new InvalidArgumentException('Select a valid attendance export period.');
    }
    $forceIncludeExported = !empty($options['force_include_exported']);
    $onlyUnexported = $forceIncludeExported ? false : (!empty($options['only_unexported']) || $filterType === 'unexported');
    $username = $options['username'] ?? 'system_auto';

    $selectedMonth = isset($options['selected_month']) ? (int)$options['selected_month'] : (int)date('m');
    $selectedYear = isset($options['selected_year']) ? (int)$options['selected_year'] : (int)date('Y');
    if (in_array($filterType, ['first_15', 'second_15', 'whole_month'], true)
        && ($selectedYear < 1000 || $selectedYear > 9999 || !checkdate($selectedMonth, 1, $selectedYear))) {
        throw new InvalidArgumentException('Select a valid month and year for the export.');
    }

    $dateFrom = '';
    $dateTo = '';

    if ($filterType === 'first_15') {
        $dateFrom = sprintf('%04d-%02d-01', $selectedYear, $selectedMonth);
        $dateTo = sprintf('%04d-%02d-15', $selectedYear, $selectedMonth);
    } elseif ($filterType === 'second_15') {
        $dateFrom = sprintf('%04d-%02d-16', $selectedYear, $selectedMonth);
        $dateTo = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $selectedYear, $selectedMonth)));
    } elseif ($filterType === 'whole_month') {
        $dateFrom = sprintf('%04d-%02d-01', $selectedYear, $selectedMonth);
        $dateTo = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $selectedYear, $selectedMonth)));
    } elseif ($filterType === 'last_15_days') {
        $dateFrom = date('Y-m-d', strtotime('-14 days'));
        $dateTo = date('Y-m-d');
    } elseif ($filterType === 'custom') {
        $dateFrom = trim($options['date_from'] ?? '');
        $dateTo = trim($options['date_to'] ?? '');
        foreach ([$dateFrom, $dateTo] as $date) {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Enter valid start and end dates for the export.');
            }
        }
        if ($dateFrom > $dateTo) {
            throw new InvalidArgumentException('The export end date must be on or after the start date.');
        }
    }

    // Export attendance from this server across all offices. An employee's
    // assigned office can differ from the scanner location.
    // 1. Fetch bio_dtr records
    $bioSql = "SELECT b.bio_id, b.personnel_id, b.biometric_id, b.log_date, b.time_in, b.time_out, b.is_exported
               FROM bio_dtr b
               WHERE 1=1 ";
    $bioParams = [];

    if ($onlyUnexported && !$forceIncludeExported) {
        $bioSql .= " AND (b.is_exported = 0 OR b.is_exported IS NULL) ";
    }
    $bioSql .= " AND b.log_date IS NOT NULL AND b.log_date != '' AND (b.time_in != '00:00:00' OR b.time_out != '00:00:00') ";

    if (!empty($dateFrom) && !empty($dateTo)) {
        $bioSql .= " AND b.log_date BETWEEN :b_from AND :b_to ";
        $bioParams[':b_from'] = $dateFrom;
        $bioParams[':b_to'] = $dateTo;
    }

    $bioSql .= " ORDER BY b.log_date ASC, b.time_in ASC";

    if (!empty($options['limit']) && (int)$options['limit'] > 0) {
        $bioSql .= " LIMIT " . (int)$options['limit'];
    }

    $bioStmt = $conn->prepare($bioSql);
    $bioStmt->execute($bioParams);
    $bioRecords = $bioStmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Fetch personnel_logs records (direct indexed scan without slow OR join)
    $logsSql = "SELECT pl.log_id, pl.RFTag_id, pl.img, pl.captured_img, pl.lname, pl.fname, pl.mname, pl.suffix,
                       pl.do_id, pl.shift_id, pl.logDate, pl.logTime, pl.logTime_sec, pl.late_status,
                       pl.logFlow, pl.client_ip, pl.remarks, pl.travel_leave_code, pl.ref_log_id, pl.is_exported
                FROM personnel_logs pl
                WHERE 1=1 ";
    $logsParams = [];

    if ($onlyUnexported && !$forceIncludeExported) {
        $logsSql .= " AND (pl.is_exported = 0 OR pl.is_exported IS NULL) ";
    }
    $logsSql .= " AND pl.logDate IS NOT NULL AND pl.logDate != '' AND (pl.logTime != '' OR pl.logFlow != '') ";
    $logsSql .= " AND NOT (pl.logFlow IN ('AM IN', 'AM OUT', 'PM IN', 'PM OUT', 'OT IN', 'OT OUT') AND (TRIM(COALESCE(pl.logTime, '')) IN ('', '-', '--:--', '00:00', '00:00:00') OR (LOWER(TRIM(pl.logTime)) LIKE '00:%' AND (LOWER(TRIM(pl.logTime)) LIKE '%am' OR LOWER(TRIM(pl.logTime)) LIKE '%pm')) OR TRIM(pl.logTime) LIKE ':%' OR TRIM(pl.logTime) LIKE '%-%')) ";

    if (!empty($dateFrom) && !empty($dateTo)) {
        $dateStrings = [];
        $curTs = strtotime($dateFrom);
        $endTs = strtotime($dateTo);
        while ($curTs <= $endTs) {
            $dateStrings[] = date('m/d/Y', $curTs);
            $dateStrings[] = date('Y-m-d', $curTs);
            $dateStrings[] = date('n/j/Y', $curTs);
            $dateStrings[] = date('n/d/Y', $curTs);
            $dateStrings[] = date('m/j/Y', $curTs);
            $curTs = strtotime('+1 day', $curTs);
        }
        $dateStrings = array_values(array_unique($dateStrings));
        
        if (!empty($dateStrings)) {
            $inPlaceholders = implode(',', array_fill(0, count($dateStrings), '?'));
            $logsSql .= " AND pl.logDate IN ($inPlaceholders) ";
            $logsParams = $dateStrings;
        }
    }

    $logsSql .= " ORDER BY pl.log_id ASC";

    if (!empty($options['limit']) && (int)$options['limit'] > 0) {
        $logsSql .= " LIMIT " . (int)$options['limit'];
    }

    $logsStmt = $conn->prepare($logsSql);
    $logsStmt->execute($logsParams);
    $logRecords = $logsStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($bioRecords) && empty($logRecords)) {
        return [
            'success' => true,
            'is_empty' => true,
            'bio_count' => 0,
            'logs_count' => 0,
            'message' => 'No attendance records found matching export criteria.'
        ];
    }

    // High-speed in-memory enrichment of personnel metadata
    $pMapQuery = $conn->query("SELECT personnel_id, biometric_id, RFTag_id, personnel_id_code, lname, fname, mname, suffix FROM personnels");
    $pMapRows = $pMapQuery->fetchAll(PDO::FETCH_ASSOC);
    $mapByPid = [];
    $mapByTag = [];
    foreach ($pMapRows as $pr) {
        $mapByPid[(int)$pr['personnel_id']] = $pr;
        $tags = array_unique([trim((string)$pr['RFTag_id']), trim((string)$pr['biometric_id'])]);
        foreach ($tags as $tag) {
            if ($tag !== '' && $tag !== '0') {
                $mapByTag[$tag] = array_key_exists($tag, $mapByTag) ? null : $pr;
            }
        }
    }

    foreach ($bioRecords as &$br) {
        $bPid = (int)($br['personnel_id'] ?? 0);
        if (isset($mapByPid[$bPid])) {
            $matchedP = $mapByPid[$bPid];
            $br['RFTag_id'] = $matchedP['RFTag_id'];
            $br['personnel_id_code'] = $matchedP['personnel_id_code'];
            $br['lname'] = $matchedP['lname'];
            $br['fname'] = $matchedP['fname'];
            $br['mname'] = $matchedP['mname'];
            $br['suffix'] = $matchedP['suffix'];
        }
    }
    unset($br);

    foreach ($logRecords as &$lr) {
        $lTag = trim($lr['RFTag_id'] ?? '');
        if ($lTag !== '' && isset($mapByTag[$lTag])) {
            $lr['biometric_id'] = $mapByTag[$lTag]['biometric_id'];
            $lr['personnel_id_code'] = $mapByTag[$lTag]['personnel_id_code'];
        }
    }
    unset($lr);

    $now = date('Y-m-d H:i:s');
    $package = [
        'system' => 'moh_bio',
        'type' => 'dtr_sync_package',
        'version' => '1.0',
        'exported_at' => $now,
        'exported_by' => $username,
        'source_hostname' => gethostname(),
        'counts' => [
            'bio_dtr' => count($bioRecords),
            'personnel_logs' => count($logRecords)
        ],
        'filter_used' => [
            'filter_type' => $filterType,
            'from' => $dateFrom ?: 'All',
            'to' => $dateTo ?: 'All',
            'only_unexported' => $onlyUnexported
        ],
        'bio_dtr' => $bioRecords,
        'personnel_logs' => $logRecords
    ];

    $jsonPayload = json_encode($package, DTR_PACKAGE_JSON_FLAGS);
    $package['checksum'] = hash('sha256', $jsonPayload);
    $finalPayload = json_encode($package, DTR_PACKAGE_JSON_FLAGS);
    $filename = 'infirmary_dtr_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.dtr';
    $sparePath = saveDtrPackageToSpareFolder($filename, $finalPayload);
    if ($sparePath === false) {
        throw new RuntimeException('Could not save the attendance export to the spare folder.');
    }

    // A kiosk can complete a session after the export reads it. Flag only the snapshot saved above.
    $conn->beginTransaction();
    try {
        $markBio = $conn->prepare('UPDATE bio_dtr SET is_exported = 1, exported_at = ? WHERE bio_id = ? AND time_in <=> ? AND time_out <=> ?');
        foreach ($bioRecords as $row) {
            $markBio->execute([$now, $row['bio_id'], $row['time_in'], $row['time_out']]);
        }

        $markLog = $conn->prepare('UPDATE personnel_logs SET is_exported = 1, exported_at = ?
            WHERE log_id = ? AND RFTag_id <=> ? AND logDate <=> ? AND logTime <=> ? AND logFlow <=> ?
                AND do_id <=> ? AND shift_id <=> ? AND remarks <=> ? AND travel_leave_code <=> ?');
        foreach ($logRecords as $row) {
            $markLog->execute([$now, $row['log_id'], $row['RFTag_id'], $row['logDate'], $row['logTime'], $row['logFlow'],
                $row['do_id'], $row['shift_id'], $row['remarks'], $row['travel_leave_code']]);
        }
        $conn->commit();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }

    return [
        'success' => true,
        'is_empty' => false,
        'filename' => $filename,
        'spare_path' => $sparePath,
        'json' => $finalPayload,
        'package' => $package,
        'bio_count' => count($bioRecords),
        'logs_count' => count($logRecords),
        'exported_at' => $now
    ];
}

/**
 * Save package payload to the dedicated spare folder.
 */
function saveDtrPackageToSpareFolder($filename, $jsonPayload) {
    ensureDtrFoldersExist();
    $targetPath = DTR_EXPORTS_DIR . DIRECTORY_SEPARATOR . $filename;
    $tempPath = $targetPath . '.tmp';
    $written = @file_put_contents($tempPath, $jsonPayload, LOCK_EX);
    if ($written === strlen($jsonPayload) && @rename($tempPath, $targetPath)) {
        return $targetPath;
    }
    if (is_file($tempPath)) {
        @unlink($tempPath);
    }
    return false;
}

/**
 * List all .dtr files available in the spare folder (sorted newest first).
 */
function listSpareFolderFiles() {
    ensureDtrFoldersExist();
    $files = glob(DTR_EXPORTS_DIR . DIRECTORY_SEPARATOR . '*.dtr');
    if (!$files) return [];

    $list = [];
    foreach ($files as $filePath) {
        $basename = basename($filePath);
        $sizeBytes = filesize($filePath);
        $fileMtime = filemtime($filePath);
        $sizeFormatted = ($sizeBytes >= 1048576) 
            ? number_format($sizeBytes / 1048576, 2) . ' MB' 
            : number_format($sizeBytes / 1024, 1) . ' KB';

        // Read minimal header to get counts without loading entire body
        $bioCount = '-';
        $logsCount = '-';
        $exportedAt = date('Y-m-d H:i:s', $fileMtime);

        $fp = @fopen($filePath, 'r');
        if ($fp) {
            $headerSnippet = fread($fp, 2048);
            fclose($fp);
            if (preg_match('/"bio_dtr"\s*:\s*(\d+)/', $headerSnippet, $m1)) {
                $bioCount = (int)$m1[1];
            }
            if (preg_match('/"personnel_logs"\s*:\s*(\d+)/', $headerSnippet, $m2)) {
                $logsCount = (int)$m2[1];
            }
            if (preg_match('/"exported_at"\s*:\s*"([^"]+)"/', $headerSnippet, $m3)) {
                $exportedAt = $m3[1];
            }
        }

        $list[] = [
            'filename' => $basename,
            'filepath' => $filePath,
            'size' => $sizeFormatted,
            'size_bytes' => $sizeBytes,
            'mtime' => $fileMtime,
            'exported_at' => $exportedAt,
            'bio_count' => $bioCount,
            'logs_count' => $logsCount
        ];
    }

    usort($list, function($a, $b) {
        return $b['mtime'] - $a['mtime'];
    });

    return $list;
}

/**
 * High-performance employee resolver map with normalized name and ID indexing.
 */
function loadPersonnelResolutionMaps($conn) {
    $pQuery = $conn->query("SELECT personnel_id, biometric_id, RFTag_id, personnel_id_code, lname, fname, mname, suffix, do_id, shift_id, img FROM personnels");
    $allPersonnel = $pQuery->fetchAll(PDO::FETCH_ASSOC);

    $maps = ['by_bio' => [], 'by_rf' => [], 'by_code' => [], 'by_name' => []];
    foreach ($allPersonnel as $personnel) {
        $identifiers = [
            'by_bio' => trim((string)$personnel['biometric_id']),
            'by_rf' => trim((string)$personnel['RFTag_id']),
            'by_code' => trim((string)$personnel['personnel_id_code']),
            'by_name' => dtrSyncPersonnelName($personnel),
        ];
        foreach ($identifiers as $index => $value) {
            if ($value !== '' && $value !== '0') {
                // A duplicated identifier must never silently select the last employee in the query.
                $maps[$index][$value] = array_key_exists($value, $maps[$index]) ? null : $personnel;
            }
        }
    }
    return $maps;
}

function dtrSyncPersonnelName(array $row): string
{
    $lastName = strtoupper(preg_replace('/\\s+/', ' ', trim($row['lname'] ?? '')));
    $firstName = strtoupper(preg_replace('/\\s+/', ' ', trim($row['fname'] ?? '')));
    return $lastName !== '' && $firstName !== '' ? $lastName . '|' . $firstName : '';
}

function resolvePersonnelRecord($row, &$maps) {
    $name = dtrSyncPersonnelName($row);
    $nameMatch = $maps['by_name'][$name] ?? null;
    $identifiers = [
        'by_bio' => trim((string)($row['biometric_id'] ?? '')),
        'by_rf' => trim((string)($row['RFTag_id'] ?? '')),
        'by_code' => trim((string)($row['personnel_id_code'] ?? '')),
    ];
    $matches = [];
    foreach ($identifiers as $index => $value) {
        $match = $maps[$index][$value] ?? null;
        if ($match !== null) {
            $matches[(int)$match['personnel_id']] = $match;
        }
    }
    if (count($matches) > 1) {
        return null;
    }
    if ($matches) {
        $match = reset($matches);
        if ($name !== '' && $name !== dtrSyncPersonnelName($match)) {
            return null;
        }
        return $match;
    }
    return $nameMatch;
}

function dtrSyncLogDate(string $value): ?DateTimeImmutable
{
    if (preg_match('~^(\\d{1,2})/(\\d{1,2})/(\\d{4})$~', $value, $parts)) {
        $value = sprintf('%04d-%02d-%02d', $parts[3], $parts[1], $parts[2]);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function dtrSyncBioTime(string $value): ?string
{
    if ($value === '') {
        return '00:00:00';
    }
    if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/D', $value, $parts)) {
        return null;
    }
    return sprintf('%02d:%02d:%02d', $parts[1], $parts[2], $parts[3] ?? 0);
}

/** Import biometric sessions and dated personnel punches from a synchronization package. */
function processDtrImportPackage($conn, $packageData, &$maps = null) {
    if (is_string($packageData)) {
        $package = json_decode($packageData, true);
    } else {
        $package = $packageData;
    }

    if (!is_array($package) || empty($package['system']) || !in_array($package['system'], ['moh_bio', 'mob_bio'], true) || empty($package['type']) || $package['type'] !== 'dtr_sync_package') {
        throw new InvalidArgumentException('Invalid file format. The file is not a valid MOB BIO DTR Sync Package (.dtr).');
    }

    if (array_key_exists('checksum', $package)) {
        $checksum = $package['checksum'];
        unset($package['checksum']);
        if (!is_string($checksum) || !hash_equals(hash('sha256', json_encode($package, DTR_PACKAGE_JSON_FLAGS)), $checksum)) {
            throw new InvalidArgumentException('The attendance package failed its integrity check. Export a fresh copy before importing.');
        }
    }
    $bioList = $package['bio_dtr'] ?? [];
    $logsList = $package['personnel_logs'] ?? [];
    if (!is_array($bioList) || !is_array($logsList) || (!$bioList && !$logsList)) {
        throw new InvalidArgumentException('The attendance package does not contain valid record lists.');
    }
    if ($maps === null) {
        $maps = loadPersonnelResolutionMaps($conn);
    }

    $affectedPersonnel = [];
    foreach ([$bioList, $logsList] as $records) {
        foreach ($records as $row) {
            if (!is_array($row) || array_filter($row, static fn($value) => $value !== null && !is_scalar($value))) {
                throw new InvalidArgumentException('The attendance package contains a malformed record.');
            }
            $person = resolvePersonnelRecord($row, $maps);
            if ($person !== null) {
                $affectedPersonnel[(int)$person['personnel_id']] = true;
            }
        }
    }

    $bioInserted = 0;
    $bioUpdated = 0;
    $bioSkipped = 0;

    $logsInserted = 0;
    $logsSkipped = 0;

    $unmatched = [];

    $conn->beginTransaction();
    try {
        // Use the same personnel lock as kiosk capture to serialize retries and overlapping imports.
        if ($affectedPersonnel) {
            $personnelIds = array_keys($affectedPersonnel);
            sort($personnelIds, SORT_NUMERIC);
            $placeholders = implode(',', array_fill(0, count($personnelIds), '?'));
            $lock = $conn->prepare("SELECT personnel_id FROM personnels WHERE personnel_id IN ($placeholders)
                ORDER BY personnel_id FOR UPDATE");
            $lock->execute($personnelIds);
            $lock->fetchAll(PDO::FETCH_COLUMN);
        }
        // -------------------------------------------------------------
        // 1. Process bio_dtr records with comprehensive duplicate prevention
        // -------------------------------------------------------------
        $stmtBioFind = $conn->prepare("SELECT bio_id, time_in, time_out FROM bio_dtr WHERE personnel_id = :pid AND log_date = :ldate ORDER BY bio_id DESC");
        $stmtBioUpdateOut = $conn->prepare("UPDATE bio_dtr SET time_out = :tout WHERE bio_id = :bid");
        $stmtBioUpdateIn = $conn->prepare("UPDATE bio_dtr SET time_in = :tin WHERE bio_id = :bid");
        $stmtBioInsert = $conn->prepare("INSERT INTO bio_dtr (personnel_id, biometric_id, log_date, time_in, time_out, is_exported) VALUES (:pid, :bid, :ldate, :tin, :tout, 1)");

        foreach ($bioList as $b) {
            $p = resolvePersonnelRecord($b, $maps);
            if (!$p) {
                $identifier = ($b['biometric_id'] ?? '') ?: (($b['RFTag_id'] ?? '') ?: ('PID ' . ($b['personnel_id'] ?? 'unknown')));
                $name = trim(($b['lname'] ?? '') . ', ' . ($b['fname'] ?? ''));
                $unmatched[$identifier] = $name ?: 'Unknown Staff';
                continue;
            }

            $targetPid = (int)$p['personnel_id'];
            $targetBid = !empty($p['biometric_id']) ? $p['biometric_id'] : (!empty($p['RFTag_id']) ? $p['RFTag_id'] : ($b['biometric_id'] ?? ''));
            $logDate = dtrSyncLogDate(trim($b['log_date'] ?? ''));
            $inTime = dtrSyncBioTime(trim($b['time_in'] ?? ''));
            $outTime = dtrSyncBioTime(trim($b['time_out'] ?? ''));

            // Skip invalid empty punches
            if ($logDate === null || $inTime === null || $outTime === null
                || ($inTime === '00:00:00' && $outTime === '00:00:00')) {
                $bioSkipped++;
                continue;
            }

            $logDate = $logDate->format('Y-m-d');
            $stmtBioFind->execute(['pid' => $targetPid, 'ldate' => $logDate]);
            $existingRows = $stmtBioFind->fetchAll(PDO::FETCH_ASSOC);

            $matched = false;
            if (!empty($existingRows)) {
                // Step A: Exact identical match (both time_in and time_out match)
                foreach ($existingRows as $ex) {
                    if ($ex['time_in'] === $inTime && $ex['time_out'] === $outTime) {
                        $matched = true;
                        $bioSkipped++;
                        break;
                    }
                }

                // Step B: Match by same non-zero time_in
                if (!$matched && $inTime !== '00:00:00') {
                    foreach ($existingRows as $ex) {
                        if ($ex['time_in'] === $inTime) {
                            $matched = true;
                            // If existing has open time_out (00:00:00) but import has completed time_out, update it!
                            if (($ex['time_out'] === '00:00:00' || empty($ex['time_out'])) && $outTime !== '00:00:00') {
                                $stmtBioUpdateOut->execute(['tout' => $outTime, 'bid' => $ex['bio_id']]);
                                $bioUpdated++;
                            } else {
                                // Already has a clock-out or incoming has no clock-out: duplicate clock-in skipped!
                                $bioSkipped++;
                            }
                            break;
                        }
                    }
                }

                // Step C: Match by same non-zero time_out (prevents duplicate afternoon punch entries)
                if (!$matched && $outTime !== '00:00:00') {
                    foreach ($existingRows as $ex) {
                        if ($ex['time_out'] === $outTime) {
                            $matched = true;
                            if (($ex['time_in'] === '00:00:00' || empty($ex['time_in'])) && $inTime !== '00:00:00') {
                                $stmtBioUpdateIn->execute(['tin' => $inTime, 'bid' => $ex['bio_id']]);
                                $bioUpdated++;
                            } else {
                                // Clock-out already recorded: duplicate clock-out skipped!
                                $bioSkipped++;
                            }
                            break;
                        }
                    }
                }

                // Preserve single-sided rows unless a shared punch identifies the same session.
            }

            if (!$matched) {
                $stmtBioInsert->execute([
                    'pid' => $targetPid,
                    'bid' => $targetBid,
                    'ldate' => $logDate,
                    'tin' => $inTime,
                    'tout' => $outTime
                ]);
                $bioInserted++;
            }
        }

        // -------------------------------------------------------------
        // 2. Process personnel_logs records with strict duplicate prevention
        // -------------------------------------------------------------
        $stmtInsertLog = $conn->prepare("INSERT INTO personnel_logs 
            (RFTag_id, img, captured_img, lname, fname, mname, suffix, do_id, shift_id, logDate, logTime, logTime_sec, late_status, logFlow, client_ip, remarks, travel_leave_code, ref_log_id, is_exported)
            VALUES 
            (:rftag, :img, :captured_img, :lname, :fname, :mname, :suffix, :doid, :shiftid, :ldate, :ltime, :ltimesec, :late_status, :lflow, :ip, :remarks, :travel_code, :ref_log_id, 1)");

        foreach ($logsList as $l) {
            $parsedDate = dtrSyncLogDate(trim($l['logDate'] ?? ''));
            $rawTime = trim($l['logTime'] ?? '');
            $rawFlow = trim($l['logFlow'] ?? '');

            // Skip invalid empty / corrupt punch records
            if ($parsedDate === null || (empty($rawTime) && empty($rawFlow))) {
                $logsSkipped++;
                continue;
            }
            if (in_array($rawFlow, ['AM IN', 'AM OUT', 'PM IN', 'PM OUT', 'OT IN', 'OT OUT'], true)) {
                if (
                    !preg_match('/^\d{1,2}:[0-5]\d(?::[0-5]\d)?(?:\s*[ap]m)?$/iD', $rawTime)
                    || !dtrIsValidPunchTime($rawTime)
                ) {
                    $logsSkipped++;
                    continue;
                }
            }

            $p = resolvePersonnelRecord($l, $maps);
            if (!$p) {
                $identifier = ($l['RFTag_id'] ?? '') ?: ($l['biometric_id'] ?? 'Unknown');
                $name = trim(($l['lname'] ?? '') . ', ' . ($l['fname'] ?? ''));
                $unmatched[$identifier] = $name ?: 'Unknown Staff';
                continue;
            }

            $logDateMdy = $parsedDate->format('m/d/Y');
            $dateTokens = array_values(array_unique([$logDateMdy, $parsedDate->format('Y-m-d'),
                $parsedDate->format('n/j/Y'), $parsedDate->format('n/d/Y'), $parsedDate->format('m/j/Y')]));
            $datePlaceholders = implode(',', array_fill(0, count($dateTokens), '?'));

            // Use local tags after resolution so a legacy source tag can't match another employee.
            $tagList = array_values(array_unique(array_filter([
                trim($p['RFTag_id'] ?? ''),
                trim($p['biometric_id'] ?? ''),
                trim($p['personnel_id_code'] ?? ''),
            ])));
            $targetTag = $tagList[0] ?? '';
            if ($targetTag === '') {
                $unmatched[$l['RFTag_id'] ?? $p['personnel_id']] = trim(($p['lname'] ?? '') . ', ' . ($p['fname'] ?? ''));
                continue;
            }

            $logTime = trim($l['logTime'] ?? '');
            $logTimeSec = (int)($l['logTime_sec'] ?? 0);
            if ($logTimeSec <= 0 && !empty($logTime)) {
                $calcSec = strtotime($logTime) - strtotime("today");
                if ($calcSec > 0) $logTimeSec = $calcSec;
            }
            $logFlow = trim($l['logFlow'] ?? '');
            $remarks = trim($l['remarks'] ?? '');
            $isOvernightMarker = $remarks === DTR_OVERNIGHT_OUT_REMARK;
            $isManualCorrection = in_array($remarks, ['Updated', 'Inserted'], true);

            $isDuplicate = false;
            $inPlaceholders = implode(',', array_fill(0, count($tagList), '?'));
            $logKey = array_merge($tagList, $dateTokens, [$logFlow]);

            if ($isOvernightMarker) {
                $stmtCheckMarker = $conn->prepare("SELECT 1 FROM personnel_logs
                    WHERE RFTag_id IN ($inPlaceholders) AND logDate IN ($datePlaceholders) AND logFlow = ?
                        AND logTime = ? AND remarks = ? LIMIT 1");
                $stmtCheckMarker->execute(array_merge($logKey, [$logTime, DTR_OVERNIGHT_OUT_REMARK]));
                $isDuplicate = (bool)$stmtCheckMarker->fetchColumn();
            } elseif ($isManualCorrection) {
                // A correction is distinct from a scanner log. Keep an existing HR edit for review.
                $stmtCheckCorrection = $conn->prepare("SELECT logTime FROM personnel_logs
                    WHERE RFTag_id IN ($inPlaceholders) AND logDate IN ($datePlaceholders) AND logFlow = ?
                        AND remarks IN ('Updated', 'Inserted') ORDER BY log_id DESC LIMIT 1");
                $stmtCheckCorrection->execute($logKey);
                $existingCorrection = $stmtCheckCorrection->fetchColumn();
                $isDuplicate = $existingCorrection !== false;
                if ($isDuplicate && strtotime((string)$existingCorrection) !== strtotime($logTime)) {
                    $unmatched[$targetTag . ':' . $logDateMdy . ':' . $logFlow] =
                        trim($p['lname'] . ', ' . $p['fname']) . ' (conflicting HR correction)';
                }
            } else {
                // Compare the punch itself. Multiple sessions can produce the same flow on one date.
                $stmtCheckPunch = $conn->prepare("SELECT logTime FROM personnel_logs
                    WHERE RFTag_id IN ($inPlaceholders) AND logDate IN ($datePlaceholders) AND logFlow = ?
                        AND TRIM(COALESCE(remarks, '')) = ? AND TRIM(COALESCE(travel_leave_code, '')) = ?");
                $stmtCheckPunch->execute(array_merge($logKey, [$remarks, trim($l['travel_leave_code'] ?? '')]));
                $incomingTime = dtrIsValidPunchTime($logTime) ? strtotime($logTime) : false;
                foreach ($stmtCheckPunch->fetchAll(PDO::FETCH_COLUMN) as $existingTime) {
                    $existingTime = trim((string)$existingTime);
                    if (strcasecmp($existingTime, $logTime) === 0
                        || ($incomingTime !== false && dtrIsValidPunchTime($existingTime) && strtotime($existingTime) === $incomingTime)) {
                        $isDuplicate = true;
                        break;
                    }
                }
            }

            if ($isDuplicate) {
                $logsSkipped++;
            } else {
                $stmtInsertLog->execute([
                    'rftag' => $targetTag,
                    'img' => $p['img'] ?: '',
                    'captured_img' => $l['captured_img'] ?? '',
                    'lname' => $p['lname'],
                    'fname' => $p['fname'],
                    'mname' => $p['mname'],
                    'suffix' => $p['suffix'],
                    'doid' => $p['do_id'],
                    'shiftid' => $p['shift_id'],
                    'ldate' => $logDateMdy,
                    'ltime' => $logTime,
                    'ltimesec' => $logTimeSec,
                    'late_status' => ($l['late_status'] ?? '') ?: 'off',
                    'lflow' => $logFlow,
                    'ip' => ($l['client_ip'] ?? '') ?: '127.0.0.1',
                    'remarks' => $l['remarks'] ?? '',
                    'travel_code' => $l['travel_leave_code'] ?? '',
                    'ref_log_id' => !empty($l['ref_log_id']) ? (int)$l['ref_log_id'] : 0
                ]);
                $logsInserted++;
            }
        }

        $conn->commit();

        return [
            'success' => true,
            'source_host' => $package['source_hostname'] ?? 'Infirmary',
            'exported_at' => $package['exported_at'] ?? 'Unknown',
            'bio_inserted' => $bioInserted,
            'bio_updated' => $bioUpdated,
            'bio_skipped' => $bioSkipped,
            'logs_inserted' => $logsInserted,
            'logs_skipped' => $logsSkipped,
            'unmatched' => $unmatched
        ];

    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }
}
