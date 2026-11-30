<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Creates the default accounts only when they do not exist yet, so an
     * existing password is never reset (decision D9: fixed).
     */
    public function run(): void
    {
        $accounts = [
            ['email' => 'administrator@katalis.app', 'name' => 'Administrator', 'password' => 'password', 'role' => 'developer'],
            ['email' => 'agent@katalis.app', 'name' => 'Agent', 'password' => 'password', 'role' => 'agent'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => $account['password']],
            );

            if ($user->wasRecentlyCreated) {
                $user->is_admin = $account['role'] === 'developer';
                $user->save();
                $user->syncRoles([$account['role']]);
            }
        }
    }
}
