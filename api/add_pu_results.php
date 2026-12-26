<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BINCOM_APP', true);
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php#q3');
    exit;
}

// CSRF check
$posted_token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['csrf_token'] ?? '';
if ($session_token === '' || !hash_equals($session_token, $posted_token)) {
    $_SESSION['flash_error'] = 'Invalid security token. Please refresh and try again.';
    header('Location: ../index.php#q3');
    exit;
}

$pu_id = trim($_POST['polling_unit_uniqueid'] ?? '');
$entered_by = trim($_POST['entered_by_user'] ?? '');
$scores = $_POST['scores'] ?? [];

if ($pu_id === '' || $entered_by === '' || !is_array($scores)) {
    $_SESSION['flash_error'] = 'Please complete the polling unit selection and officer name.';
    header('Location: ../index.php#q3');
    exit;
}

// Validate polling unit exists and is valid
$check_sql = "SELECT uniqueid FROM polling_unit
              WHERE uniqueid = ? AND lga_id > 0 AND polling_unit_name IS NOT NULL AND polling_unit_name <> ''
              LIMIT 1";
$stmt_c = mysqli_prepare($conn, $check_sql);
$valid_pu = false;

if ($stmt_c) {
    mysqli_stmt_bind_param($stmt_c, 's', $pu_id);
    mysqli_stmt_execute($stmt_c);
    $res_c = mysqli_stmt_get_result($stmt_c);
    if (mysqli_fetch_assoc($res_c)) {
        $valid_pu = true;
    }
    mysqli_stmt_close($stmt_c);
}

if (!$valid_pu) {
    $_SESSION['flash_error'] = 'The selected polling unit is invalid.';
    header('Location: ../index.php#q3');
    exit;
}

$allowed_parties = get_party_abbreviations();
$clean_scores = [];
$has_non_zero = false;

foreach ($allowed_parties as $party) {
    $raw = $scores[$party] ?? '';
    if ($raw === '' || $raw === null) {
        $raw = '0';
    }
    if (!ctype_digit((string)$raw)) {
        $_SESSION['flash_error'] = "Invalid score for party {$party}. Scores must be non-negative whole numbers.";
        header('Location: ../index.php#q3');
        exit;
    }
    $val = (int)$raw;
    if ($val < 0) {
        $_SESSION['flash_error'] = "Negative score not allowed for party {$party}.";
        header('Location: ../index.php#q3');
        exit;
    }
    $clean_scores[$party] = $val;
    if ($val > 0) {
        $has_non_zero = true;
    }
}

if (!$has_non_zero) {
    $_SESSION['flash_error'] = 'At least one party must have a score greater than 0.';
    header('Location: ../index.php#q3');
    exit;
}

$ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$date_entered = date('Y-m-d H:i:s');

$insert_sql = "INSERT INTO announced_pu_results
               (polling_unit_uniqueid, party_abbreviation, party_score, entered_by_user, date_entered, user_ip_address)
               VALUES (?, ?, ?, ?, ?, ?)";

$stmt_ins = mysqli_prepare($conn, $insert_sql);
if (!$stmt_ins) {
    $_SESSION['flash_error'] = 'Database error: could not prepare insert.';
    header('Location: ../index.php#q3');
    exit;
}

mysqli_begin_transaction($conn);
$ok = true;

try {
    foreach ($clean_scores as $party => $score) {
        mysqli_stmt_bind_param($stmt_ins, 'ssisss', $pu_id, $party, $score, $entered_by, $date_entered, $ip_address);
        if (!mysqli_stmt_execute($stmt_ins)) {
            $ok = false;
            break;
        }
    }
    mysqli_stmt_close($stmt_ins);

    if ($ok) {
        mysqli_commit($conn);
        $_SESSION['flash_success'] = "Result sheet recorded for polling unit #{$pu_id}.";
        // Redirect to Q1 with PU preselected
        header('Location: ../index.php?view_pu=' . urlencode($pu_id) . '#q1');
        exit;
    } else {
        mysqli_rollback($conn);
        $_SESSION['flash_error'] = 'Could not save all party scores. Transaction rolled back.';
        header('Location: ../index.php#q3');
        exit;
    }
} catch (Throwable $e) {
    mysqli_rollback($conn);
    if ($stmt_ins) {
        mysqli_stmt_close($stmt_ins);
    }
    $_SESSION['flash_error'] = 'Unexpected error while saving results.';
    header('Location: ../index.php#q3');
    exit;
}