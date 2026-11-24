<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds "Organization Settings" under the Administration menu (Admin always
 * sees every menu id; HR is granted it explicitly here since the Financial
 * Year setting is relevant to HR too).
 */
return new class extends Migration
{
    public function up(): void
    {
        $administrationParentId = DB::table('template_left_menu')
            ->where('namekey', 'administration')
            ->value('id');

        if (!$administrationParentId) {
            return;
        }

        $menuId = DB::table('template_left_menu')->insertGetId([
            'name' => 'Organization Settings',
            'namekey' => 'organization_settings',
            'link' => 'administration/organization-settings',
            'icon' => 'fa-solid fa-building',
            'parent_id' => $administrationParentId,
            'permission' => null,
            'is_parent' => 0,
            'is_module' => '1',
            'modkey' => '',
            'sort_order' => 99,
            'status' => 1,
            'trash' => 'NO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $hrRole = DB::table('template_user_role')->where('role_name', 'HR')->first();
        if ($hrRole) {
            $permissions = $hrRole->role_permission ? string_to_array($hrRole->role_permission) : [];
            $permissions[] = $menuId;
            DB::table('template_user_role')->where('id', $hrRole->id)->update([
                'role_permission' => implode(',', array_unique($permissions)),
            ]);
        }
    }

    public function down(): void
    {
        $menu = DB::table('template_left_menu')->where('namekey', 'organization_settings')->first();
        if (!$menu) {
            return;
        }

        $hrRole = DB::table('template_user_role')->where('role_name', 'HR')->first();
        if ($hrRole && $hrRole->role_permission) {
            $permissions = array_values(array_diff(string_to_array($hrRole->role_permission), [$menu->id]));
            DB::table('template_user_role')->where('id', $hrRole->id)->update([
                'role_permission' => implode(',', $permissions),
            ]);
        }

        DB::table('template_left_menu')->where('id', $menu->id)->delete();
    }
};
