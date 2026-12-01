<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function isDeveloper(): bool
    {
        return $this->hasRole('developer');
    }

    /**
     * Name of the route a user lands on after login: administrators (developer)
     * see the dashboard, agents go straight to Conversations and never see the
     * dashboard. Users without either access fall back to the dashboard.
     */
    public function homeRoute(): string
    {
        if ($this->isDeveloper()) {
            return 'dashboard';
        }

        return $this->can('inbox') ? 'inbox.index' : 'dashboard';
    }

    public function isAdmin(): bool
    {
        return $this->isDeveloper();
    }
}
