<?php

use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ModuleAccessRequestController;
use App\Http\Controllers\ModuleAdmin\ModuleAccessController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\NotificationComposerController;
use App\Http\Controllers\OrganizationChartController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffDirectoryController;
use App\Http\Controllers\SuperAdmin\AccessControlController;
use App\Http\Controllers\SuperAdmin\AnnouncementController;
use App\Http\Controllers\SuperAdmin\BrandingSettingsController;
use App\Http\Controllers\SuperAdmin\EmailLogController;
use App\Http\Controllers\SuperAdmin\MailSettingsController;
use App\Http\Controllers\SuperAdmin\ModuleController;
use App\Http\Controllers\SuperAdmin\UserApprovalController;
use App\Http\Controllers\SuperAdmin\UserImportController;
use App\Models\Module;
use App\Modules\AcademicCore\Controllers\AcademicClassGroupController;
use App\Modules\AcademicCore\Controllers\AcademicSemesterController;
use App\Modules\AcademicCore\Controllers\AcademicSubjectController;
use App\Modules\AcademicCore\Controllers\AcademicSubjectOfferingController;
use App\Modules\AcademicCore\Controllers\AcademicSubjectOfferingImportController;
use App\Modules\GantiGo\Controllers\AdminReplacementController as GantiGoAdminReplacementController;
use App\Modules\GantiGo\Controllers\ClassGroupController as GantiGoClassGroupController;
use App\Modules\GantiGo\Controllers\ClassReplacementController as GantiGoClassReplacementController;
use App\Modules\GantiGo\Controllers\CourseController as GantiGoCourseController;
use App\Modules\GantiGo\Controllers\DashboardController as GantiGoDashboardController;
use App\Modules\GantiGo\Controllers\GantiGoSettingController;
use App\Modules\GantiGo\Controllers\ImportController as GantiGoImportController;
use App\Modules\GantiGo\Controllers\ProgrammeController as GantiGoProgrammeController;
use App\Modules\GantiGo\Controllers\SemesterController as GantiGoSemesterController;
use App\Modules\LinkGo\Controllers\Admin\AnalyticsController as LinkGoAnalyticsController;
use App\Modules\LinkGo\Controllers\Admin\LinkManagementController as LinkGoLinkManagementController;
use App\Modules\LinkGo\Controllers\Admin\PortfolioController as LinkGoPortfolioController;
use App\Modules\LinkGo\Controllers\DashboardController as LinkGoDashboardController;
use App\Modules\LinkGo\Controllers\LinkController as LinkGoLinkController;
use App\Modules\PhotoRepository\Controllers\Admin\AnalyticsController as PhotoRepositoryAnalyticsController;
use App\Modules\PhotoRepository\Controllers\Admin\CategoryController as PhotoRepositoryCategoryController;
use App\Modules\PhotoRepository\Controllers\Admin\PhotoManagementController as PhotoRepositoryPhotoManagementController;
use App\Modules\PhotoRepository\Controllers\Admin\ProfileController as PhotoRepositoryProfileController;
use App\Modules\PhotoRepository\Controllers\Admin\ReviewQueueController as PhotoRepositoryReviewQueueController;
use App\Modules\PhotoRepository\Controllers\DashboardController as PhotoRepositoryDashboardController;
use App\Modules\PhotoRepository\Controllers\GalleryController as PhotoRepositoryGalleryController;
use App\Modules\PhotoRepository\Controllers\MyPhotosController as PhotoRepositoryMyPhotosController;
use App\Modules\PhotoRepository\Controllers\PhotoController as PhotoRepositoryPhotoController;
use App\Modules\PhotoRepository\Controllers\PhotoDownloadController as PhotoRepositoryPhotoDownloadController;
use App\Modules\PhotoRepository\Controllers\UploadPhotoController as PhotoRepositoryUploadPhotoController;
use App\Modules\ProgramGo\Controllers\Admin\ActivityCodeController as ProgramGoActivityCodeController;
use App\Modules\ProgramGo\Controllers\Admin\BudgetMonitoringController as ProgramGoBudgetMonitoringController;
use App\Modules\ProgramGo\Controllers\Admin\ReportController as ProgramGoReportController;
use App\Modules\ProgramGo\Controllers\Admin\ReviewSubmissionController as ProgramGoReviewSubmissionController;
use App\Modules\ProgramGo\Controllers\DashboardController as ProgramGoDashboardController;
use App\Modules\ProgramGo\Controllers\ProgramActivityController as ProgramGoActivityController;
use App\Modules\RubricGrading\Controllers\DashboardController as RubricGradingDashboardController;
use App\Modules\RubricGrading\Controllers\ExportController as RubricGradingExportController;
use App\Modules\RubricGrading\Controllers\GradingSessionController as RubricGradingSessionController;
use App\Modules\RubricGrading\Controllers\PrintController as RubricGradingPrintController;
use App\Modules\RubricGrading\Controllers\RubricController as RubricGradingRubricController;
use App\Modules\RubricGrading\Controllers\SessionStudentController as RubricGradingSessionStudentController;
use App\Modules\RubricGrading\Controllers\StudentScoreController as RubricGradingStudentScoreController;
use App\Modules\SubjekGo\Controllers\AdminPreferenceController as SubjekGoAdminPreferenceController;
use App\Modules\SubjekGo\Controllers\AnalyticsController as SubjekGoAnalyticsController;
use App\Modules\SubjekGo\Controllers\ClassGroupController as SubjekGoClassGroupController;
use App\Modules\SubjekGo\Controllers\DashboardController as SubjekGoDashboardController;
use App\Modules\SubjekGo\Controllers\MySelectionController as SubjekGoMySelectionController;
use App\Modules\SubjekGo\Controllers\OfferedSubjectController as SubjekGoOfferedSubjectController;
use App\Modules\SubjekGo\Controllers\PreferenceController as SubjekGoPreferenceController;
use App\Modules\SubjekGo\Controllers\SessionController as SubjekGoSessionController;
use App\Modules\SubjekGo\Controllers\SubjectCoordinatorController as SubjekGoSubjectCoordinatorController;
use App\Modules\SubjekGo\Controllers\SubjectMasterController as SubjekGoSubjectMasterController;
use App\Modules\SubjekGo\Controllers\TeachingExperienceController as SubjekGoTeachingExperienceController;
use App\Modules\SubjekGo\Controllers\TeachingHistoryController as SubjekGoTeachingHistoryController;
use App\Modules\SurveyGo\Controllers\Admin\AnalyticsController as SurveyGoAnalyticsController;
use App\Modules\SurveyGo\Controllers\Admin\QuestionController as SurveyGoQuestionController;
use App\Modules\SurveyGo\Controllers\Admin\ResponseController as SurveyGoResponseController;
use App\Modules\SurveyGo\Controllers\Admin\SurveyController as SurveyGoSurveyController;
use App\Modules\SurveyGo\Controllers\DashboardController as SurveyGoDashboardController;
use App\Modules\SurveyGo\Controllers\SurveyResponseController as SurveyGoSurveyResponseController;
use App\Services\CurrentMonthBirthdayService;
use App\Support\BrandingSettings;
use App\Support\SafeArrayCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('landing');

Route::get('/sitemap.xml', fn () => response(
    '<?xml version="1.0" encoding="UTF-8"?>'."\n"
    .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.e(route('landing')).'</loc></url></urlset>',
    headers: ['Content-Type' => 'application/xml'],
))->name('sitemap');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/pending-approval', function (Request $request) {
    $user = $request->user();

    if ($user->account_status === 'approved') {
        return redirect()->route('dashboard');
    }

    if ($user->account_status !== 'pending') {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = $user->account_status === 'inactive'
            ? 'Your account is inactive. Please contact the administrator.'
            : 'Your account has been rejected. Please contact the administrator.';

        return redirect()->route('login')->with('status', $message);
    }

    return view('auth.pending-approval');
})->middleware(['auth', 'session.timeout'])->name('pending-approval');

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    $dashboardModuleData = SafeArrayCache::remember("dashboard.modules.{$user->id}", now()->addSeconds(30), function () use ($user) {
        if ($user->is_super_admin) {
            return [
                'available_modules' => Module::query()
                    ->select(['id', 'name', 'slug', 'icon', 'route_prefix', 'description', 'is_active'])
                    ->where('is_active', true)
                    ->whereNotIn('slug', ['passport-photo', 'survey-go'])
                    ->orderBy('name')
                    ->get()
                    ->map(fn (Module $module) => $module->only(['id', 'name', 'slug', 'icon', 'route_prefix', 'description', 'is_active']))
                    ->values()
                    ->toArray(),
                'managed_module_ids' => [],
            ];
        }

        if ($user->account_status !== 'approved') {
            return ['available_modules' => [], 'managed_module_ids' => []];
        }

        return [
            'available_modules' => $user->accessibleModules()
                ->select(['modules.id', 'modules.name', 'modules.slug', 'modules.icon', 'modules.route_prefix', 'modules.description', 'modules.is_active'])
                ->where('modules.is_active', true)
                ->whereNotIn('modules.slug', ['passport-photo', 'survey-go'])
                ->wherePivot('is_active', true)
                ->orderBy('modules.name')
                ->get()
                ->map(fn (Module $module) => $module->only(['id', 'name', 'slug', 'icon', 'route_prefix', 'description', 'is_active']))
                ->values()
                ->toArray(),
            'managed_module_ids' => $user->adminModules()
                ->wherePivot('is_active', true)
                ->pluck('modules.id')
                ->values()
                ->toArray(),
        ];
    }, ['available_modules', 'managed_module_ids']);
    $availableModules = Module::hydrate($dashboardModuleData['available_modules'] ?? []);
    $managedModuleIds = collect($dashboardModuleData['managed_module_ids'] ?? []);
    $dashboardBirthdaysEnabled = app(BrandingSettings::class)->get('dashboard_birthdays_enabled') !== '0';
    $birthdayMonthData = [
        'month_label' => now()->locale(app()->getLocale())->isoFormat('MMMM YYYY'),
        'birthdays' => [],
    ];

    if ($dashboardBirthdaysEnabled) {
        $birthdayMonthData = app(CurrentMonthBirthdayService::class)->forCurrentMonth();
    }

    return view('dashboard', [
        'availableModules' => $availableModules,
        'managedModuleIds' => $managedModuleIds,
        'dashboardBirthdaysEnabled' => $dashboardBirthdaysEnabled,
        'currentBirthdayMonthLabel' => $birthdayMonthData['month_label'] ?? now()->format('F Y'),
        'currentMonthBirthdays' => $birthdayMonthData['birthdays'] ?? [],
    ]);
})->middleware(['auth', 'session.timeout', 'verified', 'approved'])->name('dashboard');

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'super.admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::get('/users', [UserApprovalController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserApprovalController::class, 'create'])->name('users.create');
        Route::post('/users', [UserApprovalController::class, 'store'])->name('users.store');
        Route::get('/users/pending', [UserApprovalController::class, 'pending'])->name('users.pending');
        Route::patch('/users/bulk-approve', [UserApprovalController::class, 'bulkApprove'])->name('users.bulk-approve');
        Route::get('/users/import', [UserImportController::class, 'create'])->name('users.import.create');
        Route::post('/users/import', [UserImportController::class, 'store'])->name('users.import.store');
        Route::get('/users/{user}/edit', [UserApprovalController::class, 'edit'])->name('users.edit');
        Route::patch('/users/{user}', [UserApprovalController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/approve', [UserApprovalController::class, 'approve'])->name('users.approve');
        Route::patch('/users/{user}/reject', [UserApprovalController::class, 'reject'])->name('users.reject');
        Route::patch('/users/{user}/deactivate', [UserApprovalController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('/users/{user}/reset-password', [UserApprovalController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::patch('/modules/{module}', [ModuleController::class, 'update'])->name('modules.update');

        Route::get('/settings/branding', [BrandingSettingsController::class, 'edit'])->name('settings.branding.edit');
        Route::patch('/settings/branding', [BrandingSettingsController::class, 'update'])->name('settings.branding.update');
        Route::post('/settings/branding/reset', [BrandingSettingsController::class, 'reset'])->name('settings.branding.reset');

        Route::get('/settings/mail', [MailSettingsController::class, 'edit'])->name('settings.mail.edit');
        Route::patch('/settings/mail', [MailSettingsController::class, 'update'])->name('settings.mail.update');
        Route::post('/settings/mail/test', [MailSettingsController::class, 'sendTest'])->name('settings.mail.test');

        Route::get('/email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');

        Route::get('/announcements', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::post('/announcements/templates', [AnnouncementController::class, 'storeTemplate'])->name('announcements.templates.store');
        Route::delete('/announcements/templates/{template}', [AnnouncementController::class, 'destroyTemplate'])->name('announcements.templates.destroy');

        Route::get('/access-control', [AccessControlController::class, 'index'])->name('access-control.index');
        Route::get('/access-control/users/search', [AccessControlController::class, 'searchUsers'])->name('access-control.users.search');
        Route::post('/access-control/module-access/toggle', [AccessControlController::class, 'toggleModuleAccess'])->name('access-control.module-access.toggle');
        Route::post('/access-control/module-access/bulk', [AccessControlController::class, 'bulkModuleAccess'])->name('access-control.module-access.bulk');
        Route::post('/access-control/module-admin/toggle', [AccessControlController::class, 'toggleModuleAdmin'])->name('access-control.module-admin.toggle');
        Route::post('/access-control/feature-permission/toggle', [AccessControlController::class, 'toggleFeaturePermission'])->name('access-control.feature-permission.toggle');
        Route::post('/access-control/access', [AccessControlController::class, 'grantAccess'])->name('access-control.grant');
        Route::delete('/access-control/access/{access}', [AccessControlController::class, 'revokeAccess'])->name('access-control.revoke');
        Route::delete('/access-control/users/{user}/access', [AccessControlController::class, 'revokeUserAccess'])->name('access-control.revoke-user-access');
        Route::post('/access-control/module-admins', [AccessControlController::class, 'assignModuleAdmin'])->name('access-control.assign-admin');
        Route::delete('/access-control/module-admins/{admin}', [AccessControlController::class, 'revokeModuleAdmin'])->name('access-control.revoke-admin');
        Route::delete('/access-control/users/{user}/module-admins', [AccessControlController::class, 'revokeUserModuleAdmins'])->name('access-control.revoke-user-admins');
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.admin'])
    ->prefix('module-admin')
    ->name('module-admin.')
    ->group(function () {
        Route::get('/{module:slug}/access', [ModuleAccessController::class, 'index'])->name('access.index');
        Route::post('/{module:slug}/access', [ModuleAccessController::class, 'grant'])->name('access.grant');
        Route::delete('/{module:slug}/access/{access}', [ModuleAccessController::class, 'revoke'])->name('access.revoke');
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'can:manage-academic-core'])
    ->prefix('academic-core')
    ->name('academic-core.')
    ->group(function () {
        Route::patch('semesters/{semester}/activate', [AcademicSemesterController::class, 'activate'])->name('semesters.activate');
        Route::patch('semesters/{semester}/archive', [AcademicSemesterController::class, 'archive'])->name('semesters.archive');
        Route::delete('semesters/{semester}', [AcademicSemesterController::class, 'destroy'])->name('semesters.destroy');
        Route::resource('semesters', AcademicSemesterController::class)->except(['show', 'destroy']);

        Route::patch('subjects/{subject}/toggle', [AcademicSubjectController::class, 'toggle'])->name('subjects.toggle');
        Route::patch('subjects/{subject}/archive', [AcademicSubjectController::class, 'archive'])->name('subjects.archive');
        Route::delete('subjects/{subject}', [AcademicSubjectController::class, 'destroy'])->name('subjects.destroy');
        Route::resource('subjects', AcademicSubjectController::class)->except(['show', 'destroy']);

        Route::patch('class-groups/{classGroup}/toggle', [AcademicClassGroupController::class, 'toggle'])->name('class-groups.toggle');
        Route::patch('class-groups/{classGroup}/archive', [AcademicClassGroupController::class, 'archive'])->name('class-groups.archive');
        Route::delete('class-groups/{classGroup}', [AcademicClassGroupController::class, 'destroy'])->name('class-groups.destroy');
        Route::get('class-groups/promote', [AcademicClassGroupController::class, 'promote'])->name('class-groups.promote');
        Route::post('class-groups/promote', [AcademicClassGroupController::class, 'storePromotion'])->name('class-groups.promote.store');
        Route::resource('class-groups', AcademicClassGroupController::class)
            ->parameters(['class-groups' => 'classGroup'])
            ->except(['show', 'destroy']);

        Route::get('offerings/import', [AcademicSubjectOfferingImportController::class, 'create'])->name('offerings.import.create');
        Route::get('offerings/import/template', [AcademicSubjectOfferingImportController::class, 'template'])->name('offerings.import.template');
        Route::post('offerings/import/preview', [AcademicSubjectOfferingImportController::class, 'preview'])->name('offerings.import.preview');
        Route::post('offerings/import', [AcademicSubjectOfferingImportController::class, 'store'])->name('offerings.import.store');
        Route::patch('offerings/{offering}/toggle', [AcademicSubjectOfferingController::class, 'toggle'])->name('offerings.toggle');
        Route::patch('offerings/{offering}/archive', [AcademicSubjectOfferingController::class, 'archive'])->name('offerings.archive');
        Route::delete('offerings/{offering}', [AcademicSubjectOfferingController::class, 'destroy'])->name('offerings.destroy');
        Route::resource('offerings', AcademicSubjectOfferingController::class)->except(['show', 'destroy']);
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.access:ganti-go'])
    ->prefix('ganti-go')
    ->name('ganti-go.')
    ->group(function () {
        Route::get('/', GantiGoDashboardController::class)->name('dashboard');
        Route::get('analytics', [GantiGoAdminReplacementController::class, 'analytics'])->name('analytics');
        Route::get('replacements', [GantiGoClassReplacementController::class, 'index'])->name('replacements.index');
        Route::get('replacements/create', [GantiGoClassReplacementController::class, 'create'])->name('replacements.create');
        Route::post('replacements', [GantiGoClassReplacementController::class, 'store'])->name('replacements.store');
        Route::get('replacements/{classReplacement}', [GantiGoClassReplacementController::class, 'show'])->name('replacements.show');
        Route::get('replacements/{classReplacement}/edit', [GantiGoClassReplacementController::class, 'edit'])->name('replacements.edit');
        Route::patch('replacements/{classReplacement}', [GantiGoClassReplacementController::class, 'update'])->name('replacements.update');
        Route::patch('replacements/{classReplacement}/cancel', [GantiGoClassReplacementController::class, 'cancel'])->name('replacements.cancel');
        Route::patch('replacements/{classReplacement}/submit-implementation', [GantiGoClassReplacementController::class, 'submitImplementation'])->name('replacements.submit-implementation');
        Route::get('replacements/{classReplacement}/evidence', [GantiGoClassReplacementController::class, 'downloadEvidence'])->name('replacements.evidence');

        Route::middleware('module.admin:ganti-go')->group(function () {
            Route::get('admin/monitoring', [GantiGoAdminReplacementController::class, 'monitoring'])->name('admin.monitoring');
            Route::get('admin/review-queue', [GantiGoAdminReplacementController::class, 'reviewQueue'])->name('admin.review-queue');
            Route::patch('admin/replacements/{classReplacement}/approve', [GantiGoAdminReplacementController::class, 'approve'])->name('admin.replacements.approve');
            Route::patch('admin/replacements/{classReplacement}/reject', [GantiGoAdminReplacementController::class, 'reject'])->name('admin.replacements.reject');

            Route::middleware('can:manage-academic-core')->group(function () {
                Route::resource('semesters', GantiGoSemesterController::class)->except(['show', 'destroy']);
                Route::patch('semesters/{semester}/activate', [GantiGoSemesterController::class, 'activate'])->name('semesters.activate');
                Route::get('semesters/{semester}/setup', [GantiGoSemesterController::class, 'setup'])->name('semesters.setup');
                Route::patch('semesters/{semester}/offerings', [GantiGoSemesterController::class, 'syncOfferings'])->name('semesters.offerings.sync');

                Route::patch('courses/{course}/toggle', [GantiGoCourseController::class, 'toggle'])->name('courses.toggle');
                Route::resource('courses', GantiGoCourseController::class)->except(['show', 'destroy']);

                Route::patch('classes/{classGroup}/toggle', [GantiGoClassGroupController::class, 'toggle'])->name('classes.toggle');
                Route::resource('classes', GantiGoClassGroupController::class)->parameters(['classes' => 'classGroup'])->except(['show', 'destroy']);
            });

            Route::patch('programmes/{programme}/toggle', [GantiGoProgrammeController::class, 'toggle'])->name('programmes.toggle');
            Route::resource('programmes', GantiGoProgrammeController::class)->except(['show', 'destroy']);

            Route::get('settings', [GantiGoSettingController::class, 'edit'])->name('settings.edit');
            Route::patch('settings', [GantiGoSettingController::class, 'update'])->name('settings.update');

            Route::get('import', [GantiGoImportController::class, 'index'])->name('import.index');
            Route::post('import/preview', [GantiGoImportController::class, 'preview'])->name('import.preview');
        });
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.access:photo-repository'])
    ->prefix('photo-repository')
    ->name('photo-repository.')
    ->group(function () {
        Route::get('/', PhotoRepositoryDashboardController::class)->name('dashboard');
        Route::get('/gallery', [PhotoRepositoryGalleryController::class, 'index'])->name('gallery');
        Route::get('/my-photos', [PhotoRepositoryMyPhotosController::class, 'index'])->name('my-photos');
        Route::get('/upload', [PhotoRepositoryUploadPhotoController::class, 'create'])->name('upload.create');
        Route::post('/upload', [PhotoRepositoryUploadPhotoController::class, 'store'])->name('upload.store');
        Route::get('/photos/{mediaPhoto}', [PhotoRepositoryPhotoController::class, 'show'])->name('photos.show');
        Route::delete('/photos/{mediaPhoto}', [PhotoRepositoryMyPhotosController::class, 'destroy'])->name('photos.destroy');
        Route::get('/photos/{mediaPhoto}/download', PhotoRepositoryPhotoDownloadController::class)->name('photos.download');

        Route::middleware('module.admin:photo-repository')->group(function () {
            Route::get('/admin/analytics', PhotoRepositoryAnalyticsController::class)->name('admin.analytics');
            Route::get('/admin/review-queue', [PhotoRepositoryReviewQueueController::class, 'index'])->name('admin.review-queue');
            Route::patch('/admin/photos/{mediaPhoto}/approve', [PhotoRepositoryReviewQueueController::class, 'approve'])->name('admin.photos.approve');
            Route::patch('/admin/photos/{mediaPhoto}/reject', [PhotoRepositoryReviewQueueController::class, 'reject'])->name('admin.photos.reject');
            Route::patch('/admin/photos/{mediaPhoto}/archive', [PhotoRepositoryPhotoManagementController::class, 'archive'])->name('admin.photos.archive');
            Route::delete('/admin/photos/{mediaPhoto}', [PhotoRepositoryPhotoManagementController::class, 'destroy'])->name('admin.photos.destroy');

            Route::get('/admin/profiles', [PhotoRepositoryProfileController::class, 'index'])->name('admin.profiles');
            Route::post('/admin/profiles', [PhotoRepositoryProfileController::class, 'store'])->name('admin.profiles.store');
            Route::patch('/admin/profiles/{mediaProfile}/toggle', [PhotoRepositoryProfileController::class, 'toggle'])->name('admin.profiles.toggle');

            Route::get('/admin/categories', [PhotoRepositoryCategoryController::class, 'index'])->name('admin.categories');
            Route::post('/admin/categories', [PhotoRepositoryCategoryController::class, 'store'])->name('admin.categories.store');
            Route::patch('/admin/categories/{mediaCategory}', [PhotoRepositoryCategoryController::class, 'update'])->name('admin.categories.update');
            Route::patch('/admin/categories/{mediaCategory}/toggle', [PhotoRepositoryCategoryController::class, 'toggle'])->name('admin.categories.toggle');
        });
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.access:program-go'])
    ->prefix('program-go')
    ->name('program-go.')
    ->group(function () {
        Route::get('/', ProgramGoDashboardController::class)->name('dashboard');
        Route::get('/activities', [ProgramGoActivityController::class, 'index'])->name('activities.index');
        Route::get('/activities/create', [ProgramGoActivityController::class, 'create'])->name('activities.create');
        Route::post('/activities', [ProgramGoActivityController::class, 'store'])->name('activities.store');
        Route::get('/activities/{activity}', [ProgramGoActivityController::class, 'show'])->name('activities.show');
        Route::get('/activities/{activity}/edit', [ProgramGoActivityController::class, 'edit'])->name('activities.edit');
        Route::patch('/activities/{activity}', [ProgramGoActivityController::class, 'update'])->name('activities.update');
        Route::delete('/activities/{activity}', [ProgramGoActivityController::class, 'destroy'])->name('activities.destroy');

        Route::middleware('module.admin:program-go')->group(function () {
            Route::get('/admin/review-submissions', [ProgramGoReviewSubmissionController::class, 'index'])->name('admin.review-submissions');
            Route::patch('/admin/activities/{activity}/approve', [ProgramGoReviewSubmissionController::class, 'approve'])->name('admin.activities.approve');
            Route::patch('/admin/activities/{activity}/return', [ProgramGoReviewSubmissionController::class, 'returnForCorrection'])->name('admin.activities.return');
            Route::patch('/admin/activities/{activity}/reject', [ProgramGoReviewSubmissionController::class, 'reject'])->name('admin.activities.reject');
            Route::get('/admin/budget-monitoring', ProgramGoBudgetMonitoringController::class)->name('admin.budget-monitoring');
            Route::get('/admin/activity-codes', ProgramGoActivityCodeController::class)->name('admin.activity-codes');
            Route::get('/admin/reports', ProgramGoReportController::class)->name('admin.reports');
        });
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.access:link-go'])
    ->prefix('link-go')
    ->name('link-go.')
    ->group(function () {
        Route::get('/', LinkGoDashboardController::class)->name('dashboard');
        Route::get('/library', [LinkGoLinkController::class, 'library'])->name('library');
        Route::get('/submit', [LinkGoLinkController::class, 'create'])->name('links.create');
        Route::post('/links', [LinkGoLinkController::class, 'store'])->name('links.store');
        Route::get('/my-links', [LinkGoLinkController::class, 'myLinks'])->name('my-links');
        Route::get('/links/{link}', [LinkGoLinkController::class, 'show'])->name('links.show');
        Route::get('/links/{link}/edit', [LinkGoLinkController::class, 'edit'])->name('links.edit');
        Route::patch('/links/{link}', [LinkGoLinkController::class, 'update'])->name('links.update');
        Route::delete('/links/{link}', [LinkGoLinkController::class, 'destroy'])->name('links.destroy');
        Route::get('/links/{link}/open', [LinkGoLinkController::class, 'open'])->name('links.open');
        Route::post('/links/{link}/copy', [LinkGoLinkController::class, 'copy'])->name('links.copy');
        Route::get('/links/{link}/qr', [LinkGoLinkController::class, 'qr'])->name('links.qr');
        Route::get('/links/{link}/qr/download', [LinkGoLinkController::class, 'downloadQr'])->name('links.qr.download');

        Route::middleware('module.admin:link-go')->group(function () {
            Route::get('/admin/links', [LinkGoLinkManagementController::class, 'index'])->name('admin.links.index');
            Route::patch('/admin/links/{link}/toggle', [LinkGoLinkManagementController::class, 'toggle'])->name('admin.links.toggle');
            Route::patch('/admin/links/{link}/pin', [LinkGoLinkManagementController::class, 'pin'])->name('admin.links.pin');
            Route::delete('/admin/links/{link}', [LinkGoLinkManagementController::class, 'destroy'])->name('admin.links.destroy');

            Route::get('/admin/portfolios', [LinkGoPortfolioController::class, 'index'])->name('admin.portfolios.index');
            Route::post('/admin/portfolios', [LinkGoPortfolioController::class, 'store'])->name('admin.portfolios.store');
            Route::get('/admin/portfolios/{portfolio}', [LinkGoPortfolioController::class, 'show'])->name('admin.portfolios.show');
            Route::patch('/admin/portfolios/{portfolio}', [LinkGoPortfolioController::class, 'update'])->name('admin.portfolios.update');
            Route::patch('/admin/portfolios/{portfolio}/toggle', [LinkGoPortfolioController::class, 'toggle'])->name('admin.portfolios.toggle');

            Route::get('/admin/analytics', LinkGoAnalyticsController::class)->name('admin.analytics');
        });
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.access:rubric-grading'])
    ->prefix('rubric-grading')
    ->name('rubric-grading.')
    ->group(function () {
        Route::get('/', RubricGradingDashboardController::class)->name('dashboard');

        Route::post('/rubrics/{rubric}/duplicate', [RubricGradingRubricController::class, 'duplicate'])->name('rubrics.duplicate');
        Route::resource('rubrics', RubricGradingRubricController::class);

        Route::get('/sessions/{gradingSession}/export/csv', RubricGradingExportController::class)->name('sessions.export.csv');
        Route::get('/sessions/{gradingSession}/print', [RubricGradingPrintController::class, 'show'])->name('sessions.print');
        Route::post('/sessions/{gradingSession}/students/import', [RubricGradingSessionStudentController::class, 'import'])->name('sessions.students.import');
        Route::post('/sessions/{gradingSession}/students', [RubricGradingSessionStudentController::class, 'store'])->name('sessions.students.store');
        Route::patch('/sessions/{gradingSession}/students/{sessionStudent}', [RubricGradingSessionStudentController::class, 'update'])->name('sessions.students.update');
        Route::delete('/sessions/{gradingSession}/students/{sessionStudent}', [RubricGradingSessionStudentController::class, 'destroy'])->name('sessions.students.destroy');
        Route::post('/sessions/{gradingSession}/students/{sessionStudent}/scores', [RubricGradingStudentScoreController::class, 'store'])->name('sessions.students.scores.store');
        Route::resource('sessions', RubricGradingSessionController::class)
            ->parameters(['sessions' => 'gradingSession']);
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved'])
    ->prefix('survey-go')
    ->name('survey-go.')
    ->group(function () {
        Route::get('/', SurveyGoDashboardController::class)->name('dashboard');
        Route::get('/surveys/{survey}', [SurveyGoSurveyResponseController::class, 'show'])->name('surveys.show');
        Route::post('/surveys/{survey}', [SurveyGoSurveyResponseController::class, 'store'])->name('surveys.store');
        Route::get('/surveys/{survey}/thank-you', [SurveyGoSurveyResponseController::class, 'thankYou'])->name('surveys.thank-you');

        Route::middleware('super.admin')->group(function () {
            Route::patch('/admin/surveys/{survey}/status', [SurveyGoSurveyController::class, 'status'])->name('admin.surveys.status');
            Route::patch('/admin/surveys/{survey}/launch-impact', [SurveyGoSurveyController::class, 'launchImpact'])->name('admin.surveys.launch-impact');
            Route::resource('admin/surveys', SurveyGoSurveyController::class)->names('admin.surveys')->except(['show']);

            Route::patch('/admin/questions/{question}/toggle', [SurveyGoQuestionController::class, 'toggle'])->name('admin.questions.toggle');
            Route::resource('admin/questions', SurveyGoQuestionController::class)->names('admin.questions')->except(['show']);

            Route::get('/admin/responses', [SurveyGoResponseController::class, 'index'])->name('admin.responses.index');
            Route::get('/admin/responses/{response}', [SurveyGoResponseController::class, 'show'])->name('admin.responses.show');
            Route::delete('/admin/responses/{response}', [SurveyGoResponseController::class, 'destroy'])->name('admin.responses.destroy');
            Route::get('/admin/analytics', SurveyGoAnalyticsController::class)->name('admin.analytics');
        });
    });

Route::middleware(['auth', 'session.timeout', 'verified', 'approved', 'module.access:subjek-go'])
    ->prefix('subjek-go')
    ->name('subjek-go.')
    ->group(function () {
        Route::get('/', SubjekGoDashboardController::class)->name('dashboard');
        Route::get('/subject-preferences', [SubjekGoPreferenceController::class, 'index'])->name('preferences.index');
        Route::post('/subject-preferences', [SubjekGoPreferenceController::class, 'store'])->name('preferences.store');
        Route::get('/my-selections', [SubjekGoMySelectionController::class, 'index'])->name('my-selections.index');
        Route::resource('teaching-experience', SubjekGoTeachingExperienceController::class)
            ->parameters(['teaching-experience' => 'teachingExperience'])
            ->except(['show']);
        Route::get('/teaching-history', [SubjekGoTeachingHistoryController::class, 'index'])->name('teaching-history.index');
        Route::get('/analytics', SubjekGoAnalyticsController::class)->name('analytics');

        Route::middleware('module.admin:subjek-go')->group(function () {
            Route::resource('sessions', SubjekGoSessionController::class)->except(['show', 'destroy']);
            Route::patch('/sessions/{session}/status', [SubjekGoSessionController::class, 'status'])->name('sessions.status');
            Route::patch('/sessions/{session}/reopen-all', [SubjekGoSessionController::class, 'reopenAll'])->name('sessions.reopen-all');
            Route::delete('/sessions/{session}', [SubjekGoSessionController::class, 'destroy'])->name('sessions.destroy');

            Route::patch('/offered-subjects/{offeredSubject}/toggle', [SubjekGoOfferedSubjectController::class, 'toggle'])->name('offered-subjects.toggle');
            Route::patch('/offered-subjects/{offeredSubject}/archive', [SubjekGoOfferedSubjectController::class, 'archive'])->name('offered-subjects.archive');
            Route::delete('/offered-subjects/{offeredSubject}', [SubjekGoOfferedSubjectController::class, 'destroy'])->name('offered-subjects.destroy');
            Route::resource('offered-subjects', SubjekGoOfferedSubjectController::class)->except(['show', 'destroy']);

            Route::patch('/subject-masters/{subjectMaster}/toggle', [SubjekGoSubjectMasterController::class, 'toggle'])->name('subject-masters.toggle');
            Route::patch('/subject-masters/{subjectMaster}/archive', [SubjekGoSubjectMasterController::class, 'archive'])->name('subject-masters.archive');
            Route::delete('/subject-masters/{subjectMaster}', [SubjekGoSubjectMasterController::class, 'destroy'])->name('subject-masters.destroy');
            Route::resource('subject-masters', SubjekGoSubjectMasterController::class)
                ->parameters(['subject-masters' => 'subjectMaster'])
                ->except(['show', 'destroy']);

            Route::patch('/class-groups/{classGroup}/toggle', [SubjekGoClassGroupController::class, 'toggle'])->name('class-groups.toggle');
            Route::patch('/class-groups/{classGroup}/archive', [SubjekGoClassGroupController::class, 'archive'])->name('class-groups.archive');
            Route::delete('/class-groups/{classGroup}', [SubjekGoClassGroupController::class, 'destroy'])->name('class-groups.destroy');
            Route::resource('class-groups', SubjekGoClassGroupController::class)
                ->parameters(['class-groups' => 'classGroup'])
                ->except(['show', 'destroy']);

            Route::get('/subject-coordinators', [SubjekGoSubjectCoordinatorController::class, 'index'])->name('subject-coordinators.index');
            Route::patch('/subject-coordinators/{offeredSubject}', [SubjekGoSubjectCoordinatorController::class, 'update'])->name('subject-coordinators.update');

            Route::get('/admin/preferences', [SubjekGoAdminPreferenceController::class, 'index'])->name('admin.preferences.index');
            Route::patch('/preferences/{preference}/reopen', [SubjekGoAdminPreferenceController::class, 'reopen'])->name('preferences.reopen');
            Route::patch('/preferences/{preference}/lock', [SubjekGoAdminPreferenceController::class, 'lock'])->name('preferences.lock');
        });
    });

Route::middleware(['auth', 'session.timeout', 'approved'])->group(function () {
    Route::get('/staff-directory', StaffDirectoryController::class)->name('staff-directory.index');
    Route::get('/staff-directory/organization-chart', OrganizationChartController::class)->name('organization-chart.index');
    Route::post('/staff-directory/organization-chart/staff/{user}', [OrganizationChartController::class, 'update'])->name('organization-chart.update');
    Route::post('/staff-directory/organization-chart/appearance', [OrganizationChartController::class, 'updateAppearance'])->name('organization-chart.appearance');

    Route::get('/notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationCenterController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationCenterController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationCenterController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/unread', [NotificationCenterController::class, 'markUnread'])->name('notifications.unread');

    Route::get('/admin/notifications', [NotificationComposerController::class, 'create'])->name('admin.notifications.create');
    Route::post('/admin/notifications', [NotificationComposerController::class, 'store'])->name('admin.notifications.store');

    Route::get('/module-access-requests', [ModuleAccessRequestController::class, 'index'])->name('module-access-requests.index');
    Route::post('/module-access-requests', [ModuleAccessRequestController::class, 'store'])->name('module-access-requests.store');
    Route::get('/admin/module-access-requests', [ModuleAccessRequestController::class, 'adminIndex'])->name('admin.module-access-requests.index');
    Route::patch('/admin/module-access-requests/{moduleAccessRequest}/approve', [ModuleAccessRequestController::class, 'approve'])->name('admin.module-access-requests.approve');
    Route::patch('/admin/module-access-requests/{moduleAccessRequest}/reject', [ModuleAccessRequestController::class, 'reject'])->name('admin.module-access-requests.reject');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
