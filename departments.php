<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments | Automated Timetable</title>
    <link rel="stylesheet" href="css/departments.css?v=4">
</head>
<body>
    <header class="page-header">
        <a class="home-link" href="index.php">Home</a>
        <p class="eyebrow">AGMR CET, Varur</p>
        <h1>Explore Our Departments</h1>
        <p>Choose a department and semester to view its approved timetable.</p>
    </header>

    <main>
        <section class="department-grid" aria-label="Departments">
            <?php
            // PROGRAMMER INPUT: Keep this list aligned with the dashboard department options.
            $departments = ['CSE', 'CSD', 'AIML', 'ECE', 'EEE', 'ME', 'CIVIL', 'BASIC SCIENCE'];
            foreach ($departments as $department):
            ?>
                <button class="department-card" type="button" data-department="<?php echo htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>
        </section>

        <section class="timetable-browser" aria-label="Approved timetable filters">
            <div class="filter-grid">
                <div class="field">
                    <label for="department-filter">Department</label>
                    <select id="department-filter">
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?php echo htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="semester-filter">Semester</label>
                    <select id="semester-filter" disabled><option value="">Select Department First</option></select>
                </div>
                <div class="field">
                    <label for="year-filter">Academic Year</label>
                    <select id="year-filter" disabled><option value="">Select Academic Year</option></select>
                </div>
                <div class="field">
                    <label for="division-filter">Division</label>
                    <select id="division-filter" disabled><option value="">Select Division</option></select>
                </div>
            </div>
            <p id="student-message" class="student-message" role="status" aria-live="polite">Select a department to continue.</p>
            <div id="approved-timetables"></div>
        </section>
    </main>
    <footer><p>Only administrator-approved timetables are displayed.</p></footer>
    <script src="js/departments.js?v=4"></script>
</body>
</html>
