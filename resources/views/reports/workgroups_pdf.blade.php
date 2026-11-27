<style>
    table, th, td{
        border: 1px solid black;
        border-collapse: collapse;
        width: 90%;
        font-family: sans-serif;
    }
    th, td {
        padding-top: 5px;
        padding-bottom: 5px;
        padding-left: 5px;
        padding-right: 5px;
    }
    td.subhead {
        color: black;
        text-align: left;
        vertical-align: middle;
        border: 1px solid #ccc;
        font-size: 14px;
        width: 10;
        wrap-text:true;
    }
    td.odd {
        background-color: #ccf1ff; 
    }
    td.even {
        background-color: #ccf1ff; 
    }

    td.content {
        vertical-align: middle;
        border: 1px solid #ccc;
        font-size: 14px;
        wrap-text:true;
    }
    td.header {
        background-color: #002060; 
        color: #FFFFFF;
        border: 1px solid #FFFFFF;
        text-align: center;
        vertical-align: middle;
        height: 30;
    }

    .trodd {
        background-color: #d9e1f2;
    }

  
</style>

@include('reports.partials.pdf_logos')

<table>
    <!-- <tr>
        <td><b>Report:</b></td>
        <td colspan="4" style="color: #4a86e8;"><b>All Workstations</b></td>
    </tr> -->
    <tr>
        <td class="odd subhead"><b>Name</b></td>
        <td class="even subhead"><b>Address</b></td>
        <td class="even subhead"><b>Phone</b></td>
        <td class="even subhead"><b>Facility</b></td>
        <td class="even subhead"><b>Total Workstations</b></td>
        <td class="even subhead"><b>Total Displays</b></td>
        <td class="even subhead"><b>Status</b></td>
    </tr>
    @php $i=0; @endphp
    @foreach($data as $d)
    @php
        $facilityName = $d->fac_name ?? optional($d->facility)->name ?? '-';
        $currentIssueCount = (int) ($d->current_issue_count ?? 0);
        $pastIssueCount = (int) ($d->past_issue_count ?? 0);
        $displaysCount = (int) ($d->displays_count ?? 0);
        $okDisplaysCount = (int) ($d->ok_displays_count ?? 0);
        $statusLabel = $currentIssueCount > 0
            ? 'Not OK'
            : ($pastIssueCount > 0
                ? 'Past Issue'
                : (($displaysCount > 0 && $okDisplaysCount === $displaysCount) ? 'OK' : 'Unknown'));
    @endphp
        <tr>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $d->name }}</td>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $d->address }}</td>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $d->phone }}</td>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $facilityName }}</td>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $d->workstations_count ?? 0 }}</td>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $d->displays_count ?? 0 }}</td>
            <td class="content {{ $i % 2 == 0 ? "trodd": "treven" }}">{{ $statusLabel }}</td>
        </tr>
        @php $i++ @endphp
    @endforeach
</table>
