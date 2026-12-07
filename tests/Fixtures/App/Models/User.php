<?php

namespace App\Models;

use EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Factories\UserFactory;
use EQ\Laravel\Ecommerce\Traits\MorphAddresses;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[UseFactory(UserFactory::class)]
class User extends Authenticatable
{
    use HasFactory, MorphAddresses, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function orders()
    {
        return $this->hasMany(
            config('ecommerce.models.order'),
            'user_id',
            'id'
        );
    }
}
