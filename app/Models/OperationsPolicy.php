<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationsPolicy extends Model
{
    protected $table = 'operations_policies';
    protected $guarded = [];
    protected $casts = ['archived_at' => 'datetime', 'managed_default' => 'boolean'];

    public function revisions()
    {
        return $this->hasMany(OperationsPolicyRevision::class, 'policy_id');
    }

    public function assignments()
    {
        return $this->hasMany(OperationsPolicyAssignment::class, 'policy_id');
    }
}
