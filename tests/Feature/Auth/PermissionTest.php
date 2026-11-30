<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    /*
     * The real routes for these areas arrive in later tasks. These probe routes
     * apply the middleware from the 09.2 route-to-permission map.
     */
    Route::middleware(['web', 'auth'])->group(function () {
        Route::get('/probe/ai-center', fn () => 'ok')->middleware('permission:manage ai center');
        Route::get('/probe/ai-config', fn () => 'ok')->middleware('permission:manage models');
        Route::get('/probe/gmail-config', fn () => 'ok')->middleware('permission:manage gmail');
        Route::post('/probe/escalation-types-strict', fn () => 'ok')->middleware(['permission:manage escalations', 'permission:manage ai center']);
        Route::get('/probe/inbox', fn () => 'ok')->middleware('permission:inbox');
        Route::get('/probe/escalations', fn () => 'ok')->middleware('permission:manage escalations');
        Route::get('/probe/reports', fn () => 'ok')->middleware('permission:view reports');
    });
});

function userWithRole(string $role): User
{
    return User::factory()->create()->assignRole($role);
}

test('the seeder creates 10 agent and 10 developer-only permissions', function () {
    expect(Permission::count())->toBe(20)
        ->and(Role::findByName('agent')->permissions)->toHaveCount(10)
        ->and(Role::findByName('developer')->permissions)->toHaveCount(20);
});

test('the permission seeder is idempotent', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Permission::count())->toBe(20)->and(Role::count())->toBe(2);
});

test('agent is forbidden on developer areas', function (string $method, string $uri) {
    $this->actingAs(userWithRole('agent'))->call($method, $uri)->assertForbidden();
})->with([
    ['GET', '/probe/ai-center'],
    ['GET', '/probe/ai-config'],
    ['GET', '/users'],
    ['GET', '/probe/gmail-config'],
    ['POST', '/probe/escalation-types-strict'],
]);

test('agent can open the operational areas', function (string $uri) {
    $this->actingAs(userWithRole('agent'))->get($uri)->assertOk();
})->with(['/probe/inbox', '/probe/escalations', '/probe/reports']);

test('developer passes every protected route', function (string $method, string $uri) {
    $this->actingAs(userWithRole('developer'))->call($method, $uri)->assertOk();
})->with([
    ['GET', '/probe/ai-center'],
    ['GET', '/probe/ai-config'],
    ['GET', '/probe/gmail-config'],
    ['POST', '/probe/escalation-types-strict'],
    ['GET', '/probe/inbox'],
]);

test('developer still passes when a permission is removed from the role because of manage everything', function () {
    Role::findByName('developer')->revokePermissionTo('manage ai center');

    $this->actingAs(userWithRole('developer'))->get('/probe/ai-center')->assertOk();
});

test('default accounts are created with their roles', function () {
    $this->seed(UserSeeder::class);

    expect(User::where('email', 'administrator@katalis.app')->first()->hasRole('developer'))->toBeTrue()
        ->and(User::where('email', 'agent@katalis.app')->first()->hasRole('agent'))->toBeTrue();
});

test('re-running the user seeder never resets an existing password (D9 fixed)', function () {
    $this->seed(UserSeeder::class);

    User::where('email', 'administrator@katalis.app')->update(['password' => Hash::make('changed-password')]);

    $this->seed(UserSeeder::class);

    expect(Hash::check('changed-password', User::where('email', 'administrator@katalis.app')->first()->password))->toBeTrue();
});
