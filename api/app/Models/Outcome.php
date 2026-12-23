<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

// type: curriculum | course | po | co
class Outcome extends Model
{
    protected $connection = 'mongodb';
    protected $fillable = ['type', 'code', 'title', 'parent'];
}
