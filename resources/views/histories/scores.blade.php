@php
    $__webScores = collect($scores ?? []);
    $__webIsPassFail = function ($s) {
        return in_array((string) ($s['answer'] ?? ''), ['0', '1'], true);
    };
    $__webPassFail = $__webScores->filter($__webIsPassFail)->values();
    $__webInfo = $__webScores->reject($__webIsPassFail)->values();
@endphp

@if($__webPassFail->isNotEmpty())
    <div class="px-1 mb-2 small">
        <span class="badge bg-light text-secondary text-uppercase">Legend</span>
        <span class="badge bg-success">PASS</span> meets criterion
        <span class="badge bg-danger">FAIL</span> outside limit
        <span class="text-muted">blank = not applicable</span>
    </div>
    <div class="fw-bold text-primary text-uppercase small mb-1 px-1" style="letter-spacing:.1em;">Pass / Fail Criteria</div>
    <div class="table-responsive rounded-4 mb-3">
        <table class="table table-sm mb-0 table-light editorial-table editorial-history-criteria" width="100%">
            <thead class="table-primary">
                <tr>
                    <th class="fw-semibold">Metric</th>
                    <th class="fw-semibold">Limit</th>
                    <th class="fw-semibold">Measured</th>
                    <th class="fw-semibold">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($__webPassFail as $score)
                    <tr>
                        <td class="text-nowrap text-primary">{{ $score['name'] }}</td>
                        <td class="text-body">{{ $score['limit'] ? $score['limit'] : '-' }}</td>
                        <td class="text-nowrap text-body">{{ $score['measured'] }}</td>
                        <td class="text-body">{!! (string) ($score['answer'] ?? '') === '1' ? '<span class="badge bg-success">PASS</span>' : '<span class="badge bg-danger">FAIL</span>' !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

@if($__webInfo->isNotEmpty())
    <div class="fw-bold text-secondary text-uppercase small mb-1 px-1" style="letter-spacing:.1em;">Measurements <span class="text-muted fw-normal text-lowercase">&middot; informational</span></div>
    <div class="table-responsive rounded-4 mb-3">
        <table class="table table-sm mb-0 table-light editorial-table editorial-history-measurements" width="100%">
            <thead class="table-light">
                <tr>
                    <th class="fw-semibold">Metric</th>
                    <th class="fw-semibold">Target / reference</th>
                    <th class="fw-semibold">Measured</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($__webInfo as $score)
                    <tr>
                        <td class="text-nowrap text-primary">{{ $score['name'] }}</td>
                        <td class="text-body">{{ $score['limit'] }}</td>
                        <td class="text-nowrap text-body">{{ $score['measured'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
