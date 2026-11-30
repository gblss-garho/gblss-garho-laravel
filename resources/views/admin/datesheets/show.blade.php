@extends('layouts.portal')

@section('title', $sheet->title)

@section('content')
    <h1>{{ $sheet->title }}</h1>
    <p><a href="{{ route('admin.datesheets.index', [], false) }}">&larr; Saari date sheets</a>
        @if ($sheet->published) &middot; <a href="{{ route('public.datesheet', [], false) }}">Public page dekhein</a>@endif</p>
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <div class="{{ $sheet->published ? 'ok' : 'err' }}">
        @if ($sheet->published)
            ✅ Ye date sheet <b>public hai</b>: website, parents ke page aur teachers ke dashboard par dikh rahi hai.
        @else
            ⚠️ Ye date sheet <b>chhupi hui hai</b>. Teachers, parents aur public ko nahi dikh rahi.
        @endif
        <form method="POST" action="{{ route('admin.datesheets.publish', $sheet->id, false) }}" style="margin-top:8px">
            @csrf @method('PUT')
            <input type="hidden" name="publish" value="{{ $sheet->published ? 0 : 1 }}">
            <button type="submit">{{ $sheet->published ? 'Chhupayein' : 'Abhi public karein' }}</button>
        </form>
    </div>

    <div class="lk-card">
        <form method="POST" action="{{ route('admin.datesheets.update', $sheet->id, false) }}">
            @csrf @method('PUT')
            <label for="title">NAAM</label>
            <input id="title" name="title" maxlength="120" required value="{{ old('title', $sheet->title) }}">
            <label for="notes">HIDAYAT</label>
            <textarea id="notes" name="notes" rows="2" dir="auto" maxlength="1000">{{ old('notes', $sheet->notes) }}</textarea>
            <label><input type="checkbox" name="published" value="1" @checked(old('published', $sheet->published))> Website par dikhayein (public)</label>
            <div class="btn-row"><button type="submit">Save</button></div>
        </form>
    </div>

    <div class="lk-card">
        <h3>Paper shamil karein</h3>
        <form method="POST" action="{{ route('admin.datesheets.entry.add', $sheet->id, false) }}">
            @csrf
            <label for="class_name">CLASS</label>
            <select id="class_name" name="class_name" required>
                <option value="all">Sab classes (VI, VII, VIII)</option>
                @foreach ($classes as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select>
            <label for="paper_date">TAREEKH</label>
            <input id="paper_date" type="date" name="paper_date" required value="{{ old('paper_date') }}">
            <label for="subject">MAZMOON</label>
            <input id="subject" name="subject" list="subj" maxlength="60" required value="{{ old('subject') }}">
            <datalist id="subj">@foreach ($subjects as $s)<option value="{{ $s }}">@endforeach</datalist>
            <label for="time_text">WAQT (optional, jaise 9:00 AM)</label>
            <input id="time_text" name="time_text" maxlength="30" value="{{ old('time_text') }}">
            <label for="note">NOTE (optional)</label>
            <input id="note" name="note" maxlength="120" value="{{ old('note') }}">
            <div class="btn-row"><button type="submit">Shamil karein</button></div>
        </form>
    </div>

    <div class="lk-card">
        <div class="lk-title">Time table ka nazara (jaisa website par dikhega)</div>
        @include('pages._datesheet-grid', ['sheet' => $sheet, 'classes' => $classes, 'class' => null, 'today' => now('Asia/Karachi')->toDateString()])
    </div>

    <details style="margin-top:12px">
    <summary style="cursor:pointer"><b>Class ke hisab se papers (hatane ke liye)</b></summary>
    @foreach ($classes as $c)
        <h3>Class {{ $c }}</h3>
        <div style="overflow-x:auto">
        <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
            <tr><th>Tareekh</th><th>Din</th><th>Mazmoon</th><th>Waqt</th><th>Note</th><th></th></tr>
            @forelse ($byClass[$c] ?? [] as $e)
                <tr>
                    <td>{{ $e->paper_date->format('d M Y') }}</td><td>{{ $e->paper_date->format('l') }}</td>
                    <td>{{ $e->subject }}</td><td>{{ $e->time_text }}</td><td>{{ $e->note }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.datesheets.entry.destroy', [$sheet->id, $e->id], false) }}" onsubmit="return confirm('Ye paper hatayein?')">
                            @csrf @method('DELETE')<button type="submit" class="ghost">Hatayein</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Abhi koi paper nahi.</td></tr>
            @endforelse
        </table>
        </div>
    @endforeach
    </details>

    <form method="POST" action="{{ route('admin.datesheets.destroy', $sheet->id, false) }}" onsubmit="return confirm('Poori date sheet hamesha ke liye delete hogi. Pakka?')" style="margin-top:16px">
        @csrf @method('DELETE')
        <button type="submit" class="ghost" style="color:#8B2E2E;border-color:#8B2E2E">Date sheet delete karein</button>
    </form>
@endsection
