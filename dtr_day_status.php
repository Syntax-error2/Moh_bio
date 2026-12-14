<?php

require_once __DIR__ . '/dtr_holidays.php';

require_once __DIR__ . '/official_duty.php';

function dtrCheckPassSlip(PDO $conn, string $remarks, ?string $travelCode = null): array
{
    if (isPassSlipNotation($remarks)) {
        return [
            'is_pass_slip' => true,
            'time_info' => ''
        ];
    }
    if (!empty($travelCode)) {
        if (stripos($travelCode, 'PS') !== false) {
            return [
                'is_pass_slip' => true,
                'time_info' => ''
            ];
        }
        static $ps_cache = [];
        $key = spl_object_id($conn) . ':' . $travelCode;
        if (isset($ps_cache[$key])) {
            return $ps_cache[$key];
        }
        $stmt = $conn->prepare("SELECT travel_type, description, time_out, time_in FROM personnel_official_travel_logs WHERE travel_code = ? LIMIT 1");
        $stmt->execute([$travelCode]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (isPassSlipNotation($row['travel_type'] ?? '') || isPassSlipNotation($row['description'] ?? '')) {
                $time_str = '';
                if (!empty($row['time_out']) && !empty($row['time_in'])) {
                    $time_str = $row['time_out'] . ' - ' . $row['time_in'];
                } elseif (!empty($row['time_out'])) {
                    $time_str = 'Out: ' . $row['time_out'];
                } elseif (!empty($row['time_in'])) {
                    $time_str = 'In: ' . $row['time_in'];
                }
                $ps_cache[$key] = [
                    'is_pass_slip' => true,
                    'time_info' => $time_str
                ];
                return $ps_cache[$key];
            }
        }
        $ps_cache[$key] = [
            'is_pass_slip' => false,
            'time_info' => ''
        ];
        return $ps_cache[$key];
    }
    return [
        'is_pass_slip' => false,
        'time_info' => ''
    ];
}

function dtrIsValidPunchTime($timeStr): bool
{
    $t = trim((string)$timeStr);
    if ($t === '' || $t === '-' || $t === '--:--' || $t === '00:00' || $t === '00:00:00') {
        return false;
    }
    if (strpos($t, '-') !== false || $t[0] === ':') {
        return false;
    }
    if (preg_match('/^00:\d{2}(:\d{2})?\s*(am|pm)$/i', $t)) {
        return false;
    }
    return strtotime($t) !== false;
}

/** Find the legacy string formats used for the same attendance date. */
function dtrLogDateTokens(DateTimeImmutable $date): array
{
    return array_values(array_unique(array_map(
        static fn(string $format): string => $date->format($format),
        ['Y-m-d', 'm/d/Y', 'n/j/Y', 'n/d/Y', 'm/j/Y']
    )));
}

function formatCsf48Time($timeStr): string
{
    if (!dtrIsValidPunchTime($timeStr)) {
        return '--:--';
    }
    $ts = strtotime((string)$timeStr);
    if ($ts === false) {
        return '--:--';
    }
    return date('h:i', $ts) . ' <sup>' . date('a', $ts) . '</sup>';
}

function computeDetailedDtrDayWorkedSeconds(
    bool $hasAmIn,
    int $timeAmIn,
    bool $hasAmOut,
    int $timeAmOut,
    bool $hasPmIn,
    int $timePmIn,
    bool $hasPmOut,
    int $timePmOut,
    bool $allowOvernight = true
): int {
    $total = 0;

    if ($hasAmIn && $hasAmOut) {
        $diff = $timeAmOut - $timeAmIn;
        if ($diff < 0 && $allowOvernight) {
            $diff += 86400;
        }
        $total += max(0, $diff);
    }

    if ($hasPmIn && $hasPmOut) {
        $diff = $timePmOut - $timePmIn;
        if ($diff < 0 && $allowOvernight) {
            $diff += 86400;
        }
        $total += max(0, $diff);
    }

    // Straight whole-day shift (AM IN -> PM OUT with no midday punch)
    if ($hasAmIn && !$hasAmOut && !$hasPmIn && $hasPmOut) {
        $diff = $timePmOut - $timeAmIn;
        if ($diff < 0 && $allowOvernight) {
            $diff += 86400;
        }
        $total += max(0, $diff);
    }

    return $total;
}

function formatWorkedSecondsHm(int $seconds, bool $zeroAsDash = false): string
{
    $mins = (int)round(max(0, $seconds) / 60);
    if ($mins === 0 && $zeroAsDash) {
        return '--';
    }
    $h = intdiv($mins, 60);
    $m = $mins % 60;
    return $h . 'h ' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . 'm';
}

/** Count only complete, non-overlapping sessions attributed to this shift date. */
function dtrWorkedSecondsFromIntervals(array $intervals): int
{
    $ranges = [];
    foreach ($intervals as $interval) {
        if ($interval['in'] === '00:00:00' || $interval['out'] === '00:00:00') {
            continue;
        }
        $in = strtotime('1970-01-01 ' . $interval['in'] . ' UTC');
        $out = strtotime('1970-01-01 ' . $interval['out'] . ' UTC');
        if ($in === false || $out === false) {
            continue;
        }
        $out += empty($interval['overnight']) ? 0 : 86400;
        if ($out > $in) {
            $ranges[] = [$in, $out];
        }
    }

    sort($ranges);
    $seconds = 0;
    $end = 0;
    foreach ($ranges as [$in, $out]) {
        $seconds += max(0, $out - max($in, $end));
        $end = max($end, $out);
    }
    return $seconds;
}

/** Apply HR corrections to the session that supplied a DTR slot. */
function dtrIntervalsWithManualPunches(
    array $intervals,
    array $flowOrigins,
    array $flows,
    array $overrides,
    bool $is24HourShift
): array {
    $unmatched = [];
    foreach ($overrides as $flow => $row) {
        $time = date('H:i:s', strtotime($row['logTime']));
        if (isset($flowOrigins[$flow])) {
            $side = substr($flow, -2) === 'IN' ? 'in' : 'out';
            $intervals[$flowOrigins[$flow]][$side] = $time;
        } else {
            $unmatched[$flow] = $time;
        }
    }

    $pairs = [['AM IN', 'AM OUT'], ['PM IN', 'PM OUT']];
    if (!isset($flows['AM OUT']) && !isset($flows['PM IN'])) {
        $pairs[] = ['AM IN', 'PM OUT'];
    }
    foreach ($pairs as [$inFlow, $outFlow]) {
        if (isset($unmatched[$inFlow], $unmatched[$outFlow])) {
            $index = count($intervals);
            $intervals[$index] = ['in' => $unmatched[$inFlow], 'out' => $unmatched[$outFlow]];
            unset($unmatched[$inFlow], $unmatched[$outFlow]);
        } elseif (isset($unmatched[$inFlow], $flowOrigins[$outFlow])
            && $intervals[$flowOrigins[$outFlow]]['in'] === '00:00:00') {
            $index = $flowOrigins[$outFlow];
            $intervals[$index]['in'] = $unmatched[$inFlow];
            unset($unmatched[$inFlow]);
        } elseif (isset($unmatched[$outFlow], $flowOrigins[$inFlow])
            && $intervals[$flowOrigins[$inFlow]]['out'] === '00:00:00') {
            $index = $flowOrigins[$inFlow];
            $intervals[$index]['out'] = $unmatched[$outFlow];
            unset($unmatched[$outFlow]);
        } else {
            continue;
        }

        $in = $intervals[$index]['in'];
        $out = $intervals[$index]['out'];
        if ($outFlow === 'PM OUT' && $out < $in) {
            $elapsed = strtotime('1970-01-02 ' . $out . ' UTC') - strtotime('1970-01-01 ' . $in . ' UTC');
            $intervals[$index]['overnight'] = dtrCanCloseOvernight($in, $out, $elapsed, $is24HourShift);
        }
    }

    foreach ($unmatched as $flow => $time) {
        $isIn = substr($flow, -2) === 'IN';
        $intervals[] = ['in' => $isIn ? $time : '00:00:00', 'out' => $isIn ? '00:00:00' : $time];
    }
    return $intervals;
}

function dtrShiftingReviewLabel(array $day): string
{
    if (!empty($day['missing_in'])) {
        return 'Missing IN — for review';
    }
    return !empty($day['has_unpaired_punch']) ? 'Unpaired punch — for review' : '';
}

function dtrDailyShiftingReviewLabel(array $day, string $dateYmd, int $now): string
{
    // An open shift can still close within the next day's overnight window.
    if (empty($day['missing_in']) && $now <= strtotime($dateYmd . ' 13:00:00 +1 day')) {
        return '';
    }
    return dtrShiftingReviewLabel($day);
}

const DTR_SHIFT_REPEAT_SECONDS = 600;
const DTR_OVERNIGHT_OUT_REMARK = "Biometric Overnight Out";

function dtrIs24HourShift(PDO $conn, int $shiftId): bool
{
    if ($shiftId === 779) {
        return true;
    }
    if ($shiftId <= 0) {
        return false;
    }
    static $cache24 = [];
    $key = spl_object_id($conn) . ':' . $shiftId;
    if (!array_key_exists($key, $cache24)) {
        $stmt = $conn->prepare('SELECT shift_name, type FROM shifts WHERE shift_id = ? LIMIT 1');
        $stmt->execute([$shiftId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $combined = ($row['shift_name'] ?? '') . ' ' . ($row['type'] ?? '');
        $cache24[$key] = (bool)preg_match('/\b24[\s-]*(?:h|hr|hrs|hour|hours)\b/i', $combined);
    }
    return $cache24[$key];
}

function dtrCanCloseOvernight(string $timeIn, string $timeOut, int $elapsed, bool $is24HourShift): bool
{
    if ($is24HourShift && $timeIn < '12:00:00') {
        return $timeOut >= '05:00:00' && $timeOut <= '11:00:00' && $elapsed >= 12 * 3600 && $elapsed <= 28 * 3600;
    }
    if ($timeIn >= '20:00:00') {
        return $timeOut >= '04:00:00' && $timeOut <= '13:00:00' && $elapsed >= 3 * 3600 && $elapsed <= 16 * 3600;
    }
    return $timeIn >= '16:30:00' && $timeOut >= '04:00:00' && $timeOut <= '09:30:00'
        && $elapsed >= 4 * 3600 && $elapsed <= 16.5 * 3600;
}

/** Identify MHO and Infirmary, including instances that use different office IDs. */
function dtrIsHealthOffice(PDO $conn, int $doId): bool
{
    if ($doId === 11 || $doId === 17) {
        return true;
    }
    if ($doId <= 0) {
        return false;
    }

    static $deptCache = [];
    $key = spl_object_id($conn) . ':' . $doId;
    if (!array_key_exists($key, $deptCache)) {
        $stmt = $conn->prepare('SELECT dept_office_name FROM dept_offices WHERE do_id = ? LIMIT 1');
        $stmt->execute([$doId]);
        $dName = (string)($stmt->fetchColumn() ?: '');
        $deptCache[$key] = (bool)preg_match('/\b(health|infirmary|medical|rhu|moh|mho)\b/i', $dName);
    }
    return $deptCache[$key];
}

/** Identify MHO, Infirmary, and employees assigned to a rotating or overnight shift. */
function dtrIsShiftingPersonnel(PDO $conn, int $doId, int $shiftId): bool
{
    if (in_array($shiftId, [11, 777, 779, 788, 789, 790], true) || dtrIsHealthOffice($conn, $doId)) {
        return true;
    }

    static $shiftCache = [];
    $connKey = spl_object_id($conn);

    if ($shiftId > 0) {
        $sKey = $connKey . ':' . $shiftId;
        if (!array_key_exists($sKey, $shiftCache)) {
            $stmt = $conn->prepare('SELECT shift_name, type FROM shifts WHERE shift_id = ? LIMIT 1');
            $stmt->execute([$shiftId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $combined = ($row['shift_name'] ?? '') . ' ' . ($row['type'] ?? '');
            $shiftCache[$sKey] = (bool)preg_match('/open\s*time|night\s*shift/i', $combined) || dtrIs24HourShift($conn, $shiftId);
        }
        if ($shiftCache[$sKey]) {
            return true;
        }
    }

    return false;
}

/**
 * Reconstruct and normalize shifting / overnight attendance for a range [startDateYmd .. endDateYmd].
 * Handles both newly-recorded overnight bio_dtr rows AND historical mis-paired taps (e.g. 6:00 PM
 * recorded as PM OUT and next-morning 6:00 AM recorded as AM IN on the next day).
 *
 * Returns:
 *   [
 *     'bio_logs'       => [ 'YYYY-MM-DD' => [ ['time_in' => 'HH:MM:SS', 'time_out' => 'HH:MM:SS'], ... ] ],
 *     'personnel_logs' => [ 'YYYY-MM-DD' => [ 'AM IN' => [...], 'AM OUT' => [...], 'PM IN' => [...], 'PM OUT' => [...] ] ],
 *     'days'           => [ 'YYYY-MM-DD' => [ 'has_complete_shift' => bool, 'has_incomplete_shift' => bool ] ],
 *   ]
 */
function dtrNormalizeShiftingRange(
    PDO $conn,
    int $personnelId,
    string $rfTagId,
    string $biometricId,
    string $startDateYmd,
    string $endDateYmd,
    int $defaultDoId = 0,
    int $defaultShiftId = 0
): array {
    $fetchStart = date('Y-m-d', strtotime($startDateYmd . ' -2 days'));
    $fetchEnd = date('Y-m-d', strtotime($endDateYmd . ' +1 day'));

    // Build all candidate date tokens for personnel_logs (m/d/Y, n/j/Y, Y-m-d)
    $dateTokens = [];
    $cur = strtotime($fetchStart);
    $endTs = strtotime($fetchEnd);
    while ($cur <= $endTs) {
        $dateTokens[] = date('Y-m-d', $cur);
        $dateTokens[] = date('m/d/Y', $cur);
        $dateTokens[] = date('n/j/Y', $cur);
        $dateTokens[] = date('n/d/Y', $cur);
        $dateTokens[] = date('m/j/Y', $cur);
        $cur = strtotime('+1 day', $cur);
    }
    $dateTokens = array_values(array_unique($dateTokens));

    $tags = array_values(array_unique(array_filter([trim($rfTagId), trim($biometricId)])));

    // 1. Fetch bio_dtr rows in [fetchStart .. fetchEnd]
    $rawBio = [];
    if ($personnelId > 0) {
        $bStmt = $conn->prepare('SELECT bio_id, log_date, time_in, time_out FROM bio_dtr WHERE personnel_id = ? AND log_date BETWEEN ? AND ? ORDER BY log_date ASC, bio_id ASC');
        $bStmt->execute([$personnelId, $fetchStart, $fetchEnd]);
        $rawBio = $bStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Fetch personnel_logs rows in [fetchStart .. fetchEnd]
    $rawPlogs = [];
    if (!empty($tags) && !empty($dateTokens)) {
        $tagPh = implode(',', array_fill(0, count($tags), '?'));
        $dtPh = implode(',', array_fill(0, count($dateTokens), '?'));
        $pStmt = $conn->prepare("SELECT log_id, logDate, logTime, logFlow, late_status, remarks, do_id, shift_id FROM personnel_logs WHERE RFTag_id IN ($tagPh) AND logDate IN ($dtPh) AND logFlow IN ('AM IN', 'AM OUT', 'PM IN', 'PM OUT') ORDER BY log_id ASC");
        $pStmt->execute(array_merge($tags, $dateTokens));
        $rawPlogs = $pStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $is24HourShift = dtrIs24HourShift($conn, $defaultShiftId);
    $isHealthOffice = dtrIsHealthOffice($conn, $defaultDoId);
    $toSec = static function (string $hms): int {
        $p = explode(':', $hms);
        return ((int)($p[0] ?? 0)) * 3600 + ((int)($p[1] ?? 0)) * 60 + ((int)($p[2] ?? 0));
    };

    $manualOverrides = []; // [ymd][flow] => row (explicit HR Updated/Inserted)
    $pairedIntervals = []; // [ymd][] => ['in' => H:i:s, 'out' => H:i:s]
    $usedTimestampsByDate = []; // [ymd][] => int seconds-of-day already represented
    $unpairedTaps = []; // chronological list of ['date' => ymd, 'time' => H:i:s, 'ts' => unix, 'orig_side' => 'IN'|'OUT']

    $markUsed = static function (string $ymd, string $hms) use (&$usedTimestampsByDate): void {
        $sec = strtotime('1970-01-01 ' . $hms . ' UTC');
        if ($sec !== false) {
            $usedTimestampsByDate[$ymd][] = $sec;
        }
    };
    $isNearUsed = static function (string $ymd, string $hms, int $windowSec = 60) use (&$usedTimestampsByDate): bool {
        $sec = strtotime('1970-01-01 ' . $hms . ' UTC');
        if ($sec === false) {
            return true;
        }
        foreach ($usedTimestampsByDate[$ymd] ?? [] as $existing) {
            if (abs($existing - $sec) < $windowSec) {
                return true;
            }
        }
        return false;
    };

    // Index rawBio by date and detect dates with an unclosed evening tap (>= 16:30:00)
    $bioRowsByDate = [];
    foreach ($rawBio as $b) {
        $ymd = trim((string)($b['log_date'] ?? ''));
        if ($ymd !== '') {
            $bioRowsByDate[$ymd][] = $b;
        }
    }
    $hasUnclosedEveningTapByDate = [];
    foreach ($bioRowsByDate as $d => $rows) {
        foreach ($rows as $r) {
            $ti = (!empty($r['time_in']) && $r['time_in'] !== '00:00:00') ? date('H:i:s', strtotime($r['time_in'])) : '';
            $to = (!empty($r['time_out']) && $r['time_out'] !== '00:00:00') ? date('H:i:s', strtotime($r['time_out'])) : '';
            if (($ti >= '16:30:00' && $to === '') || ($ti === '' && $to >= '16:30:00')) {
                $hasUnclosedEveningTapByDate[$d] = true;
            } elseif ($ti !== '' && $to !== '' && abs($toSec($to) - $toSec($ti)) < DTR_SHIFT_REPEAT_SECONDS && min($ti, $to) >= '16:30:00') {
                $hasUnclosedEveningTapByDate[$d] = true;
            }
        }
    }

    $confirmedOvernightOuts = [];
    $recordedOutFlows = [];
    foreach ($rawPlogs as $pl) {
        if (!dtrIsValidPunchTime($pl['logTime']) || ($date = strtotime(trim($pl['logDate']))) === false) {
            continue;
        }
        $day = date('Y-m-d', $date);
        $time = date('H:i:s', strtotime($pl['logTime']));
        if (($pl['remarks'] ?? '') === DTR_OVERNIGHT_OUT_REMARK) {
            $confirmedOvernightOuts[$day][$time] = true;
        }
        if (in_array($pl['logFlow'], ['AM OUT', 'PM OUT'], true)) {
            $recordedOutFlows[$day][$time] = $pl['logFlow'];
        }
    }

    // Pass A: Honor explicit HR manual edits ('Updated' / 'Inserted') first
    foreach ($rawPlogs as $pl) {
        $rem = trim((string)($pl['remarks'] ?? ''));
        if (!in_array($rem, ['Updated', 'Inserted'], true)) {
            continue;
        }
        $dTs = strtotime(trim((string)$pl['logDate']));
        if (!dtrIsValidPunchTime($pl['logTime'] ?? '')) {
            continue;
        }
        $tTs = strtotime((string)$pl['logTime']);
        if ($dTs === false || $tTs === false) {
            continue;
        }
        $ymd = date('Y-m-d', $dTs);
        $hms = date('H:i:s', $tTs);
        $manualOverrides[$ymd][$pl['logFlow']] = [
            'logFlow' => $pl['logFlow'],
            'logTime' => date('h:i:s a', $tTs),
            'late_status' => 'off',
            'logDate' => $pl['logDate'],
            'do_id' => $pl['do_id'] ?: $defaultDoId,
            'shift_id' => $pl['shift_id'] ?: $defaultShiftId,
        ];
        $markUsed($ymd, $hms);
    }

    // Pass B: Preserve valid same-day and genuine overnight bio_dtr shifts; split only micro/glued rows
    foreach ($rawBio as $b) {
        $ymd = trim((string)($b['log_date'] ?? ''));
        if ($ymd === '') {
            continue;
        }
        $tIn = (!empty($b['time_in']) && $b['time_in'] !== '00:00:00') ? date('H:i:s', strtotime($b['time_in'])) : '';
        $tOut = (!empty($b['time_out']) && $b['time_out'] !== '00:00:00') ? date('H:i:s', strtotime($b['time_out'])) : '';

        if ($tIn !== '' && $tOut !== '') {
            $inSec = $toSec($tIn);
            $outSec = $toSec($tOut);

            $confirmedOvernight = isset($confirmedOvernightOuts[$ymd][$tOut]);
            if (!$confirmedOvernight && abs($outSec - $inSec) < DTR_SHIFT_REPEAT_SECONDS) {
                $firstTap = ($tIn <= $tOut) ? $tIn : $tOut;
                $markUsed($ymd, $tIn);
                $markUsed($ymd, $tOut);
                $unpairedTaps[] = [
                    'date' => $ymd,
                    'time' => $firstTap,
                    'ts' => strtotime($ymd . ' ' . $firstTap),
                    'orig_side' => 'IN',
                ];
                continue;
            }

            if ($confirmedOvernight || $tOut < $tIn) {
                $nextYmd = date('Y-m-d', strtotime($ymd . ' +1 day'));
                $inTs = strtotime($ymd . ' ' . $tIn);
                $outTs = strtotime($nextYmd . ' ' . $tOut);
                $spanSec = ($inTs !== false && $outTs !== false) ? ($outTs - $inTs) : 0;

                if ($confirmedOvernight || dtrCanCloseOvernight($tIn, $tOut, $spanSec, $is24HourShift)) {
                    // Genuine overnight bio_dtr row: mark $tOut on BOTH $ymd and $nextYmd so personnel_logs doesn't duplicate it
                    $pairedIntervals[$ymd][] = ['in' => $tIn, 'out' => $tOut, 'overnight' => true];
                    $markUsed($ymd, $tIn);
                    $markUsed($ymd, $tOut);
                    $markUsed($nextYmd, $tOut);
                } else {
                    if (!$isNearUsed($ymd, $tIn)) {
                        $markUsed($ymd, $tIn);
                        $unpairedTaps[] = ['date' => $ymd, 'time' => $tIn, 'ts' => $inTs, 'orig_side' => 'IN'];
                    }
                    $markUsed($ymd, $tOut);
                    if ($tIn >= '12:00:00') {
                        if (!$isNearUsed($nextYmd, $tOut)) {
                            $markUsed($nextYmd, $tOut);
                            $unpairedTaps[] = ['date' => $nextYmd, 'time' => $tOut, 'ts' => $outTs, 'orig_side' => 'IN'];
                        }
                    } else {
                        $outSameTs = strtotime($ymd . ' ' . $tOut);
                        $unpairedTaps[] = ['date' => $ymd, 'time' => $tOut, 'ts' => $outSameTs, 'orig_side' => 'IN'];
                    }
                }
                continue;
            }

            // Split a morning exit followed by that evening's arrival when the prior night was left open.
            $prevYmd = date('Y-m-d', strtotime($ymd . ' -1 day'));
            $hasMiddayRowOnSameDate = false;
            foreach ($bioRowsByDate[$ymd] ?? [] as $otherR) {
                if ($otherR === $b) {
                    continue;
                }
                $oti = (!empty($otherR['time_in']) && $otherR['time_in'] !== '00:00:00') ? date('H:i:s', strtotime($otherR['time_in'])) : '';
                $oto = (!empty($otherR['time_out']) && $otherR['time_out'] !== '00:00:00') ? date('H:i:s', strtotime($otherR['time_out'])) : '';
                if (($oti >= '09:00:00' && $oti < '17:30:00') || ($oto >= '09:00:00' && $oto < '17:30:00')) {
                    $hasMiddayRowOnSameDate = true;
                    break;
                }
            }
            $isGluedConsecutiveNightRow = (
                !$hasMiddayRowOnSameDate
                && $tIn >= '04:30:00' && $tIn <= '08:30:00'
                && $tOut >= '17:30:00'
                && ($outSec - $inSec) >= (int)(10.5 * 3600)
                && !empty($hasUnclosedEveningTapByDate[$prevYmd])
            );

            if ($isGluedConsecutiveNightRow) {
                if (!$isNearUsed($ymd, $tIn)) {
                    $markUsed($ymd, $tIn);
                    $unpairedTaps[] = ['date' => $ymd, 'time' => $tIn, 'ts' => strtotime($ymd . ' ' . $tIn), 'orig_side' => 'IN'];
                }
                if (!$isNearUsed($ymd, $tOut)) {
                    $markUsed($ymd, $tOut);
                    $unpairedTaps[] = ['date' => $ymd, 'time' => $tOut, 'ts' => strtotime($ymd . ' ' . $tOut), 'orig_side' => 'IN'];
                }
                $hasUnclosedEveningTapByDate[$ymd] = true;
            } else {
                $pairedIntervals[$ymd][] = ['in' => $tIn, 'out' => $tOut];
                $markUsed($ymd, $tIn);
                $markUsed($ymd, $tOut);
            }
        } else {
            // Single-sided bio_dtr row
            if ($tIn !== '' && !$isNearUsed($ymd, $tIn)) {
                $markUsed($ymd, $tIn);
                $unpairedTaps[] = ['date' => $ymd, 'time' => $tIn, 'ts' => strtotime($ymd . ' ' . $tIn), 'orig_side' => 'IN'];
            }
            if ($tOut !== '' && !$isNearUsed($ymd, $tOut)) {
                $markUsed($ymd, $tOut);
                $unpairedTaps[] = ['date' => $ymd, 'time' => $tOut, 'ts' => strtotime($ymd . ' ' . $tOut), 'orig_side' => 'OUT'];
            }
        }
    }

    // Pass C: Collect any remaining personnel_logs punches not already represented in bio_dtr
    foreach ($rawPlogs as $pl) {
        $rem = trim((string)($pl['remarks'] ?? ''));
        if (in_array($rem, ['Updated', 'Inserted'], true)) {
            continue;
        }
        $dTs = strtotime(trim((string)$pl['logDate']));
        if (!dtrIsValidPunchTime($pl['logTime'] ?? '')) {
            continue;
        }
        $tTs = strtotime((string)$pl['logTime']);
        if ($dTs === false || $tTs === false) {
            continue;
        }
        $ymd = date('Y-m-d', $dTs);
        $hms = date('H:i:s', $tTs);
        if (!$isNearUsed($ymd, $hms)) {
            $markUsed($ymd, $hms);
            $origSide = in_array($pl['logFlow'] ?? '', ['AM OUT', 'PM OUT'], true) ? 'OUT' : 'IN';
            $unpairedTaps[] = ['date' => $ymd, 'time' => $hms, 'ts' => strtotime($ymd . ' ' . $hms), 'orig_side' => $origSide];
        }
    }

    // Sort unpaired taps strictly chronologically and coalesce accidental same-day duplicate taps
    usort($unpairedTaps, static function (array $a, array $b): int {
        return $a['ts'] <=> $b['ts'];
    });
    $dedupedTaps = [];
    foreach ($unpairedTaps as $tap) {
        $lastIdx = count($dedupedTaps) - 1;
        if ($lastIdx >= 0 && $dedupedTaps[$lastIdx]['date'] === $tap['date']) {
            $gap = $tap['ts'] - $dedupedTaps[$lastIdx]['ts'];
            $last = $dedupedTaps[$lastIdx];
            $lunchTurnaround = $last['orig_side'] === 'OUT' && $tap['orig_side'] === 'IN'
                && $tap['time'] >= '11:00:00' && $tap['time'] < '15:00:00';
            if ($gap < DTR_SHIFT_REPEAT_SECONDS && !$lunchTurnaround) {
                continue;
            }
        }
        $dedupedTaps[] = $tap;
    }
    $unpairedTaps = $dedupedTaps;

    // Pass D: Chronological Shifting / Overnight Pairing State Machine
    $n = count($unpairedTaps);
    $i = 0;
    while ($i < $n) {
        $open = $unpairedTaps[$i];
        $openDate = $open['date'];
        $openTime = $open['time'];

        if ($i + 1 < $n) {
            $cand = $unpairedTaps[$i + 1];
            $candDate = $cand['date'];
            $candTime = $cand['time'];
            $elapsed = $cand['ts'] - $open['ts'];
            $nextDayOfOpen = date('Y-m-d', strtotime($openDate . ' +1 day'));

            $canPairSameDay = $candDate === $openDate && $open['orig_side'] !== 'OUT'
                && $elapsed >= DTR_SHIFT_REPEAT_SECONDS;
            $following = $unpairedTaps[$i + 2] ?? null;
            $startsDayShift = $candTime >= '10:00:00' && $cand['orig_side'] === 'IN'
                && $following !== null && $following['date'] === $candDate && $following['time'] >= '11:00:00';
            $canPairOvernight = $candDate === $nextDayOfOpen && $open['orig_side'] !== 'OUT' && !$startsDayShift
                && (!$isHealthOffice || $cand['orig_side'] === 'OUT' || $candTime < '12:00:00')
                && dtrCanCloseOvernight($openTime, $candTime, $elapsed, $is24HourShift);

            if ($canPairSameDay || $canPairOvernight) {
                $pairedIntervals[$openDate][] = ['in' => $openTime, 'out' => $candTime, 'overnight' => $canPairOvernight];
                $i += 2;
                continue;
            }
        }

        // Keep a recorded departure as an OUT when no matching arrival was found.
        if ($open['orig_side'] === 'OUT') {
            $pairedIntervals[$openDate][] = ['in' => '00:00:00', 'out' => $openTime];
        } else {
            $pairedIntervals[$openDate][] = ['in' => $openTime, 'out' => '00:00:00'];
        }
        $i++;
    }

    // Pass E: Project intervals + manual overrides into bio_logs and personnel_logs per date in [startDateYmd .. endDateYmd]
    $outBio = [];
    $outPlogs = [];
    $outDays = [];

    $cur = strtotime($startDateYmd);
    $endRangeTs = strtotime($endDateYmd);
    while ($cur <= $endRangeTs) {
        $ymd = date('Y-m-d', $cur);
        $intervals = $pairedIntervals[$ymd] ?? [];
        usort($intervals, static function (array $a, array $b): int {
            $ka = ($a['in'] !== '00:00:00') ? $a['in'] : $a['out'];
            $kb = ($b['in'] !== '00:00:00') ? $b['in'] : $b['out'];
            return strcmp($ka, $kb);
        });

        $dayBio = [];
        $dayFlows = [];
        $flowOrigins = [];
        $setFlow = static function (string $flow, string $time, int $index) use (&$dayFlows, &$flowOrigins): void {
            $dayFlows[$flow] = $time;
            $flowOrigins[$flow] = $index;
        };
        $pmOutNextDay = false;

        foreach ($intervals as $index => $iv) {
            $tIn = $iv['in'];
            $tOut = $iv['out'];
            $dayBio[] = ['time_in' => $tIn, 'time_out' => $tOut];

            $isOvernight = !empty($iv['overnight']);
            if ($tIn !== '00:00:00') {
                if ($tIn < '12:00:00' && !isset($dayFlows['AM IN'])) {
                    $setFlow('AM IN', $tIn, $index);
                } elseif ($tIn >= '12:00:00' && !isset($dayFlows['PM IN'])) {
                    $setFlow('PM IN', $tIn, $index);
                } elseif (!isset($dayFlows['PM IN'])) {
                    $setFlow('PM IN', $tIn, $index);
                }
            }

            if ($tOut !== '00:00:00') {
                if ($isOvernight) {
                    // Overnight morning out ALWAYS goes to PM OUT per HR/Infirmary rule
                    $setFlow('PM OUT', $tOut, $index);
                    $pmOutNextDay = true;
                } elseif ($tIn !== '00:00:00' && $tIn < '12:00:00' && $tOut < '15:00:00' && !isset($dayFlows['AM OUT'])) {
                    $setFlow('AM OUT', $tOut, $index);
                } elseif ($tIn === '00:00:00' && !isset($dayFlows['AM OUT'])
                          && ($recordedOutFlows[$ymd][$tOut] ?? ($tOut < '14:00:00' ? 'AM OUT' : 'PM OUT')) === 'AM OUT') {
                    $setFlow('AM OUT', $tOut, $index);
                } else {
                    $setFlow('PM OUT', $tOut, $index);
                    $pmOutNextDay = false;
                }
            }
        }

        $outBio[$ymd] = $dayBio;
        foreach ($dayFlows as $flowName => $hms) {
            $outPlogs[$ymd][$flowName] = [
                'logFlow' => $flowName,
                'logTime' => date('h:i:s a', strtotime($hms)),
                'late_status' => 'off',
                'logDate' => date('m/d/Y', $cur),
                'do_id' => $defaultDoId,
                'shift_id' => $defaultShiftId,
            ];
        }

        // Apply explicit HR manual overrides last so manual edits always win
        if (!empty($manualOverrides[$ymd])) {
            foreach ($manualOverrides[$ymd] as $flowName => $ovRow) {
                $outPlogs[$ymd][$flowName] = $ovRow;
            }
        }

        $hasAmIn = isset($outPlogs[$ymd]['AM IN']);
        $hasAmOut = isset($outPlogs[$ymd]['AM OUT']);
        $hasPmIn = isset($outPlogs[$ymd]['PM IN']);
        $hasPmOut = isset($outPlogs[$ymd]['PM OUT']);
        $hasAny = ($hasAmIn || $hasAmOut || $hasPmIn || $hasPmOut);
        $workedIntervals = empty($manualOverrides[$ymd]) ? $intervals : dtrIntervalsWithManualPunches(
            $intervals, $flowOrigins, $outPlogs[$ymd], $manualOverrides[$ymd], $is24HourShift
        );
        $workedSeconds = dtrWorkedSecondsFromIntervals($workedIntervals);
        $hasComplete = $workedSeconds > 0;
        $hasUnpairedPunch = false;
        foreach ($workedIntervals as $interval) {
            if ($interval['in'] === '00:00:00' || $interval['out'] === '00:00:00'
                || (empty($interval['overnight']) && $interval['out'] <= $interval['in'])) {
                $hasUnpairedPunch = true;
                break;
            }
        }

        // The worked-time helper already rolls earlier OUT times to tomorrow.
        // Preserve that date when a confirmed next-day OUT is edited to a later clock time.
        $startForPmOut = $outPlogs[$ymd]['PM IN']['logTime'] ?? $outPlogs[$ymd]['AM IN']['logTime'] ?? null;
        $outDays[$ymd] = [
            'worked_seconds' => $workedSeconds,
            'missing_in' => ($hasAmOut || $hasPmOut) && !$hasAmIn && !$hasPmIn,
            'has_unpaired_punch' => $hasUnpairedPunch,
            'pm_out_next_day' => $pmOutNextDay && $hasPmOut,
            'pm_out_extra_day' => $pmOutNextDay && $hasPmOut && $startForPmOut !== null
                && strtotime($outPlogs[$ymd]['PM OUT']['logTime']) >= strtotime($startForPmOut),
            'has_any' => $hasAny,
            'has_complete_shift' => $hasComplete,
            'has_incomplete_shift' => $hasAny && !$hasComplete,
        ];

        $cur = strtotime('+1 day', $cur);
    }

    return [
        'bio_logs' => $outBio,
        'personnel_logs' => $outPlogs,
        'days' => $outDays,
    ];
}

function dtrNormalizeShiftingEmployeeMonth(
    PDO $conn,
    int $personnelId,
    string $rfTagId,
    string $biometricId,
    string $monthYmdPrefix,
    int $defaultDoId = 0,
    int $defaultShiftId = 0
): array {
    $start = $monthYmdPrefix . '-01';
    $end = date('Y-m-t', strtotime($start));
    return dtrNormalizeShiftingRange($conn, $personnelId, $rfTagId, $biometricId, $start, $end, $defaultDoId, $defaultShiftId);
}
