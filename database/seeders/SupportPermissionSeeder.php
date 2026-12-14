<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SupportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'area.view',
            'area.create',
            'area.edit',
            'area.delete',
            'guide.view',
            'guide.create',
            'guide.edit',
            'guide.delete',
            'incident-type.view',
            'incident-type.create',
            'incident-type.edit',
            'incident-type.delete',
            'incident.view',
            'incident.respond',
            'directory.view',
            'directory.import',
            'support-report.view',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'Administrador General', 'guard_name' => 'web'])
            ->givePermissionTo($permissions);

        Role::firstOrCreate(['name' => 'Jefe de Área', 'guard_name' => 'web'])
            ->givePermissionTo([
                'guide.view',
                'guide.create',
                'guide.edit',
                'guide.delete',
                'incident-type.view',
                'incident-type.create',
                'incident-type.edit',
                'incident.view',
                'incident.respond',
                'directory.view',
                'support-report.view',
            ]);

        Role::firstOrCreate(['name' => 'Atención de Soporte', 'guard_name' => 'web'])
            ->givePermissionTo(['guide.view', 'incident.view', 'incident.respond']);
    }
}
