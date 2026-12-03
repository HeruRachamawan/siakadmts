<?php

use App\Http\Controllers\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\GradeController as TeacherGradeController;
use App\Http\Controllers\Teacher\ScheduleController as TeacherScheduleController;
use App\Http\Controllers\Teacher\StudentController as TeacherStudentController;
use App\Http\Controllers\Teacher\TranscriptController as TeacherTranscriptController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:teacher,admin,operator,kurikulum,kepala_sekolah'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('profile', [\App\Http\Controllers\Teacher\ProfileController::class, 'show'])->name('profile.show');
    Route::post('profile', [\App\Http\Controllers\Teacher\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile', [\App\Http\Controllers\Teacher\ProfileController::class, 'update']);
    Route::get('dashboard', TeacherDashboardController::class);
    Route::get('schedules', [TeacherScheduleController::class, 'index'])->name('schedules.index');
    Route::get('calendar-events', [\App\Http\Controllers\Admin\CalendarEventController::class, 'index']);
    Route::get('classes', [\App\Http\Controllers\Teacher\ClassController::class, 'index'])->name('classes');

    Route::get('students', [TeacherStudentController::class, 'index'])->name('students.index');
    Route::get('students/{student}', [TeacherStudentController::class, 'show'])->name('students.show');
    Route::get('students/{student}/transcript', [TeacherTranscriptController::class, 'transcript'])
        ->name('students.transcript');
    Route::get('attendance-options', [TeacherAttendanceController::class, 'options']);
    Route::get('attendance/history', [TeacherAttendanceController::class, 'history'])->name('attendance.history');
    Route::get('attendance', [TeacherAttendanceController::class, 'index'])->name('attendance.index');
    Route::post('attendance', [TeacherAttendanceController::class, 'store'])->name('attendance.store');
    Route::get('attendance/{class}', [TeacherAttendanceController::class, 'index']);
    Route::get('attendance-reports', [\App\Http\Controllers\Teacher\AttendanceReportController::class, 'index']);
    Route::get('homeroom-attendance', [\App\Http\Controllers\Teacher\HomeroomAttendanceController::class, 'index']);
    Route::post('homeroom-attendance', [\App\Http\Controllers\Teacher\HomeroomAttendanceController::class, 'store']);
    Route::get('grade-options', [TeacherGradeController::class, 'options']);
    Route::get('grades', [TeacherGradeController::class, 'index'])->name('grades.index');
    Route::post('grades/batch', [TeacherGradeController::class, 'storeBatch'])->name('grades.batch');
    Route::post('grades', [TeacherGradeController::class, 'store'])->name('grades.store');
    Route::get('grades/{grade}', [TeacherGradeController::class, 'show'])->name('grades.show');
    Route::put('grades/{grade}', [TeacherGradeController::class, 'update'])->name('grades.update');
    Route::delete('grades/{grade}', [TeacherGradeController::class, 'destroy'])->name('grades.destroy');

    // Teacher Daily Presensi Geolocation, QR Code & Requests
    Route::get('presensi/today', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'today']);
    Route::post('presensi', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'store']);
    Route::post('presensi/scan-qr', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'scanQr']);
    Route::get('presensi/history', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'history']);
    Route::get('presensi/requests', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'requests']);
    Route::post('presensi/requests', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'submitRequest']);
    Route::get('presensi/recap', [\App\Http\Controllers\Teacher\TeacherAttendanceController::class, 'recap']);

    // PPDB Committee Access for Assigned Teachers
    Route::get('ppdb', [\App\Http\Controllers\Admin\PpdbController::class, 'index']);
    Route::get('ppdb/{id}', [\App\Http\Controllers\Admin\PpdbController::class, 'show']);
    Route::post('ppdb/{id}/process', [\App\Http\Controllers\Admin\PpdbController::class, 'process']);
    Route::post('ppdb/{id}/enroll', [\App\Http\Controllers\Admin\PpdbController::class, 'enroll']);

    // Modul Bank Soal, Kisi-Kisi & Telaah Ujian (Teacher)
    Route::get('exam-bank/options', [\App\Http\Controllers\Teacher\ExamBankController::class, 'options']);
    Route::get('exam-bank/template', [\App\Http\Controllers\Teacher\ExamBankController::class, 'downloadTemplate']);
    Route::get('exam-bank/template-docx', [\App\Http\Controllers\Teacher\ExamBankController::class, 'downloadDocxTemplate']);
    Route::get('exam-bank', [\App\Http\Controllers\Teacher\ExamBankController::class, 'index']);
    Route::post('exam-bank', [\App\Http\Controllers\Teacher\ExamBankController::class, 'store']);
    Route::get('exam-bank/{id}', [\App\Http\Controllers\Teacher\ExamBankController::class, 'show']);
    Route::put('exam-bank/{id}', [\App\Http\Controllers\Teacher\ExamBankController::class, 'update']);
    Route::delete('exam-bank/{id}', [\App\Http\Controllers\Teacher\ExamBankController::class, 'destroy']);
    Route::post('exam-bank/{id}/questions', [\App\Http\Controllers\Teacher\ExamBankController::class, 'saveQuestions']);
    Route::post('exam-bank/{id}/upload-image', [\App\Http\Controllers\Teacher\ExamBankController::class, 'uploadImage']);
    Route::post('exam-bank/{id}/upload-image-url', [\App\Http\Controllers\Teacher\ExamBankController::class, 'uploadImageFromUrl']);
    Route::post('exam-bank/{id}/import-excel', [\App\Http\Controllers\Teacher\ExamBankController::class, 'importExcel']);
    Route::get('exam-bank/{id}/export-docx', [\App\Http\Controllers\Teacher\ExamBankController::class, 'exportDocx']);
    Route::post('exam-bank/{id}/import-docx-preview', [\App\Http\Controllers\Teacher\ExamBankController::class, 'previewDocxOrTextImport']);
    Route::post('exam-bank/{id}/import-questions-batch', [\App\Http\Controllers\Teacher\ExamBankController::class, 'commitImportedQuestions']);
    Route::post('exam-bank/{id}/submit-kurikulum', [\App\Http\Controllers\Teacher\ExamBankController::class, 'submitToKurikulum']);

    // Modul Koreksi Soal & Analisis Butir Soal (Teacher)
    Route::get('exam-corrections', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'index']);
    Route::get('exam-corrections/options', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'options']);
    Route::get('exam-corrections/settings', [\App\Http\Controllers\Admin\AdminExamCorrectionController::class, 'getSettings']);
    Route::get('exam-corrections/global-bank-packages', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'globalBankPackages']);
    Route::post('exam-corrections/clone-from-bank', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'cloneFromGlobalBank']);
    Route::post('exam-corrections', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'store']);
    Route::get('exam-corrections/{id}', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'show']);
    Route::post('exam-corrections/{id}/split-by-class', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'splitByClass']);
    Route::put('exam-corrections/{id}', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'update']);
    Route::delete('exam-corrections/{id}', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'destroy']);
    Route::post('exam-corrections/{id}/keys', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'saveKeys']);
    Route::post('exam-corrections/{id}/grade', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'gradeSubmissions']);
    Route::post('exam-corrections/{id}/reset-student/{student_id}', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'resetStudentSubmission']);
    Route::post('exam-corrections/{id}/reset-all', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'resetAllSubmissions']);
    Route::get('exam-corrections/{id}/analysis', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'analysis']);
    Route::post('exam-corrections/{id}/sync-grades', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'syncToGrades']);
    Route::post('exam-corrections/{id}/sync-to-asts', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'syncToAsts']);
    Route::get('exam-corrections/{id}/export-excel', [\App\Http\Controllers\Teacher\ExamCorrectionController::class, 'exportExcel']);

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

    // Penilaian & Keanggotaan Ekstrakurikuler Guru Pembina
    Route::get('extracurriculars', [\App\Http\Controllers\ExtracurricularController::class, 'index']);
    Route::get('extracurriculars/{id}', [\App\Http\Controllers\ExtracurricularController::class, 'show']);
    Route::get('extracurriculars/{id}/grading-sheet', [\App\Http\Controllers\ExtracurricularController::class, 'getGradingSheet']);
    Route::get('extracurriculars/{id}/candidates', [\App\Http\Controllers\ExtracurricularController::class, 'getCandidates']);
    Route::post('extracurriculars/{id}/grades', [\App\Http\Controllers\ExtracurricularController::class, 'saveGrades']);
    Route::post('extracurriculars/{id}/members', [\App\Http\Controllers\ExtracurricularController::class, 'addMembers']);
    Route::delete('extracurriculars/{id}/members/{studentId}', [\App\Http\Controllers\ExtracurricularController::class, 'removeMember']);
});



