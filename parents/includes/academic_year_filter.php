<?php
function parentStudentAcademicYearOptions(PDO $pdo, int $schoolId, int $studentId, ?string $admissionDate = null, ?int $fallbackYear = null): array
{
    $stmt = $pdo->prepare(
        "SELECT MAX(ay.year)
         FROM academic_years ay
         JOIN student_enrollments se ON se.academic_year_id = ay.id AND se.school_id = ay.school_id
         WHERE ay.school_id = ? AND se.student_id = ? AND se.status = 'active'"
    );
    $stmt->execute([$schoolId, $studentId]);
    $activeEnrollmentYear = $stmt->fetchColumn();
    $currentYear = $activeEnrollmentYear ? (int)$activeEnrollmentYear : ($fallbackYear ?? (int)date('Y'));

    $admissionTimestamp = $admissionDate ? strtotime($admissionDate) : false;
    $admissionYear = $admissionTimestamp ? (int)date('Y', $admissionTimestamp) : $currentYear;
    $firstYear = max($currentYear - 2, min($admissionYear, $currentYear));

    return [
        'current_year' => $currentYear,
        'years' => range($currentYear, $firstYear)
    ];
}
