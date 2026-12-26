@extends('layouts.portal')

@section('title', ucfirst('admin') . ' Dashboard')

@section('content')
    <div class="page-title"><h1>Admin Dashboard</h1></div>
    <p class="sd sd-note">اسڪول جو رڪارڊ، نتيجا، ڪارڊ ۽ سيٽنگون هتان سنڀاليو.</p>
    <p class="who">Logged in as: {{ auth()->user()->name }} ({{ auth()->user()->email }})</p>

    @include('partials.admin-alerts')

    @php $vacNow = \App\Support\Vacation::current(); @endphp
    @if ($vacNow)
        <div class="att-card" style="padding:16px 18px;border-radius:16px;background:#FFF1E4;border:1px solid #F2C79B;color:#8a4b08;font-weight:700;margin:0 0 14px">
            <span class="sd">❄️ {{ $vacNow['message'] ?? 'سياري جي موڪلن جون مبارڪون!' }} اسڪول بند آهي، شاگردن ۽ استادن جي حاضري نه لڳندي.</span>
            @if (! empty($vacNow['reopen']))<small class="sd" style="display:block;font-weight:500;margin-top:4px">اسڪول کلڻ جي تاريخ: <span dir="ltr">{{ \Carbon\Carbon::parse($vacNow['reopen'])->format('d M Y') }}</span></small>@endif
        </div>
    @endif
    @if (! empty($att) && ! $vacNow)
        <link rel="stylesheet" href="{{ asset('css/attendance-overview.css') }}">
        <section class="att-card">
            <h2><span>اڄ جي حاضري &middot; {{ $att['date']->format('D, j M') }}</span><a href="{{ route('admin.attendance-overview', [], false) }}">پورو رڪارڊ</a></h2>
            <div class="att-grid">
                <div class="att-box">
                    <h3>Students ({{ $att['students']['classes_marked'] }}/{{ $att['students']['classes_total'] }} ڪلاس جي حاضري لڳي)</h3>
                    <div class="att-row">
                        <span class="g"><b>{{ $att['students']['present'] }}</b> present</span>
                        <span class="r"><b>{{ $att['students']['absent'] }}</b> absent</span>
                        <span class="v"><b>{{ $att['students']['leave'] }}</b> leave</span>
                    </div>
                </div>
                <div class="att-box">
                    <h3>Staff ({{ $att['staff']['total'] }})</h3>
                    @if ($att['school_day'])
                        <div class="att-row">
                            <span class="g"><b>{{ $att['staff']['present'] }}</b> present</span>
                            <span class="t"><b>{{ $att['staff']['late'] }}</b> late</span>
                            <span class="v"><b>{{ $att['staff']['leave'] }}</b> leave</span>
                            <span class="r"><b>{{ $att['staff']['absent'] }}</b> absent</span>
                        </div>
                    @else
                        <div class="att-row">اڄ اسڪول جي موڪل آهي.</div>
                    @endif
                </div>
            </div>
            <p class="att-note">اسٽاف جو "absent" ڏينهن جي آخري حصي (check-out جي وقت) کان اڳ نٿو ڳڻجي.</p>
        </section>
    @endif

    <div class="tiles">
        <a class="tile" href="{{ route('admin.admit-cards.index', [], false) }}"><b>Admit Cards</b><span>امتحان جا سلپ</span></a>
        <a class="tile" href="{{ route('admin.certificates.index', [], false) }}"><b>Appreciation Certificate</b><span>استادن لاءِ تعريفي سرٽيفڪيٽ ٺاهيو ۽ پرنٽ ڪريو</span></a>
        <a class="tile" href="{{ route('admin.assets.index', [], false) }}"><b>Asset Register</b><span>اسڪول جي سامان جو رجسٽر، تعداد ۽ حالت</span></a>
        <a class="tile" href="{{ route('admin.attendance-overview', [], false) }}"><b>Attendance Overview</b><span>اسٽاف + شاگرد، ڪو به هفتو يا مهينو</span></a>
        <a class="tile" href="{{ route('papers.index', [], false) }}"><b>Auto Paper</b><span>سوالن جي بئنڪ مان پيپر ٺاهيو ۽ پرنٽ ڪريو</span></a>
        <a class="tile" href="{{ route('admin.bookbank.index', [], false) }}"><b>Book Bank</b><span>ڪتابن جو اسٽاڪ</span></a>
        <a class="tile" href="{{ route('results.gazette', [], false) }}"><b>Class Gazette</b><span>نتيجي جي شيٽ ۽ پرنٽ</span></a>
        <a class="tile" href="{{ route('admin.contact.index', [], false) }}"><b>Contact Messages</b><span>والدين جا پيغام</span></a>
        <a class="tile" href="{{ route('admin.daily-attendance', [], false) }}"><b>Daily Attendance</b><span>Present / Absent / Leave هٿ سان</span></a>
        <a class="tile" href="{{ route('admin.extractor', [], false) }}"><b>Data Extractor</b><span>نتيجا ۽ سرٽيفڪيٽ جو ڊيٽا Excel/پرنٽ ۾</span></a>
        <a class="tile" href="{{ route('admin.media.index', [], false) }}"><b>Gallery, Textbooks &amp; Feedback</b><span>تصويرون، درسي ڪتاب ۽ راءِ</span></a>
        <a class="tile" href="{{ route('admin.gr-register', [], false) }}"><b>General Register (GR)</b><span>GR 1 کان آخر تائين، پراڻا به</span></a>
        <a class="tile" href="{{ route('admin.id-cards.index', [], false) }}"><b>ID Cards</b><span>شاگردن جا ID ڪارڊ</span></a>
        <a class="tile" href="{{ route('admin.register.index', [], false) }}"><b>Inward / Outward Register</b><span>آيل ۽ روانو خط/ڊاڪ جو رجسٽر</span></a>
        <a class="tile" href="{{ route('admin.leave-balance', [], false) }}"><b>Leave Balance</b><span>هر استاد جي موڪلن جو حساب: ڪل، استعمال، باقي</span></a>
        <a class="tile" href="{{ route('admin.leaving-certificates.index', [], false) }}"><b>Leaving Certificates</b><span>اسڪول ڇڏڻ جو سرٽيفڪيٽ</span></a>
        <a class="tile" href="{{ route('results.index', [], false) }}"><b>Marks Entry</b><span>پنهنجي مضمون جا مارڪس لکو</span></a>
        <a class="tile" href="{{ route('admin.monthly-report', [], false) }}"><b>Monthly Report</b><span>مهيني جي رپورٽ، پرنٽ ۽ Excel</span></a>
        <a class="tile" href="{{ route('results.mine', [], false) }}"><b>My Results</b><span>مضمون وار نتيجي جو پرنٽ</span></a>
        <a class="tile" href="{{ route('admin.content.index', [], false) }}"><b>Notices &amp; Calendar</b><span>نوٽيس ۽ ايونٽس</span></a>
        <a class="tile" href="{{ route('admin.promotions.history') }}"><b>Promotion History</b><span>ڪلاس پروموشن جو رڪارڊ</span></a>
        <a class="tile" href="{{ route('admin.relief', [], false) }}"><b>Relief Roster</b><span>غير حاضر استاد جا پيريڊ ٻين استادن کي ورهايو</span></a>
        <a class="tile" href="{{ route('admin.results.analytics', [], false) }}"><b>Result Analytics</b><span>پاس/فيل، ڪمزور مضمون ۽ شاگرد</span></a>
        <a class="tile" href="{{ route('admin.results.index', [], false) }}"><b>Results</b><span>مارڪس ۽ پبلش</span></a>
        <a class="tile" href="{{ route('admin.results.history', [], false) }}"><b>Results History</b><span>پراڻن سالن جا نتيجا</span></a>
        <a class="tile" href="{{ route('admin.settings.edit', [], false) }}"><b>School Settings</b><span>اسڪول جي ڄاڻ</span></a>
        <a class="tile" href="{{ route('admin.security.index', [], false) }}"><b>Security Logs</b><span>لاگ اِن ۽ حاضري لاگ</span></a>
        <a class="tile" href="{{ route('admin.staff-id-cards.index', [], false) }}"><b>Staff ID Cards</b><span>استادن جا ID ڪارڊ</span></a>
        <a class="tile" href="{{ route('admin.staff-report', [], false) }}"><b>Staff Performance Report</b><span>اسٽاف جي ماھوار ڪارڪردگي، هر استاد جو الڳ صفحو</span></a>
        <a class="tile" href="{{ route('admin.staff-attendance', [], false) }}"><b>Staff Time In/Out</b><span>هر استاد جو وقت ۽ لوڪيشن</span></a>
        <a class="tile" href="{{ route('admin.student-leave.index', [], false) }}"><b>Student Leave Applications</b><span>والدين جون درخواستون</span></a>
        <a class="tile" href="{{ route('admin.progress-report', [], false) }}"><b>Student Progress Report</b><span>هر شاگرد جي مهيني جي ترقي ۽ پرنٽ</span></a>
        <a class="tile" href="{{ route('admin.students.index', [], false) }}"><b>Students</b><span>شاگردن جو رجسٽر، ايڊٽ، نئون داخلو</span></a>
        <a class="tile" href="{{ route('admin.class-attendance', [], false) }}"><b>Students Attendance</b><span>هفتيوار / مهينيوار رڪارڊ ۽ اسٽيٽس</span></a>
        <a class="tile" href="{{ route('admin.leave.index', [], false) }}"><b>Teacher Leave Requests</b><span>موڪل جون درخواستون</span></a>
        <a class="tile" href="{{ route('admin.teachers.index', [], false) }}"><b>Teachers</b><span>اسٽاف رڪارڊ ۽ PIN</span></a>
        <a class="tile" href="{{ route('admin.teaching.index', [], false) }}"><b>Teaching Assignment</b><span>استاد، ڪلاس ۽ مضمون</span></a>
        <a class="tile" href="{{ route('admin.timetable.edit', [], false) }}"><b>Timetable</b><span>ڪلاس وار، 7 پيريڊ، سومر کان جمعو</span></a>
    </div>
@endsection
