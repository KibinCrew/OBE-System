<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

class Log extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'activity_logs';
    protected $fillable = ['user', 'action', 'detail'];

    public static function record($request, $action, $detail = null)
    {
        static::create(['user' => $request->user()->email, 'action' => $action, 'detail' => $detail]);
    }
}
