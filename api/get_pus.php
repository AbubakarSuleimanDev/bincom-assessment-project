<?php
define('BINCOM_APP', true);
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$lga_id  = isset($_GET['lga_id']) ? (int)$_GET['lga_id'] : 0;
$ward_id = isset($_GET['ward_id']) ? (int)$_GET['ward_id'] : 0;

if ($lga_id <= 0 || $ward_id <= 0) {
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

$sql = "SELECT pu.uniqueid, pu.polling_unit_number, pu.polling_unit_name
        FROM polling_unit pu
        WHERE pu.lga_id = ?
          AND pu.ward_id = ?
          AND pu.polling_unit_name IS NOT NULL
          AND pu.polling_unit_name <> ''
        ORDER BY pu.polling_unit_name ASC, pu.uniqueid ASC";

$stmt = mysqli_prepare($conn, $sql);
$data = [];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ii', $lga_id, $ward_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $data[] = $row;
    }
    mysqli_stmt_close($stmt);
}

echo json_encode(['success' => true, 'data' => $data]);