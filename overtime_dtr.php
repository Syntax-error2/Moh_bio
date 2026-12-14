<?php
// OT punches are evidence of time worked. Only an approved request credits minutes.
function overtimeDtrLoad(PDO $conn, $personnelId, $rfTagId, $startDate, $endDate)
{
    $result = ['requests' => [], 'sessions' => []];
    try {
        $requests = $conn->prepare("SELECT ot_date, status FROM personnel_overtime_requests WHERE personnel_id = ? AND ot_date BETWEEN ? AND ? ORDER BY ot_id");
        $requests->execute([$personnelId, $startDate, $endDate]);
        while ($row = $requests->fetch(PDO::FETCH_ASSOC)) {
            $date = $row['ot_date'];
            $status = strtolower($row['status'] ?? '');
            if ($status === 'approved' || !isset($result['requests'][$date]) || $result['requests'][$date] !== 'approved' && $status === 'pending') {
                $result['requests'][$date] = $status;
            }
        }
    } catch (Exception $e) {
        // Fallback if table or column does not exist
    }

    $punches = $conn->prepare("SELECT logDate, logTime, logFlow, log_id FROM personnel_logs WHERE RFTag_id = ? AND logFlow IN ('OT IN', 'OT OUT') AND (logDate BETWEEN ? AND ? OR logDate LIKE ? OR logDate LIKE ?) ORDER BY log_id");
    $legacyMonth = date('m', strtotime($startDate)) . '/%/' . date('Y', strtotime($startDate));
    $legacyShort = (int)date('m', strtotime($startDate)) . '/%/' . date('Y', strtotime($startDate));
    $punches->execute([$rfTagId, $startDate, $endDate, $legacyMonth, $legacyShort]);
    $open = [];
    while ($row = $punches->fetch(PDO::FETCH_ASSOC)) {
        $dateTime = strtotime($row['logDate']);
        if ($dateTime === false) continue;
        $date = date('Y-m-d', $dateTime);
        if ($date < $startDate || $date > $endDate) continue;
        $parsedOtTime = strtotime((string)($row['logTime'] ?? ''));
        if ($parsedOtTime === false || preg_match('/^00:\d{2}(:\d{2})?\s*(am|pm)$/i', trim((string)($row['logTime'] ?? '')))) {
            continue;
        }
        $time = date('H:i:s', $parsedOtTime);
        if ($row['logFlow'] === 'OT IN') {
            $open[$date] = $time;
            $result['sessions'][$date][] = ['in' => $time, 'out' => null];
        } elseif (isset($open[$date]) && !empty($result['sessions'][$date])) {
            $last = count($result['sessions'][$date]) - 1;
            if ($result['sessions'][$date][$last]['out'] === null && $time > $open[$date]) {
                $result['sessions'][$date][$last]['out'] = $time;
                unset($open[$date]);
            }
        }
    }
    return $result;
}

function overtimeDtrDay($data = [], $date = '', $legacyMinutes = 0, $isRestDay = false)
{
    if (!is_array($data)) {
        $data = [];
    }
    $sessions = $data['sessions'][$date] ?? [];
    $status = $data['requests'][$date] ?? null;
    $minutes = 0;
    $ranges = [];
    foreach ($sessions as $session) {
        if ($session['out'] !== null) {
            $minutes += max(0, (int)floor((strtotime($session['out']) - strtotime($session['in'])) / 60));
            $ranges[] = substr($session['in'], 0, 5) . '-' . substr($session['out'], 0, 5);
        } else {
            $ranges[] = substr($session['in'], 0, 5) . '-OUT NEEDED';
        }
    }
    $rangeText = implode(', ', $ranges);

    // If an explicit request exists and was rejected by HR, honor the rejection
    if ($status === 'rejected') {
        return ['minutes' => 0, 'label' => 'OT REJECTED'];
    }

    // Only credit OT minutes when an approved OT request exists in personnel_overtime_requests
    if ($status === 'approved') {
        $calcMinutes = $sessions ? $minutes : max(0, (int)floor($legacyMinutes));
        return ['minutes' => $calcMinutes, 'label' => $sessions ? 'OT ' . $rangeText : ($calcMinutes > 0 ? 'OT' : '')];
    }

    if ($sessions) {
        return ['minutes' => 0, 'label' => 'PENDING OT ' . $rangeText];
    }
    return ['minutes' => 0, 'label' => $status === 'pending' ? 'OT REQUEST PENDING' : ''];
}

/**
 * Computes overtime seconds for a given date.
 * - On Rest Days (Friday, Saturday, Sunday) or non-scheduled days:
 *   All biometric duty time is directly computed as Overtime.
 *   If single continuous session spans lunch (>= 5 hrs across 12:00-13:00), deducts 1 hour lunch break.
 * - On Regular Workdays:
 *   Duty worked past the scheduled PM OUT time is computed as Weekday Overtime.
 */
function computeDayOvertimeSeconds(
    $isRestDay = false,
    $hasDayAttendance = false,
    $time_seconds_time_pm_out_utime = null,
    $time_seconds_time_pm_out = null,
    $time_seconds_time_am_in = null,
    $time_seconds_time_am_out = null,
    $time_seconds_time_pm_in = null,
    $bio_logs = [],
    $is_biometric = false
): int {
    $isRestDay = !empty($isRestDay);
    $hasDayAttendance = !empty($hasDayAttendance);
    $is_biometric = !empty($is_biometric);
    if (!is_array($bio_logs)) {
        $bio_logs = [];
    }

    $pm_out_utime = ($time_seconds_time_pm_out_utime !== null && is_numeric($time_seconds_time_pm_out_utime)) ? (int)$time_seconds_time_pm_out_utime : null;
    $pm_out = ($time_seconds_time_pm_out !== null && is_numeric($time_seconds_time_pm_out)) ? (int)$time_seconds_time_pm_out : null;
    $am_in = ($time_seconds_time_am_in !== null && is_numeric($time_seconds_time_am_in)) ? (int)$time_seconds_time_am_in : null;
    $am_out = ($time_seconds_time_am_out !== null && is_numeric($time_seconds_time_am_out)) ? (int)$time_seconds_time_am_out : null;
    $pm_in = ($time_seconds_time_pm_in !== null && is_numeric($time_seconds_time_pm_in)) ? (int)$time_seconds_time_pm_in : null;

    $overtime_sec = 0;

    // Case 1: Rest Day (Friday, Saturday, Sunday)
    if ($isRestDay) {
        if (!$hasDayAttendance) {
            return 0;
        }

        if ($is_biometric && !empty($bio_logs)) {
            $total_session_sec = 0;
            $valid_logs = [];
            foreach ($bio_logs as $log) {
                if (!empty($log['time_in']) && $log['time_in'] !== '00:00:00' && !empty($log['time_out']) && $log['time_out'] !== '00:00:00') {
                    $valid_logs[] = $log;
                }
            }
            $has_multiple_sessions = count($valid_logs) > 1;
            foreach ($valid_logs as $log) {
                sscanf($log['time_in'], "%d:%d:%d", $h1, $m1, $s1);
                sscanf($log['time_out'], "%d:%d:%d", $h2, $m2, $s2);
                $t1 = ($h1 * 3600) + ($m1 * 60) + $s1;
                $t2 = ($h2 * 3600) + ($m2 * 60) + $s2;
                if ($t2 > $t1) {
                    $dur = $t2 - $t1;
                    // Deduct 1-hour lunch break if single full-day session spans lunch (>= 5 hrs across 12:00-13:00)
                    if (!$has_multiple_sessions && $t1 < 43200 && $t2 > 46800 && $dur >= 18000) {
                        $dur -= 3600;
                    }
                    $total_session_sec += $dur;
                }
            }
            $overtime_sec = $total_session_sec;
        }

        if ($overtime_sec <= 0) {
            // Check if both AM session and PM session exist:
            if ($am_in !== null && $am_out !== null && $am_out > $am_in &&
                $pm_in !== null && $pm_out !== null && $pm_out > $pm_in) {
                $overtime_sec = ($am_out - $am_in) + ($pm_out - $pm_in);
            } else {
                $t_in = $am_in ?: $pm_in;
                $t_out = $pm_out ?: $am_out;
                if ($t_in !== null && $t_in > 0 && $t_out !== null && $t_out > 0 && $t_out > $t_in) {
                    $raw_sec = $t_out - $t_in;
                    // Deduct 1-hour lunch break if single continuous session spans lunch (>= 5 hrs across 12:00-13:00)
                    if ($t_in < 43200 && $t_out > 46800 && $raw_sec >= 18000) {
                        $raw_sec -= 3600;
                    }
                    $overtime_sec = $raw_sec;
                }
            }
        }
        return max(0, $overtime_sec);
    }

    // Case 2: Regular Workday with scheduled PM OUT
    if ($pm_out_utime !== null && $pm_out_utime > 0) {
        if ($is_biometric && !empty($bio_logs)) {
            foreach ($bio_logs as $log) {
                if (!empty($log['time_in']) && $log['time_in'] !== '00:00:00' && !empty($log['time_out']) && $log['time_out'] !== '00:00:00') {
                    sscanf($log['time_in'], "%d:%d:%d", $h, $m, $s);
                    $segment_in_sec = ($h * 3600) + ($m * 60) + $s;

                    sscanf($log['time_out'], "%d:%d:%d", $h, $m, $s);
                    $segment_out_sec = ($h * 3600) + ($m * 60) + $s;

                    if ($segment_out_sec > $segment_in_sec && $segment_out_sec > $pm_out_utime) {
                        $start = max($segment_in_sec, $pm_out_utime);
                        $overtime_sec += max(0, $segment_out_sec - $start);
                    }
                }
            }
        } else if ($pm_out !== null && $pm_out > $pm_out_utime) {
            $overtime_sec = max(0, $pm_out - $pm_out_utime);
        }
        return max(0, $overtime_sec);
    }

    return 0;
}
