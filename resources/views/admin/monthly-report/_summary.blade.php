@php
    $st = $students['total'];
    $ad = array_sum($admitted);
    $tl = $teacherLeave; $sl = $studentLeave;
    $pctTxt = fn ($v) => $v === null ? '—' : $v.'%';
@endphp
<table class="mr">
    <tr><th colspan="2">Overview</th></tr>
    <tr><td>School days in the full month</td><td>{{ $schoolDays }}</td></tr>
    <tr><td>Total students (current strength)</td><td>{{ $st['strength'] }}</td></tr>
    <tr><td>New admissions this month</td><td>{{ $ad }}</td></tr>
    <tr><td>Students left (Leaving Certificates issued)</td><td>{{ $left }}</td></tr>
    <tr><td>Student attendance</td><td>{{ $pctTxt($st['pct']) }}</td></tr>
    <tr><td>Teaching &amp; other staff</td><td>{{ $staff['staff'] }}</td></tr>
    <tr><td>Staff attendance</td><td>{{ $pctTxt($staff['sum']['pct']) }}</td></tr>
</table>

<h3>Class-wise students</h3>
<table class="mr">
    <tr><th>Class</th><th>Strength</th><th>Admitted</th><th>Present</th><th>Absent</th><th>Leave</th><th>Att. %</th></tr>
    @foreach ($students['rows'] as $r)
        <tr><td>{{ $r['class'] }}</td><td>{{ $r['strength'] }}</td><td>{{ $admitted[$r['class']] ?? 0 }}</td><td>{{ $r['p'] }}</td><td>{{ $r['a'] }}</td><td>{{ $r['l'] }}</td><td>{{ $pctTxt($r['pct']) }}</td></tr>
    @endforeach
    <tr class="tot"><td>Total</td><td>{{ $st['strength'] }}</td><td>{{ $ad }}</td><td>{{ $st['p'] }}</td><td>{{ $st['a'] }}</td><td>{{ $st['l'] }}</td><td>{{ $pctTxt($st['pct']) }}</td></tr>
</table>

<h3>Staff attendance</h3>
<table class="mr">
    <tr><th>Name</th><th>Designation</th><th>Present</th><th>Late</th><th>Leave</th><th>Absent</th><th>Att. %</th></tr>
    @foreach ($staff['rows'] as $r)
        <tr><td>{{ $r['teacher']->name }}</td><td>{{ $r['teacher']->designation }}</td><td>{{ $r['present'] }}</td><td>{{ $r['late'] }}</td><td>{{ $r['leave'] }}</td><td>{{ $r['absent'] }}</td><td>{{ $pctTxt($r['pct']) }}</td></tr>
    @endforeach
    <tr class="tot"><td colspan="2">Total</td><td>{{ $staff['sum']['present'] }}</td><td>{{ $staff['sum']['late'] }}</td><td>{{ $staff['sum']['leave'] }}</td><td>{{ $staff['sum']['absent'] }}</td><td>{{ $pctTxt($staff['sum']['pct']) }}</td></tr>
</table>

<h3>Leave applications</h3>
<table class="mr">
    <tr><th></th><th>Approved</th><th>Pending</th><th>Rejected</th></tr>
    <tr><td>Staff leave</td><td>{{ $tl['approved'] ?? 0 }}</td><td>{{ $tl['pending'] ?? 0 }}</td><td>{{ $tl['rejected'] ?? 0 }}</td></tr>
    <tr><td>Student leave</td><td>{{ $sl['approved'] ?? 0 }}</td><td>{{ $sl['pending'] ?? 0 }}</td><td>{{ $sl['rejected'] ?? 0 }}</td></tr>
</table>
<p class="note">Attendance % = Present ÷ (Present + Absent); approved leave is not counted as absent. Strength is the current number of students on roll.</p>
