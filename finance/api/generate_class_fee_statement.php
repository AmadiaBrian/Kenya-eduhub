<?php
// Class Fee Statement Generation API for Finance Managers
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

function sendFinanceClassStatementJson(array $data, int $status = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

// Check if finance manager is logged in
if (!isset($_SESSION['finance_manager_id'])) {
    sendFinanceClassStatementJson(['success' => false, 'error' => 'Unauthorized'], 401);
}

$finance_manager_id = $_SESSION['finance_manager_id'];
$school_id = $_SESSION['school_id'] ?? null;
if (!$school_id) {
    sendFinanceClassStatementJson(['success' => false, 'error' => 'Finance account is not linked to a school'], 403);
}

// Load calendar helpers
require_once __DIR__ . '/../../includes/calendar_helpers.php';

// Get calendar status
$calendar_status = [];
try {
    $calendar_status = getSchoolCalendarStatus($pdo, $school_id);
} catch (Throwable $e) {
    error_log('Class fee statement calendar lookup failed: ' . $e->getMessage());
}

// Get active term from calendar status
$active_term = $calendar_status['current_term']['term_name'] ?? null;

// Get terms from the calendar year as a fallback. The active enrollment year
// for the selected class is resolved after its students are loaded.
$terms = [];
try {
    $current_year = (int)($calendar_status['current_year'] ?? date('Y'));
    $stmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
    $stmt->execute([$school_id, $current_year]);
    $term_records = $stmt->fetchAll();
    foreach ($term_records as $term) {
        $terms[] = $term['term_name'];
    }
} catch (PDOException $e) {
    error_log("Failed to fetch terms: " . $e->getMessage());
    $terms = ['Term 1', 'Term 2', 'Term 3'];
}

if (empty($terms)) {
    $terms = ['Term 1', 'Term 2', 'Term 3'];
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendFinanceClassStatementJson(['success' => false, 'error' => 'Invalid request method'], 405);
}

try {
    $class_id = $_POST['class_id'] ?? null;

    if (!$class_id) {
        sendFinanceClassStatementJson(['success' => false, 'error' => 'Class ID is required'], 400);
    }

    // Get school information
    $stmt = $pdo->prepare("SELECT * FROM schools WHERE id = ?");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch();

    // Get class information
    $stmt = $pdo->prepare("SELECT c.class_name FROM classes c WHERE c.id = ?");
    $stmt->execute([$class_id]);
    $class = $stmt->fetch();

    // Get all students in the class
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, st.stream_name
                          FROM students s
                          LEFT JOIN classes c ON s.class_id = c.id
                          LEFT JOIN streams st ON s.stream_id = st.id
                          WHERE s.school_id = ? AND s.class_id = ? AND s.status = 'active'
                          ORDER BY s.first_name, s.last_name");
    $stmt->execute([$school_id, $class_id]);
    $students = $stmt->fetchAll();

    if (empty($students)) {
        sendFinanceClassStatementJson(['success' => false, 'error' => 'No students found in class'], 404);
    }

    // Use the selected class's active enrollment year, which can be ahead of
    // the server calendar year during promotion and year setup.
    $yearStmt = $pdo->prepare(
        "SELECT MAX(ay.year)
         FROM academic_years ay
         JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
         WHERE ay.school_id = ? AND se.class_id = ? AND se.status = 'active'"
    );
    $yearStmt->execute([$school_id, $class_id]);
    $active_class_year = $yearStmt->fetchColumn();
    if ($active_class_year !== false && $active_class_year !== null) {
        $current_year = (int)$active_class_year;
    }

    $termStmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
    $termStmt->execute([$school_id, $current_year]);
    $yearTerms = $termStmt->fetchAll(PDO::FETCH_COLUMN);
    if ($yearTerms) {
        $terms = $yearTerms;
    }

    // Calculate current-year fees and carry each student's earlier balances forward.
    $class_fee_data = [];
    $total_class_fees = 0;
    $total_class_paid = 0;

    foreach ($students as $student) {
        $student_id = $student['id'];

        // Get fee structure for this student's class
        $stmt = $pdo->prepare("SELECT * FROM fee_structure WHERE school_id = ? AND class_id = ? AND year = ? ORDER BY term, fee_type");
        $stmt->execute([$school_id, $class_id, $current_year]);
        $fee_structures = $stmt->fetchAll();

        // Get payments for this student
        $stmt = $pdo->prepare("SELECT * FROM fee_payments WHERE student_id = ? AND year = ? AND status = 'completed' ORDER BY payment_date DESC");
        $stmt->execute([$student_id, $current_year]);
        $payments = $stmt->fetchAll();

        $configured_fee_types = [];
        foreach ($fee_structures as $fee_structure) {
            $configured_fee_types[$fee_structure['term']][$fee_structure['fee_type']] = true;
        }

        // Calculate term-wise balances
        $term_data = [];
        $student_total_fees = 0;
        $student_total_paid = 0;

        foreach ($terms as $term) {
            $term_fees = 0;
            $term_paid = 0;
            $term_payments = [];

            // Get fee structure for this term
            foreach ($fee_structures as $fs) {
                if ($fs['term'] === $term) {
                    $term_fees += $fs['amount'];
                }
            }

            // Get payments for this term
            foreach ($payments as $payment) {
                $payment_fee_type = $payment['fee_type'] ?? 'Tuition';
                if ($payment['term'] === $term && isset($configured_fee_types[$term][$payment_fee_type])) {
                    $term_paid += $payment['amount'];
                    $term_payments[] = $payment;
                }
            }

            $term_balance = $term_fees - $term_paid;

            $term_data[$term] = [
                'fees' => $term_fees,
                'paid' => $term_paid,
                'balance' => $term_balance,
                'payments' => $term_payments
            ];

            $student_total_fees += $term_fees;
            $student_total_paid += $term_paid;
        }

        $student_year_data = [
            (int)$current_year => [
                'terms' => $term_data,
                'fees' => (float)$student_total_fees,
                'paid' => (float)$student_total_paid,
                'balance' => (float)($student_total_fees - $student_total_paid)
            ]
        ];

        // Historical balances use the class the student was enrolled in that year.
        $enrollmentStmt = $pdo->prepare(
            "SELECT ay.year, se.class_id
             FROM academic_years ay
             JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
             WHERE ay.school_id = ? AND se.student_id = ? AND ay.year < ?
             ORDER BY ay.year"
        );
        $enrollmentStmt->execute([$school_id, $student_id, $current_year]);
        $priorEnrollments = $enrollmentStmt->fetchAll(PDO::FETCH_ASSOC);
        $priorEnrollmentByYear = [];
        foreach ($priorEnrollments as $priorEnrollment) {
            $priorEnrollmentByYear[(int)$priorEnrollment['year']] = $priorEnrollment;
        }
        $prior_total_fees = 0.0;
        $prior_total_paid = 0.0;
        $priorYearData = [];
        foreach ($priorEnrollmentByYear as $priorEnrollment) {
            $prior_year = (int)$priorEnrollment['year'];
            $prior_class_id = (int)$priorEnrollment['class_id'];
            if (!$prior_class_id) {
                continue;
            }

            $priorFeeStmt = $pdo->prepare(
                "SELECT term, fee_type, amount FROM fee_structure
                 WHERE school_id = ? AND class_id = ? AND year = ?"
            );
            $priorFeeStmt->execute([$school_id, $prior_class_id, $prior_year]);
            $priorStructures = $priorFeeStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$priorStructures) {
                continue;
            }

            $priorTypes = [];
            $priorYearFees = 0.0;
            foreach ($priorStructures as $priorStructure) {
                $priorTypes[$priorStructure['term']][$priorStructure['fee_type']] = true;
                $priorYearFees += (float)$priorStructure['amount'];
            }

            $priorPaymentStmt = $pdo->prepare(
                "SELECT term, fee_type, amount FROM fee_payments
                 WHERE student_id = ? AND year = ? AND status = 'completed'"
            );
            $priorPaymentStmt->execute([$student_id, $prior_year]);
            $priorPayments = $priorPaymentStmt->fetchAll(PDO::FETCH_ASSOC);
            $priorYearPaid = 0.0;
            $priorTermsStmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
            $priorTermsStmt->execute([$school_id, $prior_year]);
            $priorTerms = $priorTermsStmt->fetchAll(PDO::FETCH_COLUMN);
            if (!$priorTerms) {
                $priorTerms = array_values(array_unique(array_column($priorStructures, 'term')));
            }
            $priorTermData = [];
            foreach ($priorTerms as $priorTerm) {
                $priorTermFees = 0.0;
                $priorTermPaid = 0.0;
                foreach ($priorStructures as $priorStructure) {
                    if ($priorStructure['term'] === $priorTerm) {
                        $priorTermFees += (float)$priorStructure['amount'];
                    }
                }
                foreach ($priorPayments as $priorPayment) {
                    $priorPaymentType = $priorPayment['fee_type'] ?? 'Tuition';
                    if ($priorPayment['term'] === $priorTerm && isset($priorTypes[$priorTerm][$priorPaymentType])) {
                        $priorTermPaid += (float)$priorPayment['amount'];
                    }
                }
                $priorYearPaid += $priorTermPaid;
                $priorTermData[$priorTerm] = [
                    'fees' => $priorTermFees,
                    'paid' => $priorTermPaid,
                    'balance' => $priorTermFees - $priorTermPaid,
                    'payments' => []
                ];
            }

            $prior_total_fees += $priorYearFees;
            $prior_total_paid += $priorYearPaid;
            $priorYearData[$prior_year] = [
                'fees' => $priorYearFees,
                'paid' => $priorYearPaid,
                'balance' => $priorYearFees - $priorYearPaid,
                'terms' => $priorTermData
            ];
            $student_year_data[$prior_year] = $priorYearData[$prior_year];
        }

        $prior_balance = $prior_total_fees - $prior_total_paid;
        $student_balance = $prior_balance + $student_total_fees - $student_total_paid;

        $class_fee_data[] = [
            'student' => $student,
            'term_data' => $term_data,
            'year_data' => $student_year_data,
            'prior_years' => $priorYearData,
            'prior_fees' => $prior_total_fees,
            'prior_paid' => $prior_total_paid,
            'prior_balance' => $prior_balance,
            'total_fees' => $prior_total_fees + $student_total_fees,
            'total_paid' => $prior_total_paid + $student_total_paid,
            'total_balance' => $student_balance
        ];

        $total_class_fees += $prior_total_fees + $student_total_fees;
        $total_class_paid += $prior_total_paid + $student_total_paid;
    }

    $total_class_balance = $total_class_fees - $total_class_paid;

    // Generate PDF class fee statement using the available FPDF library.
    $fpdf_path = __DIR__ . '/../../tools/fpdf/fpdf.php';
    if (!is_file($fpdf_path)) {
        $fpdf_path = __DIR__ . '/../../libraries/fpdf/fpdf.php';
    }
    if (!is_file($fpdf_path)) {
        throw new RuntimeException('FPDF library not found');
    }
    require_once $fpdf_path;

    // Match the Parent fee statement's school heading, accent rule and compact panels.
    if (!class_exists('FinanceClassFeeStatementPDF')) {
        class FinanceClassFeeStatementPDF extends FPDF {
            public $schoolName;
            public $schoolAddress;
            public $schoolContact;
            public $className;
            public $currentYear;

            function Header() {
                $this->SetFont('Arial', 'B', 16);
                $this->SetTextColor(255, 107, 53);
                $this->Cell(0, 8, strtoupper($this->schoolName), 0, 1, 'C');
                $this->SetFont('Arial', '', 8);
                $this->SetTextColor(95, 99, 104);
                $schoolDetails = trim($this->schoolAddress . ($this->schoolContact ? ' | ' . $this->schoolContact : ''), ' |');
                $this->Cell(0, 4, $schoolDetails, 0, 1, 'C');
                $this->SetFont('Arial', 'B', 12);
                $this->SetTextColor(32, 33, 36);
                $this->Cell(0, 6, 'OFFICIAL CLASS FEE STATEMENT', 0, 1, 'C');
                $this->SetFont('Arial', '', 10);
                $this->SetTextColor(95, 99, 104);
                $this->Cell(0, 5, 'Class: ' . $this->className . ' | Academic Year: ' . $this->currentYear . ' | Date: ' . date('F j, Y'), 0, 1, 'C');
                $this->Ln(3);
                $this->SetDrawColor(255, 107, 53);
                $this->SetLineWidth(0.8);
                $this->Line(10, $this->GetY(), 200, $this->GetY());
                $this->Ln(5);
                $this->SetLineWidth(0.3);
                $this->SetTextColor(0, 0, 0);
            }

            function Footer() {
                $this->SetY(-15);
                $this->SetFont('Arial', 'I', 8);
                $this->SetTextColor(128, 128, 128);
                $this->Cell(0, 10, 'KENYA EDUHUB FINANCE PORTAL - CLASS FEE STATEMENT | Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
            }
        }
    }

    $pdf = new FinanceClassFeeStatementPDF('P', 'mm', 'A4');
    $pdf->schoolName = $school['school_name'] ?? 'Kenya EduHub';
    $pdf->schoolAddress = $school['address'] ?? '';
    $schoolContact = [];
    if (!empty($school['phone'])) $schoolContact[] = 'Phone: ' . $school['phone'];
    if (!empty($school['email'])) $schoolContact[] = 'Email: ' . $school['email'];
    $pdf->schoolContact = implode(' | ', $schoolContact);
    $pdf->className = $class['class_name'] ?? 'Class';
    $pdf->currentYear = $current_year;
    $pdf->SetCreator('Kenya EduHub');
    $pdf->SetAuthor($pdf->schoolName);
    $pdf->SetTitle('Class Fee Statement - ' . $pdf->className);
    $pdf->SetMargins(10, 15, 10);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetLineWidth(0.3);

    $pdf->SetFillColor(240, 244, 249);
    $pdf->SetDrawColor(220, 224, 230);
    $pdf->Rect(10, $pdf->GetY(), 190, 20, 'DF');
    $pdf->SetXY(15, $pdf->GetY() + 3);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(95, 6, 'Class: ' . $pdf->className, 0, 0);
    $pdf->Cell(90, 6, 'Total Students: ' . count($students), 0, 1);
    $pdf->SetX(15);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(95, 5, 'Statement Date: ' . date('d M Y'), 0, 0);
    $pdf->Cell(90, 5, 'Academic Year: ' . $current_year, 0, 1);
    $pdf->Ln(8);

    // Class Summary Section
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(255, 107, 53);
    $pdf->Cell(0, 8, 'CLASS SUMMARY', 0, 1, 'L');
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetDrawColor(255, 107, 53);
    $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
    $pdf->Ln(3);

    $class_year_totals = [];
    foreach ($class_fee_data as $student_data) {
        foreach ($student_data['year_data'] as $statementYear => $yearData) {
            if (!isset($class_year_totals[$statementYear])) {
                $class_year_totals[$statementYear] = ['terms' => [], 'fees' => 0.0, 'paid' => 0.0, 'balance' => 0.0];
            }
            foreach ($yearData['terms'] as $termName => $termData) {
                if (!isset($class_year_totals[$statementYear]['terms'][$termName])) {
                    $class_year_totals[$statementYear]['terms'][$termName] = ['fees' => 0.0, 'paid' => 0.0, 'balance' => 0.0];
                }
                $class_year_totals[$statementYear]['terms'][$termName]['fees'] += (float)$termData['fees'];
                $class_year_totals[$statementYear]['terms'][$termName]['paid'] += (float)$termData['paid'];
                $class_year_totals[$statementYear]['terms'][$termName]['balance'] += (float)$termData['balance'];
                $class_year_totals[$statementYear]['fees'] += (float)$termData['fees'];
                $class_year_totals[$statementYear]['paid'] += (float)$termData['paid'];
                $class_year_totals[$statementYear]['balance'] += (float)$termData['balance'];
            }
        }
    }
    ksort($class_year_totals);
    $pdf->SetFont('Arial', '', 9);
    foreach ($class_year_totals as $statementYear => $yearTotals) {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(255, 107, 53);
        $pdf->Cell(0, 7, 'ACADEMIC YEAR ' . $statementYear, 0, 1, 'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFillColor(232, 236, 239);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(55, 8, 'Term', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Total Fees', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Total Paid', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Balance', 1, 1, 'C', true);
        $pdf->SetFont('Arial', '', 9);
        $termRowIndex = 0;
        foreach ($yearTotals['terms'] as $termName => $termTotals) {
            $fill = ($termRowIndex % 2 === 1);
            $pdf->SetFillColor($fill ? 250 : 255, $fill ? 250 : 255, $fill ? 250 : 255);
            $pdf->Cell(55, 7, (string)$termName, 1, 0, 'C', true);
            $pdf->Cell(45, 7, 'KES ' . number_format($termTotals['fees'], 2), 1, 0, 'R', true);
            $pdf->Cell(45, 7, 'KES ' . number_format($termTotals['paid'], 2), 1, 0, 'R', true);
            $pdf->SetTextColor($termTotals['balance'] > 0 ? 197 : 19, $termTotals['balance'] > 0 ? 34 : 115, $termTotals['balance'] > 0 ? 31 : 51);
            $pdf->Cell(45, 7, 'KES ' . number_format($termTotals['balance'], 2), 1, 1, 'R', true);
            $pdf->SetTextColor(0, 0, 0);
            $termRowIndex++;
        }
        $pdf->SetFillColor(240, 244, 249);
        $pdf->SetDrawColor(255, 107, 53);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(55, 7, 'YEAR TOTAL', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'KES ' . number_format($yearTotals['fees'], 2), 1, 0, 'R', true);
        $pdf->Cell(45, 7, 'KES ' . number_format($yearTotals['paid'], 2), 1, 0, 'R', true);
        $pdf->SetTextColor($yearTotals['balance'] > 0 ? 197 : 19, $yearTotals['balance'] > 0 ? 34 : 115, $yearTotals['balance'] > 0 ? 31 : 51);
        $pdf->Cell(45, 7, 'KES ' . number_format($yearTotals['balance'], 2), 1, 1, 'R', true);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(3);
    }

    // Total row
    $pdf->SetFillColor(240, 244, 249);
    $pdf->SetDrawColor(255, 107, 53);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell(55, 8, 'GRAND TOTAL', 1, 0, 'C', true);
    $pdf->Cell(45, 8, 'KES ' . number_format($total_class_fees, 2), 1, 0, 'R', true);
    $pdf->Cell(45, 8, 'KES ' . number_format($total_class_paid, 2), 1, 0, 'R', true);
    $pdf->SetTextColor($total_class_balance > 0 ? 197 : 19, $total_class_balance > 0 ? 34 : 115, $total_class_balance > 0 ? 31 : 51);
    $pdf->Cell(45, 8, 'KES ' . number_format($total_class_balance, 2), 1, 1, 'R', true);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->Ln(8);

    // Student-wise Details Section
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(255, 107, 53);
    $pdf->Cell(0, 8, 'STUDENT-WISE DETAILS', 0, 1, 'L');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetDrawColor(255, 107, 53);
    $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
    $pdf->Ln(3);

    foreach ($class_year_totals as $statementYear => $yearTotals) {
        $yearTermNames = array_keys($yearTotals['terms']);
        $studentColumnWidth = 55;
        $totalColumnWidth = 25;
        $termColumnWidth = (190 - $studentColumnWidth - $totalColumnWidth) / max(count($yearTermNames), 1);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(255, 107, 53);
        $pdf->Cell(0, 7, 'ACADEMIC YEAR ' . $statementYear, 0, 1, 'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFillColor(232, 236, 239);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell($studentColumnWidth, 8, 'Student', 1, 0, 'C', true);
        foreach ($yearTermNames as $termName) {
            $pdf->Cell($termColumnWidth, 8, (string)$termName, 1, 0, 'C', true);
        }
        $pdf->Cell($totalColumnWidth, 8, 'Year total', 1, 1, 'C', true);

        $pdf->SetFont('Arial', '', 8);
        $rowIndex = 0;
        foreach ($class_fee_data as $student_data) {
            if (!isset($student_data['year_data'][$statementYear])) {
                continue;
            }
            $yearData = $student_data['year_data'][$statementYear];
            $student = $student_data['student'];
            $student_name = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
            $admission = $student['admission_number'] ?? '';
            $fill = ($rowIndex % 2 === 1);
            $pdf->SetFillColor($fill ? 250 : 255, $fill ? 250 : 255, $fill ? 250 : 255);
            $pdf->SetTextColor(32, 33, 36);
            $pdf->Cell($studentColumnWidth, 7, $admission . ' - ' . substr($student_name, 0, 22), 1, 0, 'L', true);
            foreach ($yearTermNames as $termName) {
                $termBalance = $yearData['terms'][$termName]['balance'] ?? 0;
                $pdf->SetTextColor($termBalance > 0 ? 197 : 19, $termBalance > 0 ? 34 : 115, $termBalance > 0 ? 31 : 51);
                $pdf->Cell($termColumnWidth, 7, number_format($termBalance, 2), 1, 0, 'R', true);
            }
            $yearBalance = $yearData['balance'] ?? 0;
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->SetTextColor($yearBalance > 0 ? 197 : 19, $yearBalance > 0 ? 34 : 115, $yearBalance > 0 ? 31 : 51);
            $pdf->Cell($totalColumnWidth, 7, number_format($yearBalance, 2), 1, 1, 'R', true);
            $pdf->SetFont('Arial', '', 8);
            $rowIndex++;
        }
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(4);
    }

    // Output PDF
    $safe_class_name = preg_replace('/[^a-zA-Z0-9]/', '_', $class['class_name']);
    $statement_filename = 'class_fee_statement_' . $safe_class_name . '_' . $current_year . '.pdf';
    $statement_path = __DIR__ . '/../receipts/' . $statement_filename;

    // Create receipts directory if not exists
    if (!is_dir(__DIR__ . '/../receipts')) {
        mkdir(__DIR__ . '/../receipts', 0777, true);
    }

    $pdf->Output('F', $statement_path);

    sendFinanceClassStatementJson([
        'success' => true,
        'statement_url' => '/finance/receipts/' . $statement_filename,
        'statement_filename' => $statement_filename
    ]);

} catch (Throwable $e) {
    error_log("Class fee statement generation error: " . $e->getMessage());
    sendFinanceClassStatementJson(['success' => false, 'error' => 'Failed to generate class fee statement. Check the server error log for details.'], 500);
}
