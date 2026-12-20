<?php

namespace App\Http\Controllers;

use App\Services\LivenessService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FaceEnrollController extends Controller
{
    public function __construct(protected LivenessService $liveness)
    {
    }

    public function show(Request $request)
    {
        $teacher = $request->user()->teacher;

        return view('teacher.face-enroll', [
            'teacher' => $teacher,
            'isEnrolled' => $teacher && ! empty($teacher->face_descriptor),
            'challenges' => $this->liveness->issue($request),
        ]);
    }

    public function store(Request $request)
    {
        $teacher = $request->user()->teacher;
        if (! $teacher) {
            return back()->withErrors(['face' => 'No teacher record is linked to your account. / توهان جي اڪائونٽ سان ڪو استاد رڪارڊ ڳنڍيل ناهي.']);
        }

        if ($err = $this->liveness->verify($request, $teacher, 'enroll')) {
            return back()->withErrors(['face' => $err]);
        }

        $descriptor = $this->decodeDescriptor($request->input('descriptor_json'));

        $teacher->face_descriptor = $descriptor;
        $teacher->save();

        return redirect(route('teacher.attendance.index', [], false))
            ->with('status', 'Face enrolled successfully. You can now check in/out with your face. / چهرو ڪامياب رجسٽر ٿي ويو. هاڻي توهان چهري سان چيڪ ان/آئوٽ ڪري سگهو ٿا.');
    }

    /** Shared by the attendance controller too — decode + validate a descriptor JSON string. */
    public static function decodeDescriptorOrFail(?string $json): array
    {
        $data = json_decode((string) $json, true);

        if (! is_array($data) || count($data) !== 128) {
            throw ValidationException::withMessages([
                'attendance' => 'Face capture failed. Please try again. / چهرو صحيح ڪئپچر نه ٿيو. ٻيهر ڪوشش ڪريو.',
            ]);
        }

        foreach ($data as $value) {
            if (! is_numeric($value)) {
                throw ValidationException::withMessages([
                    'attendance' => 'Face capture failed. Please try again. / چهرو صحيح ڪئپچر نه ٿيو. ٻيهر ڪوشش ڪريو.',
                ]);
            }
        }

        return array_map('floatval', $data);
    }

    protected function decodeDescriptor(?string $json): array
    {
        return static::decodeDescriptorOrFail($json);
    }
}
