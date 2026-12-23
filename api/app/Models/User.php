<?php
namespace App\Models;
use Laravel\Sanctum\HasApiTokens;
use MongoDB\Laravel\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens;
    protected $connection = 'mongodb';
    protected $fillable = ['name', 'email', 'password', 'role', 'assignments', 'active'];
    protected $hidden = ['password'];
    protected $casts = ['password' => 'hashed'];
}
