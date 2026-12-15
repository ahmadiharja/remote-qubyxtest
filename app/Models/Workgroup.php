<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Workgroup extends Model
{
    use HasFactory;
    protected $table='workgroups';
    protected $guarded = [];
    public $timestamps = false;
    public $incrementing = false;
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->getKey()) {
                $model->id = ((int) static::max('id')) + 1;
            }
        });
    }
    public static function displayPhone(?string $value): string
    {
        $number = trim((string) $value);
        return $number === '' || $number === '+1' ? '-' : $number;
    }

    // Data relationship
    public function facility(){
        return $this->belongsTo('App\Models\Facility');
    }
    public function workstations() {
        return $this->hasMany('App\Models\Workstation')->whereNull('workstations.deleted_at');
    }
    public function displays() {
        return $this->hasManyThrough('App\Models\Display', 'App\Models\Workstation')
            ->whereNull('workstations.deleted_at')->whereNull('displays.deleted_at');
    }
    public function preference(){
        return $this->hasManyThrough('App\Models\WorkstationPreference','App\Models\Workstation');
    }
    public function settingname()
    {
        return $this->hasManyThrough('App\Models\SettingsName',  'App\Models\Workstation');
    }
    public function getLinkAttribute() {
        return "<a href='".\App\Support\ModalNavigation::url('workgroup', $this->id)."'>{$this->name}</a>";
    }
}
