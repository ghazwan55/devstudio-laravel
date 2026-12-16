<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Admin extends Authenticatable implements JWTSubject
{
    protected $fillable = [
        'email',
        'password_hash',
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Application claims. Registered claims (iat, exp, sub) are added by the JWT library.
     *
     * @return array{adminId: string, email: string}
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'adminId' => (string) $this->getKey(),
            'email' => $this->email,
        ];
    }
}
