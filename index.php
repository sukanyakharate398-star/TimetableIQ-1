<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Automated Timetable Generation System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="hero">
        <a class="admin-login" href="login.php">Admin Login</a>
        <div class="hero-content">
            <p class="college-name">AGMR College of Engineering and Technology, Varur</p>
            <h1>Welcome to Our<br><span>Automated Timetable</span><br>Generation System</h1>
            <div class="hero-line"></div>
            <p>Simplifying academic scheduling through automated timetable generation. Manage subjects, faculty, classrooms and academic schedules efficiently.</p>
        </div>
        <div class="hero-image">
            <img src="college.jpg" alt="AGMR College campus">
        </div>
    </header>

    <main>
        <section class="about">
            <h2>About Our System</h2>
            <p class="subtitle">Smart Academic Scheduling and Management</p>
            <p class="about-description">The Automated Timetable Generation System is designed to simplify timetable preparation in educational institutions. It organizes academic information and supports efficient, conflict-free academic scheduling.</p>

            <div class="features">
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">▤</div>
                    <h3>Academic Management</h3>
                    <p>Manage departments, semesters, divisions and academic information easily.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">▦</div>
                    <h3>Timetable Generation</h3>
                    <p>Generate organized weekly timetables using predefined scheduling rules.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">✓</div>
                    <h3>Conflict Detection</h3>
                    <p>Prevent faculty, classroom and scheduling conflicts automatically.</p>
                </article>
            </div>
        </section>

        <section class="home-departments">
            <div class="department-heading">
                <h2>Explore Our Departments</h2>
                <p>View approved timetables published for each department</p>
            </div>
            <div class="department-cards">
                <?php
                $homeDepartments = [
                    'CSE' => 'Computer Science and Engineering',
                    'CSD' => 'Computer Science and Design',
                    'AIML' => 'Artificial Intelligence and Machine Learning',
                    'ECE' => 'Electronics and Communication Engineering',
                    'EEE' => 'Electrical and Electronics Engineering',
                    'ME' => 'Mechanical Engineering',
                    'CIVIL' => 'Civil Engineering',
                    'BASIC SCIENCE' => 'Basic Science',
                ];
                foreach ($homeDepartments as $code => $name):
                ?>
                    <article class="home-department-card">
                        <p><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></p>
                        <h3><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h3>
                    </article>
                <?php endforeach; ?>
            </div>
            <a class="explore-button" href="departments.php">Explore Departments</a>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 Automated Timetable Generation System. All Rights Reserved.</p>
    </footer>
</body>
</html>
