<?php
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_school_auth();

$school_id = (int)get_current_school_id();

function promotionPositiveInt($value) {
    $number = filter_var($value, FILTER_VALIDATE_INT);
    return $number !== false && $number > 0 ? (int)$number : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $yearStmt = $pdo->prepare(
            "SELECT DISTINCT ay.year
             FROM academic_years ay
             JOIN student_enrollments se ON se.academic_year_id = ay.id
             WHERE ay.school_id = ?
             ORDER BY ay.year DESC"
        );
        $yearStmt->execute([$school_id]);
        $years = array_map('intval', $yearStmt->fetchAll(PDO::FETCH_COLUMN));

        $classStmt = $pdo->prepare(
            "SELECT id, class_name, sort_order, is_final
             FROM classes
             WHERE school_id = ? AND is_active = 1
             ORDER BY sort_order, class_name"
        );
        $classStmt->execute([$school_id]);
        $classes = $classStmt->fetchAll();

        $streamStmt = $pdo->prepare(
            "SELECT st.id, st.class_id, st.stream_name
             FROM streams st
             JOIN classes c ON c.id = st.class_id
             WHERE c.school_id = ?
             ORDER BY st.stream_name"
        );
        $streamStmt->execute([$school_id]);
        $streamsByClass = [];
        foreach ($streamStmt->fetchAll() as $stream) {
            $streamsByClass[(int)$stream['class_id']][] = [
                'id' => (int)$stream['id'],
                'stream_name' => $stream['stream_name']
            ];
        }

        foreach ($classes as &$class) {
            $class['id'] = (int)$class['id'];
            $class['sort_order'] = (int)$class['sort_order'];
            $class['is_final'] = (bool)$class['is_final'];
            $class['streams'] = $streamsByClass[$class['id']] ?? [];
        }
        unset($class);

        $sourceYear = promotionPositiveInt($_GET['source_year'] ?? null);
        $classId = promotionPositiveInt($_GET['class_id'] ?? null);
        if ($sourceYear === null || $classId === null) {
            success_response([
                'years' => $years,
                'classes' => $classes
            ], 'Promotion options loaded');
        }

        $yearStmt = $pdo->prepare("SELECT id FROM academic_years WHERE school_id = ? AND year = ?");
        $yearStmt->execute([$school_id, $sourceYear]);
        $sourceYearId = $yearStmt->fetchColumn();
        if (!$sourceYearId) {
            error_response('No enrollment history exists for the selected academic year.', 404);
        }

        $classStmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ? AND is_active = 1");
        $classStmt->execute([$classId, $school_id]);
        if (!$classStmt->fetchColumn()) {
            error_response('The selected class is not available for this school.', 404);
        }

        $stmt = $pdo->prepare(
            "SELECT se.id AS enrollment_id, se.student_id, se.class_id, se.stream_id,
                    s.admission_number, s.first_name, s.last_name, s.gender,
                    c.class_name, c.sort_order, c.is_final,
                    st.stream_name,
                    target_se.id AS target_enrollment_id,
                    target_se.status AS target_enrollment_status,
                    target_c.class_name AS target_class_name,
                    target_st.stream_name AS target_stream_name,
                    (SELECT c2.id
                     FROM classes c2
                     WHERE c2.school_id = c.school_id
                       AND c2.is_active = 1
                       AND c2.sort_order > c.sort_order
                     ORDER BY c2.sort_order
                     LIMIT 1) AS suggested_class_id,
                    (SELECT c2.class_name
                     FROM classes c2
                     WHERE c2.school_id = c.school_id
                       AND c2.is_active = 1
                       AND c2.sort_order > c.sort_order
                     ORDER BY c2.sort_order
                     LIMIT 1) AS suggested_class_name
             FROM student_enrollments se
             JOIN students s ON s.id = se.student_id AND s.school_id = se.school_id
             JOIN classes c ON c.id = se.class_id AND c.school_id = se.school_id
             LEFT JOIN streams st ON st.id = se.stream_id
             LEFT JOIN academic_years target_ay ON target_ay.school_id = se.school_id AND target_ay.year = ?
             LEFT JOIN student_enrollments target_se ON target_se.school_id = se.school_id AND target_se.student_id = se.student_id AND target_se.academic_year_id = target_ay.id
             LEFT JOIN classes target_c ON target_c.id = target_se.class_id
             LEFT JOIN streams target_st ON target_st.id = target_se.stream_id
             WHERE se.school_id = ?
               AND se.academic_year_id = ?
               AND se.class_id = ?
               AND se.status = 'active'
               AND s.status = 'active'
             ORDER BY s.last_name, s.first_name, s.admission_number"
        );
        $stmt->execute([$sourceYear + 1, $school_id, $sourceYearId, $classId]);
        $students = $stmt->fetchAll();
        foreach ($students as &$student) {
            $student['enrollment_id'] = (int)$student['enrollment_id'];
            $student['student_id'] = (int)$student['student_id'];
            $student['class_id'] = (int)$student['class_id'];
            $student['sort_order'] = (int)$student['sort_order'];
            $student['is_final'] = (bool)$student['is_final'];
            $student['suggested_class_id'] = $student['suggested_class_id'] === null
                ? null
                : (int)$student['suggested_class_id'];
        }
        unset($student);

        success_response([
            'years' => $years,
            'classes' => $classes,
            'students' => $students,
            'source_year' => $sourceYear,
            'target_year' => $sourceYear + 1,
            'source_class_id' => $classId
        ], 'Students loaded for promotion review');
    } catch (PDOException $e) {
        error_log('Failed to load promotion options: ' . $e->getMessage());
        error_response('Could not load promotion data. Ensure the enrollment migration has been run.', 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_response('Invalid request method', 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    error_response('Invalid promotion data.');
}

$csrfToken = $input['csrf_token'] ?? '';
if (
    empty($_SESSION['promotion_csrf_token'])
    || !is_string($csrfToken)
    || !hash_equals($_SESSION['promotion_csrf_token'], $csrfToken)
) {
    error_response('Your session expired. Refresh the page and try again.', 403);
}

$sourceYear = promotionPositiveInt($input['source_year'] ?? null);
$targetYear = promotionPositiveInt($input['target_year'] ?? null);
$sourceClassId = promotionPositiveInt($input['source_class_id'] ?? null);
$decisions = $input['decisions'] ?? null;
if (
    $sourceYear === null
    || $targetYear === null
    || $sourceClassId === null
    || $targetYear <= $sourceYear
    || !is_array($decisions)
    || count($decisions) === 0
    || count($decisions) > 1000
) {
    error_response('Select a valid source year, later target year, class, and student decisions.');
}

$decisionMap = [];
$allowedOutcomes = ['promoted', 'repeating', 'graduated', 'transferred'];
foreach ($decisions as $decision) {
    if (!is_array($decision)) {
        error_response('A promotion decision is malformed.');
    }
    $studentId = promotionPositiveInt($decision['student_id'] ?? null);
    $outcome = $decision['outcome'] ?? '';
    if ($studentId === null || !in_array($outcome, $allowedOutcomes, true) || isset($decisionMap[$studentId])) {
        error_response('A student has a missing, invalid, or duplicate promotion decision.');
    }
    $decisionMap[$studentId] = [
        'outcome' => $outcome,
        'destination_class_id' => promotionPositiveInt($decision['destination_class_id'] ?? null),
        'stream_id' => promotionPositiveInt($decision['stream_id'] ?? null),
        'reason' => trim((string)($decision['reason'] ?? ''))
    ];
}

try {
    $pdo->beginTransaction();

    $yearStmt = $pdo->prepare(
        "SELECT id FROM academic_years
         WHERE school_id = ? AND year = ?
         FOR UPDATE"
    );
    $yearStmt->execute([$school_id, $sourceYear]);
    $sourceYearId = $yearStmt->fetchColumn();
    if (!$sourceYearId) {
        $pdo->rollBack();
        error_response('No enrollment history exists for the selected source year.', 404);
    }

    $classStmt = $pdo->prepare(
        "SELECT id, class_name, sort_order, is_final
         FROM classes
         WHERE id = ? AND school_id = ? AND is_active = 1
         FOR UPDATE"
    );
    $classStmt->execute([$sourceClassId, $school_id]);
    $sourceClass = $classStmt->fetch();
    if (!$sourceClass) {
        $pdo->rollBack();
        error_response('The selected source class is unavailable.', 404);
    }

    $stmt = $pdo->prepare(
        "SELECT se.id AS enrollment_id, se.student_id, se.class_id, se.stream_id
         FROM student_enrollments se
         JOIN students s ON s.id = se.student_id AND s.school_id = se.school_id
         WHERE se.school_id = ?
           AND se.academic_year_id = ?
           AND se.class_id = ?
           AND se.status = 'active'
           AND s.status = 'active'
         ORDER BY se.student_id
         FOR UPDATE"
    );
    $stmt->execute([$school_id, $sourceYearId, $sourceClassId]);
    $sourceEnrollments = $stmt->fetchAll();
    if (count($sourceEnrollments) !== count($decisionMap)) {
        $pdo->rollBack();
        error_response('The student list changed or decisions are incomplete. Reload the page before publishing.');
    }

    $targetYearStmt = $pdo->prepare(
        "INSERT INTO academic_years (school_id, year, is_active)
         VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
    );
    $targetYearStmt->execute([$school_id, $targetYear]);
    $targetYearStmt = $pdo->prepare("SELECT id FROM academic_years WHERE school_id = ? AND year = ?");
    $targetYearStmt->execute([$school_id, $targetYear]);
    $targetYearId = (int)$targetYearStmt->fetchColumn();

    $studentIds = array_map('intval', array_column($sourceEnrollments, 'student_id'));
    $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
    $existingStmt = $pdo->prepare(
        "SELECT se.student_id, se.status, c.class_name, s.first_name, s.last_name
         FROM student_enrollments se
         JOIN students s ON s.id = se.student_id AND s.school_id = se.school_id
         LEFT JOIN classes c ON c.id = se.class_id
         WHERE se.school_id = ? AND se.academic_year_id = ?
           AND se.student_id IN ($placeholders)
         ORDER BY s.last_name, s.first_name"
    );
    $existingStmt->execute(array_merge([$school_id, $targetYearId], $studentIds));
    $existingTargetEnrollments = $existingStmt->fetchAll();
    $alreadyPlacedIds = array_fill_keys(
        array_map('intval', array_column($existingTargetEnrollments, 'student_id')),
        true
    );
    $skippedCount = count($alreadyPlacedIds);

    if ($skippedCount === count($sourceEnrollments)) {
        $pdo->rollBack();
        success_response([
            'batch_id' => null,
            'student_count' => 0,
            'skipped_count' => $skippedCount,
            'source_year' => $sourceYear,
            'target_year' => $targetYear
        ], "No new promotion was needed. All $skippedCount students already have target-year enrollments; their existing placements and history were left unchanged.");
    }

    $classesStmt = $pdo->prepare(
        "SELECT id, class_name, sort_order, is_final
         FROM classes WHERE school_id = ? AND is_active = 1"
    );
    $classesStmt->execute([$school_id]);
    $classesById = [];
    foreach ($classesStmt->fetchAll() as $class) {
        $classesById[(int)$class['id']] = $class;
    }

    $streamStmt = $pdo->prepare("SELECT id, class_id, stream_name FROM streams");
    $streamStmt->execute();
    $streamsByClass = [];
    $streamsById = [];
    foreach ($streamStmt->fetchAll() as $stream) {
        $stream['id'] = (int)$stream['id'];
        $stream['class_id'] = (int)$stream['class_id'];
        $streamsByClass[$stream['class_id']][strtolower($stream['stream_name'])] = $stream;
        $streamsById[$stream['id']] = $stream;
    }

    $preparedDecisions = [];
    foreach ($sourceEnrollments as $enrollment) {
        $studentId = (int)$enrollment['student_id'];
        if (!isset($decisionMap[$studentId])) {
            $pdo->rollBack();
            error_response('The student list changed or decisions are incomplete. Reload the page before publishing.');
        }

        $decision = $decisionMap[$studentId];
        if (isset($alreadyPlacedIds[$studentId])) {
            continue;
        }
        $outcome = $decision['outcome'];
        $toClassId = null;
        $toStreamId = null;
        $sourceStreamId = $enrollment['stream_id'] === null ? null : (int)$enrollment['stream_id'];

        if ($outcome === 'graduated') {
            if (!(bool)$sourceClass['is_final']) {
                $pdo->rollBack();
                error_response('Only students in a class marked as final can be graduated.');
            }
        } elseif ($outcome === 'transferred') {
            if ($decision['reason'] === '') {
                $pdo->rollBack();
                error_response('Provide a reason for each transfer.');
            }
        } else {
            $toClassId = $outcome === 'repeating'
                ? $sourceClassId
                : $decision['destination_class_id'];

            if ($toClassId === null || !isset($classesById[$toClassId])) {
                $pdo->rollBack();
                error_response('Choose a valid destination class for every promoted or repeating student.');
            }

            if ($outcome === 'promoted' && (int)$classesById[$toClassId]['sort_order'] <= (int)$sourceClass['sort_order']) {
                $pdo->rollBack();
                error_response('A promoted student must move to a class later in the school order.');
            }
            if ($outcome === 'repeating' && $toClassId !== $sourceClassId) {
                $pdo->rollBack();
                error_response('A repeating student must remain in the same class.');
            }

            $destinationStreams = $streamsByClass[$toClassId] ?? [];
            if ($decision['stream_id'] !== null) {
                $selectedStream = $streamsById[$decision['stream_id']] ?? null;
                if (!$selectedStream || $selectedStream['class_id'] !== $toClassId) {
                    $pdo->rollBack();
                    error_response('A selected stream does not belong to its destination class.');
                }
                $toStreamId = $selectedStream['id'];
            } elseif ($outcome === 'repeating') {
                $toStreamId = $sourceStreamId;
            } elseif ($enrollment['stream_id'] !== null) {
                $sourceStream = $streamsById[$sourceStreamId] ?? null;
                $matchedStream = $sourceStream
                    ? ($destinationStreams[strtolower($sourceStream['stream_name'])] ?? null)
                    : null;
                if ($matchedStream) {
                    $toStreamId = $matchedStream['id'];
                }
            }

            if (!empty($destinationStreams) && $toStreamId === null) {
                $pdo->rollBack();
                error_response('Select a destination stream for each student moving into a class with streams.');
            }
        }

        $preparedDecisions[$studentId] = [
            'enrollment_id' => (int)$enrollment['enrollment_id'],
            'from_class_id' => (int)$enrollment['class_id'],
            'to_class_id' => $toClassId,
            'to_stream_id' => $toStreamId,
            'outcome' => $outcome,
            'reason' => $decision['reason']
        ];
    }

    $batchStmt = $pdo->prepare(
        "INSERT INTO promotion_batches
            (school_id, source_year_id, target_year_id, source_class_id, status, created_by)
         VALUES (?, ?, ?, ?, 'published', ?)"
    );
    $batchStmt->execute([$school_id, $sourceYearId, $targetYearId, $sourceClassId, $school_id]);
    $batchId = (int)$pdo->lastInsertId();

    $closeEnrollment = $pdo->prepare("UPDATE student_enrollments SET status = ? WHERE id = ? AND school_id = ?");
    $insertEnrollment = $pdo->prepare(
        "INSERT INTO student_enrollments
            (school_id, student_id, academic_year_id, class_id, stream_id, status)
         VALUES (?, ?, ?, ?, ?, 'active')"
    );
    $insertDecision = $pdo->prepare(
        "INSERT INTO student_promotion_decisions
            (batch_id, school_id, student_id, source_enrollment_id, from_class_id, to_class_id, outcome, reason, decided_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $updateStudent = $pdo->prepare(
        "UPDATE students SET class_id = ?, stream_id = ?, status = ? WHERE id = ? AND school_id = ?"
    );

    foreach ($preparedDecisions as $studentId => $decision) {
        $sourceEnrollmentStatus = $decision['outcome'] === 'repeating'
            ? 'repeating'
            : $decision['outcome'];
        $closeEnrollment->execute([$sourceEnrollmentStatus, $decision['enrollment_id'], $school_id]);

        if (in_array($decision['outcome'], ['promoted', 'repeating'], true)) {
            $insertEnrollment->execute([
                $school_id,
                $studentId,
                $targetYearId,
                $decision['to_class_id'],
                $decision['to_stream_id']
            ]);
            $updateStudent->execute([
                $decision['to_class_id'],
                $decision['to_stream_id'],
                'active',
                $studentId,
                $school_id
            ]);
        } else {
            $updateStudent->execute([
                $decision['from_class_id'],
                null,
                $decision['outcome'],
                $studentId,
                $school_id
            ]);
        }

        $insertDecision->execute([
            $batchId,
            $school_id,
            $studentId,
            $decision['enrollment_id'],
            $decision['from_class_id'],
            $decision['to_class_id'],
            $decision['outcome'],
            $decision['reason'] !== '' ? $decision['reason'] : null,
            $school_id
        ]);
    }

    $pdo->commit();
    $publishedCount = count($preparedDecisions);
    $publishMessage = "Published promotion decisions for $publishedCount student(s).";
    if ($skippedCount > 0) {
        $publishMessage .= " Skipped $skippedCount student(s) who already have target-year enrollments; existing placements and history were left unchanged.";
    }
    log_security_event(
        'PROMOTION_BATCH_PUBLISHED',
        "Batch $batchId moved $publishedCount students from $sourceYear to $targetYear; skipped $skippedCount already enrolled (School ID: $school_id)"
    );
    success_response([
        'batch_id' => $batchId,
        'student_count' => $publishedCount,
        'skipped_count' => $skippedCount,
        'source_year' => $sourceYear,
        'target_year' => $targetYear
    ], $publishMessage);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Failed to publish promotion batch: ' . $e->getMessage());
    error_response('Could not publish promotions. No students were moved.', 500);
}
