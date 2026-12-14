<?php

function requireHrisAdministrator(PDO $conn): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $account = null;
    $id = $_SESSION['id'] ?? null;
    if ((is_int($id) || is_string($id)) && ctype_digit((string)$id) && (int)$id > 0) {
        $statement = $conn->prepare('SELECT username, access FROM useraccount WHERE user_id = ?');
        $statement->execute([(int)$id]);
        $account = $statement->fetch(PDO::FETCH_ASSOC);
    }

    if (!$account || !in_array($account['access'], ['Admin', 'Administrator'], true)) {
        http_response_code(403);
        exit('Administrator access required.');
    }

    return $account;
}

function hrisAdminFormToken(): string
{
    return $_SESSION['hris_admin_form_token'] ??= bin2hex(random_bytes(32));
}

function requireHrisAdminForm(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Submit this action from the administration page.');
    }

    $expected = $_SESSION['hris_admin_form_token'] ?? null;
    $submitted = $_POST['hris_admin_token'] ?? null;
    if (!is_string($expected) || !is_string($submitted) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('The form expired. Reopen the administration page and try again.');
    }
}
