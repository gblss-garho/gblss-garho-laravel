@extends('layouts.portal')

@section('title', $student ? 'Edit Student' : 'نئون شاگرد')

@section('content')
    <p><a href="{{ route('admin.students.index') }}">&larr; Students</a></p>
    <h1>{{ $student ? 'Student edit' : 'New student / نئون شاگرد' }}</h1>

    @if ($errors->any())
        <ul style="color:red">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $student ? route('admin.students.update', $student) : route('admin.students.store') }}">
        @csrf
        @if ($student) @method('PUT') @endif
        @php
            $f = function ($k) use ($student) {
                $v = $student?->{$k};
                if ($v instanceof \Carbon\CarbonInterface) { $v = $v->format('Y-m-d'); }
                return old($k, $v);
            };
        @endphp
        @if (! $student)
            <p><label><input type="checkbox" name="provisional" value="1" id="prov" @checked(old('provisional'))> <span class="sd">دستاويز پورا ناهن — اڃا GR نه ڏيو (عارضي)</span></label><br><small class="sd">عارضي شاگرد Marks Entry ۽ نتيجي ۾ ايندو، پر General Register ۾ نه. دستاويز پورا ٿيڻ تي Edit مان "GR ڏيو" دٻايو.</small></p>
        @elseif ($student->isProvisional())
            <p class="sd" style="background:#FFF7E0;border:1px solid #E6D08A;border-radius:10px;padding:8px 12px">⏳ عارضي شاگرد ({{ $student->gr_number }}) — اڃا General Register ۾ ناهي.</p>
        @endif
        @if ($student && $student->isProvisional())
            <input type="hidden" name="gr_number" value="{{ $student->gr_number }}">
        @else
            <p id="grBox">GR number<br><input name="gr_number" value="{{ $student ? $f('gr_number') : old('gr_number', $nextGr ?? '') }}" inputmode="numeric" @if (! $student) data-req @else required @endif></p>
        @endif
        <p>Name / نالو<br><input name="name" value="{{ $f('name') }}" required></p>
        <p>پيءُ جو نالو<br><input name="father_name" value="{{ $f('father_name') }}"></p>
        <p>Date of birth<br><input type="date" name="dob" value="{{ $f('dob') }}"></p>
        <p>Class<br><input name="class" value="{{ $f('class') }}" required></p>
        <p>Section<br><input name="section" value="{{ $f('section') }}"></p>
        <p>Gender<br><select name="gender"><option value="">-- چونڊيو --</option><option value="M" @selected($f('gender') === 'M')>Boy (لڙڪو)</option><option value="F" @selected($f('gender') === 'F')>Girl (ڇوڪري)</option></select></p>
        <p>Address<br><input name="address" value="{{ $f('address') }}"></p>
        <p>Guardian phone <span class="sd">(مثال 923001234567، WhatsApp رپورٽ لاءِ)</span><br><input name="guardian_phone" value="{{ $f('guardian_phone') }}" placeholder="923001234567" ></p>
        <p>Admission date<br><input type="date" name="admission_date" value="{{ $f('admission_date') }}"></p>
        <div style="border:1px solid #d9d9d9;border-radius:8px;padding:10px;margin:10px 0">
            <b>Photo (ID card / Admit card)</b>
            @if ($student && $student->photo_url)
                <p><img src="{{ \Illuminate\Support\Str::startsWith($student->photo_url, ['data:','http','/']) ? $student->photo_url : '/'.$student->photo_url }}" alt="" style="width:90px;height:90px;object-fit:cover;object-position:center 20%;border-radius:6px;border:1px solid #ccc"><br>
                <label><input type="checkbox" name="remove_photo" value="1"> فوٽو هٽايو</label></p>
            @endif
            <p>فوٽو اپلوڊ ڪريو (jpg/png)<br><input type="file" name="photo_file" accept="image/*"></p>
            <p>يا فوٽو جو لنڪ<br><input name="photo_link" value="{{ old('photo_link') }}" placeholder="https://..." style="width:100%"></p>
        </div>
        @if ($student && ! $student->isProvisional())
            @include('admin.partials.status-fields', ['student' => $student, 'gr' => \Illuminate\Support\Facades\Schema::hasTable('gr_register') ? \Illuminate\Support\Facades\DB::table('gr_register')->where('reg_no', (int) $student->gr_number)->first() : null])
        @endif
        <button type="submit">Save</button>
    </form>
    @if ($student && $student->isProvisional())
        <form method="POST" action="{{ route('admin.students.enroll', $student) }}" style="margin-top:18px;border:1px solid #CFE3D6;background:#F1F8F4;border-radius:12px;padding:12px 14px">
            @csrf
            <p class="sd" style="margin:0 0 6px"><b>دستاويز پورا ٿي ويا؟</b> GR نمبر ڏيو ۽ General Register ۾ داخل ڪريو. نتيجو ساڳيو رهندو.</p>
            <p style="margin:0 0 8px">GR number <input name="gr_number" value="{{ old('gr_number', $nextGr ?? app(\App\Http\Controllers\AdminStudentController::class)->peekNextGr()) }}" inputmode="numeric" style="width:120px"></p>
            <button type="submit">GR ڏيو (Enroll)</button>
        </form>
    @endif
    <script>
        (function () {
            var c = document.getElementById('prov'), b = document.getElementById('grBox');
            if (!c || !b) { return; }
            var i = b.querySelector('input');
            function sync() { b.style.display = c.checked ? 'none' : ''; i.required = !c.checked; }
            c.addEventListener('change', sync); sync();
        })();
    </script>
@endsection
