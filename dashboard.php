<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css?v=2">
</head>
<body>
    <header class="topbar">
        <div>
            <p class="eyebrow">AGMR CET, Varur</p>
            <h1>Admin Dashboard</h1>
        </div>
        <nav class="top-actions" aria-label="Administrator navigation">
            <a class="home-link" href="index.php">Back to Home</a>
            <a class="home-link" href="logout.php">Log Out</a>
        </nav>
    </header>

    <form id="dashboard-form" class="dashboard-content" novalidate>
        <section class="panel">
            <h2>Department, Semester and Academic Year</h2>
            <div class="form-grid">
                <div class="field">
                    <label for="department">Department</label>
                    <select id="department" required>
                        <option value="">Select Department</option>
                        <?php
                        // PROGRAMMER INPUT: Add new department codes here when the college introduces departments.
                        foreach (['CSE', 'CSD', 'AIML', 'ECE', 'EEE', 'ME', 'CIVIL', 'BASIC SCIENCE'] as $department):
                        ?>
                            <option value="<?php echo htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($department, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="semester">Semester</label>
                    <select id="semester" required>
                        <option value="">Select Department First</option>
                    </select>
                </div>
                <div class="field">
                    <label for="academic-year">Academic Year</label>
                    <select id="academic-year" required></select>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2>Number of Divisions</h2>
            <div class="field count-field">
                <label for="division-count">Number of Divisions</label>
                <select id="division-count" required>
                    <?php for ($count = 1; $count <= 10; $count++): ?>
                        <option value="<?php echo $count; ?>"><?php echo $count; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div id="division-fields" class="dynamic-grid"></div>
        </section>

        <section class="panel">
            <div class="section-heading">
                <h2>Subject Details</h2>
                <button id="add-subject" class="add-button" type="button">Add Subject (+)</button>
            </div>
            <p class="section-note">Subjects are entered once and shared across all configured divisions.</p>
            <div id="subject-fields" class="subject-list"></div>
            <p id="subject-message" class="form-message" role="status" aria-live="polite"></p>
        </section>

        <section class="panel">
            <h2>Number of Labs and Lab Names</h2>
            <div class="field count-field">
                <label for="lab-count">Number of Labs</label>
                <select id="lab-count" required>
                    <?php for ($count = 0; $count <= 10; $count++): ?>
                        <option value="<?php echo $count; ?>"><?php echo $count; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div id="lab-fields" class="dynamic-grid"></div>
        </section>

        <section class="panel">
            <h2>Batch Details</h2>
            <div class="field count-field">
                <label for="batch-count">Number of Batches</label>
                <input id="batch-count" type="number" min="1" max="10" step="1" value="1" required>
            </div>
            <div id="batch-fields" class="batch-grid"></div>
            <div class="table-scroll batch-summary-scroll">
                <table id="batch-summary" class="batch-list"></table>
            </div>
        </section>

        <p id="dashboard-message" class="form-message" role="alert" aria-live="polite"></p>
        <div class="form-actions">
            <button class="submit-button" type="submit">Save and Continue to Timetable Review</button>
        </div>
    </form>
    <script src="js/dashboard.js?v=4"></script>
</body>
</html>
