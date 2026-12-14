<?php
// Older installations have a free-text salary. Newer ones store separate amounts.
function serviceSalaryFields(array $columns): array
{
    $fields = array_values(array_intersect(['monthly_salary', 'annual_salary', 'salary'], $columns));
    if (!$fields) {
        throw new RuntimeException('Service record salary columns are unavailable.');
    }
    return $fields;
}

function serviceSalaryColumns(PDO $conn): array
{
    return serviceSalaryFields($conn->query('SHOW COLUMNS FROM service_record')->fetchAll(PDO::FETCH_COLUMN));
}

function serviceSalaryInputs(array $fields, array $row = []): void
{
    foreach ($fields as $field) {
        $label = ucwords(str_replace('_', ' ', $field));
        $value = htmlspecialchars((string)($row[$field] ?? ''), ENT_QUOTES, 'UTF-8');
        $attributes = $field === 'salary' ? 'type="text"' : 'type="number" min="0" step="0.001" max="99999999999.999"';
        echo "<label class=\"d-block\">$label<input class=\"form-control\" name=\"$field\" value=\"$value\" $attributes></label>";
    }
}

function serviceSalaryValues(array $fields, array $post): array
{
    $values = [];
    foreach ($fields as $field) {
        if (!isset($post[$field]) || !is_string($post[$field])) {
            http_response_code(400);
            exit('Salary fields have changed. Reload the service record and try again.');
        }
        $value = trim($post[$field]);
        if ($field !== 'salary') {
            if ($value === '') {
                $value = '0';
            }
            if (!preg_match('/^\d{1,11}(?:\.\d{1,3})?$/D', $value)) {
                http_response_code(400);
                exit('Enter a non-negative salary with up to three decimal places.');
            }
        }
        $values[] = $value;
    }
    return $values;
}

function serviceSalaryHtml(array $row): string
{
    $parts = [];
    foreach (['monthly_salary' => 'month', 'annual_salary' => 'year'] as $field => $period) {
        $amount = $row[$field] ?? null;
        if (is_numeric($amount) && $amount > 0) {
            $digits = preg_match('/\.\d{2}[1-9]$/', (string)$amount) ? 3 : 2;
            $parts[] = number_format((float)$amount, $digits) . ' / ' . $period;
        }
    }
    if ($parts) {
        return implode('<br>', $parts);
    }
    $legacy = trim((string)($row['salary'] ?? ''));
    return $legacy === '' ? '&mdash;' : htmlspecialchars($legacy, ENT_QUOTES, 'UTF-8');
}

function serviceRecordMonthlySalary(PDO $conn, $personnelId): float
{
    $stmt = $conn->prepare('SELECT * FROM service_record WHERE personnel_id = ? ORDER BY sr_id DESC LIMIT 1');
    $stmt->execute([$personnelId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (($row['monthly_salary'] ?? 0) > 0) {
        return (float)$row['monthly_salary'];
    }
    if (($row['annual_salary'] ?? 0) > 0) {
        return (float)$row['annual_salary'] / 12;
    }
    $legacy = (string)($row['salary'] ?? '');
    $amount = (float)preg_replace('/[^0-9.]/', '', $legacy);
    return preg_match('~annum|/pa~i', $legacy) ? $amount / 12 : $amount;
}
