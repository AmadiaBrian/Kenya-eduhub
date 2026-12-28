<?php
// Classes Management API
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

$school_id = get_current_school_id();

function persistSchoolClassOrder($pdo, $school_id, $class_ids) {
    if (empty($class_ids)) {
        return;
    }

    $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM classes WHERE school_id = ?");
    $stmt->execute([$school_id]);
    $offset = (int)$stmt->fetchColumn() + count($class_ids) + 1;

    $stmt = $pdo->prepare("UPDATE classes SET sort_order = sort_order + ? WHERE school_id = ?");
    $stmt->execute([$offset, $school_id]);

    $stmt = $pdo->prepare("UPDATE classes SET sort_order = ? WHERE id = ? AND school_id = ?");
    foreach ($class_ids as $index => $class_id) {
        $stmt->execute([$index + 1, $class_id, $school_id]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check auth without strict token verification for debugging
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['school_id'])) {
        error_response('Unauthorized - No school session found', 401);
    }
    
    // require_school_auth();
    
    try {
        $query = "SELECT c.*, s.school_type as class_level,
                  (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count,
                  (SELECT COUNT(*) FROM streams WHERE class_id = c.id) as stream_count
                  FROM classes c
                  JOIN schools s ON c.school_id = s.id
                  WHERE c.school_id = ?
                  ORDER BY c.sort_order, c.class_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$school_id]);
        $classes = $stmt->fetchAll();
        
        success_response($classes, 'Classes retrieved successfully');
        
    } catch (PDOException $e) {
        error_log("Failed to fetch classes: " . $e->getMessage());
        error_response('Failed to fetch classes', 500);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_school_auth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        error_response('Invalid input data');
    }
    
    $required_fields = ['class_name'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            error_response("Field '$field' is required");
        }
    }
    
    $class_name = sanitize_input($input['class_name']);
    $capacity = !empty($input['capacity']) ? (int)$input['capacity'] : 0;
    $sort_order = filter_var($input['sort_order'] ?? null, FILTER_VALIDATE_INT);
    if (isset($input['sort_order']) && ($sort_order === false || $sort_order < 1)) {
        error_response('Class order must be a positive whole number');
    }
    
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id FROM classes WHERE school_id = ? ORDER BY sort_order, id FOR UPDATE");
        $stmt->execute([$school_id]);
        $class_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $new_position = $sort_order === false ? count($class_ids) + 1 : $sort_order;
        if ($new_position > count($class_ids) + 1) {
            $pdo->rollBack();
            error_response('Class order must be between 1 and ' . (count($class_ids) + 1));
        }

        // Get school_type to use as class_level
        $stmt = $pdo->prepare("SELECT school_type FROM schools WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch();
        $class_level = $school['school_type'] ?? 'Primary';
        
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM classes WHERE school_id = ?");
        $stmt->execute([$school_id]);
        $temporary_order = (int)$stmt->fetchColumn() + 1;

        $stmt = $pdo->prepare("INSERT INTO classes (school_id, class_name, class_level, capacity, sort_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$school_id, $class_name, $class_level, $capacity, $temporary_order]);
        
        $class_id = $pdo->lastInsertId();
        array_splice($class_ids, $new_position - 1, 0, [(int)$class_id]);
        persistSchoolClassOrder($pdo, $school_id, $class_ids);
        $pdo->commit();
        
        log_security_event('CLASS_ADDED', "Class added: $class_name (School ID: $school_id)");
        
        success_response(['class_id' => $class_id], 'Class added successfully');
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Failed to add class: " . $e->getMessage());
        error_response('Failed to add class', 500);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    require_school_auth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['class_id'])) {
        error_response('Class ID is required');
    }
    
    $class_id = (int)$input['class_id'];
    $sort_order = null;
    if (isset($input['sort_order'])) {
        $sort_order = filter_var($input['sort_order'], FILTER_VALIDATE_INT);
        if ($sort_order === false || $sort_order < 1) {
            error_response('Class order must be a positive whole number');
        }
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ?");
        $stmt->execute([$class_id, $school_id]);
        if (!$stmt->fetch()) {
            error_response('Class not found', 404);
        }
    } catch (PDOException $e) {
        error_log("Class verification failed: " . $e->getMessage());
        error_response('Database error', 500);
    }
    
    $update_fields = [];
    $params = [];
    
    if (!empty($input['class_name'])) {
        $update_fields[] = "class_name = ?";
        $params[] = sanitize_input($input['class_name']);
    }
    if (isset($input['capacity'])) {
        $update_fields[] = "capacity = ?";
        $params[] = (int)$input['capacity'];
    }
    
    if (empty($update_fields) && $sort_order === null) {
        error_response('No fields to update');
    }

    try {
        // Keep class_level aligned with the school's configured type.
        $stmt = $pdo->prepare("SELECT school_type FROM schools WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch();
        $update_fields[] = "class_level = ?";
        $params[] = $school['school_type'] ?? 'Primary';

        $class_ids = [];
        if ($sort_order !== null) {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT id FROM classes WHERE school_id = ? ORDER BY sort_order, id FOR UPDATE");
            $stmt->execute([$school_id]);
            $class_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $class_count = count($class_ids);

            if ($sort_order > $class_count) {
                $pdo->rollBack();
                error_response('Class order must be between 1 and ' . $class_count);
            }

            $current_position = array_search($class_id, $class_ids, true);
            if ($current_position === false) {
                $pdo->rollBack();
                error_response('Class not found', 404);
            }

            array_splice($class_ids, $current_position, 1);
            array_splice($class_ids, $sort_order - 1, 0, [$class_id]);
        }

        $params[] = $class_id;
        $params[] = $school_id;
        $query = "UPDATE classes SET " . implode(', ', $update_fields) . " WHERE id = ? AND school_id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        if ($sort_order !== null) {
            persistSchoolClassOrder($pdo, $school_id, $class_ids);
            $pdo->commit();
        }
        
        log_security_event('CLASS_UPDATED', "Class updated: ID $class_id (School ID: $school_id)");
        
        success_response([], 'Class updated successfully');
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Failed to update class: " . $e->getMessage());
        error_response('Failed to update class', 500);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    require_school_auth();
    
    $class_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    
    if (!$class_id) {
        error_response('Class ID is required');
    }
    
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id FROM classes WHERE school_id = ? ORDER BY sort_order, id FOR UPDATE");
        $stmt->execute([$school_id]);
        $class_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $class_position = array_search($class_id, $class_ids, true);
        if ($class_position === false) {
            $pdo->rollBack();
            error_response('Class not found', 404);
        }
        
        $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ? AND school_id = ?");
        $stmt->execute([$class_id, $school_id]);
        array_splice($class_ids, $class_position, 1);
        persistSchoolClassOrder($pdo, $school_id, $class_ids);
        $pdo->commit();
        
        log_security_event('CLASS_DELETED', "Class deleted: ID $class_id (School ID: $school_id)");
        
        success_response([], 'Class deleted successfully');
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Failed to delete class: " . $e->getMessage());
        error_response('Failed to delete class', 500);
    }
    
} else {
    error_response('Invalid request method', 405);
}
?>
