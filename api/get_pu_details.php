<?php
define('BINCOM_APP', true);
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$pu_id = isset($_GET['uniqueid']) ? trim($_GET['uniqueid']) : '';
if ($pu_id === '') {
    echo json_encode(['success' => false, 'message' => 'Missing polling unit ID.']);
    exit;
}

// Fetch PU metadata + LGA name + results
$meta_sql = "SELECT pu.uniqueid, pu.polling_unit_number, pu.polling_unit_name,
                    pu.ward_id, pu.lga_id, l.lga_name
             FROM polling_unit pu
             LEFT JOIN lga l ON l.lga_id = pu.lga_id
             WHERE pu.uniqueid = ?
             LIMIT 1";

$stmt = mysqli_prepare($conn, $meta_sql);
$meta = null;

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $pu_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $meta = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

if (!$meta) {
    echo json_encode(['success' => false, 'message' => 'Polling unit not found.']);
    exit;
}

$res_sql = "SELECT result_id, party_abbreviation, party_score,
                   entered_by_user, date_entered
            FROM announced_pu_results
            WHERE polling_unit_uniqueid = ?
            ORDER BY date_entered ASC, result_id ASC";

$stmt2 = mysqli_prepare($conn, $res_sql);
$rows = [];

if ($stmt2) {
    mysqli_stmt_bind_param($stmt2, 's', $pu_id);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);
    while ($row = mysqli_fetch_assoc($res2)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt2);
}

echo json_encode([
    'success' => true,
    'meta'    => $meta,
    'results' => $rows
]);