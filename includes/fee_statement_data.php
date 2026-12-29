<?php

if (!function_exists('buildFeeStatementYearBreakdowns')) {
    /**
     * Build term-by-term fee totals for the student's active enrollment year
     * and every earlier enrolled year, using that year's enrolled class.
     */
    function buildFeeStatementYearBreakdowns(PDO $pdo, int $schoolId, int $studentId, ?int $fallbackClassId = null, ?int $fallbackYear = null): array
    {
        $currentYear = $fallbackYear ?: (int)date('Y');
        $currentClassId = $fallbackClassId ?: 0;

        $activeStmt = $pdo->prepare(
            "SELECT ay.year, se.class_id
             FROM academic_years ay
             JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
             WHERE ay.school_id = ? AND se.student_id = ? AND se.status = 'active'
             ORDER BY ay.year DESC, se.id DESC LIMIT 1"
        );
        $activeStmt->execute([$schoolId, $studentId]);
        $activeEnrollment = $activeStmt->fetch(PDO::FETCH_ASSOC);
        if ($activeEnrollment) {
            $currentYear = (int)$activeEnrollment['year'];
            if (!empty($activeEnrollment['class_id'])) {
                $currentClassId = (int)$activeEnrollment['class_id'];
            }
        }

        $enrollmentStmt = $pdo->prepare(
            "SELECT ay.year, se.class_id
             FROM academic_years ay
             JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
             WHERE ay.school_id = ? AND se.student_id = ? AND ay.year < ?
             ORDER BY ay.year"
        );
        $enrollmentStmt->execute([$schoolId, $studentId, $currentYear]);
        $enrollmentRows = $enrollmentStmt->fetchAll(PDO::FETCH_ASSOC);
        $classByYear = [];
        foreach ($enrollmentRows as $enrollment) {
            if (!empty($enrollment['class_id'])) {
                $classByYear[(int)$enrollment['year']] = (int)$enrollment['class_id'];
            }
        }
        $classByYear[$currentYear] = $currentClassId;
        ksort($classByYear);

        $yearBreakdowns = [];
        $currentPayments = [];
        foreach ($classByYear as $year => $classId) {
            if (!$classId) {
                continue;
            }
            $structureStmt = $pdo->prepare(
                "SELECT term, fee_type, amount FROM fee_structure
                 WHERE school_id = ? AND class_id = ? AND year = ?
                 ORDER BY term, fee_type"
            );
            $structureStmt->execute([$schoolId, $classId, $year]);
            $structures = $structureStmt->fetchAll(PDO::FETCH_ASSOC);
            if ((int)$year !== $currentYear && !$structures) {
                continue;
            }

            $paymentStmt = $pdo->prepare(
                "SELECT term, fee_type, amount, payment_date, payment_method, receipt_number, status
                 FROM fee_payments
                 WHERE student_id = ? AND year = ? AND status = 'completed'
                 ORDER BY payment_date DESC"
            );
            $paymentStmt->execute([$studentId, $year]);
            $payments = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);
            if ((int)$year === $currentYear) {
                $currentPayments = $payments;
            }

            $configuredTypes = [];
            foreach ($structures as $structure) {
                $configuredTypes[$structure['term']][$structure['fee_type']] = true;
            }
            $termStmt = $pdo->prepare("SELECT term_name FROM terms WHERE school_id = ? AND year = ? ORDER BY term_number");
            $termStmt->execute([$schoolId, $year]);
            $terms = $termStmt->fetchAll(PDO::FETCH_COLUMN);
            if (!$terms) {
                $terms = array_values(array_unique(array_column($structures, 'term')));
                if (!$terms) {
                    $terms = ['Term 1', 'Term 2', 'Term 3'];
                }
            } else {
                $terms = array_values(array_unique(array_merge($terms, array_column($structures, 'term'))));
            }

            $termData = [];
            $yearFees = 0.0;
            $yearPaid = 0.0;
            foreach ($terms as $term) {
                $termFees = 0.0;
                $termPaid = 0.0;
                foreach ($structures as $structure) {
                    if ($structure['term'] === $term) {
                        $termFees += (float)$structure['amount'];
                    }
                }
                foreach ($payments as $payment) {
                    $paymentFeeType = $payment['fee_type'] ?? 'Tuition';
                    if ($payment['term'] === $term && isset($configuredTypes[$term][$paymentFeeType])) {
                        $termPaid += (float)$payment['amount'];
                    }
                }
                $termData[$term] = [
                    'fees' => $termFees,
                    'paid' => $termPaid,
                    'balance' => $termFees - $termPaid
                ];
                $yearFees += $termFees;
                $yearPaid += $termPaid;
            }

            $yearBreakdowns[(int)$year] = [
                'class_id' => $classId,
                'terms' => $termData,
                'fees' => $yearFees,
                'paid' => $yearPaid,
                'balance' => $yearFees - $yearPaid
            ];
        }

        ksort($yearBreakdowns);
        $totalFees = 0.0;
        $totalPaid = 0.0;
        foreach ($yearBreakdowns as $breakdown) {
            $totalFees += $breakdown['fees'];
            $totalPaid += $breakdown['paid'];
        }

        return [
            'current_year' => $currentYear,
            'class_id' => $currentClassId,
            'year_breakdowns' => $yearBreakdowns,
            'current_payments' => $currentPayments,
            'total_fees' => $totalFees,
            'total_paid' => $totalPaid,
            'total_balance' => $totalFees - $totalPaid
        ];
    }
}

