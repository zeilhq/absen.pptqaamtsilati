<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\TeachingGroup;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    /**
     * @var array<int, array{key: string, label: string, role: string}>
     */
    public const CHECKLIST = [
        ['key' => 'admin_administration', 'label' => 'Administrasi & data santri lengkap', 'role' => 'admin'],
        ['key' => 'admin_tests', 'label' => 'Riwayat hasil tes akademik lengkap', 'role' => 'admin'],
        ['key' => 'leader_reading', 'label' => 'Verifikasi bacaan oleh Ketua Akademik', 'role' => 'leader'],
        ['key' => 'leader_readiness', 'label' => 'Kesiapan mengikuti program akademik tujuan', 'role' => 'leader'],
    ];

    public function __construct(private TelegramNotifier $telegram) {}

    public function index(Request $request): Response
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $academicFilter = $request->integer('academic_group_id') ?: null;
        $user = $request->user();
        $academics = AcademicGroup::query()->with('leader:id,name')->withCount('currentStudents')->orderBy('sort_order')->orderBy('name')->get();
        $academicFilter = $request->integer('academic_group_id') ?: ($academics->first()?->id);
        $ledAcademicIds = $user->isAdmin() ? null : $user->ledAcademicGroups()->pluck('id')->all();

        $students = Student::query()
            ->with(['currentAcademicGroup:id,name,code', 'currentLevel:id,name', 'promotions' => fn ($q) => $q->where('year', $year)])
            ->when($ledAcademicIds !== null, fn ($q) => $q->whereIn('current_academic_group_id', $ledAcademicIds ?: [0]))
            ->when($academicFilter, fn ($q) => $q->where('current_academic_group_id', $academicFilter))
            ->orderBy('name')
            ->get()
            ->map(function (Student $student) use ($academics, $user): ?array {
                $from = $student->currentAcademicGroup;
                $destination = $this->destinationFor($from, $academics);
                $record = $student->promotions->first();

                if (! $destination || ! $record || $student->promotion_status === 'promoted') {
                    return null;
                }

                $checklist = $this->mergeChecklist($record->checklist, $from);
                $ready = collect($checklist)->every(fn (array $item): bool => $item['checked']);

                return [
                    'student_id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->name,
                    'from_academic_group' => $from?->name,
                    'from_academic_group_id' => $from?->id,
                    'level' => $student->currentLevel?->name,
                    'to_academic_group' => $destination->name,
                    'to_academic_group_id' => $destination->id,
                    'destination_leader' => $destination->leader?->name,
                    'checklist' => array_map(fn (array $item): array => $item + [
                        'editable' => $user->isAdmin() ? $item['role'] === 'admin' : $item['role'] === 'leader',
                    ], $checklist),
                    'ready' => $ready,
                    'promoted_at' => $record?->promoted_at?->toIso8601String(),
                    'admin_checked_at' => $record?->admin_checked_at?->toIso8601String(),
                    'leader_checked_at' => $record?->leader_checked_at?->toIso8601String(),
                    'notes' => $record?->notes,
                    'notified_at' => $record?->notified_at?->toIso8601String(),
                ];
            })
            ->filter()
            ->values()
            ->all();

        $promoted = StudentPromotion::query()
            ->with(['student:id,nis,name', 'fromAcademicGroup:id,name', 'toAcademicGroup:id,name', 'leader:id,name', 'admin:id,name'])
            ->where('year', $year)
            ->whereNotNull('promoted_at')
            ->when($academicFilter, fn ($q) => $q->where('from_academic_group_id', $academicFilter))
            ->orderByDesc('promoted_at')
            ->get()
            ->map(fn (StudentPromotion $p): array => [
                'id' => $p->id,
                'student' => $p->student?->name,
                'nis' => $p->student?->nis,
                'from' => $p->fromAcademicGroup?->name,
                'to' => $p->toAcademicGroup?->name,
                'promoted_at' => $p->promoted_at?->toIso8601String(),
                'admin' => $p->admin?->name,
                'leader' => $p->leader?->name,
                'notified_at' => $p->notified_at?->toIso8601String(),
            ])->all();

        $candidateIds = collect($students)->pluck('student_id')->all();

        $addableByAcademic = Student::query()
            ->with(['currentAcademicGroup:id,name', 'teachingGroups:id,name'])
            ->when($ledAcademicIds !== null, fn ($q) => $q->whereIn('current_academic_group_id', $ledAcademicIds ?: [0]))
            ->when($academicFilter, fn ($q) => $q->where('current_academic_group_id', $academicFilter))
            ->where('promotion_status', '!=', 'promoted')
            ->orderBy('name')
            ->get()
            ->map(fn (Student $student): array => [
                'student_id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'dormitory' => $student->dormitory ?: ($student->currentAcademicGroup?->name ?? 'Tanpa Asrama'),
                'academic_group_id' => $student->current_academic_group_id,
                'academic_group' => $student->currentAcademicGroup?->name,
                'groups' => $student->teachingGroups->pluck('name')->values()->all(),
                'is_candidate' => in_array($student->id, $candidateIds, true),
            ])
            ->values()
            ->all();

        $teacherGroups = TeachingGroup::query()
            ->with([
                'teacher:id,name',
                'teachers:id,name',
                'students' => fn ($q) => $q->where('promotion_status', '!=', 'promoted')->orderBy('name'),
            ])
            ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
            ->when($ledAcademicIds !== null, fn ($q) => $q->whereIn('academic_group_id', $ledAcademicIds ?: [0]))
            ->orderBy('name')
            ->get()
            ->map(function (TeachingGroup $group) use ($candidateIds): array {
                $teacherNames = $group->teachers->pluck('name')->filter()->values()->all();
                if ($teacherNames === [] && $group->teacher?->name) {
                    $teacherNames = [$group->teacher->name];
                }

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'teacher_name' => $teacherNames !== [] ? implode(', ', $teacherNames) : $group->name,
                    'students' => $group->students->map(fn (Student $student): array => [
                        'student_id' => $student->id,
                        'nis' => $student->nis,
                        'name' => $student->name,
                        'is_candidate' => in_array($student->id, $candidateIds, true),
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('admin/Promotions', [
            'year' => $year,
            'selectedAcademicId' => $academicFilter,
            'scope' => $user->isAdmin() ? 'admin' : 'akademik',
            'students' => $students,
            'addableStudents' => $addableByAcademic,
            'teacherGroups' => $teacherGroups,
            'promoted' => $promoted,
            'academicStats' => $academics->map(fn (AcademicGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'students' => $group->current_students_count,
                'leader' => $group->leader?->name,
            ])->all(),
            'yearlyStats' => [
                'year' => $year,
                'candidates' => count($students),
                'ready' => collect($students)->where('ready', true)->count(),
                'promoted' => count($promoted),
            ],
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $data = $request->validate([
            'checklist' => ['present', 'array'],
            'checklist.*.key' => ['required', 'string'],
            'checklist.*.checked' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();

        if ($student->promotion_status === 'promoted') {
            return back()->with('error', 'Santri sudah dipindahkan ke akademik tujuan.');
        }

        if (! $user->isAdmin() && ! $user->ledAcademicGroups()->whereKey($student->current_academic_group_id)->exists()) {
            abort(403);
        }

        $academics = AcademicGroup::query()->with('leader:id,name')->get();
        $destination = $this->destinationFor($student->currentAcademicGroup, $academics);

        abort_unless($destination !== null, 422, 'Santri tidak memiliki akademik tujuan.');

        $record = StudentPromotion::query()->firstOrNew([
            'student_id' => $student->id,
            'year' => $year,
        ]);

        $current = $this->mergeChecklist($record->checklist, $student->currentAcademicGroup);
        $incoming = collect($data['checklist'])->mapWithKeys(fn (array $item): array => [$item['key'] => (bool) $item['checked']])->all();

        $updated = [];
        foreach ($current as $item) {
            $allowed = $user->isAdmin() ? $item['role'] === 'admin' : $item['role'] === 'leader';
            $updated[] = [
                ...$item,
                'checked' => $allowed && array_key_exists($item['key'], $incoming) ? $incoming[$item['key']] : $item['checked'],
            ];
        }

        $record->fill([
            'from_academic_group_id' => $student->current_academic_group_id,
            'to_academic_group_id' => $destination->id,
            'status' => 'draft',
            'checklist' => $updated,
            'notes' => $data['notes'] ?? $record->notes,
        ]);

        if ($user->isAdmin()) {
            $record->admin_by = $user->id;
            $record->admin_checked_at = now();
        } else {
            $record->leader_by = $user->id;
            $record->leader_checked_at = now();
        }

        $record->save();

        $ready = collect($updated)->every(fn (array $item): bool => $item['checked']);
        $student->update(['promotion_status' => $ready ? 'ready' : 'normal']);

        return back()->with('success', $ready ? 'Checklist lengkap. Santri siap dinaikkan tingkat.' : 'Checklist kesiapan disimpan.');
    }

    public function promote(Request $request, Student $student): RedirectResponse
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $academics = AcademicGroup::query()->with('leader:id,name')->get();
        $from = $student->currentAcademicGroup;
        $destination = $this->destinationFor($from, $academics);

        if ($student->promotion_status === 'promoted') {
            return back()->with('error', 'Santri sudah dipindahkan ke akademik tujuan.');
        }

        if (! $destination) {
            return back()->with('error', 'Santri tidak memiliki akademik tujuan.');
        }

        $record = StudentPromotion::query()
            ->where('student_id', $student->id)
            ->where('year', $year)
            ->first();

        $checklist = $this->mergeChecklist($record?->checklist, $from);

        if (! $record || ! collect($checklist)->every(fn (array $item): bool => $item['checked'])) {
            return back()->with('error', 'Checklist kesiapan belum lengkap (Admin & Ketua Akademik).');
        }

        DB::transaction(function () use ($student, $record, $destination, $from): void {
            $firstLevelId = $destination->levels()->orderBy('order')->value('id');

            foreach ($student->teachingGroups as $group) {
                if ($group->academic_group_id !== $destination->id) {
                    $student->teachingGroups()->detach($group->id);
                }
            }

            $student->update([
                'current_academic_group_id' => $destination->id,
                'current_level_id' => $firstLevelId,
                'promotion_status' => 'promoted',
            ]);

            $record->update([
                'from_academic_group_id' => $from?->id,
                'to_academic_group_id' => $destination->id,
                'status' => 'promoted',
                'promoted_at' => now(),
                'notified_at' => now(),
            ]);
        });

        $record->refresh()->load(['student', 'fromAcademicGroup', 'toAcademicGroup', 'toAcademicGroup.leader']);
        $this->telegram->promotionNotified($record);

        return back()->with('success', "{$student->name} dipindahkan ke {$destination->name} dan Ketua Akademik tujuan telah diberi tahu.");
    }

    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $user = $request->user();

        if ($student->promotion_status === 'promoted') {
            return back()->with('error', 'Santri sudah dipindahkan sehingga tidak dapat dihapus dari daftar kandidat.');
        }

        if (! $user->isAdmin() && ! $user->ledAcademicGroups()->whereKey($student->current_academic_group_id)->exists()) {
            abort(403);
        }

        StudentPromotion::query()
            ->where('student_id', $student->id)
            ->where('year', $year)
            ->whereNull('promoted_at')
            ->delete();

        $student->update(['promotion_status' => 'normal']);

        return back()->with('success', "{$student->name} dihapus dari daftar kandidat kenaikan tingkat.");
    }

    /**
     * @param  array<int, array{key: string, label: string, role: string, checked?: bool}>|null  $stored
     * @return array<int, array{key: string, label: string, role: string, checked: bool}>
     */
    private function mergeChecklist(?array $stored, ?AcademicGroup $academic = null): array
    {
        $byKey = collect($stored ?? [])->keyBy('key');
        $template = $academic?->promotion_requirements;
        if (! is_array($template) || $template === []) {
            $template = self::CHECKLIST;
        }

        return array_map(fn (array $item): array => [
            'key' => (string) $item['key'],
            'label' => (string) $item['label'],
            'role' => ($item['role'] ?? 'admin') === 'leader' ? 'leader' : 'admin',
            'checked' => (bool) ($byKey->get($item['key'])['checked'] ?? false),
        ], $template);
    }

    /**
     * @param  Collection<int, AcademicGroup>  $academics
     */
    private function destinationFor(?AcademicGroup $from, $academics): ?AcademicGroup
    {
        if (! $from) {
            return null;
        }

        $key = strtolower((string) ($from->code ?: $from->name));
        $nextCode = match (true) {
            str_contains($key, 'yanbu') => 'amtsilati',
            str_contains($key, 'amtsilati') => 'taqiyyah',
            str_contains($key, 'taqiyyah') || str_contains($key, 'taqiy') => 'quran',
            default => null,
        };

        if (! $nextCode) {
            return null;
        }

        return $academics->first(fn (AcademicGroup $group): bool => strtolower((string) $group->code) === $nextCode)
            ?? $academics->first(function (AcademicGroup $group) use ($nextCode): bool {
                $name = strtolower($group->name);

                return match ($nextCode) {
                    'amtsilati' => str_contains($name, 'amtsilati'),
                    'taqiyyah' => str_contains($name, 'taqiyyah') || str_contains($name, 'taqiy'),
                    'quran' => str_contains($name, 'qur') || str_contains($name, 'quran'),
                    default => false,
                };
            });
    }
}
