<?php
// Shared by the personnel report builder, print view and spreadsheet.
function reportEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function reportOptions(PDO $conn): array
{
    $available = array_flip($conn->query('SHOW COLUMNS FROM personnels')->fetchAll(PDO::FETCH_COLUMN));
    $sections = [
        'Personal information' => [
            'fullname' => 'Full name', 'personnel_id_code' => 'Employee ID', 'sex' => 'Sex',
            'age' => 'Age', 'dob' => 'Date of birth', 'pob' => 'Place of birth',
            'civil_status' => 'Civil status', 'address' => 'Home address',
            'contact' => 'Contact number', 'email' => 'Email',
        ],
        'Employment' => [
            'department' => 'Department / office', 'designation' => 'Designation',
            'emp_status' => 'Employment status', 'date_hired' => 'Date hired',
            'separation_date' => 'Separation date', 'plantilla_num' => 'Plantilla item no.',
            'eligibility' => 'Eligibility',
        ],
        'Compensation' => [
            'sal_grade' => 'Salary grade / step', 'sal_level' => 'Salary level',
            'monthly_salary' => 'Monthly salary', 'daily_rate' => 'Daily rate',
        ],
        'Government IDs' => [
            'tin' => 'TIN', 'gsis' => 'GSIS no.', 'pagibig' => 'Pag-IBIG no.', 'philhealth' => 'PhilHealth no.',
        ],
    ];
    $extra = [
        'position_level' => 'CSC position level', 'position_classification' => 'Position classification',
        'date_orig_appointment' => 'Original appointment', 'date_last_promotion' => 'Last promotion',
        'auth_annual_salary' => 'Authorized annual salary', 'actual_annual_salary' => 'Actual annual salary',
        'pay_grade' => 'Pay grade', 'job_grade' => 'Job grade', 'availed_cs_eligibility' => 'CS eligibility used',
        'highest_educ_first_appt' => 'Education at first appointment', 'previous_jocosc6' => 'Previous JOCOSC6',
        'plantilla_remarks' => 'Plantilla remarks', 'is_pwd' => 'PWD', 'is_indigenous' => 'Indigenous',
    ];
    $extra = array_intersect_key($extra, $available);
    if ($extra) {
        $sections['Additional plantilla fields'] = $extra;
    }
    $fields = [
        'fullname' => "CONCAT_WS(' ', CONCAT_WS(', ', p.lname, p.fname), NULLIF(NULLIF(TRIM(p.mname), '-'), ''), NULLIF(NULLIF(TRIM(p.suffix), '-'), ''))",
        'dob' => "CONCAT(p.bdMM, '/', p.bdDD, '/', p.bdYYYY)",
        'pob' => 'p.birth_place', 'civil_status' => 'p.marital_status', 'contact' => 'p.personal_pnum',
        'department' => 'd.dept_office_name', 'designation' => 'des.des_name', 'emp_status' => 'e.emp_stat_name',
        'date_hired' => 'p.appointment_date', 'sal_grade' => "CONCAT_WS(' / ', p.sal_grade, p.sal_step)",
        'daily_rate' => 'p.rate_per_day', 'tin' => 'p.tin_num', 'gsis' => 'p.gsis_num',
        'pagibig' => 'p.pagibig_num', 'philhealth' => 'p.philHealth_num',
    ];
    foreach ($sections as $section => $items) {
        foreach ($items as $key => $label) {
            if (isset($fields[$key]) || isset($available[$key])) {
                $fields[$key] ??= 'p.' . $key;
            } else {
                unset($sections[$section][$key]);
            }
        }
    }
    $labels = array_merge(...array_values($sections));
    $departments = $conn->query('SELECT do_id, dept_office_name FROM dept_offices ORDER BY dept_office_name')->fetchAll(PDO::FETCH_KEY_PAIR);
    $statuses = $conn->query('SELECT empStat_id, emp_stat_name FROM emp_status ORDER BY emp_stat_name')->fetchAll(PDO::FETCH_KEY_PAIR);
    $groups = ['mixed' => 'Alphabetical', 'department' => 'Department', 'emp_status' => 'Employment status'];
    if (isset($extra['position_level'])) {
        $groups['position_level'] = 'CSC position level';
    }
    $dates = ['auto' => 'Automatic'] + array_intersect_key($labels, array_flip([
        'date_hired','separation_date','dob','date_orig_appointment','date_last_promotion',
    ]));
    $filters = [
        'filter_status' => ['Employment status', ['all' => 'All statuses'] + $statuses],
        'filter_dept' => ['Department / office', ['all' => 'All departments'] + $departments],
        'filter_gender' => ['Sex', ['all' => 'All', 'Male' => 'Male', 'Female' => 'Female']],
        'status_filter' => ['Personnel', ['active' => 'Active only', 'separated' => 'Separated / retired', 'all' => 'Active and separated']],
        'group_by' => ['Group by', $groups],
        'date_field' => ['Filter dates by', $dates],
    ];
    $presets = [
        'Basic HR profile' => ['sex','age','dob','address','contact','department','designation','emp_status','date_hired'],
        'Birthday & TIN' => ['dob','tin'],
        'Birthday, TIN & office' => ['dob','tin','department','designation','emp_status'],
        'Plantilla' => array_merge(['sex','dob','department','designation','emp_status','plantilla_num','date_hired','sal_grade','monthly_salary','eligibility'], array_keys($extra)),
        'Compensation' => ['department','designation','emp_status','sal_grade','sal_level','monthly_salary','daily_rate','auth_annual_salary','actual_annual_salary'],
    ];
    return compact('sections','labels','fields','filters','presets','departments');
}

function reportDate($value): ?string
{
    $value = trim((string)$value);
    if (!preg_match('~^(\d{1,4})[/-](\d{1,2})[/-](\d{1,4})$~', $value, $m)) {
        return null;
    }
    [$year, $month, $day] = strlen($m[1]) === 4 ? [$m[1],$m[2],$m[3]] : [$m[3],$m[1],$m[2]];
    return strlen($year) === 4 && checkdate((int)$month, (int)$day, (int)$year)
        ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
}

function reportSelection(array $options, array $input): array
{
    // Support the grouping values posted by the old MOH_BIO form.
    $old = $input['group_by'] ?? '';
    if ($old === 'male_only' || $old === 'female_only') {
        $input['filter_gender'] = $old === 'male_only' ? 'Male' : 'Female';
        $input['group_by'] = 'mixed';
    } elseif ($old === 'alphabetical' || $old === 'employment_status') {
        $input['group_by'] = $old === 'alphabetical' ? 'mixed' : 'emp_status';
    }
    $state = [];
    foreach ($options['filters'] as $name => [$label, $choices]) {
        $value = $input[$name] ?? array_key_first($choices);
        if (!is_string($value) || !isset($choices[$value])) {
            throw new InvalidArgumentException("Choose a valid $label.");
        }
        $state[$name] = $value;
    }
    foreach (['date_from','date_to'] as $key) {
        $value = $input[$key] ?? '';
        if (!is_string($value) || ($value !== '' && reportDate($value) !== $value)) {
            throw new InvalidArgumentException('Check the report dates.');
        }
        $state[$key] = $value;
    }
    if ($state['date_to'] && $state['date_from'] > $state['date_to']) {
        throw new InvalidArgumentException('The end date must be on or after the start date.');
    }
    $cols = $input['cols'] ?? ['department','designation','emp_status'];
    if (!is_array($cols) || array_filter($cols, fn($item) => !is_string($item) || !isset($options['labels'][$item]))) {
        throw new InvalidArgumentException('Choose available personnel columns.');
    }
    $state['cols'] = array_intersect_key($options['labels'], array_flip(array_merge(['fullname'], $cols)));
    return $state;
}

function reportRows(PDO $conn, array $options, array $state): array
{
    $group = $state['group_by'];
    $date = $state['date_field'];
    if ($date === 'auto') {
        $date = $state['status_filter'] === 'separated' ? 'separation_date' : 'date_hired';
    }
    $needed = $state['cols'] + ['separation_date' => true, $date => true];
    if (isset($needed['age'])) $needed['dob'] = true;
    if ($group !== 'mixed') $needed[$group] = true;
    $select = ['e.status AS employment_scope'];
    foreach ($needed as $key => $_) {
        $select[] = $options['fields'][$key] . " AS \x60$key\x60";
    }
    $sql = 'SELECT ' . implode(', ', $select) . ' FROM personnels p
        LEFT JOIN dept_offices d ON p.do_id = d.do_id
        LEFT JOIN designation des ON p.des_id = des.des_id
        LEFT JOIN emp_status e ON p.empStat_id = e.empStat_id WHERE 1=1';
    $params = [];
    foreach (['filter_status'=>'p.empStat_id','filter_dept'=>'p.do_id','filter_gender'=>'p.sex'] as $filter=>$column) {
        if ($state[$filter] !== 'all') {
            $sql .= " AND $column = ?";
            $params[] = $state[$filter];
        }
    }
    $stmt = $conn->prepare($sql . ' ORDER BY p.lname, p.fname, p.mname, p.personnel_id');
    $stmt->execute($params);
    $groups = [];
    $today = new DateTimeImmutable('today');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $scope = strtolower(trim((string)$row['employment_scope']));
        $separated = ($scope !== '' && $scope !== 'active') || reportDate($row['separation_date']) !== null;
        if (($state['status_filter'] === 'active' && $separated) || ($state['status_filter'] === 'separated' && !$separated)) continue;
        $when = reportDate($row[$date]);
        if (($state['date_from'] || $state['date_to']) &&
            (!$when || $when < $state['date_from'] || ($state['date_to'] && $when > $state['date_to']))) continue;
        if (isset($needed['age']) && ($birth = reportDate($row['dob'])) && $birth <= $today->format('Y-m-d')) {
            $row['age'] = $today->diff(new DateTimeImmutable($birth))->y;
        }
        foreach (['dob','date_hired','separation_date','date_orig_appointment','date_last_promotion'] as $key) {
            if (isset($row[$key]) && !reportDate($row[$key])) $row[$key] = '';
        }
        $title = $group === 'mixed' ? '' : (trim((string)$row[$group]) ?: 'Unassigned');
        $groups[$title][] = array_intersect_key($row, $state['cols']);
    }
    ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
    return $groups;
}
