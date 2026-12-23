<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\Student;
use App\Models\StudentTest;
use App\Models\TeachingGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TestController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user?->role;

        $allowedAcademicIds = null;
        if ($role === UserRole::Akademik && $user) {
            $ledIds = $user->ledAcademicGroups()->pluck('id')->all();
            $allowedAcademicIds = $ledIds !== [] ? $ledIds : $user->academicGroupIds();
        } elseif ($role === UserRole::Pengajar && $user) {
            $allowedAcademicIds = $user->testInputAcademicGroupIds();
            abort_if($allowedAcademicIds === [], 403, 'Anda belum diizinkan untuk menginput hasil tes.');
        }

        $academics = AcademicGroup::query()
            ->when($allowedAcademicIds !== null, fn ($q) => $q->whereIn('id', $allowedAcademicIds ?: [0]))
            ->with('levels')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $academicFilter = $request->integer('academic_group_id') ?: ($academics->first()?->id);
        if ($allowedAcademicIds !== null && $academicFilter && ! in_array($academicFilter, $allowedAcademicIds, true)) {
            $academicFilter = $academics->first()?->id;
        }
        $groupFilter = $request->integer('teaching_group_id') ?: null;

        $stats = StudentTest::query()
            ->whereNotNull('academic_group_id')
            ->selectRaw('academic_group_id, result, count(*) as total')
            ->groupBy('academic_group_id', 'result')
            ->get()
            ->groupBy('academic_group_id');

        $testsByStudent = StudentTest::query()
            ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
            ->orderByDesc('test_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy('student_id');

        $groups = TeachingGroup::query()
            ->with([
                'academicGroup:id,name',
                'teacher:id,name',
                'teachers:id,name',
                'students' => fn ($q) => $q->orderBy('name'),
            ])
            ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
            ->orderBy('name')
            ->get();

        $baseUrl = match ($role) {
            UserRole::Supervisor => '/supervisor/tests',
            UserRole::Akademik => '/akademik/tests',
            UserRole::Pengajar => '/pengajar/tests',
            default => '/admin/tests',
        };

        return Inertia::render('admin/Tests', [
            'baseUrl' => $baseUrl,
            'canDelete' => in_array($role, [UserRole::Admin, UserRole::Supervisor, UserRole::Akademik], true),
            'academics' => $academics->map(fn (AcademicGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'code' => $group->code,
                'levels' => $group->levels->map(fn (AcademicLevel $level): array => [
                    'id' => $level->id,
                    'name' => $level->name,
                ])->all(),
                'stats' => [
                    'lulus' => (int) ($stats->get($group->id)?->firstWhere('result', 'lulus')?->total ?? 0),
                    'gagal' => (int) ($stats->get($group->id)?->firstWhere('result', 'gagal')?->total ?? 0),
                    'her' => (int) ($stats->get($group->id)?->firstWhere('result', 'her')?->total ?? 0),
                ],
            ])->all(),
            'groups' => $groups->map(function (TeachingGroup $group) use ($testsByStudent): array {
                $teacherNames = $group->teachers->pluck('name')->filter()->values()->all();
                if ($teacherNames === [] && $group->teacher?->name) {
                    $teacherNames = [$group->teacher->name];
                }

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'teacher_name' => $teacherNames !== [] ? implode(', ', $teacherNames) : $group->name,
                    'academic_group_id' => $group->academic_group_id,
                    'academic_group' => $group->academicGroup?->name,
                    'students' => $group->students->map(function (Student $student) use ($testsByStudent): array {
                        $studentTests = $testsByStudent->get($student->id, collect());
                        $latest = $studentTests->first();

                        return [
                            'id' => $student->id,
                            'nis' => $student->nis,
                            'name' => $student->name,
                            'latest_test' => $latest ? [
                                'id' => $latest->id,
                                'result' => $latest->result,
                                'result_label' => $latest->resultLabel(),
                                'test_date' => $latest->test_date?->toDateString(),
                                'attempt_number' => $latest->attempt_number,
                            ] : null,
                            'tests' => $studentTests->map(fn (StudentTest $test): array => [
                                'id' => $test->id,
                                'test_name' => $test->test_name,
                                'result' => $test->result,
                                'result_label' => $test->resultLabel(),
                                'attempt_number' => $test->attempt_number,
                                'notes' => $test->notes,
                                'test_date' => $test->test_date?->toDateString(),
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })->all(),
            'students' => Student::query()
                ->orderBy('name')
                ->get(['id', 'nis', 'name', 'current_academic_group_id'])
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->name,
                    'current_academic_group_id' => $student->current_academic_group_id,
                ])->all(),
            'tests' => StudentTest::query()
                ->with(['student:id,nis,name', 'academicGroup:id,name', 'level:id,name', 'teachingGroup:id,name'])
                ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
                ->when($groupFilter, fn ($q) => $q->where('teaching_group_id', $groupFilter))
                ->orderByDesc('test_date')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(fn (StudentTest $test): array => [
                    'id' => $test->id,
                    'student_id' => $test->student_id,
                    'student' => $test->student ? ['id' => $test->student->id, 'nis' => $test->student->nis, 'name' => $test->student->name] : null,
                    'academic_group_id' => $test->academic_group_id,
                    'academic_group' => $test->academicGroup?->name,
                    'academic_level_id' => $test->academic_level_id,
                    'level' => $test->level?->name,
                    'teaching_group_id' => $test->teaching_group_id,
                    'teaching_group' => $test->teachingGroup?->name,
                    'test_name' => $test->test_name,
                    'stage' => $test->stage,
                    'score' => $test->score,
                    'result' => $test->result,
                    'result_label' => $test->resultLabel(),
                    'attempt_number' => $test->attempt_number,
                    'notes' => $test->notes,
                    'test_date' => $test->test_date?->toDateString(),
                ])->all(),
            'filters' => [
                'academic_group_id' => $academicFilter,
                'teaching_group_id' => $groupFilter,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_group_id' => ['required', 'integer', 'exists:academic_groups,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'teaching_group_id' => ['nullable', 'integer', 'exists:teaching_groups,id'],
            'test_name' => ['required', 'string', 'max:120'],
            'stage' => ['nullable', 'string', 'max:100'],
            'score' => ['nullable', 'string', 'max:30'],
            'result' => ['required', 'in:lulus,gagal,her'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'test_date' => ['required', 'date'],
        ]);

        $user = $request->user();
        if ($user?->role === UserRole::Pengajar) {
            $allowedIds = $user->testInputAcademicGroupIds();
            abort_unless(in_array((int) $data['academic_group_id'], $allowedIds, true), 403, 'Anda tidak diizinkan menginput tes di akademik ini.');
        } elseif ($user?->role === UserRole::Akademik) {
            $ledIds = $user->ledAcademicGroups()->pluck('id')->all();
            $allowedIds = $ledIds !== [] ? $ledIds : $user->academicGroupIds();
            abort_unless(in_array((int) $data['academic_group_id'], $allowedIds, true), 403, 'Akademik ini di luar kewenangan Anda.');
        }

        $attempt = (int) StudentTest::query()
            ->where('student_id', $data['student_id'])
            ->where('test_name', $data['test_name'])
            ->max('attempt_number');

        StudentTest::query()->create([
            ...$data,
            'attempt_number' => $attempt + 1,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Hasil tes berhasil disimpan'.($attempt > 0 ? ' sebagai Tes ke-'.($attempt + 1) : '').'.');
    }

    public function destroy(Request $request, StudentTest $test): RedirectResponse
    {
        $user = $request->user();
        abort_if($user?->role === UserRole::Pengajar, 403, 'Hanya Admin, Supervisor, atau Ketua Akademik yang dapat menghapus hasil tes.');

        if ($user?->role === UserRole::Akademik) {
            $ledIds = $user->ledAcademicGroups()->pluck('id')->all();
            $allowedIds = $ledIds !== [] ? $ledIds : $user->academicGroupIds();
            abort_unless(in_array((int) $test->academic_group_id, $allowedIds, true), 403);
        }

        $test->delete();

        return back()->with('success', 'Data tes berhasil dihapus.');
    }
}
