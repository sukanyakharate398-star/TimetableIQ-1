# Automated Timetable Frontend and Demo Flow

## Active pages

- `index.php` - homepage and navigation.
- `login.php` - single-admin password form and PHP session login.
- `dashboard.php` - department, semester, year, divisions, subject/faculty details, labs, and named batch details.
- `review.php` - timetable generation, draft review, regeneration, and approval.
- `departments.php` - public department, semester, academic-year, and division selectors, with approved timetable downloads.

The legacy `.html` entry points redirect to the corresponding PHP pages so they do not expose old dashboard or generator forms.

## Data and access

There is no MySQL connection or database configuration in the existing project. Administrator configuration is kept in the PHP session. Approved schedules are stored as JSON outside the web document root in `timetable-frontend-data/`, allowing the public department page and export endpoint to read approved schedules without exposing drafts. The folder is created on first use and must be writable by the PHP process. PDF, `.xlsx`, and CSV downloads are generated from approved records only.

The demonstration password is defined in `login.php`. Replace it with password-hash verification before production use.

## Scheduling rules

Fixed working days and timings are defined in `js/review.js`. Practical sessions are scheduled before theory and occupy two consecutive periods; only Periods 1+2 and Periods 5+6 satisfy exactly two hours without crossing a break. The constraint search uses most-constrained-first selection, forward checking, spread-first placement, and backtracking. Faculty, division, classroom, and laboratory conflicts remain hard constraints. Theory sessions are first distributed so each subject appears at most once per division per day; repeated same-day sessions are allowed only in the fallback pass. The PHP approval endpoint verifies the saved configuration and final schedule shape before publishing.

Draft and approved timetable grids use days as rows and teaching periods as columns. Each division has exactly one grid; the number of batches does not multiply periods, practical sessions, faculty workload, or timetable records. Batch entries contain a name, starting and ending USN, and the index of their associated division. The admin review and student views display timetable, subject/faculty, and batch details in that order. Older approved JSON records with per-batch grids remain readable: the first grid for each division is displayed as its shared timetable, and legacy batch names receive a safe `Batch N` fallback. Faculty Type is not part of subject configuration.

Department options are listed in `dashboard.php` and `departments.php`; keep those lists synchronized when adding departments. Academic years are generated in `js/dashboard.js`.
