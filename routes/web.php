<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\AiAgentController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TelegramController;
use App\Http\Controllers\Admin\TestController;
use App\Http\Controllers\Akademik\DashboardController as AkademikDashboardController;
use App\Http\Controllers\Akademik\MonitoringController as AkademikMonitoringController;
use App\Http\Controllers\Akademik\ReportController as AkademikReportController;
use App\Http\Controllers\Akademik\TeacherLeaveController;
use App\Http\Controllers\Attendance\StudentAttendanceController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Pengajar\DashboardController as PengajarDashboardController;
use App\Http\Controllers\Pengajar\ReportController as PengajarReportController;
use App\Http\Controllers\Reports\StudentReportController;
use App\Http\Controllers\SubstitutionController;
use App\Http\Controllers\Supervisor\AccountController as SupervisorAccountController;
use App\Http\Controllers\Supervisor\DashboardController as SupervisorDashboardController;
use App\Http\Controllers\Supervisor\HolidayController as SupervisorHolidayController;
use App\Http\Controllers\Supervisor\LeaveRequestController;
use App\Http\Controllers\Supervisor\MonitoringController;
use App\Http\Controllers\Supervisor\ReportController as SupervisorReportController;
use App\Http\Controllers\Supervisor\TeacherAttendanceController;
use App\Http\Controllers\Supervisor\WaLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->role->dashboardRoute())
        : redirect()->route('login');
})->name('home');

Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::get('auth/google/register', [GoogleAuthController::class, 'showRegister'])->name('auth.google.register');
Route::post('auth/google/register', [GoogleAuthController::class, 'storeRegister'])->name('auth.google.register.store');

Route::middleware('auth')->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('reports/students/{student}/pdf', [StudentReportController::class, 'pdf'])->name('reports.student-pdf');
    Route::get('account/google/connect', [GoogleAuthController::class, 'connect'])->name('account.google.connect');
    Route::delete('account/google/disconnect', [GoogleAuthController::class, 'disconnect'])->name('account.google.disconnect');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('dashboard', AdminDashboardController::class)->name('dashboard');

        Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
        Route::post('groups/teaching', [GroupController::class, 'storeTeachingGroup'])->name('groups.teaching.store');
        Route::put('groups/teaching/{teachingGroup}', [GroupController::class, 'updateTeachingGroup'])->name('groups.teaching.update');
        Route::delete('groups/teaching/{teachingGroup}', [GroupController::class, 'destroyTeachingGroup'])->name('groups.teaching.destroy');
        Route::put('groups/teaching/{teachingGroup}/students', [GroupController::class, 'syncStudents'])->name('groups.teaching.students');
        Route::post('groups/academic', [GroupController::class, 'storeAcademicGroup'])->name('groups.academic.store');
        Route::put('groups/academic/{academicGroup}', [GroupController::class, 'updateAcademicGroup'])->name('groups.academic.update');
        Route::delete('groups/academic/{academicGroup}', [GroupController::class, 'destroyAcademicGroup'])->name('groups.academic.destroy');
        Route::put('groups/academic/{academicGroup}/teachers', [GroupController::class, 'assignTeachers'])->name('groups.academic.teachers');
        Route::put('groups/academic/{academicGroup}/teachers/{teacher}/sessions', [GroupController::class, 'updateTeacherSessions'])->name('groups.teacher-sessions.update');

        Route::get('schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::post('schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::put('schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/santri', [AdminAttendanceController::class, 'santri'])->name('attendance.santri');
        Route::post('attendance/santri', [AdminAttendanceController::class, 'storeSantri'])->name('attendance.santri.store');
        Route::get('attendance/pengajar', [AdminAttendanceController::class, 'pengajar'])->name('attendance.pengajar');
        Route::post('attendance/pengajar', [AdminAttendanceController::class, 'storePengajar'])->name('attendance.pengajar.store');
        Route::post('attendance/holidays', [AdminAttendanceController::class, 'storeHoliday'])->name('attendance.holidays.store');

        Route::get('leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('leave-requests/{teacherAttendance}/decide', [LeaveRequestController::class, 'decide'])->name('leave-requests.decide');
        Route::post('leave-requests/{teacherAttendance}/revert', [LeaveRequestController::class, 'revert'])->name('leave-requests.revert');

        Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::post('monitoring/alfa/{studentAttendance}/follow-up', [MonitoringController::class, 'followUp'])->name('monitoring.alfa.follow-up');
        Route::post('monitoring/notes', [MonitoringController::class, 'storeNote'])->name('monitoring.notes.store');
        Route::delete('monitoring/notes/{note}', [MonitoringController::class, 'destroyNote'])->name('monitoring.notes.destroy');

        Route::get('substitutions', [SubstitutionController::class, 'index'])->name('substitutions.index');
        Route::post('substitutions', [SubstitutionController::class, 'store'])->name('substitutions.store');
        Route::delete('substitutions/{teacherSubstitution}', [SubstitutionController::class, 'destroy'])->name('substitutions.destroy');

        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::post('students', [StudentController::class, 'store'])->name('students.store');
        Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::put('teachers/{teacher}/password', [TeacherController::class, 'resetPassword'])->name('teachers.reset-password');
        Route::post('teachers/{teacher}/toggle-active', [TeacherController::class, 'toggleActive'])->name('teachers.toggle-active');
        Route::post('teachers/{teacher}/approve-google', [TeacherController::class, 'approveGoogle'])->name('teachers.approve-google');
        Route::delete('teachers/{teacher}/reject-google', [TeacherController::class, 'rejectGoogle'])->name('teachers.reject-google');
        Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

        Route::get('academics', [AcademicController::class, 'index'])->name('academics.index');
        Route::put('academics/levels/{level}', [AcademicController::class, 'updateLevel'])->name('academics.levels.update');
        Route::delete('academics/levels/{level}', [AcademicController::class, 'destroyLevel'])->name('academics.levels.destroy');
        Route::put('academics/{academicGroup}', [AcademicController::class, 'update'])->name('academics.update');
        Route::post('academics/{academicGroup}/levels', [AcademicController::class, 'storeLevel'])->name('academics.levels.store');

        Route::get('tests', [TestController::class, 'index'])->name('tests.index');
        Route::post('tests', [TestController::class, 'store'])->name('tests.store');
        Route::delete('tests/{test}', [TestController::class, 'destroy'])->name('tests.destroy');

        Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::put('promotions/{student}', [PromotionController::class, 'update'])->name('promotions.update');
        Route::post('promotions/{student}/promote', [PromotionController::class, 'promote'])->name('promotions.promote');
        Route::delete('promotions/{student}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/recap-pdf', [AdminReportController::class, 'recapPdf'])->name('reports.recap-pdf');
        Route::get('reports/recap-data', [AdminReportController::class, 'recapData'])->name('reports.recap-data');

        Route::get('telegram', [TelegramController::class, 'index'])->name('telegram.index');
        Route::put('telegram/settings', [TelegramController::class, 'update'])->name('telegram.update');
        Route::post('telegram/test', [TelegramController::class, 'test'])->name('telegram.test');
        Route::post('telegram/logs/{log}/retry', [TelegramController::class, 'retry'])->name('telegram.retry');

        Route::get('wa-gateway/status', [TelegramController::class, 'waStatus'])->name('wa-gateway.status');
        Route::get('wa-gateway/qr', [TelegramController::class, 'waQr'])->name('wa-gateway.qr');
        Route::post('wa-gateway/send', [TelegramController::class, 'waSend'])->name('wa-gateway.send');
        Route::post('wa-gateway/logout', [TelegramController::class, 'waLogout'])->name('wa-gateway.logout');

        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('settings/menu-permissions', [SettingsController::class, 'updateMenuPermissions'])->name('settings.menu-permissions');
        Route::put('settings/users/{user}/menu-permissions', [SettingsController::class, 'updateUserMenuPermissions'])->name('settings.users.menu-permissions');
        Route::put('settings/academics/{academicGroup}/test-permissions', [SettingsController::class, 'updateTestPermissions'])->name('settings.academics.test-permissions');
        Route::get('account', [SupervisorAccountController::class, 'index'])->name('account.index');
        Route::put('account/profile', [SupervisorAccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('account/password', [SupervisorAccountController::class, 'updatePassword'])->name('account.password');

        Route::get('ai-agent', [AiAgentController::class, 'index'])->name('ai-agent.index');
        Route::post('ai-agent/chat', [AiAgentController::class, 'chat'])->middleware('throttle:20,1')->name('ai-agent.chat');
        Route::post('ai-agent/data-authorize', [AiAgentController::class, 'authorizeData'])->name('ai-agent.data-authorize');
        Route::delete('ai-agent/conversations/{conversation}', [AiAgentController::class, 'destroy'])->name('ai-agent.conversations.destroy');
        Route::post('ai-agent/actions/{action}/confirm', [AiAgentController::class, 'confirm'])->name('ai-agent.confirm');
        Route::post('ai-agent/actions/{action}/cancel', [AiAgentController::class, 'cancel'])->name('ai-agent.cancel');
    });

    Route::middleware('role:supervisor')->prefix('supervisor')->name('supervisor.')->group(function (): void {
        Route::get('dashboard', SupervisorDashboardController::class)->name('dashboard');

        Route::get('teacher-attendance', [TeacherAttendanceController::class, 'index'])->name('teacher-attendance.index');
        Route::post('teacher-attendance', [TeacherAttendanceController::class, 'store'])->name('teacher-attendance.store');
        Route::get('student-attendance', [StudentAttendanceController::class, 'index'])->name('student-attendance.index');
        Route::post('student-attendance', [StudentAttendanceController::class, 'store'])->name('student-attendance.store');

        Route::get('leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('leave-requests/{teacherAttendance}/decide', [LeaveRequestController::class, 'decide'])->name('leave-requests.decide');
        Route::post('leave-requests/{teacherAttendance}/revert', [LeaveRequestController::class, 'revert'])->name('leave-requests.revert');

        Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::post('monitoring/alfa/{studentAttendance}/follow-up', [MonitoringController::class, 'followUp'])->name('monitoring.alfa.follow-up');
        Route::post('monitoring/notes', [MonitoringController::class, 'storeNote'])->name('monitoring.notes.store');
        Route::delete('monitoring/notes/{note}', [MonitoringController::class, 'destroyNote'])->name('monitoring.notes.destroy');

        Route::get('tests', [TestController::class, 'index'])->name('tests.index');
        Route::post('tests', [TestController::class, 'store'])->name('tests.store');
        Route::delete('tests/{test}', [TestController::class, 'destroy'])->name('tests.destroy');

        Route::get('wa-logs', [WaLogController::class, 'index'])->name('wa-logs.index');
        Route::post('wa-logs/{log}/retry', [WaLogController::class, 'retry'])->name('wa-logs.retry');

        Route::get('reports', [SupervisorReportController::class, 'index'])->name('reports.index');
        Route::get('reports/recap-pdf', [SupervisorReportController::class, 'recapPdf'])->name('reports.recap-pdf');
        Route::get('reports/recap-data', [SupervisorReportController::class, 'recapData'])->name('reports.recap-data');

        Route::get('holidays', [SupervisorHolidayController::class, 'index'])->name('holidays.index');
        Route::post('holidays', [SupervisorHolidayController::class, 'store'])->name('holidays.store');

        Route::get('substitutions', [SubstitutionController::class, 'index'])->name('substitutions.index');
        Route::post('substitutions', [SubstitutionController::class, 'store'])->name('substitutions.store');
        Route::delete('substitutions/{teacherSubstitution}', [SubstitutionController::class, 'destroy'])->name('substitutions.destroy');

        Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
        Route::get('students', [StudentController::class, 'index'])->name('students.index');

        Route::get('account', [SupervisorAccountController::class, 'index'])->name('account.index');
        Route::put('account/profile', [SupervisorAccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('account/password', [SupervisorAccountController::class, 'updatePassword'])->name('account.password');
    });

    Route::middleware('role:akademik')->prefix('akademik')->name('akademik.')->group(function (): void {
        Route::get('dashboard', AkademikDashboardController::class)->name('dashboard');
        Route::get('leave-requests', [TeacherLeaveController::class, 'index'])->name('leave-requests.index');
        Route::post('leave-requests', [TeacherLeaveController::class, 'store'])->name('leave-requests.store');
        Route::get('teacher-attendance', [TeacherAttendanceController::class, 'index'])->name('teacher-attendance.index');
        Route::post('teacher-attendance', [TeacherAttendanceController::class, 'store'])->name('teacher-attendance.store');
        Route::get('student-attendance', [StudentAttendanceController::class, 'index'])->name('student-attendance.index');
        Route::post('student-attendance', [StudentAttendanceController::class, 'store'])->name('student-attendance.store');
        Route::get('teacher-monitoring', [AkademikMonitoringController::class, 'teachers'])->name('teacher-monitoring.index');
        Route::get('student-monitoring', [GroupController::class, 'index'])->name('student-monitoring.index');
        Route::post('groups/teaching', [GroupController::class, 'storeTeachingGroup'])->name('groups.teaching.store');
        Route::put('groups/teaching/{teachingGroup}', [GroupController::class, 'updateTeachingGroup'])->name('groups.teaching.update');
        Route::delete('groups/teaching/{teachingGroup}', [GroupController::class, 'destroyTeachingGroup'])->name('groups.teaching.destroy');
        Route::put('groups/teaching/{teachingGroup}/students', [GroupController::class, 'syncStudents'])->name('groups.teaching.students');
        Route::put('groups/academic/{academicGroup}/teachers/{teacher}/sessions', [GroupController::class, 'updateTeacherSessions'])->name('groups.teacher-sessions.update');
        Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('tests', [TestController::class, 'index'])->name('tests.index');
        Route::post('tests', [TestController::class, 'store'])->name('tests.store');
        Route::delete('tests/{test}', [TestController::class, 'destroy'])->name('tests.destroy');
        Route::get('reports', [AkademikReportController::class, 'index'])->name('reports.index');
        Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::put('promotions/{student}', [PromotionController::class, 'update'])->name('promotions.update');
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('account', [SupervisorAccountController::class, 'index'])->name('account.index');
        Route::put('account/profile', [SupervisorAccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('account/password', [SupervisorAccountController::class, 'updatePassword'])->name('account.password');
    });

    Route::middleware('role:pengajar')->prefix('pengajar')->name('pengajar.')->group(function (): void {
        Route::get('dashboard', PengajarDashboardController::class)->name('dashboard');
        Route::get('student-attendance', [StudentAttendanceController::class, 'index'])->name('student-attendance.index');
        Route::post('student-attendance', [StudentAttendanceController::class, 'store'])->name('student-attendance.store');
        Route::get('reports', [PengajarReportController::class, 'index'])->name('reports.index');
        Route::get('tests', [TestController::class, 'index'])->name('tests.index');
        Route::post('tests', [TestController::class, 'store'])->name('tests.store');
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('account', [SupervisorAccountController::class, 'index'])->name('account.index');
        Route::put('account/profile', [SupervisorAccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('account/password', [SupervisorAccountController::class, 'updatePassword'])->name('account.password');
    });
});
