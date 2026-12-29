<?php
// Individual Student Fee Statement Generation API for Finance Managers
// Keep PHP notices and library output from corrupting the JSON response.
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

function sendFinanceStatementJson(array $data, int $status = 200): void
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
    sendFinanceStatementJson(['success' => false, 'error' => 'Unauthorized'], 401);
}

$finance_manager_id = $_SESSION['finance_manager_id'];
$school_id = $_SESSION['school_id'] ?? null;
if (!$school_id) {
    sendFinanceStatementJson(['success' => false, 'error' => 'Finance account is not linked to a school'], 403);
}

// Load calendar helpers
require_once __DIR__ . '/../../includes/calendar_helpers.php';

// Get calendar status
$calendar_status = [];
try {
    $calendar_status = getSchoolCalendarStatus($pdo, $school_id);
} catch (Throwable $e) {
    error_log('Student fee statement calendar lookup failed: ' . $e->getMessage());
}

// Get active term from calendar status
$active_term = $calendar_status['current_term']['term_name'] ?? null;

// Get terms from database for current year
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
    sendFinanceStatementJson(['success' => false, 'error' => 'Invalid request method'], 405);
}

try {
    $student_id = $_POST['student_id'] ?? null;

    if (!$student_id) {
        sendFinanceStatementJson(['success' => false, 'error' => 'Student ID is required'], 400);
    }

    // Verify student belongs to school
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, st.stream_name, sch.school_name, sch.address as school_address, sch.phone as school_phone, sch.email as school_email
                          FROM students s
                          LEFT JOIN classes c ON s.class_id = c.id
                          LEFT JOIN streams st ON s.stream_id = st.id
                          JOIN schools sch ON s.school_id = sch.id
                          WHERE s.id = ? AND s.school_id = ?");
    $stmt->execute([$student_id, $school_id]);
    $student = $stmt->fetch();

    if (!$student) {
        sendFinanceStatementJson(['success' => false, 'error' => 'Student not found'], 404);
    }

    $enrollmentStmt = $pdo->prepare(
        "SELECT ay.year, se.class_id
         FROM academic_years ay
         JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
         WHERE ay.school_id = ? AND se.student_id = ? AND se.status = 'active'
         ORDER BY ay.year DESC, se.id DESC LIMIT 1"
    );
    $enrollmentStmt->execute([$school_id, $student_id]);
    $activeEnrollment = $enrollmentStmt->fetch(PDO::FETCH_ASSOC);
    $statement_class_id = (int)($activeEnrollment['class_id'] ?? $student['class_id'] ?? 0);
    if (!empty($activeEnrollment['year'])) {
        $current_year = (int)$activeEnrollment['year'];
    }
    if ($statement_class_id) {
        $classStmt = $pdo->prepare("SELECT class_name FROM classes WHERE id = ? AND school_id = ? LIMIT 1");
        $classStmt->execute([$statement_class_id, $school_id]);
        $student['class_name'] = $classStmt->fetchColumn() ?: ($student['class_name'] ?? '');
    }

    $termsStmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
    $termsStmt->execute([$school_id, $current_year]);
    $selectedYearTerms = $termsStmt->fetchAll(PDO::FETCH_COLUMN);
    if ($selectedYearTerms) {
        $terms = $selectedYearTerms;
    }

    // Get parent information
    $stmt = $pdo->prepare("
        SELECT CONCAT(p.first_name, ' ', p.last_name) as parent_name, p.phone as parent_phone
        FROM student_parents sp
        JOIN parents p ON sp.parent_id = p.id
        WHERE sp.student_id = ?
    ");
    $stmt->execute([$student_id]);
    $parent = $stmt->fetch();

    // Get current enrollment year's fee structure and completed payments.
    $stmt = $pdo->prepare("
        SELECT * FROM fee_structure
        WHERE school_id = ? AND class_id = ? AND year = ?
        ORDER BY term, fee_type
    ");
    $stmt->execute([$school_id, $statement_class_id, $current_year]);
    $fee_structures = $stmt->fetchAll();

    // Get payment history for current year
    $stmt = $pdo->prepare("
        SELECT * FROM fee_payments
        WHERE student_id = ? AND year = ? AND status = 'completed'
        ORDER BY payment_date DESC
    ");
    $stmt->execute([$student_id, $current_year]);
    $payments = $stmt->fetchAll();

    $configured_fee_types = [];
    foreach ($fee_structures as $fee_structure) {
        $configured_fee_types[$fee_structure['term']][$fee_structure['fee_type']] = true;
    }

    // Calculate current-year term balances.
    $term_data = [];
    $total_fees = 0;
    $total_paid = 0;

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

        $total_fees += $term_fees;
        $total_paid += $term_paid;
    }

    $year_breakdowns = [
        (int)$current_year => [
            'terms' => $term_data,
            'fees' => (float)$total_fees,
            'paid' => (float)$total_paid,
            'balance' => (float)($total_fees - $total_paid)
        ]
    ];

    $priorEnrollmentStmt = $pdo->prepare(
        "SELECT ay.year, se.class_id
         FROM academic_years ay
         JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
         WHERE ay.school_id = ? AND se.student_id = ? AND ay.year < ?
         ORDER BY ay.year"
    );
    $priorEnrollmentStmt->execute([$school_id, $student_id, $current_year]);
    $priorEnrollmentRows = $priorEnrollmentStmt->fetchAll(PDO::FETCH_ASSOC);
    $priorEnrollmentByYear = [];
    foreach ($priorEnrollmentRows as $priorEnrollmentRow) {
        $priorEnrollmentByYear[(int)$priorEnrollmentRow['year']] = $priorEnrollmentRow;
    }
    $prior_total_fees = 0.0;
    $prior_total_paid = 0.0;
    foreach ($priorEnrollmentByYear as $priorEnrollment) {
        $prior_year = (int)$priorEnrollment['year'];
        $prior_class_id = (int)$priorEnrollment['class_id'];
        if (!$prior_class_id) continue;

        $priorFeeStmt = $pdo->prepare(
            "SELECT term, fee_type, amount FROM fee_structure
             WHERE school_id = ? AND class_id = ? AND year = ?"
        );
        $priorFeeStmt->execute([$school_id, $prior_class_id, $prior_year]);
        $priorStructures = $priorFeeStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$priorStructures) continue;

        $priorConfiguredTypes = [];
        foreach ($priorStructures as $priorStructure) {
            $priorConfiguredTypes[$priorStructure['term']][$priorStructure['fee_type']] = true;
        }
        $priorTermsStmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
        $priorTermsStmt->execute([$school_id, $prior_year]);
        $priorTerms = $priorTermsStmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$priorTerms) {
            $priorTerms = array_values(array_unique(array_column($priorStructures, 'term')));
        }
        $priorPaymentStmt = $pdo->prepare(
            "SELECT term, fee_type, amount FROM fee_payments
             WHERE student_id = ? AND year = ? AND status = 'completed'"
        );
        $priorPaymentStmt->execute([$student_id, $prior_year]);
        $priorPayments = $priorPaymentStmt->fetchAll(PDO::FETCH_ASSOC);
        $priorTermData = [];
        $priorYearFees = 0.0;
        $priorYearPaid = 0.0;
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
                if ($priorPayment['term'] === $priorTerm && isset($priorConfiguredTypes[$priorTerm][$priorPaymentType])) {
                    $priorTermPaid += (float)$priorPayment['amount'];
                }
            }
            $priorYearFees += $priorTermFees;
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
        $year_breakdowns[$prior_year] = [
            'terms' => $priorTermData,
            'fees' => $priorYearFees,
            'paid' => $priorYearPaid,
            'balance' => $priorYearFees - $priorYearPaid
        ];
    }

    $prior_balance = $prior_total_fees - $prior_total_paid;
    $total_fees += $prior_total_fees;
    $total_paid += $prior_total_paid;
    $total_balance = $total_fees - $total_paid;

    // Match the Parent portal statement layout using the shared FPDF library.
    $fpdf_path = __DIR__ . '/../../tools/fpdf/fpdf.php';
    if (!is_file($fpdf_path)) {
        $fpdf_path = __DIR__ . '/../../libraries/fpdf/fpdf.php';
    }
    if (!is_file($fpdf_path)) {
        throw new RuntimeException('FPDF library not found');
    }
    require_once $fpdf_path;
    if (!class_exists('FinanceFeeStatementPDF')) {
        class FinanceFeeStatementPDF extends FPDF {
            public $schoolName;
            public $schoolAddress;
            public $schoolContact;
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
                $this->Cell(0, 6, 'OFFICIAL STUDENT FEE STATEMENT', 0, 1, 'C');
                $this->SetFont('Arial', '', 10);
                $this->SetTextColor(95, 99, 104);
                $this->Cell(0, 5, 'Academic Year: ' . $this->currentYear . ' | Date: ' . date('F j, Y'), 0, 1, 'C');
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
                $this->Cell(0, 10, 'KENYA EDUHUB FINANCE PORTAL - OFFICIAL FEE STATEMENT | Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
            }
        }
    }

    $pdf = new FinanceFeeStatementPDF('P', 'mm', 'A4');
    $pdf->schoolName = $student['school_name'] ?? 'Kenya EduHub';
    $pdf->schoolAddress = $student['school_address'] ?? '';
    $schoolContact = [];
    if (!empty($student['school_phone'])) $schoolContact[] = 'Phone: ' . $student['school_phone'];
    if (!empty($student['school_email'])) $schoolContact[] = 'Email: ' . $student['school_email'];
    $pdf->schoolContact = implode(' | ', $schoolContact);
    $pdf->currentYear = $current_year;
    $pdf->SetTitle('Fee Statement - ' . $student['admission_number']);
    $pdf->SetAuthor($student['school_name'] ?? 'Kenya EduHub');
    $pdf->SetCreator('Kenya EduHub');
    $pdf->SetMargins(10, 15, 10);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetLineWidth(0.3);

    // Student information panel
    $pdf->SetFillColor(240, 244, 249);
    $pdf->SetDrawColor(220, 224, 230);
    $pdf->Rect(10, $pdf->GetY(), 190, 25, 'DF');
    $pdf->SetXY(15, $pdf->GetY() + 3);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', 'B', 10);
    $studentName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
    $statementClass = trim(($student['class_name'] ?? '-') . (!empty($student['stream_name']) ? ' - ' . $student['stream_name'] : ''));
    $parentName = is_array($parent) ? ($parent['parent_name'] ?? '-') : '-';
    $pdf->Cell(90, 5, 'Candidate: ' . strtoupper($studentName), 0, 0);
    $pdf->Cell(90, 5, 'Class: ' . $statementClass, 0, 1);
    $pdf->SetX(15);
    $pdf->Cell(90, 5, 'Admission No: ' . ($student['admission_number'] ?? ''), 0, 0);
    $pdf->Cell(90, 5, 'Parent: ' . $parentName, 0, 1);
    $pdf->Ln(8);

    // Fee summary
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(255, 107, 53);
    $pdf->Cell(0, 8, 'FEE SUMMARY', 0, 1, 'L');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetDrawColor(255, 107, 53);
    $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
    $pdf->Ln(3);
    ksort($year_breakdowns);
    foreach ($year_breakdowns as $statementYear => $yearBreakdown) {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(255, 107, 53);
        $pdf->Cell(0, 7, 'ACADEMIC YEAR ' . $statementYear, 0, 1, 'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFillColor(232, 236, 239);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(55, 8, 'Term', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Fees', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Paid', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Balance', 1, 1, 'C', true);
        $pdf->SetFont('Arial', '', 9);
        $termRowIndex = 0;
        foreach ($yearBreakdown['terms'] as $termName => $termData) {
            $fill = ($termRowIndex % 2 === 1);
            $pdf->SetFillColor($fill ? 250 : 255, $fill ? 250 : 255, $fill ? 250 : 255);
            $pdf->Cell(55, 7, (string)$termName, 1, 0, 'C', true);
            $pdf->Cell(45, 7, 'KES ' . number_format($termData['fees'], 2), 1, 0, 'R', true);
            $pdf->Cell(45, 7, 'KES ' . number_format($termData['paid'], 2), 1, 0, 'R', true);
            $pdf->SetTextColor($termData['balance'] > 0 ? 197 : 19, $termData['balance'] > 0 ? 34 : 115, $termData['balance'] > 0 ? 31 : 51);
            $pdf->Cell(45, 7, 'KES ' . number_format($termData['balance'], 2), 1, 1, 'R', true);
            $pdf->SetTextColor(0, 0, 0);
            $termRowIndex++;
        }
        $pdf->SetFillColor(240, 244, 249);
        $pdf->SetDrawColor(255, 107, 53);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(55, 7, 'YEAR TOTAL', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'KES ' . number_format($yearBreakdown['fees'], 2), 1, 0, 'R', true);
        $pdf->Cell(45, 7, 'KES ' . number_format($yearBreakdown['paid'], 2), 1, 0, 'R', true);
        $pdf->SetTextColor($yearBreakdown['balance'] > 0 ? 197 : 19, $yearBreakdown['balance'] > 0 ? 34 : 115, $yearBreakdown['balance'] > 0 ? 31 : 51);
        $pdf->Cell(45, 7, 'KES ' . number_format($yearBreakdown['balance'], 2), 1, 1, 'R', true);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(3);
    }
    $pdf->SetFillColor(240, 244, 249);
    $pdf->SetDrawColor(255, 107, 53);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell(55, 8, 'CUMULATIVE TOTAL', 1, 0, 'C', true);
    $pdf->Cell(45, 8, 'KES ' . number_format($total_fees, 2), 1, 0, 'R', true);
    $pdf->Cell(45, 8, 'KES ' . number_format($total_paid, 2), 1, 0, 'R', true);
    $pdf->SetTextColor($total_balance > 0 ? 197 : 19, $total_balance > 0 ? 34 : 115, $total_balance > 0 ? 31 : 51);
    $pdf->Cell(45, 8, 'KES ' . number_format($total_balance, 2), 1, 1, 'R', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(8);

    // Payment history
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(255, 107, 53);
    $pdf->Cell(0, 8, 'PAYMENT HISTORY', 0, 1, 'L');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetDrawColor(255, 107, 53);
    $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
    $pdf->Ln(3);
    if (empty($payments)) {
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 7, 'No payments recorded for this academic year.', 0, 1, 'C');
    } else {
        $pdf->SetFillColor(232, 236, 239);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(30, 8, 'Date', 1, 0, 'C', true);
        $pdf->Cell(40, 8, 'Term', 1, 0, 'C', true);
        $pdf->Cell(35, 8, 'Fee Type', 1, 0, 'C', true);
        $pdf->Cell(40, 8, 'Amount', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Method', 1, 1, 'C', true);
        $pdf->SetFont('Arial', '', 8);
        foreach ($payments as $paymentIndex => $payment) {
            $fill = ($paymentIndex % 2 === 1);
            $pdf->SetFillColor($fill ? 250 : 255, $fill ? 250 : 255, $fill ? 250 : 255);
            $pdf->Cell(30, 7, date('d M Y', strtotime($payment['payment_date'])), 1, 0, 'C', true);
            $pdf->Cell(40, 7, $payment['term'] ?? '-', 1, 0, 'C', true);
            $pdf->Cell(35, 7, $payment['fee_type'] ?? 'Tuition', 1, 0, 'C', true);
            $pdf->Cell(40, 7, 'KES ' . number_format($payment['amount'], 2), 1, 0, 'R', true);
            $pdf->Cell(45, 7, strtoupper($payment['payment_method'] ?? '-'), 1, 1, 'C', true);
        }
    }

    // Output PDF
    $safe_admission = preg_replace('/[^a-zA-Z0-9]/', '_', $student['admission_number']);
    $statement_filename = 'fee_statement_' . $safe_admission . '_' . $current_year . '.pdf';
    $statement_path = __DIR__ . '/../receipts/' . $statement_filename;

    // Create receipts directory if not exists
    if (!is_dir(__DIR__ . '/../receipts')) {
        mkdir(__DIR__ . '/../receipts', 0777, true);
    }

    $pdf->Output('F', $statement_path);

    sendFinanceStatementJson([
        'success' => true,
        'statement_url' => '/finance/receipts/' . $statement_filename,
        'statement_filename' => $statement_filename
    ]);

} catch (Throwable $e) {
    error_log("Student fee statement generation error: " . $e->getMessage());
    sendFinanceStatementJson(['success' => false, 'error' => 'Failed to generate fee statement. Check the server error log for details.'], 500);
}
