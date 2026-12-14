<?php

/** Proclaimed dates are explicit so movable holidays only apply in the published year. */
function dtrProclaimedHoliday(string $isoDate): ?array
{
    $year = (int)substr($isoDate, 0, 4);
    $day = substr($isoDate, 5);

    // RA 6709, applicable to Hinoba-an, Negros Occidental.
    if ($year >= 1989 && $day === '11-05') {
        return ['event_title' => 'Cinco de Noviembre', 'act_type' => 'Special Non-Working Holiday'];
    }

    // Proclamations 1006 (s. 2025) and 1427 (s. 2026).
    $movable = [
        2026 => [
            '02-17' => ['Chinese New Year', 'Special Non-Working Holiday'],
            '04-02' => ['Maundy Thursday', 'Regular Holiday'],
            '04-03' => ['Good Friday', 'Regular Holiday'],
            '04-04' => ['Black Saturday', 'Special Non-Working Holiday'],
            '08-31' => ['National Heroes Day', 'Regular Holiday'],
            // Separately declared by Proclamations 1189 and 1264 (s. 2026).
            '03-20' => ["Eid'l Fitr", 'Regular Holiday'],
            '05-27' => ["Eid'l Adha", 'Regular Holiday'],
        ],
        2027 => [
            '02-06' => ['Chinese New Year', 'Special Non-Working Holiday'],
            '03-25' => ['Maundy Thursday', 'Regular Holiday'],
            '03-26' => ['Good Friday', 'Regular Holiday'],
            '03-27' => ['Black Saturday', 'Special Non-Working Holiday'],
            '08-30' => ['National Heroes Day', 'Regular Holiday'],
        ],
    ];
    if (!isset($movable[$year])) {
        return null;
    }
    $fixed = [
        '01-01' => ["New Year's Day", 'Regular Holiday'],
        '02-25' => ['EDSA People Power Revolution Anniversary', 'Special Working Holiday'],
        '04-09' => ['Araw ng Kagitingan', 'Regular Holiday'],
        '05-01' => ['Labor Day', 'Regular Holiday'],
        '06-12' => ['Independence Day', 'Regular Holiday'],
        '08-21' => ['Ninoy Aquino Day', 'Special Non-Working Holiday'],
        '11-01' => ["All Saints' Day", 'Special Non-Working Holiday'],
        '11-02' => ["All Souls' Day", 'Special Non-Working Holiday'],
        '11-30' => ['Bonifacio Day', 'Regular Holiday'],
        '12-08' => ['Feast of the Immaculate Conception', 'Special Non-Working Holiday'],
        '12-24' => ['Christmas Eve', 'Special Non-Working Holiday'],
        '12-25' => ['Christmas Day', 'Regular Holiday'],
        '12-30' => ['Rizal Day', 'Regular Holiday'],
        '12-31' => ['Last Day of the Year', 'Special Non-Working Holiday'],
    ];
    $event = $movable[$year][$day] ?? $fixed[$day] ?? null;
    return $event === null ? null : ['event_title' => $event[0], 'act_type' => $event[1]];
}

/** Use recurring statutory dates for years beyond the bundled proclamations. */
function dtrRecurringHoliday(DateTimeImmutable $date): ?array
{
    if ((int)$date->format('Y') < 2028) {
        return null;
    }

    $fixed = [
        '01-01' => ["New Year's Day", 'Regular Holiday'],
        '11-01' => ["All Saints' Day", 'Special Non-Working Holiday'],
        '12-08' => ['Feast of the Immaculate Conception', 'Special Non-Working Holiday'],
        '12-25' => ['Christmas Day', 'Regular Holiday'],
        '12-31' => ['Last Day of the Year', 'Special Non-Working Holiday'],
    ];
    $event = $fixed[$date->format('m-d')] ?? null;
    if ($date->format('m-N') === '08-1' && (int)$date->format('j') >= 25) {
        $event = ['National Heroes Day', 'Regular Holiday'];
    }
    return $event === null ? null : ['event_title' => $event[0], 'act_type' => $event[1]];
}

/** Resolve holiday entries once per calendar month, including stored local declarations. */
function dtrHolidayForDate(PDO $conn, string $isoDate): ?array
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $isoDate);
    if (!$date || $date->format('Y-m-d') !== $isoDate) {
        return null;
    }
    // Proclaimed dates take precedence over a conflicting calendar entry for the same date.
    $proclaimed = dtrProclaimedHoliday($isoDate);
    if ($proclaimed !== null) {
        return $proclaimed;
    }

    static $months = [];
    $key = spl_object_id($conn) . ':' . $date->format('Y-m');
    if (!isset($months[$key])) {
        $statement = $conn->prepare('SELECT completeDate, event_title, act_type, status FROM activity_calendar
            WHERE completeDate BETWEEN ? AND ? ORDER BY activity_id DESC');
        $statement->execute([$date->format('Y-m-01'), $date->format('Y-m-t')]);
        $types = [
            'legal holiday' => 'Regular Holiday',
            'regular holiday' => 'Regular Holiday',
            'special non working' => 'Special Non-Working Holiday',
            'special non working day' => 'Special Non-Working Holiday',
            'special non working holiday' => 'Special Non-Working Holiday',
            'non working holiday' => 'Special Non-Working Holiday',
            'special working day' => 'Special Working Holiday',
            'special working holiday' => 'Special Working Holiday',
        ];
        $holidays = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $type = trim(preg_replace('/[\s()\-–—]+/u', ' ', strtolower(trim((string)$row['act_type']))));
            $status = strtolower(trim((string)$row['status']));
            $kind = $types[$type] ?? ($status === 'non-working holiday' ? 'Special Non-Working Holiday' : null);
            if ($kind === null) {
                continue;
            }
            if ($status === 'add as working day') {
                $kind = 'Special Working Holiday';
            }
            $day = $row['completeDate'];
            $event = ['event_title' => trim((string)$row['event_title']), 'act_type' => $kind];
            if (!isset($holidays[$day]) || (dtrIsNonWorkingHoliday($event) && !dtrIsNonWorkingHoliday($holidays[$day]))) {
                $holidays[$day] = $event;
            }
        }
        $months[$key] = ['connection' => $conn, 'holidays' => $holidays];
    }
    return $months[$key]['holidays'][$isoDate] ?? dtrRecurringHoliday($date);
}

function dtrIsNonWorkingHoliday(?array $holiday): bool
{
    return in_array($holiday['act_type'] ?? null, ['Regular Holiday', 'Special Non-Working Holiday'], true);
}

function dtrHolidayLabel(array $holiday): string
{
    $label = [
        'Regular Holiday' => 'REGULAR HOLIDAY',
        'Special Non-Working Holiday' => 'SPECIAL NON-WORKING HOLIDAY',
        'Special Working Holiday' => 'SPECIAL WORKING DAY',
    ][$holiday['act_type']];
    return $holiday['event_title'] === '' ? $label : $label . ' — ' . $holiday['event_title'];
}

function dtrHolidayMarker(string $label): string
{
    return '<span data-dtr-holiday="1" style="display: inline-block; color: #14532d; background-color: #dcfce7;'
        . ' border-radius: 3px; padding: 1px 4px; font-weight: bold; white-space: normal;">'
        . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
}

function dtrHolidayLabelsForMonth(PDO $conn, int $year, int $month): array
{
    if (!checkdate($month, 1, $year)) {
        return [];
    }
    $date = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $end = $date->modify('last day of this month');
    $labels = [];
    for (; $date <= $end; $date = $date->modify('+1 day')) {
        $holiday = dtrHolidayForDate($conn, $date->format('Y-m-d'));
        if ($holiday !== null) {
            $labels[] = $date->format('M j') . ' — ' . dtrHolidayLabel($holiday);
        }
    }
    return $labels;
}
