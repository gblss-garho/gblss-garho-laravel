@extends('layouts.portal')

@section('title', 'Appreciation Certificates')

@section('content')
    <div class="page-title"><h1>Appreciation Certificates</h1></div>
    <p class="sd sd-note">استادن ۽ اسٽاف جي خدمتن جي اعتراف ۾ سرٽيفڪيٽ ٺاهيو ۽ پرنٽ ڪريو.</p>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <form class="card" method="POST" action="{{ route('admin.certificates.store', [], false) }}">
        @csrf
        <label>Staff member
            <select name="teacher_id" id="cTeacher">
                <option value="">— Other (type name below) —</option>
                @foreach ($teachers as $t)
                    <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-des="{{ $t->designation }}">{{ $t->name }}{{ $t->designation ? ' — '.$t->designation : '' }}</option>
                @endforeach
            </select>
        </label>
        <label>Name <input type="text" name="recipient_name" id="cName" value="{{ old('recipient_name') }}" required maxlength="120"></label>
        <label>Designation <input type="text" name="designation" id="cDes" value="{{ old('designation') }}" maxlength="120" placeholder="e.g. Primary School Teacher"></label>
        <label>Title <input type="text" name="title" value="{{ old('title', 'Certificate of Appreciation') }}" required maxlength="80"></label>
        <label>Quick reason
            <select id="cPreset">
                <option value="">— choose —</option>
                <option>for outstanding performance and dedication to teaching during the academic year.</option>
                <option>for excellent attendance and punctuality throughout the year.</option>
                <option>for exceptional results achieved by the students of the assigned class.</option>
                <option>for valuable contribution in school events and activities.</option>
                <option>for dedicated service and good conduct during his tenure at this school.</option>
            </select>
        </label>
        <label>Reason (printed on certificate) <textarea name="reason" id="cReason" rows="3" required maxlength="600">{{ old('reason') }}</textarea></label>
        <label>Date <input type="date" name="issued_on" value="{{ old('issued_on', now()->toDateString()) }}" required></label>
        <button type="submit">Create &amp; Print</button>
    </form>

    <h2>Issued certificates</h2>
    @if ($items->isEmpty())
        <p>ڪو به سرٽيفڪيٽ اڃا ناهي ٺاهيو ويو.</p>
    @else
        <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px">
            <tr style="text-align:left;border-bottom:2px solid #ddd"><th>No.</th><th>Name</th><th>Title</th><th>Date</th><th></th></tr>
            @foreach ($items as $c)
                <tr style="border-bottom:1px solid #eee">
                    <td>{{ $c->serial }}</td><td>{{ $c->recipient_name }}</td><td>{{ $c->title }}</td><td>{{ \Illuminate\Support\Carbon::parse($c->issued_on)->format('d M Y') }}</td>
                    <td style="white-space:nowrap">
                        <a href="{{ route('admin.certificates.show', $c->id, false) }}" target="_blank">Print</a>
                        <form method="POST" action="{{ route('admin.certificates.destroy', $c->id, false) }}" style="display:inline" onsubmit="return confirm('Delete this certificate?')">@csrf @method('DELETE') <button type="submit" style="padding:2px 10px">Delete</button></form>
                    </td>
                </tr>
            @endforeach
        </table></div>
    @endif
    <script>
    (function () {
        var t = document.getElementById('cTeacher'), n = document.getElementById('cName'), d = document.getElementById('cDes');
        t.addEventListener('change', function () { var o = t.options[t.selectedIndex]; if (o.dataset.name) { n.value = o.dataset.name; d.value = o.dataset.des || ''; } });
        document.getElementById('cPreset').addEventListener('change', function () { if (this.value) { document.getElementById('cReason').value = this.value; } });
    })();
    </script>
@endsection
