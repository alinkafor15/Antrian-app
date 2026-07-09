<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Queue extends Model
{
     protected $fillable = ['nomor', 'loket', 'status', 'dipanggil_pada'];
}
