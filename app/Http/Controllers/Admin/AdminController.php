<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Master\Unit;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

use App\Models\Employee\Employee;
use App\Models\Master\Department;
use Illuminate\Support\Facades\DB;

use App\Models\Holiday\Holiday;
use App\Models\Leave\LeaveRequest;
use App\Models\Shift\ShiftChangeRequest;
use App\Models\Attendance\AttendanceRequest;
use App\Models\Attendance\PermissionRequest;
use App\Models\Attendance\CompoffRequest;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Session;

use App\Models\Master\Company;


class AdminController extends Controller
{



    private $unit;
    private $department;
    private $company;


    public function __construct()
    {
        
  
        $this->unit = new Unit();
        $this->department = new Department();
        $this->company = new Company();
      
    }

    public function index(Request $request)
    {
        try {
            if (Auth::check()) {
                $data = [];

                if (CheckUserRole(ROLE_MANAGER)) {
                    $data = $this->managerDashboardData();
                }

                return view('admin.userdashboard', $data);
            }
        } catch (\Exception $ex) {
            report($ex);
            return back()->with('error', 'Failed to load heatmap incident data.');
        }
    }

    /**
     * Team overview for a Manager: direct reports' month-wise present/absent
     * count for the current year, plus this year's leave/permission/comp-off
     * counts and how many requests are waiting on this manager's decision.
     */
    private function managerDashboardData(): array
    {
        $reports = AttendanceRequest::reportingEmployees();
        $employeeIds = $reports->pluck('id')->all();

        $year = (int) now()->year;
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = ['present' => 0, 'absent' => 0];
        }

        $leaveCount = 0;
        $permissionCount = 0;
        $compoffCount = 0;

        if (!empty($employeeIds)) {
            $presentByMonth = AttendanceRequest::whereIn('employee_id', $employeeIds)
                ->where('request_status', AttendanceRequest::APPROVED)
                ->whereYear('attendance_date', $year)
                ->selectRaw('MONTH(attendance_date) as m, COUNT(*) as cnt')
                ->groupBy('m')
                ->pluck('cnt', 'm');

            foreach ($presentByMonth as $m => $cnt) {
                $months[(int) $m]['present'] = (int) $cnt;
            }

            $this->fillAbsentCounts($months, $employeeIds, $year);

            $leaveCount = LeaveRequest::whereIn('employee_id', $employeeIds)
                ->whereIn('leave_status', [LeaveRequest::PENDING, LeaveRequest::CONFIRMED])
                ->whereYear('from_date', $year)
                ->count();

            $permissionCount = PermissionRequest::whereIn('employee_id', $employeeIds)
                ->whereIn('request_status', [PermissionRequest::PENDING, PermissionRequest::APPROVED])
                ->whereYear('permission_date', $year)
                ->count();

            $compoffCount = CompoffRequest::whereIn('employee_id', $employeeIds)
                ->whereIn('request_status', [CompoffRequest::PENDING, CompoffRequest::APPROVED])
                ->whereYear('worked_date', $year)
                ->count();
        }

        $pendingApprovals = AttendanceRequest::where('approver_user_id', Auth::id())->where('request_status', AttendanceRequest::PENDING)->count()
            + LeaveRequest::where('approver_user_id', Auth::id())->where('leave_status', LeaveRequest::PENDING)->count()
            + PermissionRequest::where('approver_user_id', Auth::id())->where('request_status', PermissionRequest::PENDING)->count()
            + CompoffRequest::where('approver_user_id', Auth::id())->where('request_status', CompoffRequest::PENDING)->count()
            + ShiftChangeRequest::where('approver_user_id', Auth::id())->where('request_status', ShiftChangeRequest::PENDING)->count();

        return [
            'isManagerDashboard' => true,
            'teamMembers' => $reports,
            'teamSize' => count($employeeIds),
            'monthlyAttendance' => $months,
            'year' => $year,
            'leaveCount' => $leaveCount,
            'permissionCount' => $permissionCount,
            'compoffCount' => $compoffCount,
            'pendingApprovals' => $pendingApprovals,
        ];
    }

    /**
     * For each direct report, every working day this year (weekends and
     * Holiday rows excluded, never before their joining date, never past
     * today) that has no marked/approved attendance and no pending/confirmed
     * leave counts as absent. Same rule AttendanceRequest::missedDates() uses,
     * scoped to a calendar year instead of a rolling lookback.
     */
    private function fillAbsentCounts(array &$months, array $employeeIds, int $year): void
    {
        $yearStart = Carbon::createFromDate($year, 1, 1)->startOfDay();
        $yearEnd = Carbon::createFromDate($year, 12, 31)->startOfDay();
        $today = now()->startOfDay();
        if ($yearEnd->gt($today)) {
            $yearEnd = $today->copy();
        }
        if ($yearStart->gt($yearEnd)) {
            return;
        }

        $employees = DB::table('masters_employee')->whereIn('id', $employeeIds)->get(['id', 'joining_date']);

        $markedByEmployee = AttendanceRequest::whereIn('employee_id', $employeeIds)
            ->whereIn('request_status', [AttendanceRequest::PENDING, AttendanceRequest::APPROVED])
            ->whereYear('attendance_date', $year)
            ->get(['employee_id', 'attendance_date'])
            ->groupBy('employee_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [Carbon::parse($r->attendance_date)->format('Y-m-d') => true]));

        $leavesByEmployee = LeaveRequest::whereIn('employee_id', $employeeIds)
            ->whereIn('leave_status', [LeaveRequest::PENDING, LeaveRequest::CONFIRMED])
            ->where('from_date', '<=', $yearEnd->format('Y-m-d'))
            ->where('to_date', '>=', $yearStart->format('Y-m-d'))
            ->get(['employee_id', 'from_date', 'to_date'])
            ->groupBy('employee_id');

        $holidaySet = [];
        foreach (Holiday::where('year', $year)->where('status', 1)->get(['day', 'month', 'year']) as $h) {
            if (checkdate((int) $h->month, (int) $h->day, (int) $h->year)) {
                $holidaySet[sprintf('%04d-%02d-%02d', $h->year, $h->month, $h->day)] = true;
            }
        }

        foreach ($employees as $emp) {
            $cursor = $yearStart->copy();
            if (!empty($emp->joining_date)) {
                $joining = Carbon::parse($emp->joining_date)->startOfDay();
                if ($joining->gt($cursor)) {
                    $cursor = $joining->copy();
                }
            }
            if ($cursor->gt($yearEnd)) {
                continue;
            }

            $marked = $markedByEmployee->get($emp->id) ?? collect();
            $leaveRanges = $leavesByEmployee->get($emp->id) ?? collect();

            for (; $cursor->lte($yearEnd); $cursor->addDay()) {
                $dateStr = $cursor->format('Y-m-d');

                if ($cursor->isSaturday() || $cursor->isSunday() || isset($holidaySet[$dateStr]) || $marked->has($dateStr)) {
                    continue;
                }

                $onLeave = false;
                foreach ($leaveRanges as $lr) {
                    if ($dateStr >= $lr->from_date && $dateStr <= $lr->to_date) {
                        $onLeave = true;
                        break;
                    }
                }
                if ($onLeave) {
                    continue;
                }

                $months[(int) $cursor->format('n')]['absent']++;
            }
        }
    }


    public function profileView()
    {
        $id = Auth::user()->id;
        $page_data['user_detail'] = Auth::user();
        $page_data['country_detail'] = Auth::user();
        return view('admin.user_profile', $page_data);
    }

    public function profileUpdate(Request $request)
    {
        try {
            $id = Auth::id();

            $file = $request->file('profile_image');
            if ($file != null) {
                $uploadpath = 'public/uploads/profile';
                $filenewname = time() . Str::random('10') . '.' . $file->getClientOriginalExtension();
                $fileName = $file->getClientOriginalName();
                $fileSize = $file->getSize();
                $fileMimetype = $file->getMimeType();
                $fileExt = $file->getClientOriginalExtension();
                $file->move($uploadpath, $filenewname);
                $update_data['profile_image'] = $filenewname;

                User::where('id', $id)->update($update_data);
            }



            Session::flash('success', 'User profile is updated successfully!');
            return redirect(admin_url('profile'));
        } catch (Exception $ex) {
            report($ex);
            return "Error";
        }
    }
    public function signatureUpload(Request $request)
    {
        try {
            $id = Auth::id();

            if ($request->hasFile('signature_image')) {
                $file = $request->file('signature_image');


                $destinationPath = 'uploads/signatureupload';

                if (!File::exists(public_path($destinationPath))) {
                    File::makeDirectory(public_path($destinationPath), 0777, true, true);
                }

                $signature_image_name = time() . '_' . $file->getClientOriginalName();

                $file->move(public_path($destinationPath), $signature_image_name);
                $signature_image_path = 'public/' . $destinationPath . '/' . $signature_image_name;

                $update_data['signature_upload'] = $signature_image_path;

                User::where('id', $id)->update($update_data);
                Employee::where('login_id', $id)->update($update_data);

                Session::flash('success', 'User Signature is updated successfully!');
            } else {
                Session::flash('error', 'No file was uploaded.');
            }

            return redirect(admin_url('profile'));
        } catch (Exception $ex) {
            report($ex);
            Session::flash('error', 'Something went wrong. Please try again later.');
            return redirect(admin_url('profile'));
        }
    }

    public function Update(Request $request)
    {
        try {
            $id = Auth::id();
            $request->validate([
                'name' => 'required',
                'email' => 'required|email',
                'phone' => 'required',
            ]);
            $update_data = array(
                'name' => $request->name,
                'first_name' => $request->name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'mobile' => $request->phone,
                'updated_by' => Auth::id()
            );

            User::where('id', $id)->update($update_data);
            Session::flash('success', 'User profile is updated successfully!');
            return redirect(admin_url('profile'));
        } catch (Exception $ex) {
            report($ex);
            return "Error";
        }
    }
    public function changeProfilePassword(Request $request)
    {

        try {

            $user = Auth::user();

            if (Auth::attempt(array('username' => Auth::user()->username, 'password' => $request->old_password))) {

                if ($request->password != null && $request->confirm_password != null) {
                    if ($request->password == $request->confirm_password) {
                        $password = $request->password;
                        $user->password = Hash::make($password);

                        $user->save();

                        Session::flash('success', 'Password updated successfully!');
                    } else {
                        Session::flash('error', 'Password missmatch!');
                    }
                }
            } else {
                Session::flash('error', 'Invalid old password');
            }

            return redirect(admin_url('profile'));
        } catch (Exception $ex) {
            report($ex);
            Session::flash('error', 'Please try after sometimes!');
            return redirect()->back();
        }
    }


   
}
