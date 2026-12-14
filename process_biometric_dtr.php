<?php
define('FAST_DB_INIT', true);
include_once('dbcon.php');
include_once('myFunctions.php');
require_once __DIR__ . '/dtr_day_status.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['RFTag_id'])) {
    $rftag = trim($_POST['RFTag_id']); // This might be biometric_id or RFTag_id
    
    // Normalize localhost IPv6 to IPv4
    if (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] == '::1') {
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1';
    
    $scanTimestamp = time();
    $currentDate = date('Y-m-d', $scanTimestamp);
    $currentTime = date('H:i:s', $scanTimestamp);
    
    try {
        // Check if the user exists: exact string match on RFTag_id or biometric_id FIRST
        $personnelQuery = $conn->prepare("SELECT p.personnel_id, p.biometric_id, p.RFTag_id, p.lname, p.fname, p.mname, p.suffix, p.do_id, p.shift_id, p.img 
                                          FROM personnels p 
                                          LEFT JOIN emp_status es ON es.empStat_id = p.empStat_id
                                          WHERE (p.RFTag_id = :tag1 OR p.biometric_id = :tag2) 
                                            AND (es.status IS NULL OR TRIM(es.status) = 'Active' OR TRIM(es.status) = '')
                                            AND (p.separation_date IS NULL OR p.separation_date = '' OR p.separation_date = '  /  /    ' OR p.separation_date NOT REGEXP '[0-9]{4}')
                                          LIMIT 1");
        $personnelQuery->execute(['tag1' => $rftag, 'tag2' => $rftag]);
        $personnel = $personnelQuery->fetch(PDO::FETCH_ASSOC);
        
        // Fallback: only if input is purely numeric digits, match personnel_id (avoids MySQL string coercion)
        if (!$personnel && ctype_digit((string)$rftag)) {
            $personnelQuery = $conn->prepare("SELECT p.personnel_id, p.biometric_id, p.RFTag_id, p.lname, p.fname, p.mname, p.suffix, p.do_id, p.shift_id, p.img 
                                              FROM personnels p 
                                              LEFT JOIN emp_status es ON es.empStat_id = p.empStat_id
                                              WHERE p.personnel_id = :pid 
                                                AND (es.status IS NULL OR TRIM(es.status) = 'Active' OR TRIM(es.status) = '')
                                                AND (p.separation_date IS NULL OR p.separation_date = '' OR p.separation_date = '  /  /    ' OR p.separation_date NOT REGEXP '[0-9]{4}')
                                              LIMIT 1");
            $personnelQuery->execute(['pid' => (int)$rftag]);
            $personnel = $personnelQuery->fetch(PDO::FETCH_ASSOC);
        }

        // Fallback: match personnel_id_code
        if (!$personnel) {
            $personnelQuery = $conn->prepare("SELECT p.personnel_id, p.biometric_id, p.RFTag_id, p.lname, p.fname, p.mname, p.suffix, p.do_id, p.shift_id, p.img 
                                              FROM personnels p 
                                              LEFT JOIN emp_status es ON es.empStat_id = p.empStat_id
                                              WHERE p.personnel_id_code = :pcode 
                                                AND (es.status IS NULL OR TRIM(es.status) = 'Active' OR TRIM(es.status) = '')
                                                AND (p.separation_date IS NULL OR p.separation_date = '' OR p.separation_date = '  /  /    ' OR p.separation_date NOT REGEXP '[0-9]{4}')
                                              LIMIT 1");
            $personnelQuery->execute(['pcode' => $rftag]);
            $personnel = $personnelQuery->fetch(PDO::FETCH_ASSOC);
        }
        
        if($personnel) {
            $biometricId = $personnel['biometric_id'] ?: $rftag; // Fallback to whatever tag they used
            $personnelId = (int)$personnel['personnel_id'];
            $rfTagId = $personnel['RFTag_id'] ?: $biometricId; // Ensure we have a string for RFTag_id
            $shiftId = (int)($personnel['shift_id'] ?? 0);
            $doId = (int)($personnel['do_id'] ?? 0);
            $isHealthOffice = dtrIsHealthOffice($conn, $doId);
            $isOpenTimeShift = dtrIsShiftingPersonnel($conn, $doId, $shiftId);

            // Serialize scans for the same person across kiosks and verify active state in 1 atomic query
            $conn->beginTransaction();
            $lockPersonnel = $conn->prepare("SELECT p.personnel_id FROM personnels p LEFT JOIN emp_status es ON es.empStat_id = p.empStat_id WHERE p.personnel_id = :pid AND (es.status IS NULL OR TRIM(es.status) = 'Active' OR TRIM(es.status) = '') AND (p.separation_date IS NULL OR p.separation_date = '' OR p.separation_date = '  /  /    ' OR p.separation_date NOT REGEXP '[0-9]{4}') FOR UPDATE");
            $lockPersonnel->execute(['pid' => $personnelId]);
            if (!$lockPersonnel->fetchColumn()) {
                $conn->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Personnel is no longer active.', 'sound' => 'invalid']);
                exit;
            }
            
            // An imported older punch or an empty placeholder must not hide the latest session.
            $bufferQuery = $conn->prepare("SELECT bio_id, time_in, time_out FROM bio_dtr
                WHERE personnel_id = :pid AND log_date = :ldate
                  AND (time_in > '00:00:00' OR time_out > '00:00:00')
                ORDER BY GREATEST(COALESCE(time_in, '00:00:00'), COALESCE(time_out, '00:00:00')) DESC, bio_id DESC
                LIMIT 1");
            $bufferQuery->execute(['pid' => $personnelId, 'ldate' => $currentDate]);
            $lastLog = $bufferQuery->fetch(PDO::FETCH_ASSOC);
            
            if ($lastLog) {
                $isStillOpenIn = (empty($lastLog['time_out']) || $lastLog['time_out'] === '00:00:00') && !empty($lastLog['time_in']) && $lastLog['time_in'] !== '00:00:00';
                $lastActionTime = $isStillOpenIn ? $lastLog['time_in'] : $lastLog['time_out'];
                $timeDiff = strtotime($currentTime) - strtotime($lastActionTime);
                if ($isOpenTimeShift && $isStillOpenIn && $timeDiff >= 0 && $timeDiff < DTR_SHIFT_REPEAT_SECONDS) {
                    $conn->rollBack();
                    $inFormatted = date('h:i A', strtotime($lastLog['time_in']));
                    echo json_encode(['status' => 'error', 'message' => '<span style="font-size: 0.65em; line-height: 1.2;">Already timed IN at ' . $inFormatted . '.<br>Please wait 10 mins to time OUT.</span>', 'sound' => 'invalid']);
                    exit;
                }
                if ($timeDiff >= 0 && $timeDiff < 60) {
                    $conn->rollBack();
                    echo json_encode(['status' => 'error', 'message' => '<span style="font-size: 0.65em; line-height: 1.2;">Scanned too recently. Please wait 1 min.</span>', 'sound' => 'invalid']);
                    exit;
                }
            }
            
            // Build list of all possible identifier tags for this person (RFTag_id, biometric_id, and scanned tag)
            $tagList = array_values(array_unique(array_filter([$personnel['RFTag_id'], $personnel['biometric_id'], $rftag])));
            $inPlaceholders = implode(',', array_fill(0, count($tagList), '?'));
            
            // Support both m/d/Y and Y-m-d formats when checking existing logs
            $dateMdy = date('m/d/Y', $scanTimestamp);
            $personnelLogDate = $dateMdy; // Preferred for new insertions
            $hour = (int)date('H', strtotime($currentTime));

            // Find if there's an open log in bio_dtr for today from the already-fetched lastLog
            $openLog = ($lastLog && (empty($lastLog['time_out']) || $lastLog['time_out'] === '00:00:00') && !empty($lastLog['time_in']) && $lastLog['time_in'] !== '00:00:00') ? $lastLog : null;
            $yesterdayDate = date('Y-m-d', strtotime($currentDate . ' -1 day'));
            $isClosingYesterdayOpenShift = false;

            // In health offices, the first afternoon scan can be the start of a new scheduled shift.
            $canClosePriorShift = $isHealthOffice ? $currentTime < '12:00:00' : $currentTime <= '13:00:00';
            if ($isOpenTimeShift && !$lastLog && $canClosePriorShift) {
                $yestStmt = $conn->prepare("SELECT bio_id, log_date, time_in, time_out FROM bio_dtr
                    WHERE personnel_id = :pid AND log_date = :ydate AND time_in > '00:00:00'
                    ORDER BY time_in DESC, bio_id DESC LIMIT 1");
                $yestStmt->execute(['pid' => $personnelId, 'ydate' => $yesterdayDate]);
                $yesterdayOpenLog = $yestStmt->fetch(PDO::FETCH_ASSOC);
                if ($yesterdayOpenLog) {
                    $yestInTs = strtotime($yesterdayDate . ' ' . $yesterdayOpenLog['time_in']);
                    $nowTs = strtotime($currentDate . ' ' . $currentTime);
                    $is24HourShift = dtrIs24HourShift($conn, $shiftId);
                    $previousOut = $yesterdayOpenLog['time_out'];
                    if (!empty($previousOut) && $previousOut !== '00:00:00') {
                        $previousOutTs = strtotime($currentDate . ' ' . $previousOut);
                        if ($nowTs >= $previousOutTs && $nowTs - $previousOutTs < DTR_SHIFT_REPEAT_SECONDS
                            && ($previousOut < $yesterdayOpenLog['time_in'] || $is24HourShift)
                            && dtrCanCloseOvernight($yesterdayOpenLog['time_in'], $previousOut, $previousOutTs - $yestInTs, $is24HourShift)) {
                            $conn->rollBack();
                            echo json_encode(['status' => 'error', 'message' => 'Already timed OUT. Scan again after 10 minutes to start a new shift.', 'sound' => 'invalid']);
                            exit;
                        }
                    } elseif (dtrCanCloseOvernight($yesterdayOpenLog['time_in'], $currentTime, $nowTs - $yestInTs, $is24HourShift)) {
                        $openLog = $yesterdayOpenLog;
                        $isClosingYesterdayOpenShift = true;
                        $personnelLogDate = date('m/d/Y', $yestInTs);
                    }
                }
            }

            $hasOpenBio = (bool)$openLog;
            $openHour = $hasOpenBio ? (int)date('H', strtotime($openLog['time_in'])) : null;
            $isOpenMorningBio = $hasOpenBio && ($openHour !== null && $openHour < 12);
            
            // Check existing flows in personnel_logs in a single fast query
            $dateTokens = array_values(array_unique([$currentDate, $dateMdy, date('n/j/Y', $scanTimestamp),
                date('n/d/Y', $scanTimestamp), date('m/j/Y', $scanTimestamp)]));
            $datePlaceholders = implode(',', array_fill(0, count($dateTokens), '?'));
            $stmt_flows = $conn->prepare("SELECT logFlow, logTime FROM personnel_logs
                WHERE RFTag_id IN ($inPlaceholders) AND logDate IN ($datePlaceholders)
                  AND logFlow IN ('AM IN', 'AM OUT', 'PM IN', 'PM OUT', 'OT IN', 'OT OUT')
                ORDER BY log_id DESC");
            $stmt_flows->execute(array_merge($tagList, $dateTokens));
            $latestPunch = [];
            foreach ($stmt_flows->fetchAll(PDO::FETCH_ASSOC) as $punch) {
                if (!dtrIsValidPunchTime($punch['logTime'])) {
                    continue;
                }
                $punchTime = date('H:i:s', strtotime($punch['logTime']));
                $punchFlow = $punch['logFlow'];
                if ($punchTime <= $currentTime && $punchTime > ($latestPunch[$punchFlow] ?? '')) {
                    $latestPunch[$punchFlow] = $punchTime;
                }
            }

            $has_am_in = isset($latestPunch['AM IN']) || $isOpenMorningBio;
            $has_pm_in = isset($latestPunch['PM IN']);
            $has_pm_out = isset($latestPunch['PM OUT']);

            if ($isHealthOffice && $has_pm_out) {
                // An orphan or manually entered PM OUT does not establish a completed biometric shift.
                $completedPmSession = $conn->prepare("SELECT 1 FROM bio_dtr
                    WHERE personnel_id = ? AND log_date = ? AND time_in > '00:00:00'
                        AND time_out > time_in AND (time_in >= '12:00:00' OR time_out >= '15:00:00') LIMIT 1");
                $completedPmSession->execute([$personnelId, $currentDate]);
                $has_pm_out = (bool)$completedPmSession->fetchColumn();
            }

            $has_open_ot = $has_pm_out && ($latestPunch['OT IN'] ?? '') > ($latestPunch['OT OUT'] ?? '');

            // Noon punches close a still-open morning session. A recorded AM OUT
            // or a completed morning biometric session permits a new PM arrival.
            $morningIn = $isOpenMorningBio ? $openLog['time_in'] : ($latestPunch['AM IN'] ?? '');
            $morningOut = $latestPunch['AM OUT'] ?? '';
            $completedMorningBio = $lastLog && $lastLog['time_in'] > '00:00:00'
                && $lastLog['time_in'] < '12:00:00' && $lastLog['time_out'] > $lastLog['time_in']
                && $lastLog['time_out'] < '15:00:00' && $lastLog['time_out'] <= $currentTime;
            $hasClosedMorning = $completedMorningBio || ($morningIn !== '' && $morningOut > $morningIn);
            $closesMorningAtLunch = $hour >= 12 && $hour < 15 && !$has_pm_in && !$has_open_ot
                && $morningIn !== '' && !$hasClosedMorning && ($isOpenMorningBio || !$hasOpenBio);
            $hasUnclosedPmIn = $has_pm_in && $latestPunch['PM IN'] > ($latestPunch['PM OUT'] ?? '');
            $canStartPmAfterMorning = $currentTime >= '12:30:00' && $hasClosedMorning
                && !$has_pm_in && !$has_pm_out && (!$hasOpenBio || $isOpenMorningBio);
            $beforeRegularPmReturn = !$isOpenTimeShift && $hour === 12 && $currentTime < '12:30:00'
                && $hasClosedMorning && !$has_pm_in && !$has_pm_out;

            $isFirstLateArrival = false;
            if (!$isOpenTimeShift && $hour >= 12 && !$hasOpenBio && !$has_am_in && !$has_pm_in) {
                // A late first punch can start an evening shift even for staff assigned to a regular office.
                $arrival = $conn->prepare("SELECT 1 FROM bio_dtr
                    WHERE personnel_id = ? AND log_date = ? AND time_in > '00:00:00' LIMIT 1");
                $arrival->execute([$personnelId, $currentDate]);
                $isFirstLateArrival = !$arrival->fetchColumn();
            }
            $flow = '';
            $personnelFlow = '';

            if ($isClosingYesterdayOpenShift) {
                $flow = 'OUT';
                $personnelFlow = 'PM OUT';
            } elseif ($closesMorningAtLunch) {
                $flow = 'OUT';
                $personnelFlow = 'AM OUT';
            } elseif ($hour >= 12 && !$has_open_ot && ($hasOpenBio ? $openHour >= 12 : $hasUnclosedPmIn)) {
                $flow = 'OUT';
                $personnelFlow = 'PM OUT';
            } elseif ($beforeRegularPmReturn) {
                $conn->rollBack();
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Already timed AM OUT. PM IN begins at 12:30 PM.',
                    'sound' => 'invalid',
                ]);
                exit;
            } elseif ($canStartPmAfterMorning) {
                $flow = 'IN';
                $personnelFlow = 'PM IN';
            } else if ($isOpenTimeShift) {
                if ($openLog) {
                    $flow = 'OUT';
                    if ($has_pm_out && $has_open_ot) {
                        $personnelFlow = 'OT OUT';
                    } else if ($openHour !== null && $openHour < 12 && $hour < 15) {
                        $personnelFlow = 'AM OUT';
                    } else {
                        $personnelFlow = 'PM OUT';
                    }
                } else {
                    $flow = 'IN';
                    if ($has_pm_out) {
                        $personnelFlow = 'OT IN';
                    } else {
                        $personnelFlow = ($hour < 12) ? 'AM IN' : 'PM IN';
                    }
                }
            } else if ($isFirstLateArrival) {
                $flow = 'IN';
                $personnelFlow = 'PM IN';
            } else if ($has_pm_out) {
                // Punches after regular PM OUT are overtime
                $flow = $has_open_ot ? 'OUT' : 'IN';
                $personnelFlow = ($flow == 'IN') ? 'OT IN' : 'OT OUT';
            } else if ($hour < 12) {
                // Morning (< 12:00 PM)
                if (!$has_am_in) {
                    $flow = 'IN';
                    $personnelFlow = 'AM IN';
                } else {
                    // Clocked in morning, now clocking out (undertime / early departure)
                    $flow = 'OUT';
                    $personnelFlow = 'AM OUT';
                }
            } else {
                $flow = $has_pm_in || ($hour >= 15 && !$hasClosedMorning) ? 'OUT' : 'IN';
                $personnelFlow = $flow === 'OUT' ? 'PM OUT' : 'PM IN';
            }

            if ($flow == 'OUT') {
                if ($openLog) {
                    // Update only the most recent open log and reset is_exported so the completed record is exported
                    $update = $conn->prepare("UPDATE bio_dtr SET time_out = :tout, is_exported = 0 WHERE bio_id = :bid");
                    $update->execute(['tout' => $currentTime, 'bid' => $openLog['bio_id']]);
                } else {
                    // Insert a new log with only time_out (missed IN)
                    $insertOut = $conn->prepare("INSERT INTO bio_dtr (personnel_id, biometric_id, log_date, time_in, time_out, is_exported) VALUES (:pid, :bid, :ldate, '00:00:00', :tout, 0)");
                    $insertOut->execute(['pid' => $personnelId, 'bid' => $biometricId, 'ldate' => $currentDate, 'tout' => $currentTime]);
                }
            } else {
                // flow == 'IN': Create a new IN log
                $insert = $conn->prepare("INSERT INTO bio_dtr (personnel_id, biometric_id, log_date, time_in, time_out, is_exported) VALUES (:pid, :bid, :ldate, :tin, '00:00:00', 0)");
                $insert->execute(['pid' => $personnelId, 'bid' => $biometricId, 'ldate' => $currentDate, 'tin' => $currentTime]);
            }
            
            // Sync to personnel_logs
            $logTimeFormatted = date('h:i:s a', strtotime($currentTime));
            $str_current_time = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", date("H:i:s", strtotime($currentTime)));
            sscanf($str_current_time, "%d:%d:%d", $hours, $minutes, $seconds);
            $logTimeSec = ($hours * 3600) + ($minutes * 60) + $seconds;
            
            $shouldInsert = true;
            $existingRegularLog = false;
            if (!$isHealthOffice && !$isClosingYesterdayOpenShift && !in_array($personnelFlow, ['OT IN', 'OT OUT'], true)) {
                $checkLog = $conn->prepare("SELECT COALESCE(remarks, '') AS remarks, logTime FROM personnel_logs
                    WHERE RFTag_id IN ($inPlaceholders) AND logDate IN ($datePlaceholders) AND logFlow = ?
                    ORDER BY (COALESCE(remarks, '') IN ('Updated', 'Inserted')) DESC, log_id DESC");
                $checkLog->execute(array_merge($tagList, $dateTokens, [$personnelFlow]));
                foreach ($checkLog->fetchAll(PDO::FETCH_ASSOC) as $previousPunch) {
                    if (dtrIsValidPunchTime($previousPunch['logTime'])) {
                        $existingRegularLog = $previousPunch;
                        break;
                    }
                }
            }
            if ($existingRegularLog) {
                if ($flow === 'IN' || in_array($existingRegularLog['remarks'], ['Updated', 'Inserted'], true)) {
                    $shouldInsert = false;
                } else {
                    $delStmt = $conn->prepare("DELETE FROM personnel_logs WHERE RFTag_id IN ($inPlaceholders) AND logDate IN ($datePlaceholders) AND logFlow = ? AND COALESCE(remarks, '') = '' AND COALESCE(travel_leave_code, '') = ''");
                    $delStmt->execute(array_merge($tagList, $dateTokens, [$personnelFlow]));
                }
            }
            
            if ($shouldInsert) {
                $img = $personnel['img'] ? $personnel['img'] : '';
                $insertPersonnel = $conn->prepare("INSERT INTO personnel_logs (RFTag_id, img, lname, fname, mname, suffix, do_id, shift_id, logDate, logTime, logTime_sec, late_status, logFlow, client_ip, remarks, captured_img, travel_leave_code, ref_log_id, is_exported) 
                    VALUES (:rftag, :img, :lname, :fname, :mname, :suffix, :doid, :shiftid, :ldate, :ltime, :ltimesec, 'off', :lflow, :ip, :remarks, '', '', 0, 0)");
                $insertPersonnel->execute([
                    'rftag' => $rfTagId,
                    'img' => $img,
                    'lname' => $personnel['lname'],
                    'fname' => $personnel['fname'],
                    'mname' => $personnel['mname'],
                    'suffix' => $personnel['suffix'],
                    'doid' => $personnel['do_id'],
                    'shiftid' => $personnel['shift_id'],
                    'ldate' => $personnelLogDate,
                    'ltime' => $logTimeFormatted,
                    'ltimesec' => $logTimeSec,
                    'lflow' => $personnelFlow,
                    'ip' => $ip,
                    'remarks' => $isClosingYesterdayOpenShift ? DTR_OVERNIGHT_OUT_REMARK : ''
                ]);
            }
            
            $overlayImg = !empty($personnel['img']) ? 'personnelImg/' . $personnel['img'] : 'personnelImg/default_img.jpg';
            $overlayName = strtoupper($personnel['lname']) . ', ' . $personnel['fname'];
            
            $conn->commit();
            echo json_encode([
                'status' => 'success',
                'flow' => $flow,
                'logFlow' => $personnelFlow,
                'sound' => 'valid',
                'img' => $overlayImg,
                'name' => $overlayName
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Personnel not found.', 'sound' => 'invalid']);
        }
    } catch(PDOException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $errMsg = 'Biometric DTR database error: ' . $e->getMessage();
        error_log($errMsg);
        @file_put_contents(__DIR__ . '/dtr_error.log', date('[Y-m-d H:i:s] ') . $errMsg . PHP_EOL, FILE_APPEND);
        echo json_encode(['status' => 'error', 'message' => 'Attendance could not be saved. Please contact the administrator.', 'sound' => 'invalid']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.', 'sound' => 'invalid']);
}
