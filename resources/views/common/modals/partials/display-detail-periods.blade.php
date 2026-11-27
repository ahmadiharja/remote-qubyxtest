<div class="dd-periods" role="group" aria-label="{{ __('History period') }}">
    @foreach (['30d'=>'30D','90d'=>'90D','180d'=>'180D','all'=>'ALL'] as $ddPeriod=>$ddLabel)
        <button type="button" :disabled="historyLoading" :aria-pressed="displayPeriod===@js($ddPeriod)" @click="changeDisplayPeriod(@js($ddPeriod))">{{ $ddLabel }}</button>
    @endforeach
</div>
