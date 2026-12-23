<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

// One CO -> PO link. Only documents with status "approved" are computed.
class Mapping extends Model
{
    protected $connection = 'mongodb';
    protected $fillable = ['course', 'co', 'po', 'status'];
}
