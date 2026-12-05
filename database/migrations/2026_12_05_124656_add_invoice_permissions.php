<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the invoice permissions: `invoices.view` (invoices and payments) and `invoices.edit` (checkout, payments,
 * cancellation). Until now, the checkout followed `enrollments.edit` and the invoices were for administrators only:
 * both permissions go to the administrators and to the roles that could check out, so that nobody loses access.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $permissions = ['invoices.view', 'invoices.edit'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = config('permission.table_names');
        $permissionKey = config('permission.column_names.permission_pivot_key') ?? 'permission_id';
        $roleKey = config('permission.column_names.role_pivot_key') ?? 'role_id';

        // a new database gets its permissions from the seeders
        if (DB::table($tables['permissions'])->doesntExist()) {
            return;
        }

        $enrollmentEditId = DB::table($tables['permissions'])->where('name', 'enrollments.edit')->where('guard_name', 'web')->value('id');
        $roleIds = DB::table($tables['roles'])->where('name', 'admin')->where('guard_name', 'web')->pluck('id')
            ->merge($enrollmentEditId ? DB::table($tables['role_has_permissions'])->where($permissionKey, $enrollmentEditId)->pluck($roleKey) : [])
            ->unique();

        foreach ($this->permissions as $permission) {
            $permissionId = DB::table($tables['permissions'])->where('name', $permission)->where('guard_name', 'web')->value('id')
                ?? DB::table($tables['permissions'])->insertGetId(['name' => $permission, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);

            foreach ($roleIds as $roleId) {
                DB::table($tables['role_has_permissions'])->insertOrIgnore([$permissionKey => $permissionId, $roleKey => $roleId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = config('permission.table_names');
        $permissionKey = config('permission.column_names.permission_pivot_key') ?? 'permission_id';
        $ids = DB::table($tables['permissions'])->whereIn('name', $this->permissions)->pluck('id');

        DB::table($tables['role_has_permissions'])->whereIn($permissionKey, $ids)->delete();
        DB::table($tables['model_has_permissions'])->whereIn($permissionKey, $ids)->delete();
        DB::table($tables['permissions'])->whereIn('id', $ids)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
