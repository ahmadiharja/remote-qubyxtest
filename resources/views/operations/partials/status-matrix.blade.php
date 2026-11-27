<table class="md-status-matrix" aria-label="{{ __('Client-reported status by last sync') }}">
 <caption class="sr-only">{{ __(':count total', ['count'=>$status['total']??0]) }}</caption>
 <thead><tr><th scope="col">{{ __('Status') }}</th>@foreach(['recent'=>'Within 15 min','stale'=>'Over 15 min','unknown'=>'No sync'] as $label)<th scope="col">{{ __($label) }}</th>@endforeach</tr></thead>
 <tbody>@foreach(['ok'=>'OK','not_ok'=>'Not OK','unreported'=>'Not reported'] as $result=>$label)<tr><th scope="row" class="md-matrix-result" data-result="{{ $result }}">{{ __($label) }}</th>@foreach(['recent','stale','unknown'] as $connection)<td>{{ number_format($status['matrix'][$result][$connection]??0) }}</td>@endforeach</tr>@endforeach</tbody>
</table>
