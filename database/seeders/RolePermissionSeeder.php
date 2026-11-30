<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    public const AGENT_PERMISSIONS = [
        'inbox',
        'generate ai',
        'regenerate ai',
        'summarize thread',
        'translate email',
        'approve draft',
        'edit draft',
        'send email',
        'view reports',
        'manage escalations',
    ];

    /**
     * @var array<int, string>
     */
    public const DEVELOPER_ONLY_PERMISSIONS = [
        'manage everything',
        'manage ai center',
        'manage models',
        'manage workflow',
        'manage users',
        'manage gmail',
        'manage settings',
        'manage reports',
        'view ai logs',
        'manage template variables',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = array_merge(self::AGENT_PERMISSIONS, self::DEVELOPER_ONLY_PERMISSIONS);

        foreach ($all as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'developer', 'guard_name' => 'web'])
            ->syncPermissions($all);

        Role::firstOrCreate(['name' => 'agent', 'guard_name' => 'web'])
            ->syncPermissions(self::AGENT_PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
