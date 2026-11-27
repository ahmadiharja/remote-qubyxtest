<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Immutable audit record; use EventRecorder to insert it. */
class OperationsEvent extends Model
{
    protected $table = 'operations_events';
    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new \LogicException('Operations events cannot be edited.');
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        throw new \LogicException('Operations events cannot be deleted.');
    }
}
