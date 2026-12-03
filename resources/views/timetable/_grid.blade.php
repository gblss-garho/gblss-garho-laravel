{{-- Read-only weekly grid. $grid[day][period], $periods[period], $mode = 'class' | 'teacher' --}}
@php
    $today = (int) now()->dayOfWeekIso;
    // Friday: lessons stop after period 4, then Sports and the school closes at 12:30
    $fri = 5;
    $friSports = ! collect([5, 6, 7])->contains(fn ($p) => ! empty($grid[$fri][$p] ?? null)) && collect([1, 2, 3, 4])->contains(fn ($p) => ! empty($grid[$fri][$p] ?? null));
@endphp
<div class="tt-scroll"><table class="tt-t">
    <thead><tr>
        <th class="tt-p">Period</th>
        @foreach (\App\Services\TimetableService::DAYS as $d => $name)
            <th @class(['tt-today' => $d === $today])>{{ $name }}</th>
        @endforeach
    </tr></thead>
    <tbody>
    @for ($p = 1; $p <= \App\Services\TimetableService::PERIODS; $p++)
        @if ($p === 5)
            <tr class="tt-break"><td colspan="{{ 1 + count(\App\Services\TimetableService::DAYS) }}">Break &middot; 11:30&ndash;12:00</td></tr>
        @endif
        <tr>
            <th class="tt-p">{{ $p }}
                @if ($periods[$p]['starts_at'] || $periods[$p]['ends_at'])
                    <small>{{ $periods[$p]['starts_at'] }}&ndash;{{ $periods[$p]['ends_at'] }}</small>
                @endif
            </th>
            @foreach (\App\Services\TimetableService::DAYS as $d => $name)
                @php $e = $grid[$d][$p] ?? null; @endphp
                @if ($friSports && $d === $fri && $p >= 5)
                    @if ($p === 5)
                        <td rowspan="3" class="tt-sports"><b>Sports</b><small>Friday off 12:30 PM</small></td>
                    @endif
                    @continue
                @endif
                <td @class(['tt-today' => $d === $today, 'tt-empty' => ! $e])>
                    @if ($e)
                        <b>{{ $e->subject }}</b>
                        <small>{{ $mode === 'teacher' ? 'Class '.$e->class_name : ($e->teacher?->name ?? '') }}</small>
                    @endif
                </td>
            @endforeach
        </tr>
    @endfor
    </tbody>
</table></div>
