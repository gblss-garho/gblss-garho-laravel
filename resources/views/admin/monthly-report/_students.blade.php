@foreach ($detail as $cls)
    <div class="cls">
        <h3>Class {{ $cls['class'] }} &mdash; student attendance ({{ $cls['days'] }} days)</h3>
        <table class="mr">
            <tr><th>#</th><th>GR</th><th>Name</th><th>Father</th><th>Present</th><th>Absent</th><th>Leave</th><th>Att. %</th></tr>
            @foreach ($cls['rows'] as $i => $r)
                <tr><td>{{ $i + 1 }}</td><td>{{ $r['student']->gr_number }}</td><td>{{ $r['student']->name }}</td><td>{{ $r['student']->father_name }}</td><td>{{ $r['p'] }}</td><td>{{ $r['a'] }}</td><td>{{ $r['l'] }}</td><td>{{ $r['pct'] === null ? '—' : $r['pct'].'%' }}</td></tr>
            @endforeach
        </table>
    </div>
@endforeach
@if (empty($detail))<p>No classes found.</p>@endif
<p class="note">Att. % = Present ÷ (Present + Absent). Absent includes days with no mark in a class where attendance was taken.</p>
