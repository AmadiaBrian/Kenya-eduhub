<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}
if (!isset($_SESSION['school_id'], $_SESSION['school_token'])) {
    header('Location: index.php?route=login');
    exit;
}
if (empty($_SESSION['promotion_csrf_token'])) {
    $_SESSION['promotion_csrf_token'] = bin2hex(random_bytes(32));
}
$school_name = $_SESSION['school_name'] ?? 'School';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Student Promotions - <?php echo htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <style>
        :root { --form-field-bg: #F0F4F9; }
        body { background: #F0F4F9; color: #202124; font-family: Arial, sans-serif; font-size: 14px; }
        main.main-content { margin-top: calc(var(--header-height, 64px) + 12px); }
        .main-content .card.promotion-card { background: transparent !important; border: 1px solid #e1e7ef !important; border-radius: 12px !important; box-shadow: none !important; margin-bottom: 20px; padding: 20px !important; }
        #mainContent .form-control, #mainContent .form-select,
        #mainContent input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        #mainContent select, #mainContent textarea { background-color: #F0F4F9 !important; }
        .table td, .table th { vertical-align: middle; min-width: 115px; }
        .table .student-cell { min-width: 210px; }
        .table .action-cell { min-width: 190px; }
        #promotionFeedback ul { margin-bottom: 0; }
        @media (max-width: 768px) {
            main.main-content { margin-top: calc(var(--header-height, 64px) + 12px); padding: 20px 16px 24px; }
            .promotion-actions { flex-direction: column; }
            .table td, .table th { min-width: 145px; }
        }
    </style>
</head>
<body class="dashboard-page">
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'promotions'; require_once 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <h1 class="page-title">Student Promotions</h1>
        <div class="alert alert-info">
            Select a source year and class. The next class in your school’s configured order is suggested automatically.
            Review every outcome before publishing. Promotions do not apply exam-score rules automatically.
        </div>
        <div id="promotionFeedback" class="alert d-none" role="alert"></div>
        <div class="card promotion-card">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="sourceYear">Source academic year</label>
                    <select class="form-select" id="sourceYear"></select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sourceClass">Source class</label>
                    <select class="form-select" id="sourceClass"></select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="targetYear">Next academic year</label>
                    <input class="form-control" type="number" id="targetYear" min="1" step="1">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" type="button" id="loadPromotionButton">Load Students</button>
                </div>
            </div>
        </div>

        <div class="card promotion-card">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h2 class="h5 mb-1">Review decisions</h2>
                    <span class="text-muted" id="promotionSummary">Choose a year and class to begin.</span>
                </div>
                <button class="btn btn-success" type="button" id="publishPromotionButton" disabled>Review and Publish</button>
            </div>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th class="student-cell">Student</th>
                            <th>Current placement</th>
                            <th>Outcome</th>
                            <th>Destination class</th>
                            <th>Destination stream</th>
                            <th class="action-cell">Reason / History</th>
                        </tr>
                    </thead>
                    <tbody id="promotionStudents">
                        <tr><td colspan="6" class="text-center text-muted">Load a source class to review students.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        const promotionCsrfToken = <?php echo json_encode($_SESSION['promotion_csrf_token']); ?>;
        const sourceYearSelect = document.getElementById('sourceYear');
        const sourceClassSelect = document.getElementById('sourceClass');
        const targetYearInput = document.getElementById('targetYear');
        const studentsBody = document.getElementById('promotionStudents');
        const publishButton = document.getElementById('publishPromotionButton');
        let promotionClasses = [];
        let currentStudents = [];

        function showPromotionFeedback(message, isSuccess, details) {
            const box = document.getElementById('promotionFeedback');
            box.className = `alert ${isSuccess ? 'alert-success' : 'alert-danger'}`;
            box.textContent = message;
            if (details && details.length) {
                const list = document.createElement('ul');
                details.forEach(detail => {
                    const item = document.createElement('li');
                    item.textContent = detail;
                    list.appendChild(item);
                });
                box.appendChild(list);
            }
        }

        function setSelectOptions(select, options, placeholder, selectedValue) {
            select.replaceChildren();
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = placeholder;
            select.appendChild(empty);
            options.forEach(option => {
                const element = document.createElement('option');
                element.value = option.value;
                element.textContent = option.label;
                select.appendChild(element);
            });
            if (selectedValue !== undefined && selectedValue !== null) {
                select.value = String(selectedValue);
            }
        }

        function classForId(classId) {
            return promotionClasses.find(item => item.id === Number(classId));
        }

        function updateRowDestination(row, student, selectedClassId) {
            const outcome = row.querySelector('.promotion-outcome').value;
            const destinationSelect = row.querySelector('.destination-class');
            const streamSelect = row.querySelector('.destination-stream');
            if (student.target_enrollment_id) {
                destinationSelect.disabled = true;
                streamSelect.disabled = true;
                return;
            }
            const needsDestination = outcome === 'promoted' || outcome === 'repeating';

            destinationSelect.disabled = !needsDestination || outcome === 'repeating';
            streamSelect.disabled = !needsDestination;
            if (!needsDestination) {
                setSelectOptions(destinationSelect, [], 'Not applicable');
                setSelectOptions(streamSelect, [], 'Not applicable');
                return;
            }

            let destinationClassId = selectedClassId;
            if (outcome === 'repeating') {
                destinationClassId = student.class_id;
            } else if (!destinationClassId || !classForId(destinationClassId)) {
                destinationClassId = student.suggested_class_id || '';
            }

            const candidates = outcome === 'repeating'
                ? promotionClasses.filter(item => item.id === student.class_id)
                : promotionClasses.filter(item => item.sort_order > student.sort_order);
            setSelectOptions(
                destinationSelect,
                candidates.map(item => ({ value: item.id, label: `${item.sort_order}. ${item.class_name}` })),
                'Select destination class',
                destinationClassId
            );

            const destination = classForId(destinationClassId);
            const streams = destination ? destination.streams : [];
            let suggestedStream = '';
            if (outcome === 'repeating') {
                suggestedStream = student.stream_id || '';
            } else if (student.stream_name) {
                const matchingStream = streams.find(item => item.stream_name.toLowerCase() === student.stream_name.toLowerCase());
                if (matchingStream) suggestedStream = matchingStream.id;
            }
            setSelectOptions(
                streamSelect,
                streams.map(item => ({ value: item.id, label: item.stream_name })),
                streams.length ? 'Select destination stream' : 'No streams',
                suggestedStream
            );
        }

        function createPromotionRow(student) {
            const row = document.createElement('tr');
            row.dataset.studentId = student.student_id;
            const studentCell = document.createElement('td');
            studentCell.className = 'student-cell';
            const fullName = document.createElement('strong');
            fullName.textContent = `${student.first_name} ${student.last_name}`;
            const admission = document.createElement('div');
            admission.className = 'text-muted';
            admission.textContent = student.admission_number;
            studentCell.append(fullName, admission);

            const placement = document.createElement('td');
            placement.textContent = `${student.class_name}${student.stream_name ? ' - ' + student.stream_name : ''}`;
            if (student.target_enrollment_id) {
                const targetPlacement = document.createElement('div');
                targetPlacement.className = 'small text-warning-emphasis mt-1';
                targetPlacement.textContent = `Already in ${student.target_class_name || 'target year'}${student.target_stream_name ? ' - ' + student.target_stream_name : ''} (${student.target_enrollment_status})`;
                placement.appendChild(targetPlacement);
            }

            const outcomeCell = document.createElement('td');
            const outcomeSelect = document.createElement('select');
            outcomeSelect.className = 'form-select promotion-outcome';
            const options = [
                ['', 'Choose outcome'],
                ['promoted', student.suggested_class_name ? `Promote (suggested: ${student.suggested_class_name})` : 'Promote'],
                ['repeating', 'Repeat'],
                ['graduated', 'Graduate'],
                ['transferred', 'Transfer']
            ];
            options.forEach(([value, label]) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = label;
                outcomeSelect.appendChild(option);
            });
            if (student.is_final) {
                outcomeSelect.value = 'graduated';
            } else if (student.suggested_class_id) {
                outcomeSelect.value = 'promoted';
            }
            outcomeSelect.disabled = Boolean(student.target_enrollment_id);
            outcomeCell.appendChild(outcomeSelect);

            const destinationCell = document.createElement('td');
            const destinationSelect = document.createElement('select');
            destinationSelect.className = 'form-select destination-class';
            destinationSelect.disabled = Boolean(student.target_enrollment_id);
            destinationCell.appendChild(destinationSelect);

            const streamCell = document.createElement('td');
            const streamSelect = document.createElement('select');
            streamSelect.className = 'form-select destination-stream';
            streamSelect.disabled = Boolean(student.target_enrollment_id);
            streamCell.appendChild(streamSelect);

            const reasonCell = document.createElement('td');
            reasonCell.className = 'action-cell';
            const reasonInput = document.createElement('input');
            reasonInput.type = 'text';
            reasonInput.maxLength = 500;
            reasonInput.className = 'form-control promotion-reason mb-2';
            reasonInput.placeholder = 'Required for transfer';
            const historyLink = document.createElement('a');
            historyLink.href = `student-history?id=${encodeURIComponent(student.student_id)}`;
            historyLink.textContent = 'View student history';
            reasonCell.append(reasonInput, historyLink);

            row.append(studentCell, placement, outcomeCell, destinationCell, streamCell, reasonCell);
            outcomeSelect.addEventListener('change', () => updateRowDestination(row, student));
            destinationSelect.addEventListener('change', () => updateRowDestination(row, student, destinationSelect.value));
            updateRowDestination(row, student, student.suggested_class_id);
            return row;
        }

        async function loadPromotionOptions() {
            try {
                const response = await fetch('api/promotions.php');
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error || 'Could not load promotion options.');

                promotionClasses = result.data.classes;
                setSelectOptions(
                    sourceYearSelect,
                    result.data.years.map(year => ({ value: year, label: year })),
                    'Select source year',
                    result.data.years[0]
                );
                setSelectOptions(
                    sourceClassSelect,
                    promotionClasses.map(item => ({ value: item.id, label: `${item.sort_order}. ${item.class_name}` })),
                    'Select class',
                    promotionClasses.length ? promotionClasses[0].id : ''
                );
                if (result.data.years.length) {
                    targetYearInput.value = Number(result.data.years[0]) + 1;
                }
                if (!result.data.years.length) {
                    showPromotionFeedback('No student enrollment years were found. Run the enrollment migration and confirm student class assignments first.', false);
                }
            } catch (error) {
                console.error('Promotion options failed:', error);
                showPromotionFeedback(error.message, false);
            }
        }

        async function loadPromotionStudents() {
            const sourceYear = sourceYearSelect.value;
            const classId = sourceClassSelect.value;
            if (!sourceYear || !classId) {
                showPromotionFeedback('Select both a source academic year and class.', false);
                return;
            }

            publishButton.disabled = true;
            studentsBody.replaceChildren();
            const loadingRow = document.createElement('tr');
            const loadingCell = document.createElement('td');
            loadingCell.colSpan = 6;
            loadingCell.className = 'text-center';
            loadingCell.textContent = 'Loading students...';
            loadingRow.appendChild(loadingCell);
            studentsBody.appendChild(loadingRow);

            try {
                const params = new URLSearchParams({ source_year: sourceYear, class_id: classId });
                const response = await fetch(`api/promotions.php?${params.toString()}`);
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error || 'Could not load students.');

                currentStudents = result.data.students;
                targetYearInput.value = result.data.target_year;
                studentsBody.replaceChildren();
                if (!currentStudents.length) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 6;
                    cell.className = 'text-center text-muted';
                    cell.textContent = 'No active students are enrolled in this class for the selected year.';
                    row.appendChild(cell);
                    studentsBody.appendChild(row);
                } else {
                    currentStudents.forEach(student => studentsBody.appendChild(createPromotionRow(student)));
                }
                const alreadyPlacedCount = currentStudents.filter(student => student.target_enrollment_id).length;
                document.getElementById('promotionSummary').textContent =
                    `${currentStudents.length} students · ${sourceYear} → ${result.data.target_year}` +
                    (alreadyPlacedCount ? ` · ${alreadyPlacedCount} already placed in target year` : '');
                publishButton.disabled = currentStudents.length === 0 || alreadyPlacedCount === currentStudents.length;
                document.getElementById('promotionFeedback').classList.add('d-none');
            } catch (error) {
                console.error('Could not load promotion students:', error);
                studentsBody.replaceChildren();
                showPromotionFeedback(error.message, false);
                publishButton.disabled = true;
            }
        }

        async function publishPromotionBatch() {
            if (!currentStudents.length) return;
            const targetYear = Number(targetYearInput.value);
            const sourceYear = Number(sourceYearSelect.value);
            if (!Number.isInteger(targetYear) || targetYear <= sourceYear) {
                showPromotionFeedback('The target academic year must be later than the source year.', false);
                return;
            }

            const decisions = [];
            for (const student of currentStudents) {
                const row = studentsBody.querySelector(`tr[data-student-id="${student.student_id}"]`);
                if (!row) continue;
                const outcome = row.querySelector('.promotion-outcome').value;
                const destinationClassId = row.querySelector('.destination-class').value;
                const streamId = row.querySelector('.destination-stream').value;
                const reason = row.querySelector('.promotion-reason').value.trim();
                if (!outcome) {
                    showPromotionFeedback(`Choose an outcome for ${student.first_name} ${student.last_name}.`, false);
                    return;
                }
                if (outcome === 'transferred' && !reason) {
                    showPromotionFeedback(`Provide a transfer reason for ${student.first_name} ${student.last_name}.`, false);
                    return;
                }
                decisions.push({
                    student_id: student.student_id,
                    outcome,
                    destination_class_id: destinationClassId || null,
                    stream_id: streamId || null,
                    reason
                });
            }

            const confirmation = `Publish decisions for ${decisions.length} students from ${sourceYear} to ${targetYear}? This action creates permanent enrollment history.`;
            if (!window.confirm(confirmation)) return;

            publishButton.disabled = true;
            try {
                const response = await fetch('api/promotions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        csrf_token: promotionCsrfToken,
                        source_year: sourceYear,
                        target_year: targetYear,
                        source_class_id: Number(sourceClassSelect.value),
                        decisions
                    })
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'The promotion batch could not be published.');
                }

                showPromotionFeedback(result.message, true);
                currentStudents = [];
                studentsBody.replaceChildren();
                const emptyRow = document.createElement('tr');
                const emptyCell = document.createElement('td');
                emptyCell.colSpan = 6;
                emptyCell.className = 'text-center text-muted';
                emptyCell.textContent = result.data.student_count > 0
                    ? 'Batch published. Select the target year and destination class to review the new enrollments.'
                    : 'No new enrollments were created. All students already had target-year placements.';
                emptyRow.appendChild(emptyCell);
                studentsBody.appendChild(emptyRow);
                publishButton.disabled = true;
                document.getElementById('promotionSummary').textContent =
                    `${result.data.student_count} published · ${result.data.skipped_count || 0} already enrolled and skipped.`;
                await loadPromotionOptions();
            } catch (error) {
                console.error('Promotion publication failed:', error);
                showPromotionFeedback(error.message, false);
                publishButton.disabled = false;
            }
        }

        document.getElementById('loadPromotionButton').addEventListener('click', loadPromotionStudents);
        publishButton.addEventListener('click', publishPromotionBatch);
        sourceYearSelect.addEventListener('change', function() {
            if (this.value) targetYearInput.value = Number(this.value) + 1;
        });
        loadPromotionOptions();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once __DIR__ . '/../includes/copywrite.php'; ?>
</body>
</html>
