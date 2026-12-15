<h3>Staff attendance &mdash; day by day</h3>
<div style="overflow-x:auto">
<table class="mr grid">
    <tr><th>Name</th>@foreach ($staff['days'] as $day)<th>{{ $day['date']->format('j') }}</th>@endforeach<th>P</th><th>T</th><th>V</th><th>A</th><th>%</th></tr>
    @foreach ($staff['rows'] as $r)
        <tr><td style="white-space:nowrap">{{ $r['teacher']->name }}</td>
            @foreach ($r['cells'] as $c)<td class="c-{{ $c['code'] }}">{{ $c['code'] }}</td>@endforeach
            <td>{{ $r['present'] - $r['late'] }}</td><td>{{ $r['late'] }}</td><td>{{ $r['leave'] }}</td><td>{{ $r['absent'] }}</td><td>{{ $r['pct'] === null ? '—' : $r['pct'].'%' }}</td></tr>
    @endforeach
</table></div>
<p class="note">P present &nbsp; T late &nbsp; V approved leave &nbsp; A absent &nbsp; - nothing to show.</p>
