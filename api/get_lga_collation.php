<?php
define('BINCOM_APP', true);
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$lga_id = isset($_GET['lga_id']) ? (int)$_GET['lga_id'] : 0;
if ($lga_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid LGA.']);
    exit;
}

// Get LGA name
$lga_name = '';
$stmt_l = mysqli_prepare($conn, "SELECT lga_name FROM lga WHERE lga_id = ? LIMIT 1");
if ($stmt_l) {
    mysqli_stmt_bind_param($stmt_l, 'i', $lga_id);
    mysqli_stmt_execute($stmt_l);
    $r = mysqli_stmt_get_result($stmt_l);
    $row = mysqli_fetch_assoc($r);
    if ($row) {
        $lga_name = $row['lga_name'];
    }
    mysqli_stmt_close($stmt_l);
}

// PRIMARY: Sum from announced_pu_results joined to polling_unit
$sql = "SELECT apr.party_abbreviation,
               SUM(apr.party_score) AS total_score,
               COUNT(DISTINCT pu.uniqueid) AS pu_count
        FROM announced_pu_results apr
        INNER JOIN polling_unit pu
            ON apr.polling_unit_uniqueid = pu.uniqueid
        WHERE pu.lga_id = ?
        GROUP BY apr.party_abbreviation
        ORDER BY apr.party_abbreviation ASC";

$stmt = mysqli_prepare($conn, $sql);
$primary = [];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $lga_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $primary[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// SECONDARY: Announced LGA results for audit comparison only
$sql2 = "SELECT party_abbreviation, party_score
         FROM announced_lga_results
         WHERE CAST(lga_name AS UNSIGNED) = ?
         ORDER BY party_abbreviation ASC";

$stmt2 = mysqli_prepare($conn, $sql2);
$audit = [];

if ($stmt2) {
    mysqli_stmt_bind_param($stmt2, 'i', $lga_id);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);
    while ($row = mysqli_fetch_assoc($res2)) {
        $audit[] = $row;
    }
    mysqli_stmt_close($stmt2);
}

echo json_encode([
    'success' => true,
    'lga_name' => $lga_name,
    'primary' => $primary,
    'audit' => $audit
]);