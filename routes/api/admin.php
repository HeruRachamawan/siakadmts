<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\ClassController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\GradeController as AdminGradeController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\StudentPromotionController;
use App\Http\Controllers\Admin\AlumniController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin,operator,kurikulum,kepala_sekolah,bendahara'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
    Route::get('profile', [\App\Http\Controllers\Admin\ProfileController::class, 'show'])->name('profile.show');
    Route::post('profile', [\App\Http\Controllers\Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile', [\App\Http\Controllers\Admin\ProfileController::class, 'update']);
    Route::get('dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('kepala-sekolah/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'kepalaSekolah'])->name('kepala-sekolah.dashboard');

    // Modul Keuangan & Pembayaran SPP (Bendahara, Admin, Operator, Kepala Sekolah)
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('summary', [\App\Http\Controllers\Admin\FinanceController::class, 'summary']);
        Route::get('payment-types', [\App\Http\Controllers\Admin\FinanceController::class, 'getPaymentTypes']);
        Route::post('payment-types', [\App\Http\Controllers\Admin\FinanceController::class, 'storePaymentType']);
        Route::put('payment-types/{id}', [\App\Http\Controllers\Admin\FinanceController::class, 'updatePaymentType']);
        Route::delete('payment-types/{id}', [\App\Http\Controllers\Admin\FinanceController::class, 'deletePaymentType']);
        Route::post('generate-bills', [\App\Http\Controllers\Admin\FinanceController::class, 'generateBills']);
        Route::get('student-card/{student_id}', [\App\Http\Controllers\Admin\FinanceController::class, 'getStudentCard']);
        Route::post('pay', [\App\Http\Controllers\Admin\FinanceController::class, 'payBills']);
        Route::get('receipt/{invoice_number}', [\App\Http\Controllers\Admin\FinanceController::class, 'getReceipt']);
        Route::get('reports', [\App\Http\Controllers\Admin\FinanceController::class, 'getReports']);
    });
    
    Route::get('settings', [\App\Http\Controllers\Admin\SettingController::class, 'index']);
    Route::post('settings', [\App\Http\Controllers\Admin\SettingController::class, 'update']);

    Route::get('password-reset-requests', [\App\Http\Controllers\Auth\PasswordController::class, 'getResetRequests']);
    Route::post('password-reset-requests/{id}/approve', [\App\Http\Controllers\Auth\PasswordController::class, 'approveReset']);
    Route::post('password-reset-requests/{id}/reject', [\App\Http\Controllers\Auth\PasswordController::class, 'rejectReset']);

    Route::get('excel/template/{type}', [\App\Http\Controllers\Admin\ExcelImportExportController::class, 'downloadTemplate']);
    Route::post('excel/preview/{type}', [\App\Http\Controllers\Admin\ExcelImportExportController::class, 'previewImport']);
    Route::post('excel/import/{type}', [\App\Http\Controllers\Admin\ExcelImportExportController::class, 'processImport']);
    Route::get('excel/export/{type}', [\App\Http\Controllers\Admin\ExcelImportExportController::class, 'exportExcel']);

    Route::apiResource('users', UserController::class);
    Route::get('academic-years/options', [AcademicYearController::class, 'options']);
    Route::apiResource('academic-years', AcademicYearController::class)
        ->parameters(['academic-years' => 'academic_year']);

    // Kenaikan Kelas & Kelulusan Massal
    Route::get('promotions/candidates', [StudentPromotionController::class, 'getCandidates']);
    Route::post('promotions/process', [StudentPromotionController::class, 'processPromotions']);

    // Buku Induk Alumni
    Route::get('alumni', [AlumniController::class, 'index']);
    Route::put('alumni/{id}', [AlumniController::class, 'update']);
    Route::post('alumni/{id}/revert', [AlumniController::class, 'revertToActive']);
    Route::apiResource('teachers', TeacherController::class);
    Route::post('teachers/{teacher}/reset-credentials', [TeacherController::class, 'resetCredentials'])
        ->name('teachers.reset-credentials');
    Route::post('teachers/{teacher}/impersonate', [TeacherController::class, 'impersonate'])
        ->name('teachers.impersonate');
    Route::apiResource('classes', ClassController::class);
    Route::post('classes/{class}/assign-students', [ClassController::class, 'assignStudents'])
        ->name('classes.assign-students');
    Route::get('classes/{class}/candidate-students', [ClassController::class, 'getCandidateStudents'])
        ->name('classes.candidate-students');
    Route::post('classes/{class}/assign-lokal-students', [ClassController::class, 'assignLokalStudents'])
        ->name('classes.assign-lokal-students');
    Route::apiResource('subjects', SubjectController::class);
    Route::apiResource('facilities', \App\Http\Controllers\Admin\FacilityController::class);
    Route::apiResource('achievements', AchievementController::class);
    Route::apiResource('calendar-events', \App\Http\Controllers\Admin\CalendarEventController::class);
    Route::get('students/template', [AdminStudentController::class, 'template'])->name('students.template');
    Route::post('students/import', [AdminStudentController::class, 'import'])->name('students.import');
    Route::post('students/transfer-class', [AdminStudentController::class, 'transferClass'])->name('students.transfer-class');
    Route::apiResource('students', AdminStudentController::class);
    Route::post('students/{student}/reset-credentials', [AdminStudentController::class, 'resetCredentials'])
        ->name('students.reset-credentials');
    Route::post('students/{student}/assign-class', [AdminStudentController::class, 'assignClass'])
        ->name('students.assign-class');
    Route::post('students/{student}/impersonate', [AdminStudentController::class, 'impersonate'])
        ->name('students.impersonate');
    Route::apiResource('grades', AdminGradeController::class)->only(['index', 'show']);
    Route::get('attendance-reports', [\App\Http\Controllers\Admin\AttendanceReportController::class, 'index']);
    Route::get('attendance-monitoring', [\App\Http\Controllers\Admin\AttendanceReportController::class, 'monitoring']);
    Route::get('daily-student-attendance', [\App\Http\Controllers\Admin\DailyAttendanceMonitoringController::class, 'index']);
    Route::get('schedules/time-slots', [\App\Http\Controllers\Admin\ScheduleController::class, 'getTimeSlots']);
    Route::post('schedules/time-slots', [\App\Http\Controllers\Admin\ScheduleController::class, 'saveTimeSlots']);
    Route::post('schedules/reset-time-slots', [\App\Http\Controllers\Admin\ScheduleController::class, 'resetTimeSlots']);
    Route::post('schedules/ensure-lokal-classes', [\App\Http\Controllers\Admin\ScheduleController::class, 'ensureLokalClasses']);
    Route::post('schedules/generate-general-activities', [\App\Http\Controllers\Admin\ScheduleController::class, 'generateGeneralActivities']);
    Route::apiResource('schedules', \App\Http\Controllers\Admin\ScheduleController::class);
    Route::apiResource('posts', PostController::class);
    Route::apiResource('galleries', GalleryController::class);
    Route::apiResource('facilities', \App\Http\Controllers\Admin\FacilityController::class);

    // Teacher Attendance & Radius Settings (Admin)
    Route::get('school-settings', [\App\Http\Controllers\Admin\SchoolSettingController::class, 'show']);
    Route::post('school-settings', [\App\Http\Controllers\Admin\SchoolSettingController::class, 'update']);
    Route::get('teacher-attendance-monitoring', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'index']);
    Route::post('teacher-attendance-monitoring/update', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'updateAttendance']);
    Route::post('teacher-attendance-monitoring/reset', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'resetAttendance']);
    Route::get('teacher-attendance-requests', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'getPendingRequests']);
    Route::post('teacher-attendance-requests/{id}/process', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'processRequest']);
    Route::get('teacher-presensi-qr', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'getSchoolQr']);
    Route::post('teacher-attendance-monitoring/scan-teacher-card', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'scanTeacherCard']);
    Route::get('teacher-attendance-monitoring/holidays', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'getHolidays']);
    Route::post('teacher-attendance-monitoring/weekly-holidays', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'updateWeeklyHolidays']);
    Route::post('teacher-attendance-monitoring/holidays', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'storeHoliday']);
    Route::delete('teacher-attendance-monitoring/holidays/{id}', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'deleteHoliday']);
    Route::post('teacher-attendance-monitoring/sync-holidays', [\App\Http\Controllers\Admin\TeacherAttendanceMonitoringController::class, 'syncNationalAndPhbiHolidays']);

    // PPDB Management Routes (Admin & Panitia)
    Route::get('ppdb', [\App\Http\Controllers\Admin\PpdbController::class, 'index']);
    Route::get('ppdb/settings', [\App\Http\Controllers\Admin\PpdbController::class, 'getSettings']);
    Route::post('ppdb/settings', [\App\Http\Controllers\Admin\PpdbController::class, 'updateSettings']);
    Route::get('ppdb/{id}', [\App\Http\Controllers\Admin\PpdbController::class, 'show']);
    Route::post('ppdb/{id}/process', [\App\Http\Controllers\Admin\PpdbController::class, 'process']);
    Route::post('ppdb/{id}/enroll', [\App\Http\Controllers\Admin\PpdbController::class, 'enroll']);
    Route::delete('ppdb/{id}', [\App\Http\Controllers\Admin\PpdbController::class, 'destroy']);
    Route::get('ppdb-teachers-committee', [\App\Http\Controllers\Admin\PpdbController::class, 'getTeachersCommittee']);
    Route::post('ppdb-teachers-committee/{id}/toggle', [\App\Http\Controllers\Admin\PpdbController::class, 'toggleTeacherCommittee']);

    // Persuratan (Surat Masuk & Surat Keluar)
    Route::get('letters', [\App\Http\Controllers\Admin\LetterController::class, 'index']);
    Route::post('letters', [\App\Http\Controllers\Admin\LetterController::class, 'store']);
    Route::get('letters/{id}', [\App\Http\Controllers\Admin\LetterController::class, 'show']);
    Route::post('letters/{id}', [\App\Http\Controllers\Admin\LetterController::class, 'update']);
    Route::post('letters/{id}/disposition', [\App\Http\Controllers\Admin\LetterController::class, 'updateDisposition']);
    Route::post('letters/generate-certificate', [\App\Http\Controllers\Admin\LetterController::class, 'generateStudentCertificate']);
    Route::delete('letters/{id}', [\App\Http\Controllers\Admin\LetterController::class, 'destroy']);

    // Monitoring Koreksi Soal & Asesmen Madrasah (Admin / Kurikulum)
    Route::get('exam-corrections', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'index']);
    Route::get('exam-corrections/options', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'options']);
    Route::get('exam-corrections/summary', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'summary']);
    Route::get('exam-corrections/settings', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'getSettings']);
    Route::post('exam-corrections/settings', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'updateSettings']);
    Route::post('exam-corrections/toggle-type-lock', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'toggleTypeLock']);
    Route::get('exam-corrections/export-all', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'exportAll']);
    Route::post('exam-corrections/batch-data', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'batchData']);
    Route::post('exam-corrections/batch-pdf', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'batchPdf']);
    Route::delete('exam-corrections/{id}', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'destroy']);

    // Rapor Tengah Semester (ASTS Ganjil & Genap)
    Route::get('asts-reports/options', [\App\Http\Controllers\AstsReportController::class, 'options']);
    Route::get('asts-reports/ledger', [\App\Http\Controllers\AstsReportController::class, 'ledger']);
    Route::post('asts-reports/auto-pull', [\App\Http\Controllers\AstsReportController::class, 'autoPullClassScores']);
    Route::post('asts-reports/save-notes', [\App\Http\Controllers\AstsReportController::class, 'saveNotes']);
    Route::post('asts-reports/save-bulk-notes', [\App\Http\Controllers\AstsReportController::class, 'saveBulkNotes']);
    Route::post('asts-reports/save-titimangsa', [\App\Http\Controllers\AstsReportController::class, 'saveTitimangsa']);
    Route::post('asts-reports/adjust-ranks', [\App\Http\Controllers\AstsReportController::class, 'adjustRanks']);
    Route::post('asts-reports/reset-ranks', [\App\Http\Controllers\AstsReportController::class, 'resetRanks']);
    Route::post('asts-reports/reset-scores', [\App\Http\Controllers\AstsReportController::class, 'resetScores']);
    Route::post('asts-reports/toggle-lock', [\App\Http\Controllers\AstsReportController::class, 'toggleLock']);
    Route::get('asts-reports/student/{studentId}', [\App\Http\Controllers\AstsReportController::class, 'studentReport']);
    Route::get('asts-reports/batch-class/{classId}', [\App\Http\Controllers\AstsReportController::class, 'batchClassReport']);

    // Kurikulum Monitoring ASTS & Matriks KKTP Per Tingkat (7, 8, 9)
    Route::get('kurikulum/kktp-matrix', [\App\Http\Controllers\Kurikulum\KurikulumAstsMonitoringController::class, 'getKktpMatrix']);
    Route::post('kurikulum/kktp-matrix', [\App\Http\Controllers\Kurikulum\KurikulumAstsMonitoringController::class, 'saveKktpMatrix']);
    Route::get('kurikulum/asts-monitoring', [\App\Http\Controllers\Kurikulum\KurikulumAstsMonitoringController::class, 'getMonitoringOverview']);

    // Kurikulum Review Soal, Telaah & Validasi (Kurikulum / Admin)
    Route::get('exam-reviews', [\App\Http\Controllers\Kurikulum\KurikulumExamReviewController::class, 'index']);
    Route::get('exam-reviews/{id}', [\App\Http\Controllers\Kurikulum\KurikulumExamReviewController::class, 'show']);
    Route::post('exam-reviews/{packageId}/questions/{questionId}/review', [\App\Http\Controllers\Kurikulum\KurikulumExamReviewController::class, 'reviewQuestion']);
    Route::post('exam-reviews/{packageId}/decision', [\App\Http\Controllers\Kurikulum\KurikulumExamReviewController::class, 'submitDecision']);

    // Manajemen Ekstrakurikuler (Admin & Staff)
    Route::get('extracurriculars', [\App\Http\Controllers\ExtracurricularController::class, 'index']);
    Route::post('extracurriculars', [\App\Http\Controllers\ExtracurricularController::class, 'store']);
    Route::get('extracurriculars/{id}', [\App\Http\Controllers\ExtracurricularController::class, 'show']);
    Route::put('extracurriculars/{id}', [\App\Http\Controllers\ExtracurricularController::class, 'update']);
    Route::delete('extracurriculars/{id}', [\App\Http\Controllers\ExtracurricularController::class, 'destroy']);
    Route::get('extracurriculars/{id}/grading-sheet', [\App\Http\Controllers\ExtracurricularController::class, 'getGradingSheet']);
    Route::get('extracurriculars/{id}/candidates', [\App\Http\Controllers\ExtracurricularController::class, 'getCandidates']);
    Route::post('extracurriculars/{id}/grades', [\App\Http\Controllers\ExtracurricularController::class, 'saveGrades']);
    Route::post('extracurriculars/{id}/members', [\App\Http\Controllers\ExtracurricularController::class, 'addMembers']);
    Route::delete('extracurriculars/{id}/members/{studentId}', [\App\Http\Controllers\ExtracurricularController::class, 'removeMember']);

});

// Rekap Nilai Ijazah Kelas 9 (PDUM Kemenag) - Dapat diakses oleh Admin, Operator TU, Kurikulum, dan Kepala Sekolah
Route::middleware(['auth:sanctum', 'role:admin,operator,kurikulum,kepala_sekolah'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('graduation-grades/settings', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'getSettings']);
        Route::post('graduation-grades/settings', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'saveSettings']);
        Route::get('graduation-grades', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'index']);
        Route::post('graduation-grades/save', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'saveGrades']);
        Route::post('graduation-grades/auto-pull', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'autoPull']);
        Route::get('graduation-grades/export-pdum', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'exportPdum']);
        Route::get('graduation-grades/template', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'downloadTemplate']);
        Route::post('graduation-grades/preview-import', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'previewImport']);
        Route::post('graduation-grades/import', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'importGrades']);
        Route::post('graduation-grades/students', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'storeStudent']);
        Route::delete('graduation-grades/students/{id}', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'deleteStudent']);
        Route::post('graduation-grades/generate-serial-numbers', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'generateSerialNumbers']);
        Route::put('graduation-grades/students/{id}/serial-number', [\App\Http\Controllers\Admin\GraduationGradeController::class, 'updateStudentSerialNumber']);
    });
// Database Backup & Restore Management (Admin & Operator)
Route::middleware(['auth:sanctum', 'role:admin,operator'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('backups', [\App\Http\Controllers\Admin\BackupController::class, 'index']);
        Route::post('backups', [\App\Http\Controllers\Admin\BackupController::class, 'store']);
        Route::get('backups/{filename}/download', [\App\Http\Controllers\Admin\BackupController::class, 'download']);
        Route::delete('backups/{filename}', [\App\Http\Controllers\Admin\BackupController::class, 'destroy']);
        Route::post('backups/restore', [\App\Http\Controllers\Admin\BackupController::class, 'restore']);
        Route::post('backups/schedule', [\App\Http\Controllers\Admin\BackupController::class, 'updateSchedule']);
    });

// Banner & Slide Iklan PPDB Halaman Utama (Khusus Role Admin Saja)
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('hero-slides', [\App\Http\Controllers\Admin\HeroSlideController::class, 'index']);
        Route::post('hero-slides', [\App\Http\Controllers\Admin\HeroSlideController::class, 'store']);
        Route::post('hero-slides/config', [\App\Http\Controllers\Admin\HeroSlideController::class, 'updateConfig']);
        Route::post('hero-slides/reorder', [\App\Http\Controllers\Admin\HeroSlideController::class, 'reorder']);
        Route::post('hero-slides/{id}/toggle', [\App\Http\Controllers\Admin\HeroSlideController::class, 'toggle']);
        Route::post('hero-slides/{id}', [\App\Http\Controllers\Admin\HeroSlideController::class, 'update']);
        Route::put('hero-slides/{id}', [\App\Http\Controllers\Admin\HeroSlideController::class, 'update']);
        Route::delete('hero-slides/{id}', [\App\Http\Controllers\Admin\HeroSlideController::class, 'destroy']);
    });

