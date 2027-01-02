<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FF6B35">
    <title>Examiner Guide - Kenya EduHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="includes/shell.css">
    <style>
        body.examiner-help-page { font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 14px; }
        .examiner-guide { width: min(1120px, 100%); margin: 0 auto; }
        .guide-title { margin: 0 0 6px; color: #202124; font-size: 26px; font-weight: 500; }
        .guide-lead { max-width: 820px; margin: 0 0 22px; color: #5f6368; line-height: 1.6; }
        .guide-layout { display: grid; grid-template-columns: minmax(205px, 250px) minmax(0, 1fr); align-items: start; gap: 18px; }
        .guide-nav, .guide-card, .guide-section {
            border: 1px solid #dadce0;
            border-radius: 12px;
            background: #F0F4F9;
        }
        .guide-nav { position: sticky; top: 82px; padding: 16px; }
        .guide-nav-title { margin: 0 0 10px; color: #202124; font-size: 14px; font-weight: 600; }
        .guide-nav a { display: block; padding: 8px 10px; border-radius: 8px; color: #3c4043; text-decoration: none; }
        .guide-nav a:hover, .guide-nav a:focus-visible { background: #e8eaed; color: #202124; }
        .guide-content { min-width: 0; display: grid; gap: 16px; }
        .guide-section { padding: 20px; scroll-margin-top: 84px; }
        .guide-section h2 { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; color: #202124; font-size: 19px; font-weight: 500; }
        .guide-section h2 i { width: 22px; color: #5f6368; text-align: center; }
        .guide-section h3 { margin: 18px 0 7px; color: #3c4043; font-size: 15px; font-weight: 600; }
        .guide-section p { margin: 0 0 10px; color: #5f6368; line-height: 1.6; }
        .guide-section p:last-child { margin-bottom: 0; }
        .guide-section ul, .guide-section ol { margin: 8px 0 0; padding-left: 22px; color: #3c4043; }
        .guide-section li { margin: 6px 0; padding-left: 2px; line-height: 1.55; }
        .guide-links { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .guide-link { display: inline-flex; align-items: center; gap: 8px; min-height: 36px; padding: 7px 12px; border: 1px solid #dadce0; border-radius: 18px; color: #1a73e8; font-weight: 500; text-decoration: none; }
        .guide-link:hover, .guide-link:focus-visible { background: #e8eaed; color: #174ea6; }
        .guide-callout { margin-top: 12px; padding: 12px 14px; border-left: 3px solid #ff6b35; border-radius: 0 8px 8px 0; background: #e8eaed; color: #3c4043; line-height: 1.55; }
        .guide-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
        .guide-card { padding: 14px; }
        .guide-card h3 { margin: 0 0 6px; color: #202124; font-size: 15px; }
        .guide-card p { margin: 0; font-size: 13px; }
        .guide-card a { display: inline-block; margin-top: 9px; color: #1a73e8; font-weight: 500; text-decoration: none; }
        .guide-card a:hover { text-decoration: underline; }
        .guide-step-list { counter-reset: guide-step; list-style: none; padding: 0 !important; }
        .guide-step-list li { position: relative; min-height: 36px; margin: 10px 0; padding-left: 44px; }
        .guide-step-list li::before { counter-increment: guide-step; content: counter(guide-step); position: absolute; top: 0; left: 0; width: 30px; height: 30px; display: grid; place-items: center; border: 1px solid #dadce0; border-radius: 50%; color: #3c4043; font-weight: 600; }
        .guide-contact { color: #1a73e8; font-weight: 500; text-decoration: none; }
        .guide-contact:hover { text-decoration: underline; }
        @media (max-width: 760px) {
            .guide-layout { grid-template-columns: 1fr; }
            .guide-nav { position: static; }
            .guide-nav-links { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px; }
        }
        @media (max-width: 480px) {
            .guide-title { font-size: 23px; }
            .guide-section { padding: 16px; }
            .guide-cards { grid-template-columns: 1fr; }
            .guide-nav-links { grid-template-columns: 1fr; }
            body.examiner-help-page .kenya-eduhub-footer-unique-2026 .kenya-eduhub-footer-text-unique-2026 { flex-direction: row !important; flex-wrap: nowrap !important; justify-content: center; gap: 2px !important; white-space: nowrap; font-size: clamp(9px, 2.6vw, 12px); }
        }
    </style>
</head>
<body class="examiner-help-page">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="examiner-guide">
                <h1 class="guide-title">Examiner Support Guide</h1>
                <p class="guide-lead">Use this guide to find your way around the examiner portal, review examination information, and understand which records you can update. The portal is limited to the school assigned to your examiner account.</p>

                <div class="guide-layout">
                    <nav class="guide-nav" aria-label="Guide contents">
                        <p class="guide-nav-title">In this guide</p>
                        <div class="guide-nav-links">
                            <a href="#navigation">Portal pages</a>
                            <a href="#workflow">Results workflow</a>
                            <a href="#examination">Examination tools</a>
                            <a href="#school-records">School records</a>
                            <a href="#messages">Messages and alerts</a>
                            <a href="#troubleshooting">Troubleshooting</a>
                        </div>
                    </nav>

                    <div class="guide-content">
                        <section class="guide-section" id="navigation">
                            <h2><i class="fas fa-compass" aria-hidden="true"></i>Find a page</h2>
                            <p>Open the menu button to show or hide the sidebar. The sidebar groups the portal by examination work and school information. On a phone, open the menu to see the same links.</p>
                            <div class="guide-cards">
                                <article class="guide-card">
                                    <h3>Dashboard</h3>
                                    <p>See school-wide examination summaries, attendance totals, quick links, and recent completed result sessions.</p>
                                    <a href="dashboard">Open Dashboard <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                                </article>
                                <article class="guide-card">
                                    <h3>Subjects and Exam Types</h3>
                                    <p>Maintain the subjects and subject categories used by the school, and define exam labels such as CAT, Mid Term, or End Term.</p>
                                    <a href="subjects">Open Subjects</a> · <a href="exam-types">Open Exam Types</a>
                                </article>
                                <article class="guide-card">
                                    <h3>Grading and Results</h3>
                                    <p>Review grading scales and aggregate points, then load student results by the examination filters.</p>
                                    <a href="grading">Open Grading</a> · <a href="results">Open Results</a>
                                </article>
                                <article class="guide-card">
                                    <h3>Performance</h3>
                                    <p>Compare saved subject marks by student, class, stream, subject, term, and year. Export the filtered records as CSV.</p>
                                    <a href="performance">Open Performance</a>
                                </article>
                            </div>
                        </section>

                        <section class="guide-section" id="workflow">
                            <h2><i class="fas fa-list-check" aria-hidden="true"></i>Suggested examination workflow</h2>
                            <ol class="guide-step-list">
                                <li><strong>Confirm the academic period.</strong> Check Calendar for the current school status and the school’s year and term dates.</li>
                                <li><strong>Check the setup.</strong> Confirm the needed subjects, exam type, and grading scales before reviewing marks.</li>
                                <li><strong>Choose the result filters.</strong> In Results, select the class, stream, term, year, and exam type. Choose “All” where you do not need to narrow the list.</li>
                                <li><strong>Load and review.</strong> Click <em>Load Results</em>. Check the displayed student and subject records against the selected filters.</li>
                                <li><strong>Use the available follow-up.</strong> Export data from Performance when you need a CSV. Results also provides a separate action for sending the loaded results by SMS.</li>
                            </ol>
                            <div class="guide-callout"><strong>Check the selected year and term first.</strong> An empty result list can mean that no matching marks have been saved for that combination, or that one of the filters is too narrow.</div>
                        </section>

                        <section class="guide-section" id="examination">
                            <h2><i class="fas fa-graduation-cap" aria-hidden="true"></i>Examination tools</h2>
                            <h3>Subjects</h3>
                            <p>Use Subjects to manage subject categories and subject records. Search by subject name or code, use the filters to narrow the list, and use Export to download the current subject list. Add, edit, and delete controls change the school’s setup, so check the selected record before confirming a change.</p>
                            <h3>Exam Types</h3>
                            <p>Create and maintain the labels used to identify assessments. Keep labels clear and consistent so exam results can be found under the same exam type later.</p>
                            <h3>Grading System</h3>
                            <p>Review the score ranges, grade names, descriptions, and points configured for each subject. The page also manages aggregate point distributions. Verify the subject and score boundaries carefully when editing or deleting grading scales.</p>
                            <h3>Results and Performance</h3>
                            <p>Results is for loading result records with class, stream, term, year, and exam type filters. Performance provides searchable mark records, additional subject and student filters, and CSV export. Use the selected year and term shown in each result when comparing historical records.</p>
                            <div class="guide-links">
                                <a class="guide-link" href="subjects"><i class="fas fa-book" aria-hidden="true"></i>Subjects</a>
                                <a class="guide-link" href="exam-types"><i class="fas fa-clipboard-list" aria-hidden="true"></i>Exam Types</a>
                                <a class="guide-link" href="grading"><i class="fas fa-chart-bar" aria-hidden="true"></i>Grading</a>
                                <a class="guide-link" href="results"><i class="fas fa-award" aria-hidden="true"></i>Results</a>
                                <a class="guide-link" href="performance"><i class="fas fa-chart-line" aria-hidden="true"></i>Performance</a>
                            </div>
                        </section>

                        <section class="guide-section" id="school-records">
                            <h2><i class="fas fa-school" aria-hidden="true"></i>School records</h2>
                            <p>These pages help you check the school context around examination records. Students, Classes, Streams, Attendance, Timetable, and Calendar are marked view-only in this portal; use the school portal or ask the school administrator when a source record needs to be changed.</p>
                            <ul>
                                <li><strong>Students:</strong> search by student name or admission number and filter the visible student list by the available student fields. Export the list as CSV.</li>
                                <li><strong>Classes and Streams:</strong> search and filter the school’s class and stream lists, then export them when needed.</li>
                                <li><strong>Attendance:</strong> filter attendance by student, class, stream, year, term, and date range. Filters submit when changed.</li>
                                <li><strong>Timetable:</strong> review available timetables and their year and term context.</li>
                                <li><strong>Calendar:</strong> review the current school status, term dates, and holidays.</li>
                            </ul>
                            <div class="guide-links">
                                <a class="guide-link" href="students">Students</a>
                                <a class="guide-link" href="classes">Classes</a>
                                <a class="guide-link" href="streams">Streams</a>
                                <a class="guide-link" href="attendance">Attendance</a>
                                <a class="guide-link" href="timetable">Timetable</a>
                                <a class="guide-link" href="calendar">Calendar</a>
                            </div>
                        </section>

                        <section class="guide-section" id="messages">
                            <h2><i class="fas fa-bell" aria-hidden="true"></i>Messages and alerts</h2>
                            <p>The bell in the header links to Messages. A number on the bell means education messages are unread. Open Messages to read the notices; reading them updates the status for your examiner account only. The examiner inbox is limited to education updates and does not show financial messages or custom school messages.</p>
                            <p>Messages are read-only in this portal. If an education notice appears to be missing, check that it relates to your assigned school and is not a financial or custom message.</p>
                            <div class="guide-links"><a class="guide-link" href="messages"><i class="fas fa-inbox" aria-hidden="true"></i>Open Messages</a></div>
                        </section>

                        <section class="guide-section" id="troubleshooting">
                            <h2><i class="fas fa-circle-question" aria-hidden="true"></i>Troubleshooting and account help</h2>
                            <ul>
                                <li><strong>No results appear:</strong> check the year, term, exam type, class, and stream. Clear filters that are not needed and load results again.</li>
                                <li><strong>A subject or class is missing:</strong> confirm the school setup and selected filters. If the source record is absent or incorrect, contact the school administrator.</li>
                                <li><strong>A list keeps loading or fails:</strong> refresh once and try again. If it continues, note the page and the filters selected, then share that with the school administrator.</li>
                                <li><strong>You cannot access the portal or the assigned school looks wrong:</strong> ask the school administrator to check that your examiner account is active and assigned to the correct school.</li>
                                <li><strong>You need profile, password, or access changes:</strong> these account changes are handled by the school administrator. Use Profile or Settings to review the account currently signed in.</li>
                            </ul>
                            <p>Use the avatar menu to open Profile or Settings, or choose Log out when you finish using a shared device.</p>
                            <div class="guide-links">
                                <a class="guide-link" href="profile"><i class="fas fa-user" aria-hidden="true"></i>Profile</a>
                                <a class="guide-link" href="settings"><i class="fas fa-gear" aria-hidden="true"></i>Settings</a>
                                <a class="guide-link" href="logout"><i class="fas fa-right-from-bracket" aria-hidden="true"></i>Log out</a>
                            </div>
                            <div class="guide-callout">For account access, school assignment, or a source record that needs correction, contact your school administrator and include the page name and the year, term, class, or exam type you were viewing.</div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php require __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
