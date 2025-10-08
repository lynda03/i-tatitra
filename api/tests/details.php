<?php
header("Content-Type: application/json");
$id = $_GET["id"] ?? 1;
echo json_encode([
    "success" => true,
    "test_run" => [
        "id" => $id,
        "suite_name" => "authentication",
        "status" => "passed",
        "duration" => 2.5,
        "tests_passed" => 5,
        "tests_failed" => 0
    ]
]);
?>
