<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

class MeanScore extends Model
{
    protected $connection = 'mongodb';
    protected $fillable = ['course', 'co', 'section', 'term', 'students', 'mean'];
}
