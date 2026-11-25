<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\LeftMenu;
use App\Models\Administration\UserPermission;

use App\Models\Administration\UserRole;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $module
     * @param  string  $permission
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $module, $permission)
    {
        if (Auth::check()) {
            $menuDetails = LeftMenu::where('namekey', $module)->first();
            if ($menuDetails) {
                $roleIds = string_to_array(Auth::user()->role);
                $userRoles = UserRole::whereIn('id', $roleIds)->pluck('id')->toArray();

                // Same flat add/edit/view/delete/export columns CheckUserPermission()
                // uses everywhere else — the role_permissions JSON column this used
                // to read is never populated, so it always failed here.
                $hasPermission = UserPermission::where('menu_id', $menuDetails->id)
                    ->whereIn('role_id', $userRoles)
                    ->where($permission, 1)
                    ->exists();

                if ($hasPermission) {
                    return $next($request);
                }
            }
        }

        return abort(403, 'Unauthorized. You do not have permission to ' . $permission . ' in ' . $module);
    }
}
