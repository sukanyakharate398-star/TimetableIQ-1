<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/approved_store.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $records = read_approved_store();
        $records = array_values(array_filter($records, static function ($record) {
            return is_array($record) && ($record['status'] ?? '') === 'approved';
        }));
        foreach (['department', 'semester', 'academicYear', 'division'] as $filter) {
            if (!isset($_GET[$filter]) || $_GET[$filter] === '') {
                continue;
            }
            $value = (string) $_GET[$filter];
            $records = array_values(array_filter($records, static function ($record) use ($filter, $value) {
                if ($filter === 'division') {
                    return in_array($value, $record['divisions'] ?? [], true);
                }
                return (string) ($record[$filter] ?? '') === $value;
            }));
        }
        send_json(200, ['timetables' => $records]);
    } catch (RuntimeException $exception) {
        send_json(500, ['error' => $exception->getMessage()]);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    send_json(405, ['error' => 'Method not allowed.']);
}

require_admin(true);
$timetable = read_json_body();
$departments = ['CSE', 'CSD', 'AIML', 'ECE', 'EEE', 'ME', 'CIVIL', 'BASIC SCIENCE'];
$configuration = $_SESSION['configuration'] ?? null;

if (!is_array($configuration) ||
    ($timetable['department'] ?? '') !== ($configuration['department'] ?? null) ||
    ($timetable['semester'] ?? '') !== ($configuration['semester'] ?? null) ||
    ($timetable['academicYear'] ?? '') !== ($configuration['academicYear'] ?? null)) {
    send_json(409, ['error' => 'The timetable does not match the saved administrator configuration.']);
}

if (!in_array($timetable['department'] ?? '', $departments, true) ||
    ($timetable['status'] ?? '') !== 'draft' ||
    ($timetable['days'] ?? null) !== ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] ||
    !is_array($timetable['columns'] ?? null) ||
    !is_array($timetable['divisions'] ?? null) ||
    !is_array($timetable['divisionDetails'] ?? null) ||
    !is_array($timetable['batches'] ?? null) ||
    !is_array($timetable['subjects'] ?? null) ||
    !is_array($timetable['timetableByDivision'] ?? null) ||
    empty($timetable['subjects']) || empty($timetable['divisionDetails']) ||
    empty($timetable['batches']) || empty($timetable['timetableByDivision'])) {
    send_json(422, ['error' => 'The timetable draft is incomplete and cannot be approved.']);
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$expectedColumns = [
    ['label' => 'Period 1', 'time' => '9:30 AM - 10:30 AM', 'kind' => 'teaching', 'index' => 0],
    ['label' => 'Period 2', 'time' => '10:30 AM - 11:30 AM', 'kind' => 'teaching', 'index' => 1],
    ['label' => 'Short Break', 'time' => '11:30 AM - 11:45 AM', 'kind' => 'break', 'index' => 2],
    ['label' => 'Period 3', 'time' => '11:45 AM - 12:45 PM', 'kind' => 'teaching', 'index' => 3],
    ['label' => 'Period 4', 'time' => '12:45 PM - 1:30 PM', 'kind' => 'teaching', 'index' => 4],
    ['label' => 'Lunch Break', 'time' => '1:30 PM - 2:15 PM', 'kind' => 'lunch', 'index' => 5],
    ['label' => 'Period 5', 'time' => '2:15 PM - 3:15 PM', 'kind' => 'teaching', 'index' => 6],
    ['label' => 'Period 6', 'time' => '3:15 PM - 4:15 PM', 'kind' => 'teaching', 'index' => 7],
];
$configuredDivisions = array_values($configuration['divisions'] ?? []);
$configuredSubjects = array_values($configuration['subjects'] ?? []);
$configuredBatches = array_values($configuration['batches'] ?? []);
foreach ($configuredBatches as $index => &$batch) {
    if (!is_array($batch)) {
        send_json(422, ['error' => 'A configured batch is malformed.']);
    }
    $batch['batchName'] = trim((string) ($batch['batchName'] ?? 'B' . ($index + 1)));
    $batch['divisionIndex'] = isset($batch['divisionIndex']) ? (int) $batch['divisionIndex'] : 0;
}
unset($batch);

if ($timetable['columns'] !== $expectedColumns ||
    count($timetable['divisionDetails']) !== count($configuredDivisions) ||
    count($timetable['batches']) !== count($configuredBatches) ||
    count($timetable['subjects']) !== count($configuredSubjects) ||
    count($timetable['timetableByDivision']) !== count($configuredDivisions) ||
    $timetable['divisions'] !== array_column($configuredDivisions, 'name')) {
    send_json(422, ['error' => 'The draft does not match the saved configuration or fixed schedule.']);
}

foreach ($configuredDivisions as $index => $division) {
    if (($timetable['divisionDetails'][$index]['name'] ?? '') !== ($division['name'] ?? '') ||
        ($timetable['divisionDetails'][$index]['classroom'] ?? '') !== ($division['classroom'] ?? '')) {
        send_json(422, ['error' => 'The draft division details do not match the saved configuration.']);
    }
}
foreach ($configuredSubjects as $index => $subject) {
    foreach (['name', 'code', 'faculty', 'periodsPerWeek', 'durationHours'] as $key) {
        if ((string) ($timetable['subjects'][$index][$key] ?? '') !== (string) ($subject[$key] ?? '')) {
            send_json(422, ['error' => 'The draft subject details do not match the saved configuration.']);
        }
    }
}

$assignedDivisions = [];
foreach ($configuredBatches as $index => $configuredBatch) {
    $batch = $timetable['batches'][$index] ?? null;
    if (!is_array($batch) ||
        trim((string) ($batch['batchName'] ?? '')) !== $configuredBatch['batchName'] ||
        trim((string) ($batch['startingUsn'] ?? '')) !== trim((string) ($configuredBatch['startingUsn'] ?? '')) ||
        trim((string) ($batch['endingUsn'] ?? '')) !== trim((string) ($configuredBatch['endingUsn'] ?? '')) ||
        (int) ($batch['divisionIndex'] ?? -1) !== $configuredBatch['divisionIndex'] ||
        $configuredBatch['batchName'] === '' ||
        $configuredBatch['divisionIndex'] < 0 ||
        $configuredBatch['divisionIndex'] >= count($configuredDivisions)) {
        send_json(422, ['error' => 'The draft batch details do not match the saved configuration.']);
    }
    $assignedDivisions[$configuredBatch['divisionIndex']] = true;
}
if (count($assignedDivisions) !== count($configuredDivisions)) {
    send_json(422, ['error' => 'Assign at least one batch to every division.']);
}

$divisionGrids = [];
foreach ($configuredDivisions as $index => $division) {
    $name = (string) ($division['name'] ?? '');
    $classroom = (string) ($division['classroom'] ?? '');
    if ($name === '' || $classroom === '' ||
        !isset($timetable['timetableByDivision'][$name]) ||
        !is_array($timetable['timetableByDivision'][$name])) {
        send_json(422, ['error' => 'A division timetable grid is missing or malformed.']);
    }
    $divisionGrids[$name] = ['index' => $index, 'classroom' => $classroom];
}

$sessionOccurrences = [];
$sessionMetadata = [];
$facultySlots = [];
$labSlots = [];
$roomSlots = [];
foreach ($divisionGrids as $divisionName => $divisionInfo) {
    $grid = $timetable['timetableByDivision'][$divisionName];
    foreach ($days as $day) {
        $cells = $grid[$day] ?? null;
        if (!is_array($cells) || count($cells) !== 8 ||
            ($cells[2]['kind'] ?? '') !== 'break' || ($cells[5]['kind'] ?? '') !== 'lunch') {
            send_json(422, ['error' => 'A timetable grid does not match the fixed daily schedule.']);
        }
        foreach ($cells as $columnIndex => $entry) {
            if ($columnIndex === 2 || $columnIndex === 5 || $entry === null) {
                continue;
            }
            if (!is_array($entry) || empty($entry['sessionId']) || empty($entry['faculty']) ||
                empty($entry['subjectName']) || empty($entry['subjectCode'])) {
                send_json(422, ['error' => 'A timetable allocation is incomplete.']);
            }
            $sessionId = (string) $entry['sessionId'];
            $subjectId = (string) ($entry['subjectId'] ?? '');
            $subjectIndex = filter_var(str_replace('subject-', '', $subjectId), FILTER_VALIDATE_INT);
            $subject = $subjectIndex !== false ? ($configuredSubjects[$subjectIndex] ?? null) : null;
            $kind = (string) ($entry['kind'] ?? '');
            $duration = (int) ($entry['durationHours'] ?? 0);
            if (!is_array($subject) ||
                !in_array($kind, ['theory', 'practical'], true) ||
                ($kind === 'theory' && $duration !== 1) ||
                ($kind === 'practical' && $duration !== 2) ||
                $duration !== (int) ($subject['durationHours'] ?? 0) ||
                (string) $entry['faculty'] !== (string) ($subject['faculty'] ?? '') ||
                (string) $entry['subjectName'] !== (string) ($subject['name'] ?? '') ||
                (string) $entry['subjectCode'] !== (string) ($subject['code'] ?? '')) {
                send_json(422, ['error' => 'A timetable allocation does not match its configured subject.']);
            }

            $laboratory = (string) ($entry['laboratory'] ?? '');
            $metadata = implode('|', [$subjectId, strtolower((string) $entry['faculty']), $kind, $duration, $laboratory]);
            if (isset($sessionMetadata[$sessionId]) && $sessionMetadata[$sessionId] !== $metadata) {
                send_json(422, ['error' => 'A timetable session identifier was reused inconsistently.']);
            }
            $sessionMetadata[$sessionId] = $metadata;
            $occurrenceKey = $divisionName . '|' . $day . '|' . $columnIndex;
            $sessionOccurrences[$sessionId][$occurrenceKey] = [
                $divisionName, $divisionInfo['index'], $day, $columnIndex, $entry
            ];

            $facultyKey = $day . '|' . $columnIndex . '|' . strtolower((string) $entry['faculty']);
            if (isset($facultySlots[$facultyKey]) && $facultySlots[$facultyKey] !== $sessionId) {
                send_json(422, ['error' => 'A faculty member is assigned to overlapping timetable sessions.']);
            }
            $facultySlots[$facultyKey] = $sessionId;

            if ($kind === 'theory') {
                if ($laboratory !== '') {
                    send_json(422, ['error' => 'A theory allocation contains unexpected laboratory details.']);
                }
                $roomKey = $day . '|' . $columnIndex . '|' . strtolower($divisionInfo['classroom']);
                if (isset($roomSlots[$roomKey]) && $roomSlots[$roomKey] !== $sessionId) {
                    send_json(422, ['error' => 'A classroom is assigned to overlapping sessions.']);
                }
                $roomSlots[$roomKey] = $sessionId;
            } else {
                $knownLabs = array_column($configuration['laboratories'] ?? [], 'name');
                if ($laboratory === '' || !in_array($laboratory, $knownLabs, true)) {
                    send_json(422, ['error' => 'A practical allocation is missing a configured laboratory.']);
                }
                $labKey = $day . '|' . $columnIndex . '|' . strtolower($laboratory);
                if (isset($labSlots[$labKey]) && $labSlots[$labKey] !== $sessionId) {
                    send_json(422, ['error' => 'A laboratory is assigned to overlapping sessions.']);
                }
                $labSlots[$labKey] = $sessionId;
            }
        }
    }
}

foreach ($sessionOccurrences as $occurrenceMap) {
    $occurrences = array_values($occurrenceMap);
    $entry = $occurrences[0][4];
    if ((int) ($entry['durationHours'] ?? 1) === 1) {
        if (count($occurrences) !== 1) {
            send_json(422, ['error' => 'A one-hour subject occupies more than one period.']);
        }
        continue;
    }
    if (count($occurrences) !== 2 ||
        $occurrences[0][0] !== $occurrences[1][0] ||
        $occurrences[0][1] !== $occurrences[1][1] ||
        $occurrences[0][2] !== $occurrences[1][2] ||
        !in_array([$occurrences[0][3], $occurrences[1][3]], [[0, 1], [1, 0], [6, 7], [7, 6]], true) ||
        empty($entry['laboratory'])) {
        send_json(422, ['error' => 'A practical session must occupy one valid consecutive two-hour lab block.']);
    }
}

foreach ($divisionGrids as $divisionName => $divisionInfo) {
    $seen = [];
    foreach ($days as $day) {
        foreach ($timetable['timetableByDivision'][$divisionName][$day] as $columnIndex => $entry) {
            if ($columnIndex === 2 || $columnIndex === 5 || !is_array($entry) ||
                empty($entry['sessionId']) || isset($seen[$entry['sessionId']])) {
                continue;
            }
            $seen[$entry['sessionId']] = (string) ($entry['subjectId'] ?? '');
        }
    }
    foreach ($configuredSubjects as $subjectIndex => $subject) {
        $requiredPeriods = (int) ($subject['periodsPerWeek'] ?? 0);
        $duration = (int) ($subject['durationHours'] ?? 0);
        if ($requiredPeriods < 1 || !in_array($duration, [1, 2], true) || $requiredPeriods % $duration !== 0) {
            send_json(422, ['error' => 'A subject has an invalid weekly period count or duration.']);
        }
        $actualSessions = count(array_filter(
            $seen,
            static function ($subjectId) use ($subjectIndex) {
                return $subjectId === 'subject-' . $subjectIndex;
            }
        ));
        if ($actualSessions !== (int) ($requiredPeriods / $duration)) {
            send_json(422, ['error' => 'The weekly session count does not match the configured subject requirement.']);
        }
    }
}

try {
    $records = read_approved_store();
    $keyMatches = static function ($record) use ($timetable) {
        return ($record['department'] ?? '') === $timetable['department'] &&
            ($record['semester'] ?? '') === $timetable['semester'] &&
            ($record['academicYear'] ?? '') === $timetable['academicYear'];
    };
    foreach ($records as &$record) {
        if ($keyMatches($record)) {
            $record['status'] = 'superseded';
        }
    }
    unset($record);
    $timetable['status'] = 'approved';
    $timetable['approvedAt'] = gmdate(DATE_ATOM);
    $timetable['id'] = bin2hex(random_bytes(12));
    $records[] = $timetable;
    replace_approved_store($records);
    send_json(200, ['approved' => true, 'id' => $timetable['id']]);
} catch (RuntimeException $exception) {
    send_json(500, ['error' => $exception->getMessage()]);
}
