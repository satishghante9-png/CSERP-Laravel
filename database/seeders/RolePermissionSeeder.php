<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Creates / updates all roles and permissions from config/permissions.php (safe to re-run). */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $all = [];
        foreach (config('permissions.modules') as $module => $perms) {
            foreach ($perms as $slug => $name) {
                $all[$slug] = Permission::updateOrCreate(['slug' => $slug], ['name' => $name, 'module' => $module])->id;
            }
        }
        foreach (config('permissions.roles') as $slug => [$name, $level, $desc, $perms]) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name, 'level' => $level, 'description' => $desc, 'is_system' => true]);
            // Only set permissions the first time so later changes made in the UI are preserved
            if ($role->wasRecentlyCreated || $role->permissions()->count() === 0) {
                $ids = $perms === '*' ? array_values($all) : array_values(array_intersect_key($all, array_flip($perms)));
                $role->permissions()->sync($ids);
            }
        }
    }
}
