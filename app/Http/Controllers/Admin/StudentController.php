<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\KbmHoliday;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $period = Period::fromRequest($request);
        $marhalahFilter = $request->integer('academic_group_id') ?: ($request->integer('marhalah') ?: null);

        $students = Student::query()
            ->with(['teachingGroups.teacher', 'currentAcademicGroup', 'currentLevel'])
            ->when($marhalahFilter, fn ($q) => $q->where('current_academic_group_id', $marhalahFilter))
            ->orderBy('name')
            ->get();

        $summaries = StudentAttendance::query()
            ->whereIn('student_id', $students->pluck('id')->all() ?: [0])
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('student_id, status, count(*) as total')
            ->groupBy('student_id', 'status')
            ->get()
            ->groupBy('student_id');

        $studentRows = $students->map(function (Student $student) use ($summaries): array {
            $counts = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
            foreach ($summaries->get($student->id, collect()) as $row) {
                $key = $row->status?->value;
                if (is_string($key) && array_key_exists($key, $counts)) {
                    $counts[$key] = (int) $row->total;
                }
            }

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date?->toDateString(),
                'status' => $student->status->value,
                'status_label' => $student->status->label(),
                'photo_url' => $student->photo_path ? Storage::disk('public')->url($student->photo_path) : null,
                'class_level' => $student->class_level,
                'dormitory' => $student->dormitory,
                'stifin' => $student->stifin,
                'promotion_status' => $student->promotion_status,
                'academic_group' => $student->currentAcademicGroup ? [
                    'id' => $student->currentAcademicGroup->id,
                    'name' => $student->currentAcademicGroup->name,
                ] : null,
                'level' => $student->currentLevel ? [
                    'id' => $student->currentLevel->id,
                    'name' => $student->currentLevel->name,
                ] : null,
                'address' => $student->address,
                'parent_name' => $student->parent_name,
                'guardian_phone' => $student->guardian_phone,
                'summary' => $counts,
                'groups' => $student->teachingGroups->map(fn ($group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'teacher' => $group->teacher?->name,
                ])->values()->all(),
            ];
        })->all();

        $detail = null;
        $date = $this->date($request->query('start_date')) ?? CarbonImmutable::now()->startOfMonth()->toDateString();
        $endDate = $this->date($request->query('end_date')) ?? CarbonImmutable::now()->toDateString();

        $detailFilters = [
            'start_date' => $date,
            'end_date' => $endDate,
            'marhalah' => $marhalahFilter,
            'month' => preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) === 1
                ? (string) $request->query('month')
                : CarbonImmutable::now()->format('Y-m'),
        ];

        if ($studentId = $request->integer('student_id')) {
            $detail = $this->detail($studentId, $detailFilters);
        }

        $role = $request->user()?->role;
        $baseUrl = match ($role) {
            UserRole::Supervisor => '/supervisor/students',
            UserRole::Akademik => '/akademik/students',
            UserRole::Pengajar => '/pengajar/students',
            default => '/admin/students',
        };

        return Inertia::render('admin/Students', [
            'readOnly' => $role !== UserRole::Admin,
            'baseUrl' => $baseUrl,
            'students' => $studentRows,
            'academicGroups' => AcademicGroup::query()->with('levels')->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (AcademicGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'levels' => $group->levels->map(fn (AcademicLevel $level): array => [
                        'id' => $level->id,
                        'name' => $level->name,
                    ])->all(),
                ])->all(),
            'statusOptions' => collect(StudentStatus::cases())->map(fn (StudentStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
            'detail' => $detail,
            'detailFilters' => $detailFilters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['photo']);
        $data['photo_path'] = $this->storePhoto($request);

        Student::query()->create($data);

        return back()->with('success', 'Santri berhasil ditambahkan.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validated($request, $student->id);
        unset($data['photo']);

        if ($photoPath = $this->storePhoto($request)) {
            if ($student->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }
            $data['photo_path'] = $photoPath;
        }

        $student->update($data);

        return back()->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->attendances()->exists() || $student->teachingGroups()->exists() || $student->tests()->exists()) {
            return back()->with('error', 'Santri masih memiliki kelompok, riwayat absensi, atau tes. Nonaktifkan saja bila tidak lagi aktif.');
        }

        if ($student->photo_path) {
            Storage::disk('public')->delete($student->photo_path);
        }

        $student->delete();

        return back()->with('success', 'Santri berhasil dihapus.');
    }

    /**
     * @param  array{start_date: string, end_date: string, marhalah: int|null, month: string}  $filters
     * @return array<string, mixed>|null
     */
    private function detail(int $studentId, array $filters): ?array
    {
        $student = Student::query()
            ->with(['teachingGroups.teacher', 'teachingGroups.academicGroup', 'currentAcademicGroup', 'currentLevel'])
            ->find($studentId);

        if (! $student) {
            return null;
        }

        $start = CarbonImmutable::parse($filters['start_date'])->toDateString();
        $end = CarbonImmutable::parse($filters['end_date'])->toDateString();

        $attendanceQuery = StudentAttendance::query()
            ->with(['teachingGroup:id,name,academic_group_id', 'teachingGroup.academicGroup:id,name', 'schedule'])
            ->where('student_id', $student->id)
            ->whereBetween('attendance_date', [$start, $end])
            ->when($filters['marhalah'], fn ($q) => $q->whereHas('teachingGroup', fn ($g) => $g->where('academic_group_id', $filters['marhalah'])));

        $attendances = $attendanceQuery->orderByDesc('attendance_date')->orderByDesc('id')->get();

        $counts = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
        foreach ($attendances as $attendance) {
            $counts[$attendance->status->value]++;
        }

        $month = preg_match('/^\d{4}-\d{2}$/', $filters['month']) === 1 ? $filters['month'] : CarbonImmutable::now()->format('Y-m');
        $calendar = $attendances
            ->filter(fn (StudentAttendance $a): bool => str_starts_with((string) $a->attendance_date?->toDateString(), $month))
            ->groupBy(fn (StudentAttendance $a): string => (string) $a->attendance_date?->toDateString())
            ->map(fn ($rows): array => $rows->map(fn (StudentAttendance $a): array => [
                'id' => $a->id,
                'status' => $a->status->value,
                'notes' => $a->notes,
                'setoran' => $a->setoran,
                'group' => $a->teachingGroup?->name,
                'academic_group' => $a->teachingGroup?->academicGroup?->name,
                'time' => $a->schedule?->timeRange(),
            ])->values()->all())
            ->all();

        $academicIds = collect([$student->current_academic_group_id])
            ->merge($student->teachingGroups->pluck('academic_group_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $monthStart = CarbonImmutable::parse($month.'-01')->startOfMonth()->toDateString();
        $monthEnd = CarbonImmutable::parse($month.'-01')->endOfMonth()->toDateString();

        $holidays = KbmHoliday::query()
            ->with(['academicGroup:id,name', 'schedule'])
            ->whereBetween('holiday_date', [$monthStart, $monthEnd])
            ->where(function ($query) use ($academicIds): void {
                $query->whereNull('academic_group_id');
                if ($academicIds !== []) {
                    $query->orWhereIn('academic_group_id', $academicIds);
                }
            })
            ->when($filters['marhalah'], fn ($q) => $q->where(function ($sub) use ($filters): void {
                $sub->whereNull('academic_group_id')->orWhere('academic_group_id', $filters['marhalah']);
            }))
            ->orderBy('holiday_date')
            ->orderBy('id')
            ->get();

        foreach ($holidays as $holiday) {
            $dateKey = $holiday->holiday_date?->toDateString();
            if (! $dateKey) {
                continue;
            }
            $calendar[$dateKey] ??= [];
            $calendar[$dateKey][] = [
                'id' => -$holiday->id,
                'status' => 'libur',
                'notes' => 'KBM libur karena '.$holiday->reason,
                'setoran' => null,
                'group' => $holiday->academicGroup?->name,
                'academic_group' => $holiday->academicGroup?->name,
                'time' => $holiday->schedule?->timeRange(),
            ];
        }

        $tests = $student->tests()
            ->with(['academicGroup:id,name', 'level:id,name', 'teachingGroup:id,name'])
            ->when($filters['marhalah'], fn ($q) => $q->where('academic_group_id', $filters['marhalah']))
            ->orderBy('test_date')
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($test): string => $test->academicGroup?->name ?? 'Umum')
            ->map(fn ($rows): array => $rows->map(fn ($test): array => [
                'id' => $test->id,
                'test_name' => $test->test_name,
                'stage' => $test->stage,
                'level' => $test->level?->name,
                'group' => $test->teachingGroup?->name,
                'score' => $test->score,
                'result' => $test->result,
                'result_label' => $test->resultLabel(),
                'attempt_number' => $test->attempt_number,
                'notes' => $test->notes,
                'test_date' => $test->test_date?->toDateString(),
            ])->values()->all())
            ->all();

        $allAttendances = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->orderBy('attendance_date')
            ->get(['attendance_date', 'status']);

        $lifetimeCounts = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
        foreach ($allAttendances as $row) {
            $key = $row->status?->value;
            if (is_string($key) && array_key_exists($key, $lifetimeCounts)) {
                $lifetimeCounts[$key]++;
            }
        }
        $lifetimeTotal = array_sum($lifetimeCounts);

        $groupedByMonth = $allAttendances
            ->groupBy(fn (StudentAttendance $a): string => substr((string) $a->attendance_date?->toDateString(), 0, 7))
            ->filter(fn ($rows, string $m): bool => $m !== '');

        $earliestAttendanceMonth = $groupedByMonth->keys()->sort()->first();
        $createdMonth = $student->created_at?->format('Y-m');
        $startMonthKey = collect([$earliestAttendanceMonth, $createdMonth])
            ->filter()
            ->sort()
            ->first() ?? CarbonImmutable::now()->format('Y-m');

        $cursor = CarbonImmutable::parse($startMonthKey.'-01')->startOfMonth();
        $endMonth = CarbonImmutable::now()->startOfMonth();
        if ($cursor->greaterThan($endMonth)) {
            $cursor = $endMonth;
        }

        $tradingTrend = [];
        while ($cursor->lessThanOrEqualTo($endMonth)) {
            $monthKey = $cursor->format('Y-m');
            $rows = $groupedByMonth->get($monthKey, collect());
            $h = $rows->where('status.value', 'hadir')->count();
            $a = $rows->where('status.value', 'alfa')->count();
            $i = $rows->where('status.value', 'izin')->count();
            $t = $h + $a + $i;

            $tradingTrend[] = [
                'month' => $monthKey,
                'label' => $cursor->locale('id')->translatedFormat('M y'),
                'hadir' => $h,
                'alfa' => $a,
                'izin' => $i,
                'total' => $t,
                'hadir_percentage' => $t > 0 ? round(($h / $t) * 100, 1) : 0.0,
            ];

            $cursor = $cursor->addMonth();
        }

        return [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date?->toDateString(),
                'status' => $student->status->value,
                'status_label' => $student->status->label(),
                'photo_url' => $student->photo_path ? Storage::disk('public')->url($student->photo_path) : null,
                'address' => $student->address,
                'parent_name' => $student->parent_name,
                'guardian_phone' => $student->guardian_phone,
                'class_level' => $student->class_level,
                'dormitory' => $student->dormitory,
                'stifin' => $student->stifin,
                'promotion_status' => $student->promotion_status,
                'academic_group' => $student->currentAcademicGroup?->name,
                'level' => $student->currentLevel?->name,
                'groups' => $student->teachingGroups->map(fn ($group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'teacher' => $group->teacher?->name,
                    'academic_group' => $group->academicGroup?->name,
                ])->values()->all(),
            ],
            'summary' => $counts + ['total' => array_sum($counts)],
            'lifetimeSummary' => $lifetimeCounts + [
                'total' => $lifetimeTotal,
                'hadir_percentage' => $lifetimeTotal > 0 ? round(($lifetimeCounts['hadir'] / $lifetimeTotal) * 100, 1) : 0.0,
            ],
            'tradingTrend' => $tradingTrend,
            'calendar' => $calendar,
            'tests' => $tests,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:120'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'address' => ['nullable', 'string', 'max:500'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'class_level' => ['nullable', 'string', 'max:20'],
            'dormitory' => ['nullable', 'string', 'max:100'],
            'stifin' => ['nullable', Rule::in(['Ti', 'Te', 'Si', 'Se', 'Ii', 'Ie', 'Fi', 'Fe', 'In'])],
            'current_academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'current_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    private function storePhoto(Request $request): ?string
    {
        $file = $request->file('photo');

        return $file instanceof UploadedFile ? $file->store('photos/students', 'public') : null;
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
