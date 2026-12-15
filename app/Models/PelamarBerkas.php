<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PelamarBerkas extends Model
{
    protected $connection = 'mysql';
    protected $table = 'pelamar_berkas';
    protected $guarded = ['id'];
}
