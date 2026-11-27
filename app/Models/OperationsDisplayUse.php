<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationsDisplayUse extends Model
{
    protected $table = 'operations_display_uses';
    protected $primaryKey = 'display_id';
    public $incrementing = false;
    protected $guarded = [];
}
