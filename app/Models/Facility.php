<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use Camroncade\Timezone\Timezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Facility extends Model
{
    use HasFactory;
    use SoftDeletes;
    use \Staudenmeir\EloquentHasManyDeep\HasRelationships;
    protected $table='facilities';
    protected $guarded = [];
    public $timestamps = false;
    public $incrementing = false;
    public function save(array $options = [])
    {
        if (!$this->exists || !$this->isDirty('timezone')) return parent::save($options);
        return \Illuminate\Support\Facades\DB::transaction(function () use ($options) {
            $stored = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $from = (string)$this->getRawOriginal('timezone');
            if ((string)$stored->timezone !== $from) {
                throw \Illuminate\Validation\ValidationException::withMessages(['timezone'=>'The facility timezone changed in another session. Reload before saving.']);
            }
            $changes = app(\App\Services\Operations\PendingTaskTimezone::class)->rebase((int)$this->id, $from, (string)$this->timezone);
            $saved = parent::save($options);
            if (!$saved) throw new \RuntimeException('Facility timezone could not be saved.');
            if ($changes) {
                $entry = ['facility_id'=>(int)$this->id,'from'=>$from,'to'=>(string)$this->timezone,'tasks'=>$changes];
                \Illuminate\Support\Facades\DB::afterCommit(fn () => logger()->notice('PENDING_TASK_TIMEZONE_REBASED',$entry));
            }
            return $saved;
        }, 3);
    }
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->getKey()) {
                $model->id = ((int) static::withTrashed()->max('id')) + 1;
            }
        });
        static::updated(function ($model) {
            if (!$model->wasChanged('timezone')) return;
            $request = app('request');
            $entry = ['facility_id'=>(int)$model->id, 'from'=>$model->getRawOriginal('timezone'),
                'to'=>$model->timezone, 'actor_user_id'=>$request instanceof \Illuminate\Http\Request && $request->hasSession()
                    ? $request->session()->get('id') : null];
            \Illuminate\Support\Facades\DB::afterCommit(fn () => logger()->notice('FACILITY_TIMEZONE_CHANGED', $entry));
        });
    }
    public function workgroups(){
        return $this->hasMany('App\Models\Workgroup')->whereNull('workgroups.deleted_at');
    }
    public function users(){
        return $this->hasMany('App\Models\User');
    }
    public function workstations()
    {
        return $this->hasManyThrough('App\Models\Workstation','App\Models\Workgroup')
            ->whereNull('workgroups.deleted_at')->whereNull('workstations.deleted_at');
    }
    public function displays()
    {
        return $this->hasManyDeep('App\Models\Display', ['App\Models\Workgroup', 'App\Models\Workstation'])
            ->whereNull('workgroups.deleted_at')->whereNull('workstations.deleted_at')->whereNull('displays.deleted_at');
    }
    public function preference()
    {
        return $this->hasManyDeep('App\Models\WorkstationPreference', ['App\Models\Workgroup', 'App\Models\Workstation']);
    }
    public function settingname()
    {
        return $this->hasManyDeep('App\Models\SettingsName', ['App\Models\Workgroup', 'App\Models\Workstation']);
    }
    public function tasks()
    {
        return $this->hasManyDeep('App\Models\Task', ['App\Models\Workgroup', 'App\Models\Workstation', 'App\Models\Display']);
    }
    public function qatasks()
    {
        return $this->hasManyDeep('App\Models\QATask', ['App\Models\Workgroup', 'App\Models\Workstation', 'App\Models\Display']);
    }
    public function histories()
    {
        return $this->hasManyDeep('App\Models\History', ['App\Models\Workgroup', 'App\Models\Workstation', 'App\Models\Display']);
    }
    public function getCurrentTimeAttribute() {
        return Carbon::now($this->timezone);
    }
    public function getTimezoneDisplayAttribute() {
        return array_search($this->timezone, (new Timezone)->timezoneList);
    }
    public function getLinkAttribute() {
        return "<a href='".\App\Support\ModalNavigation::url('facility', $this->id)."'>{$this->name}</a>";
    }
}
