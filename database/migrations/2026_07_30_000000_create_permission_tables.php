<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = config('permission.table_names.permissions', 'permissions');
        $roles = config('permission.table_names.roles', 'roles');
        $modelHasPermissions = config('permission.table_names.model_has_permissions', 'model_has_permissions');
        $modelHasRoles = config('permission.table_names.model_has_roles', 'model_has_roles');
        $roleHasPermissions = config('permission.table_names.role_has_permissions', 'role_has_permissions');
        $pivotRole = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $pivotPermission = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
        $morphKey = config('permission.column_names.model_morph_key', 'model_id');

        Schema::create($permissions, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create($roles, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create($modelHasPermissions, function (Blueprint $table) use ($permissions, $pivotPermission, $morphKey) {
            $table->unsignedBigInteger($pivotPermission);
            $table->string('model_type');
            $table->unsignedBigInteger($morphKey);
            $table->index([$morphKey, 'model_type'], 'model_has_permissions_model_id_model_type_index');

            $table->foreign($pivotPermission)
                ->references('id')
                ->on($permissions)
                ->onDelete('cascade');

            $table->primary([$pivotPermission, $morphKey, 'model_type'], 'model_has_permissions_permission_model_type_primary');
        });

        Schema::create($modelHasRoles, function (Blueprint $table) use ($roles, $pivotRole, $morphKey) {
            $table->unsignedBigInteger($pivotRole);
            $table->string('model_type');
            $table->unsignedBigInteger($morphKey);
            $table->index([$morphKey, 'model_type'], 'model_has_roles_model_id_model_type_index');

            $table->foreign($pivotRole)
                ->references('id')
                ->on($roles)
                ->onDelete('cascade');

            $table->primary([$pivotRole, $morphKey, 'model_type'], 'model_has_roles_role_model_type_primary');
        });

        Schema::create($roleHasPermissions, function (Blueprint $table) use ($permissions, $roles, $pivotRole, $pivotPermission) {
            $table->unsignedBigInteger($pivotPermission);
            $table->unsignedBigInteger($pivotRole);

            $table->foreign($pivotPermission)
                ->references('id')
                ->on($permissions)
                ->onDelete('cascade');

            $table->foreign($pivotRole)
                ->references('id')
                ->on($roles)
                ->onDelete('cascade');

            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission.table_names.role_has_permissions', 'role_has_permissions'));
        Schema::dropIfExists(config('permission.table_names.model_has_roles', 'model_has_roles'));
        Schema::dropIfExists(config('permission.table_names.model_has_permissions', 'model_has_permissions'));
        Schema::dropIfExists(config('permission.table_names.roles', 'roles'));
        Schema::dropIfExists(config('permission.table_names.permissions', 'permissions'));
    }
};
