<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** School asset / stock register: furniture, electronics, books, sports and lab items with place and condition. Admin only. */
class AdminAssetController extends Controller
{
    public const CATS = ['Furniture' => 'فرنيچر', 'Electronics' => 'اليڪٽرانڪس', 'Books & Library' => 'ڪتاب ۽ لائبريري', 'Sports' => 'راند جو سامان',
        'Lab Equipment' => 'ليب جو سامان', 'Building & Fixtures' => 'عمارت ۽ فڪسچر',
        'Registers & Records' => 'رجسٽر ۽ رڪارڊ', 'Seals & Stamps' => 'مهرون', 'Stationery & Files' => 'اسٽيشنري ۽ فائلون', 'Other' => 'ٻيو'];

    /** Marker put at the start of the remarks of every item brought in from the Handing Taking Over list. */
    private const HTO_TAG = 'HTO 12-10-2024';

    /** The list handed over to the Head Master on 12-10-2024: [article, qty, category, location, condition, remarks]. */
    private const HTO = [
        ['School General Register', 4, 'Registers & Records', 'Office', 'Good', '1988-2009, 2008-2017, 2007-2018 & 2018 to onward'],
        ['Outward Register', 3, 'Registers & Records', 'Office', 'Good', ''],
        ['Visitor Register', 1, 'Registers & Records', 'Office', 'Good', ''],
        ['Dead Stock Register', 1, 'Registers & Records', 'Office', 'Good', ''],
        ['Admission Certificate', 12, 'Registers & Records', 'Office', 'Good', '12 old, 55 of 2022-23, 57 of 2023-24 & 59 of 2024-25'],
        ['School Leaving Certificate', 16, 'Registers & Records', 'Office', 'Good', '2023-2024'],
        ['Teacher Attendance Register', 15, 'Registers & Records', 'Office', 'Good', '13 old registers, 01 running & 01 new'],
        ['Students Result Sheets', 1, 'Registers & Records', 'Office', 'Good', '2015, 2016, 2017, 2018, 2021, 2022, 2023'],
        ['Students Attendance Registers', 20, 'Registers & Records', 'Office', 'Good', '13 old, 03 running & 04 new'],
        ['H.M Seal', 4, 'Seals & Stamps', 'Office', 'Good', ''],
        ['Round Seal of School', 1, 'Seals & Stamps', 'Office', 'Good', ''],
        ['Chairman SMC Seal', 1, 'Seals & Stamps', 'Office', 'Good', ''],
        ['Hole Punch Machine', 2, 'Stationery & Files', 'Office', 'Good', ''],
        ['Stapler Machine (with pins box)', 2, 'Stationery & Files', 'Office', 'Good', ''],
        ['Order Files', 8, 'Stationery & Files', 'Office', 'Good', ''],
        ['Assignment Files', 10, 'Stationery & Files', 'Office', 'Good', '10 new files'],
        ['Information Files', 4, 'Stationery & Files', 'Office', 'Good', ''],
        ['Teacher Personal Files', 8, 'Stationery & Files', 'Office', 'Good', '08 files'],
        ['Office Bell', 0, 'Other', 'Office', 'Good', 'Nil at handover'],
        ['School Leaving Certificate Book', 1, 'Registers & Records', 'Office', 'Good', 'Old'],
        ['School Desks', 52, 'Furniture', 'Classrooms', 'Good', '52 desks'],
        ['Chairs', 12, 'Furniture', 'Office / Classrooms', 'Usable', 'With damaged chair'],
        ['Tables', 3, 'Furniture', 'Class VI, Class VII & Office', 'Good', ''],
    ];
    public const CONDS = ['Good' => 'سٺو', 'Usable' => 'ڪم هلائڻ جوڳو', 'Needs repair' => 'مرمت گهرجي', 'Condemned' => 'ناڪارو'];
    public const SOURCES = ['Government' => 'سرڪاري', 'Donation' => 'عطيو', 'Purchase' => 'خريداري', 'Other' => 'ٻيو'];

    /** The table is created on first use, so no migration has to be run on the server. */
    private function ensureTable(): void
    {
        if (! Schema::hasTable('school_assets')) {
            Schema::create('school_assets', function ($t) {
                $t->id();
                $t->string('reg_no', 20)->nullable()->index();
                $t->string('name', 120);
                $t->string('category', 40)->index();
                $t->unsignedInteger('quantity')->default(1);
                $t->string('location', 80)->nullable();
                $t->string('condition', 20)->default('Good');
                $t->string('source', 30)->nullable();
                $t->date('acquired_on')->nullable();
                $t->unsignedBigInteger('amount')->nullable();
                $t->string('remarks', 300)->nullable();
                $t->timestamps();
            });
        }
    }

    private function filtered(Request $r)
    {
        $q = DB::table('school_assets');
        if (($s = trim((string) $r->query('q', ''))) !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $s).'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('location', 'like', $like)->orWhere('reg_no', 'like', $like)->orWhere('remarks', 'like', $like));
        }
        foreach (['category', 'condition', 'location'] as $f) {
            if (($v = trim((string) $r->query($f, ''))) !== '') {
                $q->where($f, $v);
            }
        }

        return $q->orderBy('category')->orderBy('name')->orderBy('id');
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'category' => 'required|in:'.implode(',', array_keys(self::CATS)),
            'quantity' => 'required|integer|min:0|max:100000',
            'location' => 'nullable|string|max:80',
            'condition' => 'required|in:'.implode(',', array_keys(self::CONDS)),
            'source' => 'nullable|in:'.implode(',', array_keys(self::SOURCES)),
            'acquired_on' => 'nullable|date',
            'amount' => 'nullable|integer|min:0|max:1000000000',
            'remarks' => 'nullable|string|max:300',
        ];
    }

    public function index(Request $request)
    {
        $this->ensureTable();
        $all = DB::table('school_assets');

        return view('admin.assets.index', [
            'items' => $this->filtered($request)->get(),
            'summary' => DB::table('school_assets')->selectRaw('category, count(*) n, sum(quantity) qty')->groupBy('category')->get()->keyBy('category'),
            'locations' => DB::table('school_assets')->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')->pluck('location'),
            'f' => $request->only(['q', 'category', 'condition', 'location']),
            'a' => null,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureTable();
        $d = $request->validate($this->rules());
        $id = DB::table('school_assets')->insertGetId($d + ['created_at' => now(), 'updated_at' => now()]);
        DB::table('school_assets')->where('id', $id)->update(['reg_no' => sprintf('AR-%03d', $id)]);

        return redirect(route('admin.assets.index', [], false))->with('success', 'Added to asset register / اثاثن جي رجسٽر ۾ درج ٿيو: '.sprintf('AR-%03d', $id));
    }

    /** One click: brings in the 23 articles of the Handing Taking Over list. Running it twice does not duplicate anything. */
    public function importHto()
    {
        $this->ensureTable();
        if (DB::table('school_assets')->where('remarks', 'like', self::HTO_TAG.'%')->exists()) {
            return redirect(route('admin.assets.index', [], false))->with('success', 'HTO list is already in the register. / HTO لسٽ اڳ ۾ ئي رجسٽر ۾ آهي.');
        }
        foreach (self::HTO as [$name, $qty, $cat, $loc, $cond, $rem]) {
            $id = DB::table('school_assets')->insertGetId([
                'name' => $name, 'category' => $cat, 'quantity' => $qty, 'location' => $loc, 'condition' => $cond,
                'remarks' => self::HTO_TAG.($rem !== '' ? ' — '.$rem : ''), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('school_assets')->where('id', $id)->update(['reg_no' => sprintf('AR-%03d', $id)]);
        }

        return redirect(route('admin.assets.index', [], false))->with('success', count(self::HTO).' items added from the HTO list. / شيون HTO لسٽ مان رجسٽر ۾ آيون.');
    }

    public function edit(int $id)
    {
        $this->ensureTable();

        return view('admin.assets.edit', ['a' => DB::table('school_assets')->where('id', $id)->firstOrFail()]);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureTable();
        $d = $request->validate($this->rules());
        DB::table('school_assets')->where('id', $id)->update($d + ['updated_at' => now()]);

        return redirect(route('admin.assets.index', [], false))->with('success', 'Updated. / اپڊيٽ ٿي ويو.');
    }

    public function destroy(int $id)
    {
        $this->ensureTable();
        DB::table('school_assets')->where('id', $id)->delete();

        return redirect(route('admin.assets.index', [], false))->with('success', 'Removed. / هٽايو ويو.');
    }

    public function print(Request $request)
    {
        $this->ensureTable();
        $q = $this->filtered($request);
        if ($request->boolean('hto')) {
            $q->reorder('id');   // handing-over list keeps its original serial order
        }
        $items = $q->get();

        return view('admin.assets.print', [
            'items' => $items, 'school' => DB::table('school_info')->first(), 'f' => $request->only(['q', 'category', 'condition', 'location']),
            'hto' => $request->boolean('hto'), 'htoDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? \Illuminate\Support\Carbon::parse($request->query('date'))->format('d-m-Y') : now()->format('d-m-Y'),
            'totalQty' => (int) $items->sum('quantity'), 'totalAmount' => (int) $items->sum(fn ($i) => (int) $i->amount),
        ]);
    }
}
