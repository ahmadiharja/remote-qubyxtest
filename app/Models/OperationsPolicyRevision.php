<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationsPolicyRevision extends Model
{
    protected $table = 'operations_policy_revisions';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['definition' => 'array', 'created_at' => 'datetime'];

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new \LogicException('Policy revisions are immutable.');
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        throw new \LogicException('Policy revisions are immutable.');
    }
}
