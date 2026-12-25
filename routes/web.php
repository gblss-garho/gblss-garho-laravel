<?php

use App\Http\Controllers\AdminLeavingCertificateController;
use App\Http\Controllers\AdminPromotionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FaceEnrollController;
use App\Http\Controllers\TeacherAttendanceController;
use App\Http\Controllers\TeacherQrScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\PublicHomeController::class, 'index'])->name('home');

Route::get('/portal', function () {
    return view('pages.portal-select');
})->name('portal.select');

Route::get('/go/{section}', \App\Http\Controllers\SectionRedirectController::class)->where('section','attendance|register|homework|bookbank')->name('go');
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Logged-out password tools (rate-limited; the e-mail code expires in 15 minutes).
Route::get('/password/forgot', [\App\Http\Controllers\Auth\PasswordController::class, 'forgotForm'])->name('password.forgot');
Route::post('/password/forgot', [\App\Http\Controllers\Auth\PasswordController::class, 'sendCode'])->middleware('throttle:5,10')->name('password.forgot.send');
Route::get('/password/reset', [\App\Http\Controllers\Auth\PasswordController::class, 'resetForm'])->name('password.reset');
Route::post('/password/reset', [\App\Http\Controllers\Auth\PasswordController::class, 'reset'])->middleware('throttle:10,10')->name('password.reset.save');
Route::get('/password/change', [\App\Http\Controllers\Auth\PasswordController::class, 'changeForm'])->name('password.change');
Route::post('/password/change', [\App\Http\Controllers\Auth\PasswordController::class, 'change'])->middleware('throttle:10,10')->name('password.change.save');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', fn (\App\Services\AttendanceOverview $o, \App\Services\AdminAlerts $al) => view('dashboards.admin', ['att' => $o->today(now()), 'alerts' => $al->build(now())]))->name('admin.dashboard');
    Route::get('/admin/attendance-overview', [\App\Http\Controllers\AttendanceOverviewController::class, 'index'])->name('admin.attendance-overview');
    Route::get('/admin/staff-attendance', [\App\Http\Controllers\StaffAttendanceLogController::class, 'index'])->name('admin.staff-attendance');
    Route::get('/admin/staff-attendance/photo/{id}/{kind}', [\App\Http\Controllers\StaffAttendanceLogController::class, 'photo'])->whereNumber('id')->whereIn('kind', ['in', 'out'])->name('admin.staff-attendance.photo');
    Route::get('/admin/teaching-assignments', [\App\Http\Controllers\TimetableController::class, 'assignments'])->name('admin.teaching.index');
    Route::post('/admin/teaching-assignments', [\App\Http\Controllers\TimetableController::class, 'assignmentStore'])->name('admin.teaching.store');
    Route::delete('/admin/teaching-assignments/{id}', [\App\Http\Controllers\TimetableController::class, 'assignmentDestroy'])->whereNumber('id')->name('admin.teaching.destroy');
    Route::get('/admin/timetable', [\App\Http\Controllers\TimetableController::class, 'edit'])->name('admin.timetable.edit');
    Route::post('/admin/timetable', [\App\Http\Controllers\TimetableController::class, 'save'])->name('admin.timetable.save');
    Route::get('/admin/gender-check', [\App\Http\Controllers\AdminGenderController::class, 'index'])->name('admin.gender');
    Route::post('/admin/gender-check', [\App\Http\Controllers\AdminGenderController::class, 'save'])->name('admin.gender.save');
    Route::get('/admin/progress-report', [\App\Http\Controllers\AdminProgressReportController::class, 'index'])->name('admin.progress-report');
    Route::get('/admin/progress-report/print', [\App\Http\Controllers\AdminProgressReportController::class, 'print'])->name('admin.progress-report.print');
    Route::get('/admin/leave-balance', [\App\Http\Controllers\AdminLeaveBalanceController::class, 'index'])->name('admin.leave-balance');
    Route::post('/admin/leave-balance/quotas', [\App\Http\Controllers\AdminLeaveBalanceController::class, 'quotas'])->name('admin.leave-balance.quotas');
    Route::get('/admin/leave-balance/{id}', [\App\Http\Controllers\AdminLeaveBalanceController::class, 'show'])->name('admin.leave-balance.show');
    Route::get('/admin/relief', [\App\Http\Controllers\AdminReliefController::class, 'index'])->name('admin.relief');
    Route::post('/admin/relief', [\App\Http\Controllers\AdminReliefController::class, 'save'])->name('admin.relief.save');
    Route::get('/admin/relief/print', [\App\Http\Controllers\AdminReliefController::class, 'print'])->name('admin.relief.print');
    Route::get('/admin/extractor', [\App\Http\Controllers\AdminExtractorController::class, 'index'])->name('admin.extractor');
    Route::get('/admin/extractor/csv', [\App\Http\Controllers\AdminExtractorController::class, 'csv'])->name('admin.extractor.csv');
    Route::get('/admin/extractor/print', [\App\Http\Controllers\AdminExtractorController::class, 'print'])->name('admin.extractor.print');
    Route::get('/admin/staff-report', [\App\Http\Controllers\AdminStaffReportController::class, 'index'])->name('admin.staff-report');
    Route::get('/admin/staff-report/print', [\App\Http\Controllers\AdminStaffReportController::class, 'print'])->name('admin.staff-report.print');
    Route::get('/admin/monthly-report', [\App\Http\Controllers\AdminMonthlyReportController::class, 'index'])->name('admin.monthly-report');
    Route::get('/admin/monthly-report/csv', [\App\Http\Controllers\AdminMonthlyReportController::class, 'csv'])->name('admin.monthly-report.csv');
    Route::get('/admin/certificates', [\App\Http\Controllers\AdminCertificateController::class, 'index'])->name('admin.certificates.index');
    Route::post('/admin/certificates', [\App\Http\Controllers\AdminCertificateController::class, 'store'])->name('admin.certificates.store');
    Route::get('/admin/certificates/{id}', [\App\Http\Controllers\AdminCertificateController::class, 'show'])->whereNumber('id')->name('admin.certificates.show');
    Route::delete('/admin/certificates/{id}', [\App\Http\Controllers\AdminCertificateController::class, 'destroy'])->whereNumber('id')->name('admin.certificates.destroy');
    Route::get('/admin/assets', [\App\Http\Controllers\AdminAssetController::class, 'index'])->name('admin.assets.index');
    Route::post('/admin/assets', [\App\Http\Controllers\AdminAssetController::class, 'store'])->name('admin.assets.store');
    Route::get('/admin/register', [\App\Http\Controllers\OfficeRegisterController::class, 'index'])->name('admin.register.index');
    Route::post('/admin/register', [\App\Http\Controllers\OfficeRegisterController::class, 'store'])->name('admin.register.store');
    Route::get('/admin/register/print', [\App\Http\Controllers\OfficeRegisterController::class, 'print'])->name('admin.register.print');
    Route::get('/admin/register/{id}/edit', [\App\Http\Controllers\OfficeRegisterController::class, 'edit'])->whereNumber('id')->name('admin.register.edit');
    Route::put('/admin/register/{id}', [\App\Http\Controllers\OfficeRegisterController::class, 'update'])->whereNumber('id')->name('admin.register.update');
    Route::patch('/admin/register/{id}/done', [\App\Http\Controllers\OfficeRegisterController::class, 'done'])->whereNumber('id')->name('admin.register.done');
    Route::delete('/admin/register/{id}', [\App\Http\Controllers\OfficeRegisterController::class, 'destroy'])->whereNumber('id')->name('admin.register.destroy');
    Route::post('/admin/assets/import-hto', [\App\Http\Controllers\AdminAssetController::class, 'importHto'])->name('admin.assets.import-hto');
    Route::get('/admin/assets/print', [\App\Http\Controllers\AdminAssetController::class, 'print'])->name('admin.assets.print');
    Route::get('/admin/assets/{id}/edit', [\App\Http\Controllers\AdminAssetController::class, 'edit'])->whereNumber('id')->name('admin.assets.edit');
    Route::put('/admin/assets/{id}', [\App\Http\Controllers\AdminAssetController::class, 'update'])->whereNumber('id')->name('admin.assets.update');
    Route::delete('/admin/assets/{id}', [\App\Http\Controllers\AdminAssetController::class, 'destroy'])->whereNumber('id')->name('admin.assets.destroy');
    Route::get('/admin/awards', [\App\Http\Controllers\AdminAwardsController::class, 'index'])->name('admin.awards');
    Route::post('/admin/awards/pick', [\App\Http\Controllers\AdminAwardsController::class, 'pick'])->name('admin.awards.pick');
    Route::post('/admin/awards/hide', [\App\Http\Controllers\AdminAwardsController::class, 'hide'])->name('admin.awards.hide');
    Route::post('/admin/awards/recompute', [\App\Http\Controllers\AdminAwardsController::class, 'recompute'])->name('admin.awards.recompute');
    Route::get('/admin/daily-attendance', [\App\Http\Controllers\DailyAttendanceController::class, 'index'])->name('admin.daily-attendance');
    Route::post('/admin/daily-attendance', [\App\Http\Controllers\DailyAttendanceController::class, 'mark'])->name('admin.daily-attendance.mark');
    Route::get('/admin/class-attendance', [\App\Http\Controllers\ClassAttendanceController::class, 'index'])->name('admin.class-attendance');
    Route::get('/admin/gr-register', [\App\Http\Controllers\AdminGrRegisterController::class, 'index'])->name('admin.gr-register');
    Route::get('/admin/gr-register/{reg}/edit', [\App\Http\Controllers\AdminGrRegisterController::class, 'edit'])->whereNumber('reg')->name('admin.gr-register.edit');
    Route::put('/admin/gr-register/{reg}', [\App\Http\Controllers\AdminGrRegisterController::class, 'update'])->whereNumber('reg')->name('admin.gr-register.update');
    Route::post('/admin/gr-register/sync', [\App\Http\Controllers\AdminGrRegisterController::class, 'sync'])->name('admin.gr-register.sync');
    Route::post('/admin/gr-register/import', [\App\Http\Controllers\AdminGrRegisterController::class, 'import'])->name('admin.gr-register.import');
    Route::get('/admin/promotions', [AdminPromotionController::class, 'history'])->name('admin.promotions.history');
    Route::get('/admin/promotions/{batch}/review', [AdminPromotionController::class, 'review'])->name('admin.promotions.review');
    Route::post('/admin/promotions/{batch}/undo', [AdminPromotionController::class, 'undo'])->name('admin.promotions.undo');
    Route::post('/admin/promotions/{batch}/undo/{student}', [AdminPromotionController::class, 'undoStudent'])->name('admin.promotions.undoStudent');
    Route::get('/admin/leaving-certificates', [AdminLeavingCertificateController::class, 'index'])->name('admin.leaving-certificates.index');
    Route::get('/admin/leaving-certificates/create/{student}', [AdminLeavingCertificateController::class, 'create'])->name('admin.leaving-certificates.create');
    Route::post('/admin/leaving-certificates/{student}', [AdminLeavingCertificateController::class, 'store'])->name('admin.leaving-certificates.store');
    Route::get('/admin/leaving-certificates/{certificate}/pdf', [AdminLeavingCertificateController::class, 'pdf'])->name('admin.leaving-certificates.pdf');
    Route::get('/admin/id-cards', [\App\Http\Controllers\AdminIdCardController::class, 'index'])->name('admin.id-cards.index');
    Route::get('/admin/id-cards/class/{class}/pdf', [\App\Http\Controllers\AdminIdCardController::class, 'classPdf'])->name('admin.id-cards.class-pdf');
    Route::get('/admin/id-cards/{student}/pdf', [\App\Http\Controllers\AdminIdCardController::class, 'pdf'])->name('admin.id-cards.pdf');
    Route::get('/admin/staff-id-cards', [\App\Http\Controllers\AdminStaffIdCardController::class, 'index'])->name('admin.staff-id-cards.index');
    Route::get('/admin/staff-id-cards/{teacher}/pdf', [\App\Http\Controllers\AdminStaffIdCardController::class, 'pdf'])->name('admin.staff-id-cards.pdf');
    Route::get('/admin/admit-cards', [\App\Http\Controllers\AdminAdmitCardController::class, 'index'])->name('admin.admit-cards.index');
    Route::get('/admin/attendance-sheets/pdf', [\App\Http\Controllers\AdminAdmitCardController::class, 'attendanceSheets'])->name('admin.attendance-sheets.pdf');
    Route::post('/admin/admit-cards/seats', [\App\Http\Controllers\AdminAdmitCardController::class, 'seats'])->name('admin.admit-cards.seats');
    Route::get('/admin/admit-cards/class/{class}/pdf', [\App\Http\Controllers\AdminAdmitCardController::class, 'classPdf'])->name('admin.admit-cards.class-pdf');
    Route::get('/admin/admit-cards/{student}/pdf', [\App\Http\Controllers\AdminAdmitCardController::class, 'pdf'])->name('admin.admit-cards.pdf');
});

Route::middleware(['auth', 'role:teacher'])->group(function () {
    Route::get('/teacher/dashboard', fn () => view('dashboards.teacher'))->name('teacher.dashboard');
    Route::get('/teacher/timetable', [\App\Http\Controllers\TimetableController::class, 'mine'])->name('teacher.timetable');
    Route::get('/teacher/attendance', [TeacherAttendanceController::class, 'index'])->name('teacher.attendance.index');
    Route::post('/teacher/attendance/checkin', [TeacherAttendanceController::class, 'checkIn'])->name('teacher.attendance.checkin');
    Route::post('/teacher/attendance/checkout', [TeacherAttendanceController::class, 'checkOut'])->name('teacher.attendance.checkout');
    Route::get('/teacher/face-enroll', [FaceEnrollController::class, 'show'])->name('teacher.face.enroll');
    Route::post('/teacher/face-enroll', [FaceEnrollController::class, 'store'])->name('teacher.face.enroll.store');
    Route::get('/teacher/daily-attendance', [\App\Http\Controllers\DailyAttendanceController::class, 'index'])->name('teacher.daily-attendance');
    Route::post('/teacher/daily-attendance', [\App\Http\Controllers\DailyAttendanceController::class, 'mark'])->name('teacher.daily-attendance.mark');
    Route::get('/teacher/class-attendance', [\App\Http\Controllers\ClassAttendanceController::class, 'index'])->name('teacher.class-attendance');
    Route::get('/teacher/bookbank', [\App\Http\Controllers\AdminBookBankController::class, 'index'])->name('teacher.bookbank.index');
    Route::post('/teacher/bookbank/issue', [\App\Http\Controllers\AdminBookBankController::class, 'issue'])->name('teacher.bookbank.issue');
    Route::post('/teacher/bookbank/matrix', [\App\Http\Controllers\AdminBookBankController::class, 'matrixSave'])->name('teacher.bookbank.matrix');
    Route::post('/teacher/bookbank/issues/{id}/return', [\App\Http\Controllers\AdminBookBankController::class, 'giveBack'])->name('teacher.bookbank.return');
});

Route::middleware(['auth', 'role:admin,teacher'])->group(function () {
    Route::get('/teacher/qr-scan', [TeacherQrScanController::class, 'show'])->name('teacher.qr.scan');
    Route::post('/teacher/qr-scan', [TeacherQrScanController::class, 'store'])->name('teacher.qr.scan.store');
});

Route::middleware(['auth', 'role:parent'])->group(function () {
    Route::get('/parent/dashboard', fn () => view('dashboards.parent'))->name('parent.dashboard');
});

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/student/dashboard', fn () => view('dashboards.student'))->name('student.dashboard');
});
Route::middleware(['auth', 'role:teacher'])->get('/teacher/absentees', [\App\Http\Controllers\TeacherAbsenteesController::class, 'index'])->name('teacher.absentees');
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('parents-notice', [\App\Http\Controllers\AdminParentsNoticeController::class, 'index'])->name('parents-notice');
    Route::get('students-contacts', [\App\Http\Controllers\AdminContactsController::class, 'download'])->name('students.contacts');
    Route::get('students/provisional', [\App\Http\Controllers\AdminStudentController::class, 'bulkProvisionalForm'])->name('students.provisional');
    Route::post('students/provisional', [\App\Http\Controllers\AdminStudentController::class, 'bulkProvisionalStore'])->name('students.provisional.store');
    Route::post('students/{student}/enroll', [\App\Http\Controllers\AdminStudentController::class, 'enroll'])->name('students.enroll');
    Route::resource('students', \App\Http\Controllers\AdminStudentController::class)->except(['show']);
    Route::get('results', [\App\Http\Controllers\AdminResultController::class, 'index'])->name('results.index');
});

Route::middleware(['auth', 'role:admin'])->get('/admin/results/archive', [\App\Http\Controllers\AdminResultArchiveController::class, 'download'])->name('admin.results.archive');
Route::middleware(['auth', 'role:admin'])->post('/admin/results/relabel', [\App\Http\Controllers\AdminResultArchiveController::class, 'relabel'])->name('admin.results.relabel');
Route::middleware(['auth', 'role:admin'])->post('/admin/results/reset', [\App\Http\Controllers\AdminResultArchiveController::class, 'reset'])->name('admin.results.reset');
Route::middleware(['auth', 'role:admin'])->post('/admin/backup', [\App\Http\Controllers\AdminBackupController::class, 'download'])->name('admin.backup');
Route::middleware(['auth', 'role:admin'])->get('/admin/backups', [\App\Http\Controllers\AdminBackupController::class, 'index'])->name('admin.backups');
Route::middleware(['auth', 'role:admin'])->get('/admin/backups/{name}', [\App\Http\Controllers\AdminBackupController::class, 'file'])->where('name', 'db-[0-9_-]+\.sql\.gz')->name('admin.backups.file');
Route::middleware(['auth', 'role:admin'])->post('/admin/results/toggle', [\App\Http\Controllers\AdminResultPublishController::class, 'toggle'])->name('admin.results.toggle');

Route::get('/parent-lookup', [\App\Http\Controllers\PublicLookupController::class, 'show'])->name('public.lookup');
Route::post('/parent-lookup', [\App\Http\Controllers\PublicLookupController::class, 'check'])->middleware('throttle:15,1')->name('public.lookup.check');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('teachers', \App\Http\Controllers\AdminTeacherController::class)->except(['show']);
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/content')->name('admin.content.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminContentController::class, 'index'])->name('index');
    Route::post('/notice', [\App\Http\Controllers\AdminContentController::class, 'addNotice'])->name('notice.add');
    Route::get('/notice/{id}/edit', [\App\Http\Controllers\AdminContentController::class, 'editNotice'])->name('notice.edit');
    Route::put('/notice/{id}', [\App\Http\Controllers\AdminContentController::class, 'updateNotice'])->name('notice.update');
    Route::post('/notice/{id}/pin', [\App\Http\Controllers\AdminContentController::class, 'togglePin'])->name('notice.pin');
    Route::delete('/notice/{id}', [\App\Http\Controllers\AdminContentController::class, 'deleteNotice'])->name('notice.delete');
    Route::post('/event', [\App\Http\Controllers\AdminContentController::class, 'addEvent'])->name('event.add');
    Route::get('/event/{id}/edit', [\App\Http\Controllers\AdminContentController::class, 'editEvent'])->name('event.edit');
    Route::put('/event/{id}', [\App\Http\Controllers\AdminContentController::class, 'updateEvent'])->name('event.update');
    Route::delete('/event/{id}', [\App\Http\Controllers\AdminContentController::class, 'deleteEvent'])->name('event.delete');
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher/homework')->name('teacher.homework.')->group(function () {
    Route::get('/', [\App\Http\Controllers\TeacherHomeworkController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\TeacherHomeworkController::class, 'store'])->name('store');
    Route::delete('/{id}', [\App\Http\Controllers\TeacherHomeworkController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/settings')->name('admin.settings.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminSettingsController::class, 'edit'])->name('edit');
    Route::post('/', [\App\Http\Controllers\AdminSettingsController::class, 'update'])->name('update');
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher/leave')->name('teacher.leave.')->group(function () {
    Route::get('/', [\App\Http\Controllers\TeacherLeaveController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\TeacherLeaveController::class, 'store'])->name('store');
});

Route::middleware(['auth', 'role:teacher'])->get('/teacher/register', [\App\Http\Controllers\OfficeRegisterController::class, 'index'])->name('teacher.register.index');
Route::middleware(['auth', 'role:teacher'])->prefix('teacher/student-leave')->name('teacher.student-leave.')->group(function () {
    Route::get('/', [\App\Http\Controllers\StudentLeaveController::class, 'index'])->name('index');
    Route::put('/{id}', [\App\Http\Controllers\StudentLeaveController::class, 'update'])->name('update');
    Route::get('/{id}/file', [\App\Http\Controllers\StudentLeaveController::class, 'file'])->name('file');
});
Route::middleware(['auth', 'role:admin'])->prefix('admin/student-leave')->name('admin.student-leave.')->group(function () {
    Route::get('/', [\App\Http\Controllers\StudentLeaveController::class, 'index'])->name('index');
    Route::put('/{id}', [\App\Http\Controllers\StudentLeaveController::class, 'update'])->name('update');
    Route::get('/{id}/file', [\App\Http\Controllers\StudentLeaveController::class, 'file'])->name('file');
});
Route::post('/parent-lookup/leave', [\App\Http\Controllers\PublicLeaveController::class, 'store'])->middleware('throttle:10,1')->name('public.lookup.leave');

Route::middleware(['auth', 'role:admin'])->prefix('admin/leave')->name('admin.leave.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminLeaveController::class, 'index'])->name('index');
    Route::put('/{id}', [\App\Http\Controllers\AdminLeaveController::class, 'update'])->name('update');
});

Route::get('/gallery', [\App\Http\Controllers\PublicPagesController::class, 'gallery'])->name('public.gallery');
Route::get('/textbooks', [\App\Http\Controllers\PublicPagesController::class, 'textbooks'])->name('public.textbooks');
Route::get('/results', [\App\Http\Controllers\PublicResultsController::class, 'show'])->name('public.results');
Route::post('/results', [\App\Http\Controllers\PublicResultsController::class, 'check'])->middleware('throttle:30,1')->name('public.results.check');
Route::get('/id-cards', [\App\Http\Controllers\PublicCardsController::class, 'show'])->name('public.id-cards');
Route::post('/id-cards', [\App\Http\Controllers\PublicCardsController::class, 'download'])->middleware('throttle:30,1')->name('public.id-cards.download');
Route::get('/id-cards/pdf/{student}', [\App\Http\Controllers\PublicCardsController::class, 'pdf'])->middleware(['signed:relative', 'throttle:30,1'])->name('public.id-cards.pdf');
// Teacher ID cards are for signed-in staff only: guests are sent to the Staff Login first.
Route::middleware(['auth', 'role:admin,teacher'])->group(function () {
    Route::get('/id-cards/staff', [\App\Http\Controllers\PublicCardsController::class, 'staff'])->name('public.id-cards.staff');
    Route::post('/id-cards/teacher', [\App\Http\Controllers\PublicCardsController::class, 'teacher'])->middleware('throttle:30,1')->name('public.id-cards.teacher');
});
Route::get('/id-cards/teacher/pdf/{teacher}', [\App\Http\Controllers\PublicCardsController::class, 'teacherPdf'])->middleware(['signed:relative', 'throttle:30,1'])->name('public.id-cards.teacher.pdf');
Route::get('/feedback', [\App\Http\Controllers\PublicPagesController::class, 'feedbackForm'])->name('public.feedback');
Route::post('/feedback', [\App\Http\Controllers\PublicPagesController::class, 'feedbackStore'])->middleware('throttle:5,10')->name('public.feedback.store');

Route::middleware(['auth', 'role:admin'])->prefix('admin/media')->name('admin.media.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminMediaController::class, 'index'])->name('index');
    Route::post('/gallery', [\App\Http\Controllers\AdminMediaController::class, 'galleryAdd'])->name('gallery.add');
    Route::delete('/gallery/{id}', [\App\Http\Controllers\AdminMediaController::class, 'galleryDelete'])->name('gallery.delete');
    Route::post('/textbook', [\App\Http\Controllers\AdminMediaController::class, 'textbookAdd'])->name('textbook.add');
    Route::delete('/textbook/{id}', [\App\Http\Controllers\AdminMediaController::class, 'textbookDelete'])->name('textbook.delete');
    Route::delete('/feedback/{id}', [\App\Http\Controllers\AdminMediaController::class, 'feedbackDelete'])->name('feedback.delete');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/bookbank')->name('admin.bookbank.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminBookBankController::class, 'index'])->name('index');
    Route::post('/catalog', [\App\Http\Controllers\AdminBookBankController::class, 'catalogAdd'])->name('catalog.add');
    Route::post('/catalog/{id}/qty', [\App\Http\Controllers\AdminBookBankController::class, 'catalogQty'])->name('catalog.qty');
    Route::delete('/catalog/{id}', [\App\Http\Controllers\AdminBookBankController::class, 'catalogDelete'])->name('catalog.delete');
    Route::post('/issue', [\App\Http\Controllers\AdminBookBankController::class, 'issue'])->name('issue');
    Route::post('/matrix', [\App\Http\Controllers\AdminBookBankController::class, 'matrixSave'])->name('matrix');
    Route::post('/issues/{id}/return', [\App\Http\Controllers\AdminBookBankController::class, 'giveBack'])->name('return');
});

Route::middleware(['auth', 'role:admin'])->get('/admin/result-analytics', [\App\Http\Controllers\AdminResultAnalyticsController::class, 'index'])->name('admin.results.analytics');
Route::middleware(['auth', 'role:admin'])->get('/admin/results-history', [\App\Http\Controllers\AdminResultHistoryController::class, 'index'])->name('admin.results.history');

Route::middleware(['auth', 'role:admin'])->get('/admin/security', [\App\Http\Controllers\AdminSecurityController::class, 'index'])->name('admin.security.index');
Route::middleware(['auth', 'role:admin'])->get('/admin/activity', [\App\Http\Controllers\AdminActivityController::class, 'index'])->name('admin.activity.index');

// Any logged-in user: change own password.
Route::middleware('auth')->group(function () {
    Route::get('/account/password', [\App\Http\Controllers\AccountPasswordController::class, 'edit'])->name('account.password');
    Route::put('/account/password', [\App\Http\Controllers\AccountPasswordController::class, 'update'])->middleware('throttle:6,1')->name('account.password.update');
});

Route::get('/about', [\App\Http\Controllers\PublicInfoController::class, 'about'])->name('public.about');
Route::get('/complaints', [\App\Http\Controllers\ComplaintController::class, 'create'])->name('public.complaints');
Route::post('/complaints', [\App\Http\Controllers\ComplaintController::class, 'store'])->middleware('throttle:5,10')->name('public.complaints.store');
Route::get('/complaints/track', [\App\Http\Controllers\ComplaintController::class, 'track'])->middleware('throttle:20,1')->name('public.complaints.track');
Route::get('/contact', [\App\Http\Controllers\PublicContactController::class, 'show'])->name('public.contact');
Route::post('/contact', [\App\Http\Controllers\PublicContactController::class, 'store'])->middleware('throttle:5,10')->name('public.contact.store');
Route::get('/calendar', [\App\Http\Controllers\PublicContactController::class, 'calendar'])->name('public.calendar');
Route::get('/date-sheet', [\App\Http\Controllers\ExamInfoController::class, 'dateSheet'])->name('public.datesheet');
Route::get('/dictionary', [\App\Http\Controllers\DictionaryController::class, 'index'])->name('public.dictionary');
Route::get('/syllabus', [\App\Http\Controllers\ExamInfoController::class, 'syllabus'])->name('public.syllabus');
Route::get('/notices', [\App\Http\Controllers\NoticeBoardController::class, 'index'])->name('public.notices');
Route::get('/timetable', [\App\Http\Controllers\TimetableController::class, 'show'])->middleware('throttle:60,1')->name('public.timetable');
Route::middleware(['auth', 'role:admin'])->prefix('admin/contact')->name('admin.contact.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminContactController::class, 'index'])->name('index');
    Route::delete('/{id}', [\App\Http\Controllers\AdminContactController::class, 'destroy'])->name('destroy');
});
Route::get('/privacy', fn () => view('pages.privacy', ['info' => \Illuminate\Support\Facades\DB::table('school_info')->where('id', 1)->first()]))->name('public.privacy');
Route::get('/staff/id/{code}', [\App\Http\Controllers\PublicInfoController::class, 'staffBio'])->where('code', '[A-Za-z0-9]{6,20}')->middleware('throttle:60,1')->name('public.staff.bio');
Route::get('/staff', [\App\Http\Controllers\PublicInfoController::class, 'staff'])->name('public.staff');

Route::get('/toppers', [\App\Http\Controllers\PublicInfoController::class, 'toppers'])->name('public.toppers');

Route::get('/admit-card', [\App\Http\Controllers\PublicRecordsController::class, 'admitShow'])->name('public.admit-card');
Route::post('/admit-card', [\App\Http\Controllers\PublicRecordsController::class, 'admitDownload'])->middleware('throttle:30,1')->name('public.admit-card.download');
Route::get('/admit-card/pdf/{student}', [\App\Http\Controllers\PublicRecordsController::class, 'admitPdf'])->middleware(['signed:relative', 'throttle:30,1'])->name('public.admit-card.pdf');
Route::get('/leaving-certificate', [\App\Http\Controllers\PublicRecordsController::class, 'lcShow'])->name('public.leaving-certificate');
Route::post('/leaving-certificate', [\App\Http\Controllers\PublicRecordsController::class, 'lcDownload'])->middleware('throttle:30,1')->name('public.leaving-certificate.download');
Route::get('/alumni', [\App\Http\Controllers\PublicRecordsController::class, 'alumni'])->middleware('throttle:30,1')->name('public.alumni');

Route::view('/kids-corner', 'pages.kids-corner')->name('public.kids-corner');
Route::get('/word-of-the-day', [\App\Http\Controllers\WordOfTheDayController::class, 'show'])->name('public.word');
Route::get('/e-library', [\App\Http\Controllers\ElibraryController::class, 'index'])->name('public.elibrary');
Route::middleware(['auth', 'role:admin,teacher'])->group(function () {
    Route::get('/e-library/manage', [\App\Http\Controllers\ElibraryController::class, 'manage'])->name('elibrary.manage');
    Route::post('/e-library', [\App\Http\Controllers\ElibraryController::class, 'store'])->name('elibrary.store');
    Route::delete('/e-library/{id}', [\App\Http\Controllers\ElibraryController::class, 'destroy'])->name('elibrary.destroy');
});

Route::post('/parent-lookup/ai-tutor', [\App\Http\Controllers\AiTutorController::class, 'chat'])->middleware('throttle:20,1')->name('public.ai-tutor');

Route::get('/downloads', [\App\Http\Controllers\DownloadsController::class, 'index'])->name('downloads.index');
Route::get('/downloads/{id}/file', [\App\Http\Controllers\DownloadsController::class, 'file'])->name('downloads.file');
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::post('/downloads', [\App\Http\Controllers\DownloadsController::class, 'store'])->name('downloads.store');
    Route::delete('/downloads/{id}', [\App\Http\Controllers\DownloadsController::class, 'destroy'])->name('downloads.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/complaints')->name('admin.complaints.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AdminComplaintController::class, 'index'])->name('index');
    Route::get('/{id}', [\App\Http\Controllers\AdminComplaintController::class, 'show'])->whereNumber('id')->name('show');
    Route::put('/{id}', [\App\Http\Controllers\AdminComplaintController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\AdminComplaintController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::prefix('admin/dictionary')->name('admin.dictionary.')->group(function () {
        $c = \App\Http\Controllers\AdminDictionaryController::class;
        Route::get('/', [$c, 'index'])->name('index');
        Route::post('/', [$c, 'store'])->name('store');
        Route::post('/import', [$c, 'import'])->name('import');
        Route::put('/{word}', [$c, 'update'])->whereNumber('word')->name('update');
        Route::delete('/{word}', [$c, 'destroy'])->whereNumber('word')->name('destroy');
    });
    Route::prefix('admin/date-sheets')->name('admin.datesheets.')->group(function () {
        $c = \App\Http\Controllers\AdminDateSheetController::class;
        Route::get('/', [$c, 'index'])->name('index');
        Route::post('/', [$c, 'store'])->name('store');
        Route::get('/{id}', [$c, 'show'])->whereNumber('id')->name('show');
        Route::put('/{id}', [$c, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [$c, 'destroy'])->whereNumber('id')->name('destroy');
        Route::put('/{id}/publish', [$c, 'publish'])->whereNumber('id')->name('publish');
        Route::post('/{id}/entries', [$c, 'addEntry'])->whereNumber('id')->name('entry.add');
        Route::delete('/{id}/entries/{entry}', [$c, 'destroyEntry'])->whereNumber(['id', 'entry'])->name('entry.destroy');
    });
    Route::prefix('admin/syllabus')->name('admin.syllabus.')->group(function () {
        $c = \App\Http\Controllers\AdminSyllabusController::class;
        Route::get('/', [$c, 'index'])->name('index');
        Route::post('/', [$c, 'store'])->name('store');
        Route::get('/{id}/edit', [$c, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [$c, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [$c, 'destroy'])->whereNumber('id')->name('destroy');
    });
});

// Paper Bank, Auto Paper Generator and marks entry / class gazette: staff only.
Route::middleware(['auth', 'role:admin,teacher'])->group(function () {
    $pg = \App\Http\Controllers\PaperGeneratorController::class;
    Route::get('/papers', [$pg, 'index'])->name('papers.index');
    Route::post('/papers/chapters', [$pg, 'storeChapter'])->name('papers.chapters.store');
    Route::post('/papers/questions', [$pg, 'storeQuestion'])->name('papers.questions.store');
    Route::post('/papers/generate', [$pg, 'generate'])->name('papers.generate');
    Route::post('/papers/import', [$pg, 'importQuestions'])->name('papers.import');
    Route::post('/papers/past-paper', [$pg, 'importPastPaper'])->name('papers.pastpaper');
    Route::post('/papers/quick', [$pg, 'quick'])->name('papers.quick');
    Route::post('/papers/formats', [$pg, 'storeFormat'])->name('papers.formats.store');
    Route::delete('/papers/formats/{format}', [$pg, 'destroyFormat'])->whereNumber('format')->name('papers.formats.destroy');
    Route::post('/papers/{paper}/format', [$pg, 'saveFormatFromPaper'])->whereNumber('paper')->name('papers.format.save');
    Route::post('/papers/ai-draft', [$pg, 'aiDraft'])->middleware('throttle:10,1')->name('papers.ai-draft');
    Route::delete('/papers/questions/{question}', [$pg, 'destroyQuestion'])->whereNumber('question')->name('papers.questions.destroy');
    Route::delete('/papers/{paper}', [$pg, 'destroyPaper'])->whereNumber('paper')->name('papers.destroy');
    Route::post('/papers/{paper}/items', [$pg, 'addItem'])->whereNumber('paper')->name('papers.items.add');
    Route::post('/papers/{paper}/items/own', [$pg, 'addOwnItem'])->whereNumber('paper')->name('papers.items.own');
    Route::post('/papers/{paper}/items/{item}/move', [$pg, 'moveItem'])->whereNumber(['paper', 'item'])->name('papers.items.move');
    Route::put('/papers/{paper}', [$pg, 'updatePaper'])->whereNumber('paper')->name('papers.update');
    Route::post('/papers/{paper}/items/{item}/swap', [$pg, 'swapItem'])->whereNumber(['paper', 'item'])->name('papers.items.swap');
    Route::put('/papers/{paper}/items/{item}', [$pg, 'updateItem'])->whereNumber(['paper', 'item'])->name('papers.items.update');
    Route::delete('/papers/{paper}/items/{item}', [$pg, 'removeItem'])->whereNumber(['paper', 'item'])->name('papers.items.destroy');
    Route::post('/papers/{paper}/groups', [$pg, 'storeGroup'])->whereNumber('paper')->name('papers.groups.store');
    Route::put('/papers/{paper}/groups/{key}', [$pg, 'updateGroup'])->whereNumber('paper')->name('papers.groups.update');
    Route::delete('/papers/{paper}/groups/{key}', [$pg, 'destroyGroup'])->whereNumber('paper')->name('papers.groups.destroy');
    Route::post('/papers/{paper}/groups/{key}/move', [$pg, 'moveGroup'])->whereNumber('paper')->name('papers.groups.move');
    Route::get('/papers/{paper}/print', [$pg, 'printView'])->whereNumber('paper')->name('papers.print');

    // Not under /results: that address belongs to the public result page.
    $rc = \App\Http\Controllers\ResultsController::class;
    Route::get('/marks-entry', [$rc, 'index'])->name('results.index');
    Route::post('/marks-entry/save', [$rc, 'saveMarks'])->name('results.marks.save');
    Route::get('/marks-entry/gazette', [$rc, 'printGazette'])->name('results.gazette');
    Route::get('/marks-entry/report-cards', [$rc, 'printCards'])->name('results.cards');
    Route::get('/marks-entry/my-results', [$rc, 'myResults'])->name('results.mine');
    Route::get('/marks-entry/subject-sheet', [$rc, 'printSubject'])->name('results.subject');
});

// Daily lesson plans: teachers write/print their own; admin can view and print all.
Route::middleware(['auth', 'role:teacher'])->prefix('teacher/lesson-plans')->name('teacher.lessonplans.')->group(function () {
    $c = \App\Http\Controllers\LessonPlanController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::post('/', [$c, 'store'])->name('store');
    Route::get('/{id}/edit', [$c, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [$c, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [$c, 'destroy'])->whereNumber('id')->name('destroy');
    Route::get('/{id}/print', [$c, 'printPlan'])->whereNumber('id')->name('print');
});
Route::middleware(['auth', 'role:admin'])->prefix('admin/lesson-plans')->name('admin.lessonplans.')->group(function () {
    $c = \App\Http\Controllers\LessonPlanController::class;
    Route::get('/', [$c, 'adminIndex'])->name('index');
    Route::get('/{id}/print', [$c, 'printPlan'])->whereNumber('id')->name('print');
});
