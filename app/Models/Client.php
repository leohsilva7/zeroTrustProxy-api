<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Client extends Model implements JWTSubject
{
    public function getJWTIdentifier()
    {
        return 'api-client';
    }

    public function getJWTCustomClaims()
    {
        return [
            'role' => 'ar-glasses-simulator',
        ];
    }
}
