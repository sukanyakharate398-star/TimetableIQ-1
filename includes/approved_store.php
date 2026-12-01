<?php

function approved_store_path(): string
{
    // Keep published schedules outside Apache's document root so the JSON store is never directly downloadable.
    $directory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'timetable-frontend-data';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('The private timetable storage directory could not be created.');
    }
    return $directory . DIRECTORY_SEPARATOR . 'approved-timetables.json';
}

function read_approved_store(): array
{
    $path = approved_store_path();
    $lock = fopen($path . '.lock', 'c+');
    if ($lock === false || !flock($lock, LOCK_SH)) {
        throw new RuntimeException('Approved timetable storage could not be locked for reading.');
    }

    try {
        if (!is_file($path)) {
            return [];
        }
        $contents = file_get_contents($path);
        $records = json_decode($contents === false ? '' : $contents, true);
        if (!is_array($records)) {
            throw new RuntimeException('Approved timetable storage contains invalid JSON.');
        }
        return $records;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function replace_approved_store(array $records): void
{
    $path = approved_store_path();
    $lock = fopen($path . '.lock', 'c+');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Approved timetable storage could not be locked for writing.');
    }

    try {
        $encoded = json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($encoded === false || file_put_contents($path, $encoded, LOCK_EX) === false) {
            throw new RuntimeException('Approved timetable data could not be saved.');
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
