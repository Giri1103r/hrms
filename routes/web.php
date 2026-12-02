<?php


use App\Models\KPI\HSCInputs;

use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Cron\CronController;

use App\Http\Controllers\Admin\Master\UnitController;
use App\Http\Controllers\Admin\Master\WorkController;


use App\Http\Controllers\Admin\Master\CompanyController;
use App\Http\Controllers\Admin\Master\DesignationController;

use App\Http\Controllers\Admin\Employee\EmployeeController;
use App\Http\Controllers\Admin\Master\LocationController;
use App\Http\Controllers\Admin\Master\WorkerLogController;
use App\Http\Controllers\Admin\Master\DepartmentController;
use App\Http\Controllers\Admin\Master\EmployeeLogController;

use App\Http\Controllers\Admin\Master\ShiftController;
use App\Http\Controllers\Admin\Master\BloodGroupController;
use App\Http\Controllers\Admin\Employee\Master\DocumentController;
use App\Http\Controllers\Admin\Employee\Master\EmployeeTypeController;
use App\Http\Controllers\Admin\Employee\Master\EmployeeStatusController;
use App\Http\Controllers\Admin\Holiday\HolidayController;
use App\Http\Controllers\Admin\Shift\ShiftChangeRequestController;
use App\Http\Controllers\Admin\Attendance\PermissionController;
use App\Http\Controllers\Admin\Attendance\CompoffController;
use App\Http\Controllers\Admin\Attendance\AttendanceController;
use App\Http\Controllers\Admin\Attendance\AttendanceApprovalController;
use App\Http\Controllers\Admin\Leave\Master\LeaveTypeController;
use App\Http\Controllers\Admin\Leave\Master\LeaveStatusController;
use App\Http\Controllers\Admin\Leave\LeaveController;






use App\Http\Controllers\{SettingsController, LocalizationController, TestController};

use App\Http\Controllers\Admin\{LoginController, AdminController, BlockedController};
use App\Http\Controllers\Admin\Master\{UserLogController, UserController};
use App\Http\Controllers\Admin\Administration\{UserPermissionController, UserRoleController, UploadLogController, NotificationController};
use App\Http\Controllers\PWAController;


Route::get('cache', function () {
    Artisan::call('optimize:clear');
    return 'Routes cache cleared';
});

Route::get('migrate', function () {
    Artisan::call('migrate');
    return 'Table migrated';
});

Route::get('/seed', function () {
    Artisan::call('db:seed');
    return 'Seeding completed';
});

Route::get('/seed/{className}', function ($className) {
    Artisan::call('db:seed', ['--class' => $className]);
    return 'Seeding completed for ' . $className;
});


Route::get('queuehigh', [CronController::class, 'queueHigh']);
Route::get('queuedefault', [CronController::class, 'queueDefault']);
Route::get('queueemail', [CronController::class, 'queueEmail']);

Route::get('cron/attendance/remind-unmarked', [CronController::class, 'attendanceUnmarkedReminder']);
Route::get('cron/requests/remind-pending-approval', [CronController::class, 'pendingApprovalReminder']);


Route::get('cron/master/work/all-details-temp', [CronController::class, 'workMasterAllDetailsTemp']);
Route::get('cron/master/workmastertemp', [CronController::class, 'workMasterTemp']);
Route::get('cron/master/worker/temp-custom-details', [CronController::class, 'workMasterTempCustom']);
Route::get('cron/master/worksave', [CronController::class, 'workSave']);
Route::get('cron/master/employee/all-details-temp', [CronController::class, 'employeeMasterTempAllDetails']);
Route::get('cron/master/employee/temp-details', [CronController::class, 'employeeMasterTemp']);
Route::get('cron/master/employee/temp-custom-details', [CronController::class, 'employeeMasterTempCustom']);
Route::get('cron/master/employee/temp-custom-token-details', [CronController::class, 'employeeMasterTempCustomToken']);
Route::get('cron/master/employee_save', [CronController::class, 'EmployeeSave']);


Route::get('test', [TestController::class,  'index']);


Route::get('manifest', [PWAController::class, 'manifestJson']);

Route::middleware(['securityheader'])->group(function () {

    Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');

    Auth::routes();

    Route::middleware(['userlog'])->group(function () {

        /**
         * Localization
         */
        Route::get('lang/change/{lang}/{lang_id}', [LocalizationController::class, 'lang_change'])->name('changeLang');
        Route::get('theme/change', [SettingsController::class, 'theme_change'])->name('changetheme');


        Route::get('Account_Activate/{token}', [LoginController::class, 'Account_Activate']);
        Route::post('SubmitAccountActivate', [LoginController::class, 'SubmitAccountActivate']);
        Route::get('login', [LoginController::class, 'showLoginForm']);
        Route::post('logintry', [LoginController::class, 'authenticate']);
        Route::post('logout', [LoginController::class, 'logout']);
        Route::get('reset-password', [LoginController::class, 'showResetForm'])->name('password.reset.form');
        Route::post('reset-password/store', [LoginController::class, 'resetPassword'])->name('password.reset.store');
        Route::post('/password/resend-otp', [LoginController::class, 'resendOTP'])->name('password.resend.otp');
        Route::get('password/forgot', [LoginController::class, 'forgotPassword']);
        Route::post('password/forgot/submit', [LoginController::class, 'sendOTP'])->name('resetpasswordSend');
        Route::get('password/otp', [LoginController::class, 'passwordOTP'])->name('otp.page');
        Route::post('password/otp/submit', [LoginController::class, 'passwordOTPSubmit']);
        Route::get('password/finalreset/form', [LoginController::class, 'passwordReset']);
        Route::post('password/reset-password/submit', [LoginController::class, 'passwordResetSubmit']);

        Route::middleware(['islogin', 'language'])->group(function () {

            Route::get('dashboard', [AdminController::class, 'index'])->middleware('role:dashboard,view');
            Route::get('home', [AdminController::class, 'index'])->name('home');
            // The old profile page is replaced by Settings > Profile.
            Route::get('profile', fn () => redirect(admin_url('administration/settings/list')));
            Route::post('profile/image/update', [AdminController::class, 'profileUpdate']);
            Route::post('profile/signature-upload/update', [AdminController::class, 'signatureUpload']);

            Route::post('profile/update', [AdminController::class, 'Update']);
            Route::post('profile/password/update', [AdminController::class, 'changeProfilePassword']);

            /* The signed-in user's own Settings page (Administration > Settings) */
            Route::controller(\App\Http\Controllers\Admin\SettingsPageController::class)
                ->prefix('administration/settings')
                ->group(function () {
                    Route::get('list', 'index');
                    Route::post('profile', 'updateProfile');
                    Route::post('avatar', 'updateAvatar');
                    Route::post('signature', 'updateSignature');
                    Route::post('appearance', 'updateAppearance');
                    Route::post('password', 'updatePassword');
                    Route::post('sessions/others/logout', 'logoutOtherSessions');
                    Route::post('sessions/logout', 'logoutSession');
                    Route::get('data/download', 'downloadData');
                    Route::post('preferences', 'updatePreferences');
                });

            // Old Settings address, kept so bookmarks keep working.
            Route::get('settings', fn () => redirect(admin_url('administration/settings/list')
                . (request()->getQueryString() ? '?' . request()->getQueryString() : '')));

            /* Administration > Organization Settings (Admin/HR only, enforced in the controller) */
            Route::controller(\App\Http\Controllers\Admin\OrganizationSettingsController::class)
                ->prefix('administration/organization-settings')
                ->group(function () {
                    Route::get('/', 'edit');
                    Route::post('/', 'update');
                });


            Route::group(['prefix' => 'dashboard/'], function () {
                // card totals

                Route::get('get-pperequest-total', [AdminController::class, 'getpperequest']);
                Route::get('get-ppe-exemption-total', [AdminController::class, 'getExemption']);
                Route::get('get-safety-permit-total', [AdminController::class, 'getSafetytotal']);
                Route::get('get-training-schedule-total', [AdminController::class, 'getTrainingTotal']);

                Route::get('get-audit-assessment-total', [AdminController::class, 'getAuditAssessmentTotal']);
                Route::get('get-audit-analysis-total', [AdminController::class, 'getAuditAnanlysisTotal']);
                Route::get('get-monthly-audit-total', [AdminController::class, 'getMonthlyTotal']);
                Route::get('get-inter-audit-total', [AdminController::class, 'getInterTotal']);

                Route::get('get-opd-total', [AdminController::class, 'getopdTotal']);
                Route::get('get-first-aid-total', [AdminController::class, 'getFirstaidTotal']);
                Route::get('get-minor-accident-total', [AdminController::class, 'getminorAccident']);
                Route::get('get-major-accident-total', [AdminController::class, 'getmajorAccident']);

                Route::get('get-near-miss-total', [AdminController::class, 'getNearmiss']);
                Route::get('get-unsafe-act-total', [AdminController::class, 'getUnsafeTotal']);
                Route::get('get-gemba-walk-total', [AdminController::class, 'getGembaWalk']);
                Route::get('get-unsafe-condition-total', [AdminController::class, 'getUnsafeConditionTotal']);

                Route::get('get-fire-incidence-total', [AdminController::class, 'getFireincidence']);
                Route::get('get-fire-inspection-total', [AdminController::class, 'getFireinspection']);
                Route::get('get-ohc-inspection-total', [AdminController::class, 'getOhcinspection']);
                Route::get('get-safety-inspection-total', [AdminController::class, 'getSafetyinspection']);



                Route::get('inspection-count', [AdminController::class, 'InspectionWiseCount']);
                // PTW
                Route::get('ptw-open-close', [AdminController::class, 'PTWActiveVsClose']);
                Route::get('ptw-type-wise-count', [AdminController::class, 'PTWTypeWiseCount']);
                Route::get('ptw-hold-violation', [AdminController::class, 'ptwholdviolation']);
                Route::get('PTWAvgTimeChart', [AdminController::class, 'getPTWAvgTimeChart']);
                Route::get('unitwiseptw', [AdminController::class, 'unitwiseptw']);
                Route::get('monthwiseptw', [AdminController::class, 'monthwiseptw']);
                // PPE Managment
                Route::get('PPEIssuanceGroupWise', [AdminController::class, 'getPPEIssuanceGroupWise']);
                Route::get('PPEAvailabilityChart', [AdminController::class, 'getPPEAvailabilityChart']);

                // Incident management system
                Route::get('total-incident', [AdminController::class, 'getTotalIncident']);
                Route::get('heatmap-of-imsData', [AdminController::class, 'getHeatmapImsData']);
                Route::get('incident-type-chart', [AdminController::class, 'getIncidentTypeChart']);
                Route::get('TypeofIIRCount', [AdminController::class, 'getTypeofIIRCount']);
                Route::get('accident-report-unit-wise', [AdminController::class, 'getAccidentReportUnitWiseCount']);
                Route::get('injurypart', [AdminController::class, 'getInjurypart']);
                Route::post('getbodycount', [AdminController::class, 'injurybodycount']);
                Route::get('IIRTypeWiseUAUC', [AdminController::class, 'IIRTypeWiseUAUC']);
                Route::get('uauc-static-report', [AdminController::class, 'uaucStaticReport']);
                Route::get('near-miss-frequency', [AdminController::class, 'nearMissFrequency']);
                Route::get('auditFindings', [AdminController::class, 'auditFindings']);
                Route::get('IIRTypeWiseRCPA', [AdminController::class, 'IIRTypeWiseRCPA']);


                // Inspection --> gemba walk
                Route::get('gemba-walk-observation', [AdminController::class, 'gembaWalkObservation']);
                // Training Management
                Route::get('department', [AdminController::class, 'getDepartment']);
                Route::get('training-open-close-total', [AdminController::class, 'getTrainingOpenClose']);
                Route::get('training-hour-topic-wise', [AdminController::class, 'trainingTopicWise']);
                Route::get('month-wise-training-count', [AdminController::class, 'getmonthwiseTraining']);
                Route::get('trainingStatusCount', [AdminController::class, 'gettrainingStatusCount']);
                // Route::get('dailyObservation', [AdminController::class, 'DailyObservationMonthCount']);
            });

            /**
             * KPI
             */



            /**
             * User Access Log
             */

            Route::get('admin/master/userlog/list', [UserLogController::class, 'index']);
            Route::post('admin/master/userlog/list', [UserLogController::class, 'index']);
            Route::get('admin/master/userlog/export/excel', [UserLogController::class, 'ExportExcel']);

            Route::get('administration/role/list', [UserRoleController::class, 'index']);
            Route::post('administration/role/list', [UserRoleController::class, 'index']);
            Route::get('administration/role/add', [UserRoleController::class, 'add']);
            Route::post('administration/role/add/submit',  [UserRoleController::class, 'store']);
            Route::get('administration/role/view/{id}', [UserRoleController::class, 'view']);
            Route::get('administration/role/edit/{id}',  [UserRoleController::class, 'edit']);
            Route::post('administration/role/edit/submit', [UserRoleController::class, 'update']);
            Route::post('administration/role/unique', [UserRoleController::class, 'uniqueCheck']);
            Route::post('administration/role/status', [UserRoleController::class, 'statusChange']);
            Route::post('administration/role/delete',  [UserRoleController::class, 'delete']);
            Route::get('administration/role/export/excel', [UserRoleController::class, 'exportExcel']);
            Route::get('administration/role/export/pdf', [UserRoleController::class, 'exportPdf']);
            Route::get('administration/role/import', [UserRoleController::class, 'import']);
            Route::post('administration/role/import/submit', [UserRoleController::class, 'importSubmit']);
            Route::get('administration/role/list/{companyId}', [UserRoleController::class, 'list']);
            Route::get('administration/role/sampledownload', [UserRoleController::class, 'DownloadSample']);


            Route::get('administration/users/list', [UserController::class, 'index']);
            Route::post('administration/users/list', [UserController::class, 'index']);
            Route::get('administration/users/export/excel', [UserController::class, 'exportExcel']);
            Route::get('administration/users/export/pdf', [UserController::class, 'exportPdf']);
            /**
             * User Permission
             */

            Route::get('administration/permission/list', [UserPermissionController::class, 'index']);
            Route::post('administration/permission/get', [UserPermissionController::class, 'getUserPermission']);
            Route::post('administration/permission/update', [UserPermissionController::class, 'updateUserPermission']);


            Route::get('blocked', [BlockedController::class, 'blocked']);
            Route::post('blocked-save', [BlockedController::class, 'blockedSave']);

            /**
             * File Upload Error Log
             */



            Route::get('uploadlog/list', [UploadLogController::class, 'index']);
            Route::post('uploadlog/list', [UploadLogController::class, 'index']);
            Route::get('uploadlog/list/{logid}', [UploadLogController::class, 'view']);
            Route::post('uploadlog/list/{logid}', [UploadLogController::class, 'view']);
            Route::get('uploadlog/download/{logid}', [UploadLogController::class, 'download']);
            Route::get('uploadlog/export/excel/{logid}', [UploadLogController::class, 'ExportExcel']);
            /**
             *Employee Error Log
             */

            Route::get('employeelog/list', [EmployeeLogController::class, 'index']);
            Route::post('employeelog/list', [EmployeeLogController::class, 'index']);
            /**
             * Worker Error Log
             */

            Route::get('workerlog/list', [WorkerLogController::class, 'index']);
            Route::post('workerlog/list', [WorkerLogController::class, 'index']);

            /**
             * Notification
             */

            Route::get('notification/list', [NotificationController::class, 'notificationList']);
            Route::post('notification/list', [NotificationController::class, 'notificationList']);
            Route::get('notification/read/{id}', [NotificationController::class, 'notificationRead']);
            Route::get('notification/readall', [NotificationController::class, 'notificationAllRead']);
            Route::get('notification/view/{id}', [NotificationController::class, 'notificationView']);

            /**
             * Dependent dropdowns
             */
            Route::get('location/ajax-list/{companyId}/{id}', [LocationController::class, 'list']);
            Route::get('location/all-ajax-list', [LocationController::class, 'alllist']);
            Route::get('unit/ajax-list/{locationId}/{id}', [UnitController::class, 'list']);
            Route::get('department/ajax-list/{unit_id}/{id}', [DepartmentController::class, 'list']);

            /**
             *  master
             */
            Route::group(['prefix' => 'master/'], function () {

                Route::controller(CompanyController::class)
                    ->prefix('company')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });
                Route::controller(LocationController::class)
                    ->prefix('location')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });
                Route::controller(UnitController::class)
                    ->prefix('unit')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });

                Route::controller(DepartmentController::class)
                    ->prefix('department')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });

                Route::controller(EmployeeController::class)
                    ->prefix('employee')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });

                Route::controller(WorkController::class)
                    ->prefix('work')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });

                     Route::controller(DesignationController::class)
                    ->prefix('designation')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });

                     Route::controller(BloodGroupController::class)
                    ->prefix('blood-group')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');


                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                    });

                     Route::controller(ShiftController::class)
                    ->prefix('shift')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');


                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                    });
                });


            /**
             *  employee management
             */
            Route::group(['prefix' => 'employee-management/'], function () {

                Route::group(['prefix' => 'master/'], function () {

                    Route::controller(EmployeeStatusController::class)
                        ->prefix('employee-status')
                        ->group(function () {

                            Route::get('list', 'index');
                            Route::post('list', 'index');

                            Route::get('add', 'add');
                            Route::post('add/submit', 'store');

                            Route::get('edit/{id}', 'edit');
                            Route::post('edit/submit', 'update');

                            Route::get('view/{id}', 'view');

                            Route::post('delete', 'delete');

                            Route::get('export/excel', 'exportExcel');
                            Route::get('export/pdf', 'exportPdf');

                            Route::post('status', 'statusChange');
                            Route::post('unique', 'Uniquecheck');
                        });

                    Route::controller(EmployeeTypeController::class)
                        ->prefix('employee-type')
                        ->group(function () {

                            Route::get('list', 'index');
                            Route::post('list', 'index');

                            Route::get('add', 'add');
                            Route::post('add/submit', 'store');

                            Route::get('edit/{id}', 'edit');
                            Route::post('edit/submit', 'update');

                            Route::get('view/{id}', 'view');

                            Route::post('delete', 'delete');

                            Route::get('export/excel', 'exportExcel');
                            Route::get('export/pdf', 'exportPdf');

                            Route::post('status', 'statusChange');
                            Route::post('unique', 'Uniquecheck');
                        });

                    Route::controller(DocumentController::class)
                        ->prefix('document-type')
                        ->group(function () {

                            Route::get('list', 'index');
                            Route::post('list', 'index');

                            Route::get('add', 'add');
                            Route::post('add/submit', 'store');

                            Route::get('edit/{id}', 'edit');
                            Route::post('edit/submit', 'update');

                            Route::get('view/{id}', 'view');

                            Route::post('delete', 'delete');

                            Route::get('export/excel', 'exportExcel');
                            Route::get('export/pdf', 'exportPdf');

                            Route::post('status', 'statusChange');
                            Route::post('unique', 'Uniquecheck');
                        });
                });

                Route::controller(EmployeeController::class)
                    ->prefix('employee')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');

                        Route::post('company-ajax', 'companyajax');
                        Route::get('department-list/{location_id}/{id}', 'list');

                        Route::get('passwordchange/{id}', 'PasswordUpdate');
                        Route::post('passwordchange/submit', 'PasswordUpdateSubmit');
                         });
            });

            /**
             *  holiday management
             */
            Route::group(['prefix' => 'holiday-management/'], function () {

                Route::controller(HolidayController::class)
                    ->prefix('holiday')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');
                        Route::get('sampledownload', 'DownloadSample');
                    });
            });

            /**
             *  leave management
             */
            Route::group(['prefix' => 'leave-management/'], function () {

                Route::group(['prefix' => 'master/'], function () {

                    Route::controller(LeaveTypeController::class)
                        ->prefix('leave-type')
                        ->group(function () {

                            Route::get('list', 'index');
                            Route::post('list', 'index');

                            Route::get('add', 'add');
                            Route::post('add/submit', 'store');

                            Route::get('edit/{id}', 'edit');
                            Route::post('edit/submit', 'update');

                            Route::get('view/{id}', 'view');

                            Route::post('delete', 'delete');

                            Route::get('export/excel', 'exportExcel');
                            Route::get('export/pdf', 'exportPdf');

                            Route::post('status', 'statusChange');
                            Route::post('unique', 'Uniquecheck');
                        });

                    Route::controller(LeaveStatusController::class)
                        ->prefix('leave-status')
                        ->group(function () {

                            Route::get('list', 'index');
                            Route::post('list', 'index');

                            Route::get('add', 'add');
                            Route::post('add/submit', 'store');

                            Route::get('edit/{id}', 'edit');
                            Route::post('edit/submit', 'update');

                            Route::get('view/{id}', 'view');

                            Route::post('delete', 'delete');

                            Route::get('export/excel', 'exportExcel');
                            Route::get('export/pdf', 'exportPdf');

                            Route::post('status', 'statusChange');
                            Route::post('unique', 'Uniquecheck');
                        });
                });

                Route::controller(LeaveController::class)
                    ->prefix('leave')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::get('approval/{id}', 'approval');
                        Route::post('approval/submit', 'approvalSubmit');

                        Route::post('calculate', 'calculate');
                    });
            });

            /**
             *  shift management
             */
            Route::group(['prefix' => 'shift-management/'], function () {

                Route::controller(ShiftChangeRequestController::class)
                    ->prefix('shift-change-request')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::get('approval/{id}', 'approval');
                        Route::post('approval/submit', 'approvalSubmit');

                        Route::post('employee-details', 'employeeDetails');
                    });
            });

            /**
             *  attendance management
             */
            Route::group(['prefix' => 'attendance-management/'], function () {

                Route::controller(PermissionController::class)
                    ->prefix('permission')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::get('approval/{id}', 'approval');
                        Route::post('approval/submit', 'approvalSubmit');

                        Route::post('employee-details', 'employeeDetails');
                    });

                Route::controller(CompoffController::class)
                    ->prefix('compo-off')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::get('approval/{id}', 'approval');
                        Route::post('approval/submit', 'approvalSubmit');

                        Route::post('employee-details', 'employeeDetails');
                    });

                Route::controller(AttendanceController::class)
                    ->prefix('daily-attendance')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('view/{id}', 'view');

                        Route::get('missed', 'missed');
                        Route::post('missed/submit', 'missedSubmit');
                    });

                Route::controller(AttendanceApprovalController::class)
                    ->prefix('attendance-approval')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('bulk-decide', 'bulkDecide');
                    });
            });

                Route::group(['prefix' => 'administration/'], function () {
                     Route::controller(UserPermissionController::class)
                    ->prefix('permission')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });


                     Route::controller(UserRoleController::class)
                    ->prefix('role')
                    ->group(function () {

                        Route::get('list', 'index');
                        Route::post('list', 'index');

                        Route::get('add', 'add');
                        Route::post('add/submit', 'store');

                        Route::get('edit/{id}', 'edit');
                        Route::post('edit/submit', 'update');

                        Route::get('view/{id}', 'view');

                        Route::post('delete', 'delete');

                        Route::get('export/excel', 'exportExcel');
                        Route::get('export/pdf', 'exportPdf');

                        Route::get('import', 'import');
                        Route::post('import/submit', 'importSubmit');

                        Route::post('status', 'statusChange');
                        Route::post('unique', 'Uniquecheck');

                        Route::get('sampledownload', 'DownloadSample');
                    });
                });




































          



















        
                });
        
    });
});
