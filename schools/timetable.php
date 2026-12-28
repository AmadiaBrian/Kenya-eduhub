<?php
// Timetable Management Page
// Ensure session is started and config is loaded
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config if not already loaded
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}

// Load calendar helpers
require_once __DIR__ . '/../includes/calendar_helpers.php';

// Authentication check
if (!isset($_SESSION['school_id']) || !isset($_SESSION['school_token'])) {
    header('Location: login');
    exit;
}

$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'] ?? 'School';

// Get calendar status
$calendar_status = getSchoolCalendarStatus($pdo, $school_id);

// Handle AJAX teacher conflict check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_teacher_conflict'])) {
    header('Content-Type: application/json');
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    
    $response = ['conflict' => false, 'message' => ''];
    
    if ($teacher_id > 0 && $slot_id > 0) {
        try {
            // Get time slot details
            $slotStmt = $pdo->prepare("SELECT * FROM timetable_slots WHERE id = ? AND school_id = ?");
            $slotStmt->execute([$slot_id, $school_id]);
            $slot = $slotStmt->fetch();
            
            if ($slot) {
                // Check if teacher is already assigned at this time slot
                $teacherConflictStmt = $pdo->prepare("
                    SELECT ta.*, ts.day_of_week, ts.start_time, ts.end_time, c.class_name, st.stream_name, s.subject_name
                    FROM timetable_assignments ta
                    JOIN timetable_slots ts ON ta.slot_id = ts.id
                    JOIN classes c ON ta.class_id = c.id
                    JOIN streams st ON ta.stream_id = st.id
                    JOIN subjects s ON ta.subject_id = s.id
                    WHERE ta.teacher_id = ? AND ta.school_id = ? AND ts.day_of_week = ? AND ts.start_time = ? AND ts.end_time = ?
                ");
                $teacherConflictStmt->execute([$teacher_id, $school_id, $slot['day_of_week'], $slot['start_time'], $slot['end_time']]);
                $teacher_conflict = $teacherConflictStmt->fetch();
                
                if ($teacher_conflict) {
                    $response = [
                        'conflict' => true,
                        'message' => "Teacher is already assigned at this time to: {$teacher_conflict['class_name']} - {$teacher_conflict['stream_name']} ({$teacher_conflict['subject_name']}) on {$teacher_conflict['day_of_week']} at {$teacher_conflict['start_time']}-{$teacher_conflict['end_time']}"
                    ];
                }
            }
        } catch (PDOException $e) {
            $response = ['conflict' => false, 'message' => 'Error checking conflict'];
        }
    }
    
    echo json_encode($response);
    exit;
}

// Handle AJAX stream conflict check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_stream_conflict'])) {
    header('Content-Type: application/json');
    $stream_id = (int)($_POST['stream_id'] ?? 0);
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $class_id = (int)($_POST['class_id'] ?? 0);
    
    $response = ['conflict' => false, 'message' => ''];
    
    if ($stream_id > 0 && $slot_id > 0 && $class_id > 0) {
        try {
            // Get time slot details
            $slotStmt = $pdo->prepare("SELECT * FROM timetable_slots WHERE id = ? AND school_id = ?");
            $slotStmt->execute([$slot_id, $school_id]);
            $slot = $slotStmt->fetch();
            
            if ($slot) {
                // Check if stream is already assigned at this time slot
                $streamConflictStmt = $pdo->prepare("
                    SELECT ta.*, ts.day_of_week, ts.start_time, ts.end_time, c.class_name, st.stream_name, s.subject_name, CONCAT(t.first_name, ' ', t.last_name) as teacher_name
                    FROM timetable_assignments ta
                    JOIN timetable_slots ts ON ta.slot_id = ts.id
                    JOIN classes c ON ta.class_id = c.id
                    JOIN streams st ON ta.stream_id = st.id
                    JOIN subjects s ON ta.subject_id = s.id
                    JOIN teachers t ON ta.teacher_id = t.id
                    WHERE ta.stream_id = ? AND ta.class_id = ? AND ta.school_id = ? AND ts.day_of_week = ? AND ts.start_time = ? AND ts.end_time = ?
                ");
                $streamConflictStmt->execute([$stream_id, $class_id, $school_id, $slot['day_of_week'], $slot['start_time'], $slot['end_time']]);
                $stream_conflict = $streamConflictStmt->fetch();
                
                if ($stream_conflict) {
                    $response = [
                        'conflict' => true,
                        'message' => "Stream is already having a lesson at this time: {$stream_conflict['subject_name']} by {$stream_conflict['teacher_name']} on {$stream_conflict['day_of_week']} at {$stream_conflict['start_time']}-{$stream_conflict['end_time']}"
                    ];
                }
            }
        } catch (PDOException $e) {
            $response = ['conflict' => false, 'message' => 'Error checking conflict'];
        }
    }
    
    echo json_encode($response);
    exit;
}

// Handle AJAX time slot break conflict check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_slot_break_conflict'])) {
    header('Content-Type: application/json');
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    
    $response = ['conflict' => false, 'message' => ''];
    
    if (!empty($start_time) && !empty($end_time)) {
        try {
            // Check if this time slot conflicts with any school break
            $breakStmt = $pdo->prepare("SELECT * FROM school_breaks WHERE school_id = ? AND is_active = 1 AND ((start_time <= ? AND end_time >= ?) OR (start_time <= ? AND end_time >= ?) OR (start_time >= ? AND end_time <= ?))");
            $breakStmt->execute([$school_id, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time]);
            $conflicting_break = $breakStmt->fetch();
            
            if ($conflicting_break) {
                $response = [
                    'conflict' => true,
                    'message' => "Time slot conflicts with school break: {$conflicting_break['break_name']} ({$conflicting_break['start_time']} - {$conflicting_break['end_time']})"
                ];
            }
        } catch (PDOException $e) {
            $response = ['conflict' => false, 'message' => 'Error checking conflict'];
        }
    }
    
    echo json_encode($response);
    exit;
}

// Handle AJAX holiday check for assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_holiday_conflict'])) {
    header('Content-Type: application/json');
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    
    $response = ['conflict' => false, 'message' => ''];
    
    try {
        // Get the time slot details
        $stmt = $pdo->prepare("SELECT * FROM timetable_slots WHERE id = ? AND school_id = ?");
        $stmt->execute([$slot_id, $school_id]);
        $slot = $stmt->fetch();
        
        if ($slot) {
            // Check if this day/time falls during a holiday
            $stmt = $pdo->prepare("SELECT * FROM holidays WHERE school_id = ? AND start_date <= ? AND end_date >= ? AND is_active = 1");
            $stmt->execute([$school_id, date('Y-m-d'), date('Y-m-d')]);
            $holiday = $stmt->fetch();
            
            if ($holiday) {
                $response = [
                    'conflict' => true,
                    'message' => "Cannot assign during holiday: {$holiday['holiday_name']} ({$holiday['start_date']} - {$holiday['end_date']})"
                ];
            }
        }
    } catch (PDOException $e) {
        $response = ['conflict' => false, 'message' => 'Error checking holiday conflict'];
    }
    
    echo json_encode($response);
    exit;
}

// Handle timetable creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_timetable'])) {
    $name = trim($_POST['name'] ?? '');
    $timetable_type = $_POST['timetable_type'] ?? 'weekly';
    $year = (int)($_POST['year'] ?? date('Y'));
    $term = trim($_POST['term'] ?? '');
    $class_id = (int)($_POST['class_id'] ?? 0);
    
    $errors = [];
    if (empty($name)) $errors[] = 'Timetable name is required';
    if (empty($term)) $errors[] = 'Term is required';
    if ($class_id === 0) $errors[] = 'Class is required';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO timetables (school_id, name, timetable_type, year, term, class_id, status, created_by) VALUES (?, ?, ?, ?, ?, ?, 'draft', ?)");
            $stmt->execute([$school_id, $name, $timetable_type, $year, $term, $class_id, $_SESSION['school_id']]);
            $success = 'Timetable created successfully!';
        } catch (PDOException $e) {
            error_log("Failed to create timetable: " . $e->getMessage());
            $errors[] = 'Failed to create timetable. Please try again.';
        }
    }
}

// Handle timetable deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_timetable'])) {
    $timetable_id = (int)($_POST['timetable_id'] ?? 0);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM timetables WHERE id = ? AND school_id = ?");
        $stmt->execute([$timetable_id, $school_id]);
        $success = 'Timetable deleted successfully!';
    } catch (PDOException $e) {
        error_log("Failed to delete timetable: " . $e->getMessage());
        $errors[] = 'Failed to delete timetable. Please try again.';
    }
}

// Handle time slot creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_slot'])) {
    $days_of_week = $_POST['days_of_week'] ?? [];
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    
    $errors = [];
    if (empty($days_of_week)) $errors[] = 'At least one day is required';
    if (empty($start_time)) $errors[] = 'Start time is required';
    if (empty($end_time)) $errors[] = 'End time is required';
    
    if (empty($errors)) {
        // Check if this time slot conflicts with any school break
        try {
            $breakStmt = $pdo->prepare("SELECT * FROM school_breaks WHERE school_id = ? AND is_active = 1 AND ((start_time <= ? AND end_time >= ?) OR (start_time <= ? AND end_time >= ?) OR (start_time >= ? AND end_time <= ?))");
            $breakStmt->execute([$school_id, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time]);
            $conflicting_break = $breakStmt->fetch();
            
            if ($conflicting_break) {
                $errors[] = "Time slot conflicts with school break: {$conflicting_break['break_name']} ({$conflicting_break['start_time']} - {$conflicting_break['end_time']})";
            }
        } catch (PDOException $e) {
            error_log("Failed to check break conflict: " . $e->getMessage());
        }
    }
    
    if (empty($errors)) {
        try {
            $created_count = 0;
            foreach ($days_of_week as $day_of_week) {
                $stmt = $pdo->prepare("INSERT INTO timetable_slots (school_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)");
                $stmt->execute([$school_id, $day_of_week, $start_time, $end_time]);
                $created_count++;
            }
            $success = "Time slot created successfully for {$created_count} day(s)!";
        } catch (PDOException $e) {
            error_log("Failed to create time slot: " . $e->getMessage());
            $errors[] = 'Failed to create time slot. Please try again.';
        }
    }
}

// Handle time slot update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_slot'])) {
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $day_of_week = $_POST['day_of_week'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    
    $errors = [];
    if (empty($day_of_week)) $errors[] = 'Day of week is required';
    if (empty($start_time)) $errors[] = 'Start time is required';
    if (empty($end_time)) $errors[] = 'End time is required';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE timetable_slots SET day_of_week = ?, start_time = ?, end_time = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([$day_of_week, $start_time, $end_time, $slot_id, $school_id]);
            $success = 'Time slot updated successfully!';
        } catch (PDOException $e) {
            error_log("Failed to update time slot: " . $e->getMessage());
            $errors[] = 'Failed to update time slot. Please try again.';
        }
    }
}

// Handle time slot deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_slot'])) {
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM timetable_slots WHERE id = ? AND school_id = ?");
        $stmt->execute([$slot_id, $school_id]);
        $success = 'Time slot deleted successfully!';
    } catch (PDOException $e) {
        error_log("Failed to delete time slot: " . $e->getMessage());
        $errors[] = 'Failed to delete time slot. Please try again.';
    }
}

// Handle timetable assignment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $timetable_id = (int)($_POST['timetable_id'] ?? 0);
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $class_id = (int)($_POST['class_id'] ?? 0);
    $stream_id = (int)($_POST['stream_id'] ?? 0);
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);
    $notes = $_POST['notes'] ?? '';
    
    $errors = [];
    if ($timetable_id === 0) $errors[] = 'Timetable is required';
    if ($slot_id === 0) $errors[] = 'Time slot is required';
    if ($class_id === 0) $errors[] = 'Class is required';
    if ($stream_id === 0) $errors[] = 'Stream is required';
    if ($subject_id === 0) $errors[] = 'Subject is required';
    if ($teacher_id === 0) $errors[] = 'Teacher is required';
    
    if (empty($errors)) {
        try {
            // Get time slot details to check for break conflicts
            $slotStmt = $pdo->prepare("SELECT * FROM timetable_slots WHERE id = ? AND school_id = ?");
            $slotStmt->execute([$slot_id, $school_id]);
            $slot = $slotStmt->fetch();
            
            if ($slot) {
                // Check if this time slot conflicts with any school break
                $breakStmt = $pdo->prepare("SELECT * FROM school_breaks WHERE school_id = ? AND is_active = 1 AND ((start_time <= ? AND end_time >= ?) OR (start_time <= ? AND end_time >= ?) OR (start_time >= ? AND end_time <= ?))");
                $breakStmt->execute([$school_id, $slot['start_time'], $slot['start_time'], $slot['end_time'], $slot['end_time'], $slot['start_time'], $slot['end_time']]);
                $conflicting_break = $breakStmt->fetch();
                
                if ($conflicting_break) {
                    $errors[] = "Cannot assign to this time slot - it conflicts with school break: {$conflicting_break['break_name']} ({$conflicting_break['start_time']} - {$conflicting_break['end_time']})";
                }
                
                // Check if teacher is already assigned at this time slot
                $teacherConflictStmt = $pdo->prepare("
                    SELECT ta.*, ts.day_of_week, ts.start_time, ts.end_time, c.class_name, st.stream_name, s.subject_name
                    FROM timetable_assignments ta
                    JOIN timetable_slots ts ON ta.slot_id = ts.id
                    JOIN classes c ON ta.class_id = c.id
                    JOIN streams st ON ta.stream_id = st.id
                    JOIN subjects s ON ta.subject_id = s.id
                    WHERE ta.teacher_id = ? AND ta.school_id = ? AND ts.day_of_week = ? AND ts.start_time = ? AND ts.end_time = ? AND ta.id != ?
                ");
                $teacherConflictStmt->execute([$teacher_id, $school_id, $slot['day_of_week'], $slot['start_time'], $slot['end_time'], $existing['id'] ?? 0]);
                $teacher_conflict = $teacherConflictStmt->fetch();
                
                if ($teacher_conflict) {
                    $errors[] = "Teacher is already assigned at this time to: {$teacher_conflict['class_name']} - {$teacher_conflict['stream_name']} ({$teacher_conflict['subject_name']}) on {$teacher_conflict['day_of_week']} at {$teacher_conflict['start_time']}-{$teacher_conflict['end_time']}";
                }
            }
            
            if (empty($errors)) {
                // Check if assignment already exists
                $checkStmt = $pdo->prepare("SELECT id FROM timetable_assignments WHERE timetable_id = ? AND slot_id = ? AND class_id = ? AND stream_id = ?");
                $checkStmt->execute([$timetable_id, $slot_id, $class_id, $stream_id]);
                $existing = $checkStmt->fetch();
                
                if ($existing) {
                    // Update existing assignment
                    $stmt = $pdo->prepare("UPDATE timetable_assignments SET subject_id = ?, teacher_id = ?, notes = ? WHERE id = ?");
                    $stmt->execute([$subject_id, $teacher_id, $notes, $existing['id']]);
                    $success = 'Assignment updated successfully!';
                } else {
                    // Create new assignment
                    $stmt = $pdo->prepare("INSERT INTO timetable_assignments (timetable_id, school_id, slot_id, class_id, stream_id, subject_id, teacher_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$timetable_id, $school_id, $slot_id, $class_id, $stream_id, $subject_id, $teacher_id, $notes]);
                    $success = 'Assignment created successfully!';
                }
            }
        } catch (PDOException $e) {
            error_log("Failed to create assignment: " . $e->getMessage());
            $errors[] = 'Failed to create assignment. Please try again.';
        }
    }
}

// Handle assignment deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assignment'])) {
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM timetable_assignments WHERE id = ? AND school_id = ?");
        $stmt->execute([$assignment_id, $school_id]);
        $success = 'Assignment deleted successfully!';
    } catch (PDOException $e) {
        error_log("Failed to delete assignment: " . $e->getMessage());
        $errors[] = 'Failed to delete assignment. Please try again.';
    }
}

// Handle school break creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_break'])) {
    $break_name = trim($_POST['break_name'] ?? '');
    $break_type = $_POST['break_type'] ?? 'short_break';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    
    $errors = [];
    if (empty($break_name)) $errors[] = 'Break name is required';
    if (empty($start_time)) $errors[] = 'Start time is required';
    if (empty($end_time)) $errors[] = 'End time is required';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO school_breaks (school_id, break_name, break_type, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$school_id, $break_name, $break_type, $start_time, $end_time]);
            $success = 'School break created successfully!';
        } catch (PDOException $e) {
            error_log("Failed to create school break: " . $e->getMessage());
            $errors[] = 'Failed to create school break. Please try again.';
        }
    }
}

// Handle school break deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_break'])) {
    $break_id = (int)($_POST['break_id'] ?? 0);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM school_breaks WHERE id = ? AND school_id = ?");
        $stmt->execute([$break_id, $school_id]);
        $success = 'School break deleted successfully!';
    } catch (PDOException $e) {
        error_log("Failed to delete school break: " . $e->getMessage());
        $errors[] = 'Failed to delete school break. Please try again.';
    }
}

// Get timetables
$timetables = [];
try {
    $stmt = $pdo->prepare("SELECT t.*, c.class_name FROM timetables t LEFT JOIN classes c ON t.class_id = c.id WHERE t.school_id = ? ORDER BY t.created_at DESC");
    $stmt->execute([$school_id]);
    $timetables = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch timetables: " . $e->getMessage());
}

// Get time slots
$time_slots = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM timetable_slots WHERE school_id = ? ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), start_time");
    $stmt->execute([$school_id]);
    $time_slots = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch time slots: " . $e->getMessage());
}

// Get school breaks
$school_breaks = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM school_breaks WHERE school_id = ? AND is_active = 1 ORDER BY start_time");
    $stmt->execute([$school_id]);
    $school_breaks = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch school breaks: " . $e->getMessage());
}

// Get timetable assignments for a specific timetable (if viewing)
$timetable_assignments = [];
$selected_timetable_id = $_GET['view_id'] ?? null;
$selected_timetable = null;
if ($selected_timetable_id) {
    // First get the selected timetable details
    try {
        $stmt = $pdo->prepare("SELECT t.*, c.class_name FROM timetables t LEFT JOIN classes c ON t.class_id = c.id WHERE t.id = ? AND t.school_id = ?");
        $stmt->execute([$selected_timetable_id, $school_id]);
        $selected_timetable = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Failed to fetch timetable: " . $e->getMessage());
    }
    
    // Then get assignments
    if ($selected_timetable) {
        try {
            $stmt = $pdo->prepare("
                SELECT ta.*, ts.day_of_week, ts.start_time, ts.end_time, ts.break_type,
                       s.subject_name, CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
                       c.class_name, st.stream_name
                FROM timetable_assignments ta
                JOIN timetable_slots ts ON ta.slot_id = ts.id
                JOIN subjects s ON ta.subject_id = s.id
                JOIN teachers t ON ta.teacher_id = t.id
                JOIN classes c ON ta.class_id = c.id
                JOIN streams st ON ta.stream_id = st.id
                WHERE ta.timetable_id = ? AND ta.school_id = ?
                ORDER BY FIELD(ts.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), ts.start_time
            ");
            $stmt->execute([$selected_timetable_id, $school_id]);
            $timetable_assignments = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Failed to fetch timetable assignments: " . $e->getMessage());
        }
    }
}

// Get classes
$classes = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE school_id = ? ORDER BY sort_order, class_name");
    $stmt->execute([$school_id]);
    $classes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch classes: " . $e->getMessage());
}

// Get subjects
$subjects = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM subjects WHERE school_id = ? AND status = 'active' ORDER BY subject_name");
    $stmt->execute([$school_id]);
    $subjects = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch subjects: " . $e->getMessage());
}

// Get teachers
$teachers = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE school_id = ? AND status = 'active' ORDER BY first_name, last_name");
    $stmt->execute([$school_id]);
    $teachers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch teachers: " . $e->getMessage());
}

// Get streams - filtered by the selected timetable's class if viewing, otherwise get all for school
$streams = [];
$selected_class_id = $selected_timetable ? ($selected_timetable['class_id'] ?? 0) : 0;
try {
    if ($selected_class_id) {
        // Get streams for the specific class
        $stmt = $pdo->prepare("SELECT * FROM streams WHERE class_id = ? ORDER BY stream_name");
        $stmt->execute([$selected_class_id]);
    } else {
        // Get all streams for the school (when not viewing a specific timetable)
        $stmt = $pdo->prepare("SELECT s.* FROM streams s JOIN classes c ON s.class_id = c.id WHERE c.school_id = ? ORDER BY s.stream_name");
        $stmt->execute([$school_id]);
    }
    $streams = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch streams: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <title>Timetable - <?php echo htmlspecialchars($school_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #5f6368;
            --bg-color: #F0F4F9;
            --card-bg: #F0F4F9;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--bg-color);
            font-family: 'Google Sans', 'Roboto', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            color: #202124;
        }

        .main-content {
            margin-bottom: 20px;
        }

        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 60px;
            text-align: center;
        }

        .card {
            background: var(--bg-color);
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
            text-align: center;
        }

        .form-control {
            border: 1px solid #dadce0;
            border-radius: 25px;
            padding: 10px 12px;
            font-size: 14px;
            background: var(--bg-color);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
            background: var(--bg-color);
        }

        .btn {
            padding: 10px 24px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-primary {
            background: #FF6B35;
            color: white;
        }

        .btn-primary:hover {
            background: #e55a2b;
        }

        .btn-success {
            background: #137333;
            color: white;
        }

        .btn-success:hover {
            background: #0d5e2e;
        }

        .btn-action {
            background: transparent;
            color: #FF6B35;
            border: none;
            cursor: pointer;
            margin-right: 4px;
            padding: 0;
        }

        .btn-action:hover {
            color: #e55a2b;
        }

        .action-buttons-cell {
            display: flex;
            gap: 4px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border: 2px solid #000;
            margin: 0;
            font-family: 'Times New Roman', Times, serif;
        }

        .table thead {
            background: #f0f0f0;
            border-bottom: 2px solid #000;
        }

        .table thead th {
            background: #f0f0f0;
            border: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 12px;
            font-weight: bold;
            color: #000;
        }

        .table td {
            padding: 12px;
            border: 2px solid #000;
            color: #000;
            font-size: 13px;
        }

        .table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            margin: 0;
            padding: 0;
        }
        
        /* Google Search Console Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.32);
            font-family: 'Roboto', 'Segoe UI', Arial, sans-serif;
        }
        
        .modal-content {
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 24px;
            max-width: 400px;
            width: 90%;
            margin: 15% auto;
            text-align: center;
            box-shadow: 0 24px 38px 3px rgba(0,0,0,0.14), 0 9px 46px 8px rgba(0,0,0,0.12);
            animation: modalSlideIn 0.3s ease-out;
            border: none;
            position: relative;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            margin-bottom: 12px;
        }
        
        .modal-header h3 {
            margin: 0 0 8px 0;
            font-size: 20px;
            font-weight: 400;
            color: #202124;
            line-height: 24px;
        }
        
        .close {
            position: absolute;
            top: 12px;
            right: 12px;
            background: none;
            border: none;
            font-size: 20px;
            color: #5f6368;
            cursor: pointer;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.2s;
        }
        
        .close:hover {
            background: #f1f3f4;
        }
        
        .modal-body {
            margin-bottom: 16px;
        }
        
        .modal-body p {
            margin: 0;
            font-size: 14px;
            color: #5f6368;
            line-height: 20px;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 16px;
            padding-top: 16px;
            gap: 8px;
        }
        
        .modal-footer button {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            letter-spacing: 0.25px;
            text-transform: uppercase;
            transition: background 0.2s;
        }
        
        .modal-footer .btn-cancel {
            background: transparent;
            color: #1a73e8;
        }
        
        .modal-footer .btn-cancel:hover {
            background: #f1f3f4;
        }
        
        .modal-footer .btn-confirm {
            background: #1a73e8;
            color: white;
        }
        
        .modal-footer .btn-confirm:hover {
            background: #1557b0;
        }
        
        .page-title {
            font-size: 22px;
            font-weight: 400;
            color: #202124;
            margin-bottom: 24px;
            text-align: center;
        }

        /* Cards */
        .card {
            background: var(--bg-color);
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 24px;
            text-align: center;
        }

        .card-title {
            font-size: 18px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
            text-align: center;
        }

        .form-control {
            border: 1px solid #dadce0;
            border-radius: 25px;
            padding: 10px 12px;
            font-size: 14px;
            background: var(--bg-color);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
            background: var(--bg-color);
        }
        
        .btn {
            padding: 10px 24px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .btn-primary {
            background: #FF6B35;
            color: white;
        }
        
        .btn-primary:hover {
            background: #e55a2b;
        }
        
        .btn-outline-primary {
            background: white;
            color: #FF6B35;
            border: 1px solid #FF6B35;
        }
        
        .btn-outline-primary:hover {
            background: #fff3e0;
        }
        
        .table {
            border-collapse: collapse;
            background: var(--bg-color);
            border: 1px solid #e0e0e0;
            width: 100%;
            margin: 0;
        }
        
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        
        .table thead {
            background: #f0f0f0;
            border-bottom: 2px solid #000;
        }

        .table thead th {
            background: #f0f0f0;
            border: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 12px;
            font-weight: bold;
            color: #000;
        }
        
        .table td {
            padding: 12px;
            border: 1px solid #e0e0e0;
            color: #202124;
            font-size: 13px;
        }
        
        .table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        .table tbody tr:hover {
            background: #f1f3f4;
        }
        
        .form-label {
            display: block;
            margin-bottom: 4px;
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        .mb-3 {
            margin-bottom: 16px;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 16px;
        }
        
        .alert-success {
            background: #e6f4ea;
            color: #137333;
            border: 1px solid rgba(19, 115, 51, 0.1);
        }
        
        .alert-danger {
            background: #fce8e6;
            color: #c5221f;
            border: 1px solid rgba(197, 34, 31, 0.1);
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .badge-draft {
            background: #f1f3f4;
            color: #5f6368;
        }
        
        .badge-active {
            background: #e6f4ea;
            color: #137333;
        }
        
        .badge-archived {
            background: #fce8e6;
            color: #c5221f;
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-danger {
            background: #c5221f;
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            html, body {
                overflow-x: hidden;
                position: relative;
            }

            .main-content {
                margin-left: 0;
                padding: 0;
            }

            .page-title {
                font-size: 22px;
                font-weight: 400;
                margin-bottom: 24px;
                padding: 16px;
            }

            .card {
                padding: 16px;
                margin: 0 16px 16px 16px;
            }

            .card[style*="padding: 0"] {
                padding: 0 !important;
                margin: 0 8px 16px 8px !important;
            }

            .card:nth-last-child(1) {
                margin: 0 0 16px 0 !important;
            }

            .btn {
                width: 100%;
            }

            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                border-radius: 8px;
                width: 100%;
                margin: 0;
                padding: 0;
            }

            .table {
                min-width: 600px;
                width: 100%;
            }

            .action-buttons {
                flex-direction: column;
                padding: 16px;
                margin-bottom: 16px;
            }

            .d-flex.flex-column {
                gap: 8px;
                padding: 16px;
                margin-bottom: 16px;
            }

            .btn {
                width: 100%;
            }

            .table-responsive {
                margin: 0;
                padding: 0;
                overflow-x: auto;
            }

            .table {
                width: 100%;
                min-width: 600px;
            }
        }

        /* Icon colors */
        .quick-access-item:nth-child(1) .quick-access-icon { background: #e8f0fe; color: #4285F4; }
        .quick-access-item:nth-child(2) .quick-access-icon { background: #fce8e6; color: #EA4335; }
        .quick-access-item:nth-child(3) .quick-access-icon { background: #e6f4ea; color: #00AC47; }
        .quick-access-item:nth-child(4) .quick-access-icon { background: #fef7e0; color: #FFBA00; }
        .quick-access-item:nth-child(5) .quick-access-icon { background: #e8f0fe; color: #0066DA; }
        .quick-access-item:nth-child(6) .quick-access-icon { background: #fce8e6; color: #4285F4; }
        .material-symbols-outlined {
            font-size: 24px;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="dashboard-page">
    <?php require_once 'includes/header.php'; ?>
    <?php $active_page = 'timetable'; require_once 'includes/sidebar.php'; ?>
    
    <br>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <h1 class="page-title">Timetable Management</h1>
        <!-- Calendar Status -->
        <div class="card" style="background: rgba(255, 107, 53, 0.85); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3); box-shadow: 0 8px 32px rgba(255, 107, 53, 0.3); padding: 40px; min-height: 150px;">
            <?php if ($calendar_status['is_holiday']): ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 12px;">
                    <span class="material-symbols-outlined" style="color: white; font-size: 32px;">beach_access</span>
                    <div>
                        <p style="color: white; font-weight: 600; margin: 0; font-size: 16px;">
                            School is on Holiday
                        </p>
                        <p style="color: white; margin: 6px 0 0 0; font-size: 14px;">
                            <?php echo htmlspecialchars($calendar_status['current_holiday']['holiday_name']); ?>
                        </p>
                        <p style="color: white; margin: 4px 0 0 0; font-size: 13px; opacity: 0.9;">
                            <?php echo date('M j, Y', strtotime($calendar_status['current_holiday']['start_date'])); ?> -
                            <?php echo date('M j, Y', strtotime($calendar_status['current_holiday']['end_date'])); ?>
                        </p>
                    </div>
                </div>
                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.3);">
                    <p style="color: white; margin: 0; font-size: 13px;">
                        <span class="material-symbols-outlined" style="margin-right: 8px;">calendar_month</span>
                        Academic Year: <?php echo $calendar_status['current_year']; ?>
                    </p>
                    <p style="color: white; margin: 8px 0 0 0; font-size: 13px;">
                        <span class="material-symbols-outlined" style="margin-right: 8px;">schedule</span>
                        Today: <?php echo date('F j, Y'); ?>
                    </p>
                </div>
            <?php elseif ($calendar_status['school_status'] === 'break'): ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 12px;">
                    <span class="material-symbols-outlined" style="color: white; font-size: 32px;">pause_circle</span>
                    <div>
                        <p style="color: white; font-weight: 600; margin: 0; font-size: 16px;">
                            School is on Break
                        </p>
                        <p style="color: white; margin: 6px 0 0 0; font-size: 14px;">No active term is currently set. Please activate a term in the Calendar.</p>
                    </div>
                </div>
                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.3);">
                    <p style="color: white; margin: 0; font-size: 13px;">
                        <span class="material-symbols-outlined" style="margin-right: 8px;">calendar_month</span>
                        Academic Year: <?php echo $calendar_status['current_year']; ?>
                    </p>
                    <p style="color: white; margin: 8px 0 0 0; font-size: 13px;">
                        <span class="material-symbols-outlined" style="margin-right: 8px;">schedule</span>
                        Today: <?php echo date('F j, Y'); ?>
                    </p>
                </div>
            <?php else: ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 12px;">
                    <span class="material-symbols-outlined" style="color: white; font-size: 32px;">school</span>
                    <div>
                        <p style="color: white; font-weight: 600; margin: 0; font-size: 16px;">
                            School is in Session
                        </p>
                        <p style="color: white; margin: 6px 0 0 0; font-size: 14px;">
                            <?php if ($calendar_status['current_term']): ?>
                                Active Term: <?php echo htmlspecialchars($calendar_status['current_term']['term_name']); ?>
                            <?php else: ?>
                                Year: <?php echo $calendar_status['current_year']; ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.3);">
                    <p style="color: white; margin: 0; font-size: 13px;">
                        <span class="material-symbols-outlined" style="margin-right: 8px;">calendar_month</span>
                        Academic Year: <?php echo $calendar_status['current_year']; ?>
                    </p>
                    <p style="color: white; margin: 8px 0 0 0; font-size: 13px;">
                        <span class="material-symbols-outlined" style="margin-right: 8px;">schedule</span>
                        Today: <?php echo date('F j, Y'); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Timetable Statistics -->
        <div class="card">
            <h2 class="card-title">Timetable Statistics</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px;">
                <?php
                $totalTimetables = 0;
                $activeTimetables = 0;
                $totalAssignments = 0;
                $totalSlots = 0;

                try {
                    // Count timetables
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM timetables WHERE school_id = ?");
                    $stmt->execute([$school_id]);
                    $totalTimetables = $stmt->fetch()['count'];

                    // Count active timetables
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM timetables WHERE school_id = ? AND status = 'active'");
                    $stmt->execute([$school_id]);
                    $activeTimetables = $stmt->fetch()['count'];

                    // Count assignments
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM timetable_assignments WHERE school_id = ?");
                    $stmt->execute([$school_id]);
                    $totalAssignments = $stmt->fetch()['count'];

                    // Count time slots
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM timetable_slots WHERE school_id = ?");
                    $stmt->execute([$school_id]);
                    $totalSlots = $stmt->fetch()['count'];
                } catch (PDOException $e) {
                    error_log("Failed to fetch timetable stats: " . $e->getMessage());
                }
                ?>
                <div style="background: #e8f0fe; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #1967d2;"><?php echo $totalTimetables; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Timetables</div>
                </div>
                <div style="background: #e6f4ea; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #137333;"><?php echo $activeTimetables; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Active Timetables</div>
                </div>
                <div style="background: #fef7e0; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #b06000;"><?php echo $totalAssignments; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Total Assignments</div>
                </div>
                <div style="background: #fce8e6; padding: 16px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 24px; font-weight: 600; color: #c5221f;"><?php echo $totalSlots; ?></div>
                    <div style="font-size: 12px; color: #5f6368;">Time Slots</div>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <?php echo htmlspecialchars($error); ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($selected_timetable_id): ?>
            <!-- View Timetable -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 class="card-title" style="margin-bottom: 0;">Timetable View</h2>
                    <a href="timetable" class="btn btn-secondary">
                        <span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">arrow_back</span> Back to Timetables
                    </a>
                </div>
                
                <?php if ($selected_timetable): ?>
                    <div style="margin-bottom: 20px; padding: 16px; background: #f8f9fa; border-radius: 8px;">
                        <h3 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($selected_timetable['name']); ?></h3>
                        <p style="margin: 0; color: #5f6368;">
                            <strong>Class:</strong> <?php echo htmlspecialchars($selected_timetable['class_name'] ?? '-'); ?> | 
                            <strong>Year:</strong> <?php echo $selected_timetable['year']; ?> | 
                            <strong>Term:</strong> <?php echo htmlspecialchars($selected_timetable['term']); ?> | 
                            <strong>Type:</strong> <?php echo ucfirst($selected_timetable['timetable_type']); ?>
                        </p>
                    </div>
                    
                    <!-- Assignment Form -->
                    <div class="card">
                        <h2 class="card-title">Assign Subject & Teacher to Time Slot</h2>
                        <form method="POST" onsubmit="return validateAssignmentForm(event)">
                            <input type="hidden" name="timetable_id" value="<?php echo $selected_timetable_id; ?>">
                            <input type="hidden" name="class_id" value="<?php echo $selected_timetable['class_id']; ?>">
                            <div class="row mb-3" style="gap: 12px;">
                                <div class="col-md-3">
                                    <label class="form-label">Time Slot *</label>
                                    <select class="form-control" name="slot_id" required onchange="checkAllConflicts()" style="border-radius: 25px; border: 1px solid #dadce0;">
                                        <option value="">Select Time Slot</option>
                                        <?php foreach ($time_slots as $slot): ?>
                                            <option value="<?php echo $slot['id']; ?>">
                                                <?php echo htmlspecialchars($slot['day_of_week']); ?> -
                                                <?php echo htmlspecialchars($slot['start_time']); ?> to
                                                <?php echo htmlspecialchars($slot['end_time']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Stream *</label>
                                    <select class="form-control" name="stream_id" required onchange="checkStreamConflict(this)" style="border-radius: 25px; border: 1px solid #dadce0;">
                                        <option value="">Select Stream</option>
                                        <?php foreach ($streams as $stream): ?>
                                            <option value="<?php echo $stream['id']; ?>"><?php echo htmlspecialchars($stream['stream_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="stream-conflict-error" class="text-danger mt-1" style="font-size: 0.875rem;"></div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Subject *</label>
                                    <select class="form-control" name="subject_id" required style="border-radius: 25px; border: 1px solid #dadce0;">
                                        <option value="">Select Subject</option>
                                        <?php foreach ($subjects as $subject): ?>
                                            <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['subject_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Teacher *</label>
                                    <select class="form-control" name="teacher_id" required onchange="checkTeacherConflict(this)" style="border-radius: 25px; border: 1px solid #dadce0;">
                                        <option value="">Select Teacher</option>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <option value="<?php echo $teacher['id']; ?>">
                                                <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="teacher-conflict-error" class="text-danger mt-1" style="font-size: 0.875rem;"></div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="2" placeholder="Optional notes..." style="border-radius: 25px; border: 1px solid #dadce0;"></textarea>
                            </div>
                            <button type="submit" name="create_assignment" class="btn btn-primary" style="border-radius: 25px;">
                                <span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">add</span> Add Assignment
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($timetable_assignments)): ?>
                    <div class="alert alert-info">
                        No assignments found for this timetable. Create time slots and assign subjects/teachers to them.
                    </div>
                <?php else: ?>
                    <div class="card" style="padding: 0;">
                        <h2 class="card-title" style="padding: 24px 24px 16px 24px;">All Assignments</h2>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Day</th>
                                        <th>Time</th>
                                        <th>Stream</th>
                                        <th>Subject</th>
                                        <th>Teacher</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($timetable_assignments as $assignment): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($assignment['day_of_week']); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['start_time']); ?> - <?php echo htmlspecialchars($assignment['end_time']); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['stream_name']); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['subject_name']); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['teacher_name']); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['notes'] ?? '-'); ?></td>
                                            <td>
                                                <div class="action-buttons-cell">
                                                    <button type="button" class="btn btn-sm btn-action" onclick="confirmDeleteAssignment(<?php echo $assignment['id']; ?>)">
                                                        <span class="material-symbols-outlined" style="color: #d93025;">delete</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
        
        <!-- Create Timetable -->
        <div class="card">
            <h2 class="card-title">Create New Timetable</h2>
            <form method="POST">
                <div class="row mb-3" style="gap: 12px;">
                    <div class="col-md-6">
                        <label class="form-label">Timetable Name *</label>
                        <input type="text" class="form-control" name="name" required placeholder="e.g., Grade 10 Weekly Timetable" style="border-radius: 25px; border: 1px solid #dadce0;">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Timetable Type</label>
                        <select class="form-control" name="timetable_type" style="border-radius: 25px; border: 1px solid #dadce0;">
                            <option value="weekly">Weekly</option>
                            <option value="daily">Daily</option>
                            <option value="exam">Exam</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3" style="gap: 12px;">
                    <div class="col-md-4">
                        <label class="form-label">Year *</label>
                        <input type="number" class="form-control" name="year" value="<?php echo date('Y'); ?>" required style="border-radius: 25px; border: 1px solid #dadce0;">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Term *</label>
                        <select class="form-control" name="term" required style="border-radius: 25px; border: 1px solid #dadce0;">
                            <option value="">Select Term</option>
                            <option value="Term 1">Term 1</option>
                            <option value="Term 2">Term 2</option>
                            <option value="Term 3">Term 3</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Class *</label>
                        <select class="form-control" name="class_id" required style="border-radius: 25px; border: 1px solid #dadce0;">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="create_timetable" class="btn btn-primary" style="border-radius: 25px;">
                    <span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">add</span> Create Timetable
                </button>
            </form>
        </div>

        <!-- Timetables List -->
        <div class="card" style="padding: 0;">
            <h2 class="card-title" style="padding: 24px 24px 16px 24px;">All Timetables</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Year</th>
                            <th>Term</th>
                            <th>Class</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($timetables)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No timetables found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($timetables as $timetable): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($timetable['name']); ?></strong></td>
                                    <td><?php echo ucfirst($timetable['timetable_type']); ?></td>
                                    <td><?php echo $timetable['year']; ?></td>
                                    <td><?php echo htmlspecialchars($timetable['term']); ?></td>
                                    <td><?php echo htmlspecialchars($timetable['class_name'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $timetable['status']; ?>">
                                            <?php echo ucfirst($timetable['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons-cell">
                                            <button class="btn btn-sm btn-action" onclick="viewTimetable(<?php echo $timetable['id']; ?>)">
                                                <span class="material-symbols-outlined">visibility</span>
                                            </button>
                                            <button class="btn btn-sm btn-action" onclick="editTimetable(<?php echo $timetable['id']; ?>)">
                                                <span class="material-symbols-outlined" style="color: #5f6368;">edit</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-action" onclick="confirmDeleteTimetable(<?php echo $timetable['id']; ?>)">
                                                <span class="material-symbols-outlined" style="color: #d93025;">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Time Slots Management -->
        <div class="card" style="padding: 0;">
            <h2 class="card-title" style="padding: 24px 24px 16px 24px;">Time Slots</h2>
            <div style="padding: 0 24px 24px 24px;">
                <div id="slot-break-conflict-error" class="text-danger mb-3" style="font-size: 0.875rem;"></div>
            <form method="POST" style="margin-bottom: 20px;">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Days of Week *</label>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Monday" id="day-monday">
                                <label class="form-check-label" for="day-monday">Monday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Tuesday" id="day-tuesday">
                                <label class="form-check-label" for="day-tuesday">Tuesday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Wednesday" id="day-wednesday">
                                <label class="form-check-label" for="day-wednesday">Wednesday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Thursday" id="day-thursday">
                                <label class="form-check-label" for="day-thursday">Thursday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Friday" id="day-friday">
                                <label class="form-check-label" for="day-friday">Friday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Saturday" id="day-saturday">
                                <label class="form-check-label" for="day-saturday">Saturday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Sunday" id="day-sunday">
                                <label class="form-check-label" for="day-sunday">Sunday</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Start Time *</label>
                        <input type="time" class="form-control" name="start_time" required onchange="checkSlotBreakConflict()">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">End Time *</label>
                        <input type="time" class="form-control" name="end_time" required onchange="checkSlotBreakConflict()">
                    </div>
                </div>
                <button type="submit" name="create_slot" class="btn btn-primary" onclick="return validateSlotForm(event)">
                    <span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">add</span> Add Time Slot
                </button>
            </form>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($time_slots)): ?>
                            <tr>
                                <td colspan="4" class="text-center">No time slots found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($time_slots as $slot): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($slot['day_of_week']); ?></td>
                                    <td><?php echo htmlspecialchars($slot['start_time']); ?></td>
                                    <td><?php echo htmlspecialchars($slot['end_time']); ?></td>
                                    <td>
                                        <div class="action-buttons-cell">
                                            <button class="btn btn-sm btn-action" onclick="editSlot(<?php echo $slot['id']; ?>, '<?php echo htmlspecialchars($slot['day_of_week']); ?>', '<?php echo htmlspecialchars($slot['start_time']); ?>', '<?php echo htmlspecialchars($slot['end_time']); ?>')">
                                                <span class="material-symbols-outlined" style="color: #5f6368;">edit</span>
                                            </button>
                                            <button class="btn btn-sm btn-action" onclick="deleteSlot(<?php echo $slot['id']; ?>)">
                                                <span class="material-symbols-outlined" style="color: #d93025;">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- School Breaks Management -->
        <div class="card" style="padding: 0;">
            <h2 class="card-title" style="padding: 24px 24px 16px 24px;">School-Wide Breaks</h2>
            <div style="padding: 0 24px 24px 24px;">
                <p style="color: #5f6368; margin-bottom: 20px;">These breaks apply to all timetables in the school (e.g., lunch, short break, recess)</p>
                <form method="POST" style="margin-bottom: 20px;">
                    <div class="row mb-3" style="gap: 12px;">
                        <div class="col-md-3">
                            <label class="form-label">Break Name *</label>
                            <input type="text" class="form-control" name="break_name" placeholder="e.g., Morning Break" required style="border-radius: 25px; border: 1px solid #dadce0;">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Break Type *</label>
                            <select class="form-control" name="break_type" required style="border-radius: 25px; border: 1px solid #dadce0;">
                                <option value="short_break">Short Break</option>
                                <option value="lunch_break">Lunch Break</option>
                                <option value="recess">Recess</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Start Time *</label>
                            <input type="time" class="form-control" name="start_time" required style="border-radius: 25px; border: 1px solid #dadce0;">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">End Time *</label>
                            <input type="time" class="form-control" name="end_time" required style="border-radius: 25px; border: 1px solid #dadce0;">
                        </div>
                    </div>
                    <button type="submit" name="create_break" class="btn btn-primary" style="border-radius: 25px;">
                        <span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">add</span> Add School Break
                    </button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Break Name</th>
                            <th>Type</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($school_breaks)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No school breaks found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($school_breaks as $break): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($break['break_name']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $break['break_type'])); ?></td>
                                    <td><?php echo htmlspecialchars($break['start_time']); ?></td>
                                    <td><?php echo htmlspecialchars($break['end_time']); ?></td>
                                    <td>
                                        <div class="action-buttons-cell">
                                            <button type="button" class="btn btn-sm btn-action" onclick="confirmDeleteBreak(<?php echo $break['id']; ?>)">
                                                <span class="material-symbols-outlined" style="color: #d93025;">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewTimetable(id) {
            window.location.href = 'timetable/' + id;
        }
        
        function editTimetable(id) {
            // TODO: Implement edit timetable functionality
            alert('Edit timetable functionality coming soon');
        }
        
        function editSlot(id, day, startTime, endTime) {
            // Find the row and replace it with an edit form
            const row = document.querySelector(`button[onclick*="editSlot(${id}"]`).closest('tr');
            if (row) {
                row.innerHTML = `
                    <td>
                        <select class="form-control" name="day_of_week" required>
                            <option value="Monday" ${day === 'Monday' ? 'selected' : ''}>Monday</option>
                            <option value="Tuesday" ${day === 'Tuesday' ? 'selected' : ''}>Tuesday</option>
                            <option value="Wednesday" ${day === 'Wednesday' ? 'selected' : ''}>Wednesday</option>
                            <option value="Thursday" ${day === 'Thursday' ? 'selected' : ''}>Thursday</option>
                            <option value="Friday" ${day === 'Friday' ? 'selected' : ''}>Friday</option>
                            <option value="Saturday" ${day === 'Saturday' ? 'selected' : ''}>Saturday</option>
                            <option value="Sunday" ${day === 'Sunday' ? 'selected' : ''}>Sunday</option>
                        </select>
                    </td>
                    <td>
                        <input type="time" class="form-control" name="start_time" value="${startTime}" required>
                    </td>
                    <td>
                        <input type="time" class="form-control" name="end_time" value="${endTime}" required>
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-success" onclick="saveSlot(${id}, this)">
                            <span class="material-symbols-outlined">save</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="location.reload()">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </td>
                `;
            }
        }
        
        function saveSlot(id, button) {
            const row = button.closest('tr');
            const dayOfWeek = row.querySelector('select[name="day_of_week"]').value;
            const startTime = row.querySelector('input[name="start_time"]').value;
            const endTime = row.querySelector('input[name="end_time"]').value;
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="slot_id" value="${id}">
                <input type="hidden" name="day_of_week" value="${dayOfWeek}">
                <input type="hidden" name="start_time" value="${startTime}">
                <input type="hidden" name="end_time" value="${endTime}">
                <input type="hidden" name="update_slot" value="1">
            `;
            document.body.appendChild(form);
            form.submit();
        }
        
        function deleteSlot(id) {
            if (confirm('Are you sure you want to delete this time slot?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="slot_id" value="${id}">
                    <input type="hidden" name="delete_slot" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function checkAllConflicts() {
            const teacherSelect = document.querySelector('select[name="teacher_id"]');
            const streamSelect = document.querySelector('select[name="stream_id"]');
            const slotSelect = document.querySelector('select[name="slot_id"]');
            
            if (teacherSelect && teacherSelect.value) {
                checkTeacherConflict(teacherSelect);
            }
            if (streamSelect && streamSelect.value) {
                checkStreamConflict(streamSelect);
            }
            if (slotSelect && slotSelect.value) {
                checkHolidayConflict();
            }
        }
        
        function checkHolidayConflict() {
            const slotId = document.querySelector('select[name="slot_id"]').value;
            const errorDiv = document.getElementById('holiday-conflict-error') || createHolidayErrorDiv();
            
            if (!slotId) {
                errorDiv.textContent = '';
                return;
            }
            
            // Make AJAX request to check for holiday conflicts
            fetch('timetable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `check_holiday_conflict=1&slot_id=${slotId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.conflict) {
                    errorDiv.textContent = data.message;
                } else {
                    errorDiv.textContent = '';
                }
            })
            .catch(error => {
                console.error('Error checking holiday conflict:', error);
            });
        }
        
        function createHolidayErrorDiv() {
            const slotSelect = document.querySelector('select[name="slot_id"]');
            const errorDiv = document.createElement('div');
            errorDiv.id = 'holiday-conflict-error';
            errorDiv.className = 'text-danger mt-1';
            errorDiv.style.fontSize = '0.875rem';
            slotSelect.parentNode.appendChild(errorDiv);
            return errorDiv;
        }
        
        function validateAssignmentForm(event) {
            const teacherError = document.getElementById('teacher-conflict-error');
            const streamError = document.getElementById('stream-conflict-error');
            const holidayError = document.getElementById('holiday-conflict-error');
            
            if (teacherError && teacherError.textContent.trim() !== '') {
                event.preventDefault();
                showModal('Teacher Conflict', teacherError.textContent.trim());
                return false;
            }
            
            if (streamError && streamError.textContent.trim() !== '') {
                event.preventDefault();
                showModal('Stream Conflict', streamError.textContent.trim());
                return false;
            }
            
            if (holidayError && holidayError.textContent.trim() !== '') {
                event.preventDefault();
                showModal('Holiday Conflict', holidayError.textContent.trim());
                return false;
            }
            
            return true;
        }
        
        function checkTeacherConflict(selectElement) {
            const teacherId = selectElement.value;
            const slotId = document.querySelector('select[name="slot_id"]').value;
            const errorDiv = document.getElementById('teacher-conflict-error');
            
            if (!teacherId || !slotId) {
                errorDiv.textContent = '';
                return;
            }
            
            // Make AJAX request to check for conflicts
            fetch('index.php?route=timetable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `check_teacher_conflict=1&teacher_id=${teacherId}&slot_id=${slotId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.conflict) {
                    errorDiv.textContent = data.message;
                    selectElement.classList.add('is-invalid');
                } else {
                    errorDiv.textContent = '';
                    selectElement.classList.remove('is-invalid');
                }
            })
            .catch(error => {
                console.error('Error checking teacher conflict:', error);
            });
        }
        
        function checkStreamConflict(selectElement) {
            const streamId = selectElement.value;
            const slotId = document.querySelector('select[name="slot_id"]').value;
            const classId = document.querySelector('input[name="class_id"]')?.value || document.querySelector('select[name="class_id"]')?.value;
            const errorDiv = document.getElementById('stream-conflict-error');
            
            if (!streamId || !slotId || !classId) {
                errorDiv.textContent = '';
                return;
            }
            
            // Make AJAX request to check for conflicts
            fetch('index.php?route=timetable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `check_stream_conflict=1&stream_id=${streamId}&slot_id=${slotId}&class_id=${classId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.conflict) {
                    errorDiv.textContent = data.message;
                    selectElement.classList.add('is-invalid');
                } else {
                    errorDiv.textContent = '';
                    selectElement.classList.remove('is-invalid');
                }
            })
            .catch(error => {
                console.error('Error checking stream conflict:', error);
            });
        }
        
        function checkSlotBreakConflict() {
            const startTime = document.querySelector('input[name="start_time"]').value;
            const endTime = document.querySelector('input[name="end_time"]').value;
            const errorDiv = document.getElementById('slot-break-conflict-error');
            
            if (!startTime || !endTime) {
                errorDiv.textContent = '';
                return;
            }
            
            // Make AJAX request to check for break conflicts
            fetch('index.php?route=timetable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `check_slot_break_conflict=1&start_time=${startTime}&end_time=${endTime}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.conflict) {
                    errorDiv.textContent = data.message;
                } else {
                    errorDiv.textContent = '';
                }
            })
            .catch(error => {
                console.error('Error checking slot break conflict:', error);
            });
        }
        
        function validateSlotForm(event) {
            const errorDiv = document.getElementById('slot-break-conflict-error');
            if (errorDiv && errorDiv.textContent.trim() !== '') {
                event.preventDefault();
                return false;
            }
            return true;
        }
        
        // Simple Modal Functions
        let confirmCallback = null;
        
        function showModal(title, message, onConfirm) {
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalMessage').textContent = message;
            document.getElementById('confirmModal').style.display = 'block';
            confirmCallback = onConfirm;
        }
        
        function closeModal() {
            document.getElementById('confirmModal').style.display = 'none';
            confirmCallback = null;
        }
        
        // Confirm button click handler
        document.getElementById('confirmBtn').onclick = function() {
            if (confirmCallback) {
                confirmCallback();
            }
            closeModal();
        };
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('confirmModal');
            if (event.target == modal) {
                closeModal();
            }
        };
        
        // Logout function
        function logout() {
            showModal('Logout', 'Are you sure you want to logout?', function() {
                window.location.href = 'index.php?route=logout';
            });
        }
        
        // Delete slot function
        function deleteSlot(id) {
            showModal('Delete Time Slot', 'Are you sure you want to delete this time slot?', function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="slot_id" value="${id}">
                    <input type="hidden" name="delete_slot" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            });
        }
        
        // Delete assignment function
        function confirmDeleteAssignment(id) {
            showModal('Delete Assignment', 'Are you sure you want to delete this assignment?', function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="assignment_id" value="${id}">
                    <input type="hidden" name="delete_assignment" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            });
        }
        
        // Delete timetable function
        function confirmDeleteTimetable(id) {
            showModal('Delete Timetable', 'Are you sure you want to delete this timetable?', function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="timetable_id" value="${id}">
                    <input type="hidden" name="delete_timetable" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            });
        }
        
        // Delete school break function
        function confirmDeleteBreak(id) {
            showModal('Delete School Break', 'Are you sure you want to delete this school break?', function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="break_id" value="${id}">
                    <input type="hidden" name="delete_break" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            });
        }
    </script>
    <script src="../assets/js/notifications.js"></script>

    <?php require_once '../includes/copywrite.php'; ?>
</body>
</html>
