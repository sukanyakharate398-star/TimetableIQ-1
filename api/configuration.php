<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin(true);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    send_json(200, ['configuration' => $_SESSION['configuration'] ?? null]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    send_json(405, ['error' => 'Method not allowed.']);
}

$configuration = read_json_body();
$departments = ['CSE', 'CSD', 'AIML', 'ECE', 'EEE', 'ME', 'CIVIL', 'BASIC SCIENCE'];
$department = $configuration['department'] ?? '';
$semester = $configuration['semester'] ?? '';
$semesterNumber = (int) preg_replace('/\D+/', '', (string) $semester);
$allowedSemesters = $department === 'BASIC SCIENCE' ? [1, 2] : [3, 4, 5, 6, 7, 8];

if (!in_array($department, $departments, true) || !in_array($semesterNumber, $allowedSemesters, true)) {
    send_json(422, ['error' => 'Select a valid department and semester.']);
}
if (!preg_match('/^20\d{2}-\d{2}$/', (string) ($configuration['academicYear'] ?? ''))) {
    send_json(422, ['error' => 'Select a valid academic year.']);
}
if (empty($configuration['divisions']) || !is_array($configuration['divisions'])) {
    send_json(422, ['error' => 'Add at least one division.']);
}
if (empty($configuration['subjects']) || !is_array($configuration['subjects'])) {
    send_json(422, ['error' => 'Add at least one subject.']);
}
if (empty($configuration['batches']) || !is_array($configuration['batches']) ||
    count($configuration['batches']) > 10) {
    send_json(422, ['error' => 'Add between one and ten batches.']);
}

$divisionCount = count($configuration['divisions']);
$batchNames = [];
$assignedDivisions = [];
foreach ($configuration['batches'] as $index => $batch) {
    if (!is_array($batch)) {
        send_json(422, ['error' => 'A batch entry is malformed.']);
    }
    $name = trim((string) ($batch['batchName'] ?? ''));
    $startingUsn = trim((string) ($batch['startingUsn'] ?? ''));
    $endingUsn = trim((string) ($batch['endingUsn'] ?? ''));
    $divisionIndex = filter_var($batch['divisionIndex'] ?? null, FILTER_VALIDATE_INT);
    if ($name === '' || $startingUsn === '' || $endingUsn === '' ||
        $divisionIndex === false || $divisionIndex < 0 || $divisionIndex >= $divisionCount) {
        send_json(422, ['error' => 'Every batch needs a name, division, starting USN and ending USN.']);
    }
    $nameKey = strtolower($name);
    if (isset($batchNames[$nameKey])) {
        send_json(422, ['error' => 'Batch names must be unique.']);
    }
    $batchNames[$nameKey] = true;
    $assignedDivisions[$divisionIndex] = true;
    $configuration['batches'][$index] = [
        'batchName' => $name,
        'startingUsn' => $startingUsn,
        'endingUsn' => $endingUsn,
        'divisionIndex' => $divisionIndex,
    ];
}
if (count($assignedDivisions) !== $divisionCount) {
    send_json(422, ['error' => 'Assign at least one batch to every division.']);
}

$_SESSION['configuration'] = $configuration;
send_json(200, ['saved' => true]);
