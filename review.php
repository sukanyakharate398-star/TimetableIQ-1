<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timetable Review | Automated Timetable</title>
    <link rel="stylesheet" href="css/review.css?v=4">
</head>
<body>
    <main class="review-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Admin Timetable Review</p>
                <h1>Generate and Review Timetable</h1>
            </div>
            <nav aria-label="Administrator navigation">
                <a href="dashboard.php">Edit Configuration</a>
                <a href="logout.php">Log Out</a>
            </nav>
        </header>

        <section class="panel">
            <h2>Configuration Summary</h2>
            <dl id="configuration-summary" class="configuration-summary"></dl>
            <p class="status-note">Generated timetables remain drafts until explicitly approved.</p>
        </section>

        <p id="review-message" class="form-message" role="status" aria-live="polite"></p>
        <button id="generate-timetable" class="primary-button" type="button">Generate Timetable</button>

        <section id="preview-section" class="panel" hidden>
            <div class="section-heading">
                <div>
                    <h2>Timetable Draft Preview</h2>
                    <p id="preview-subtitle"></p>
                </div>
                <div class="review-actions">
                    <button id="regenerate-timetable" class="secondary-button" type="button">Regenerate Timetable</button>
                    <button id="approve-timetable" class="primary-button" type="button">Approve Timetable</button>
                </div>
            </div>
            <p class="draft-label">Draft — not yet published</p>
            <div id="timetable-preview"></div>
            <section class="details-section">
                <h3>Subject and Faculty Details</h3>
                <div class="table-scroll" id="subject-summary"></div>
            </section>
            <section class="details-section">
                <h3>Batch Details</h3>
                <div class="table-scroll" id="batch-summary"></div>
            </section>
            <p id="approval-message" class="success-message" role="status" aria-live="polite"></p>
        </section>
    </main>
    <script src="js/review.js?v=5"></script>
</body>
</html>
