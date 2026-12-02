<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Administration → Organization Settings: org-wide configuration, currently
 * just the Financial Year start. Admin and HR only (enforced here; Admin
 * also always sees the menu entry, HR is granted it via the seeded menu
 * permission in the 2026_11_24_150100 migration).
 */
class OrganizationSettingsController extends Controller
{
    public function edit()
    {
        if (!isAdmin() && !CheckUserRole(ROLE_HR)) {
            abort(403);
        }

        return view('admin.administration.organization_settings', [
            'settings' => OrganizationSetting::current(),
        ]);
    }

    public function update(Request $request)
    {
        if (!isAdmin() && !CheckUserRole(ROLE_HR)) {
            abort(403);
        }

        $validator = validator($request->all(), [
            'financial_year_start_month' => ['required', 'integer', 'between:1,12'],
            'financial_year_start_day' => ['required', 'integer', 'between:1,28'],
        ], [
            'financial_year_start_month.required' => 'Please select the financial year start month',
            'financial_year_start_day.between' => 'Please pick a day between 1 and 28, so it exists in every month',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        OrganizationSetting::current()->update([
            'financial_year_start_month' => (int) $request->financial_year_start_month,
            'financial_year_start_day' => (int) $request->financial_year_start_day,
            'updated_by' => Auth::id(),
        ]);

        Session::flash('success', 'Organization settings updated');

        return redirect(admin_url('administration/organization-settings'));
    }
}
