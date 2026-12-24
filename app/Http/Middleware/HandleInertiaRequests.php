<?php

namespace App\Http\Middleware;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\AcademicGroup;
use App\Models\KbmHoliday;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\SupervisorNote;
use App\Models\TeacherAttendance;
use App\Models\TeacherSubstitution;
use App\Models\TeachingGroup;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'wa_number' => $user->wa_number,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'period' => fn () => Period::fromRequest($request)->toArray(),
            'academicGroups' => fn () => $user
                ? AcademicGroup::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'code'])
                    ->map(fn (AcademicGroup $group): array => [
                        'id' => $group->id,
                        'name' => $group->name,
                        'code' => $group->code,
                    ])
                    ->all()
                : [],
            'features' => [
                'whatsapp' => (bool) config('services.whatsapp.enabled'),
                'telegram' => (bool) config('services.telegram.enabled'),
                'ai' => (bool) config('services.ai.enabled'),
            ],
            'allowedMenuKeys' => fn () => $this->allowedMenuKeys($user),
            'notifications' => fn () => $this->notificationsFor($user),
            'hasActiveSubstitution' => fn () => $user && $user->role === UserRole::Supervisor
                ? TeacherSubstitution::query()
                    ->whereDate('substitution_date', now()->toDateString())
                    ->where('substitute_teacher_id', $user->id)
                    ->exists()
                : false,
            'hasTestInputAccess' => fn () => $user && $user->role === UserRole::Pengajar
                ? $user->testInputAcademicGroupIds() !== []
                : false,
            'hasTeachingSchedule' => fn () => $user && in_array($user->role, [UserRole::Supervisor, UserRole::Akademik], true)
                ? KbmSchedule::query()->where('teacher_id', $user->id)->exists()
                    || TeachingGroup::query()->where('teacher_id', $user->id)->exists()
                : false,
            'unhandledAlfaCount' => fn () => $user && in_array($user->role, [UserRole::Admin, UserRole::Supervisor, UserRole::Akademik], true)
                ? StudentAttendance::query()
                    ->where('status', 'alfa')
                    ->whereDate('attendance_date', now()->toDateString())
                    ->where('is_followed_up', false)
                    ->when($user->role === UserRole::Akademik, function ($query) use ($user): void {
                        $ledIds = $user->ledAcademicGroups()->pluck('id')->all();
                        $allowedIds = $ledIds !== [] ? $ledIds : $user->academicGroupIds();
                        $query->whereHas('teachingGroup', fn ($g) => $g->whereIn('academic_group_id', $allowedIds ?: [0]));
                    })
                    ->count()
                : 0,
            'todayKbmSchedules' => fn () => $user ? $this->todayKbmSchedules() : [],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function allowedMenuKeys($user): array
    {
        if (! $user || ! in_array($user->role->value, ['supervisor', 'akademik', 'pengajar'], true)) {
            return [];
        }

        $menus = [
            'supervisor' => [
                'supervisor-dashboard', 'supervisor-students', 'supervisor-teacher-attendance',
                'supervisor-student-attendance', 'supervisor-leave-requests', 'supervisor-holidays',
                'supervisor-substitutions', 'supervisor-groups', 'supervisor-tests',
                'supervisor-monitoring', 'supervisor-reports', 'supervisor-account',
            ],
            'akademik' => [
                'akademik-dashboard', 'akademik-students', 'akademik-student-attendance',
                'akademik-leave-requests', 'akademik-teacher-monitoring', 'akademik-teacher-attendance', 'akademik-student-monitoring',
                'akademik-monitoring', 'akademik-tests', 'akademik-promotions', 'akademik-reports',
                'akademik-account',
            ],
            'pengajar' => [
                'pengajar-dashboard', 'pengajar-students', 'pengajar-student-attendance',
                'pengajar-tests', 'pengajar-reports', 'pengajar-account',
            ],
        ];

        $rolePermissions = DB::table('role_menu_permissions')
            ->where('role', $user->role->value)
            ->pluck('allowed', 'menu_key');
        $userPermissions = DB::table('user_menu_permissions')
            ->where('user_id', $user->id)
            ->pluck('allowed', 'menu_key');

        return collect($menus[$user->role->value])->filter(function (string $key) use ($rolePermissions, $userPermissions): bool {
            if ($userPermissions->has($key)) {
                return (bool) $userPermissions[$key];
            }

            return $rolePermissions->has($key) ? (bool) $rolePermissions[$key] : true;
        })->values()->all();
    }

    /**
     * @return array<int, array{academic: string, label: string, start: string, end: string, is_holiday: bool, holiday_reason: string|null}>
     */
    private function todayKbmSchedules(): array
    {
        $today = now();
        $todayDate = $today->toDateString();
        $dayOfWeek = $today->dayOfWeekIso;

        $schedules = KbmSchedule::query()
            ->with('academicGroup:id,name')
            ->where('day_of_week', $dayOfWeek)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $holidays = KbmHoliday::query()
            ->with('schedule:id,academic_group_id,start_time,end_time')
            ->whereDate('holiday_date', $todayDate)
            ->get();

        $holidaysById = $holidays->keyBy('kbm_schedule_id');
        $holidaysBySlot = $holidays
            ->filter(fn (KbmHoliday $h): bool => $h->schedule !== null)
            ->keyBy(fn (KbmHoliday $h): string => ($h->schedule->academic_group_id ?? $h->academic_group_id ?? '0')
                .'|'.substr($h->schedule->start_time, 0, 5)
                .'-'.substr($h->schedule->end_time, 0, 5));

        $result = [];
        foreach ($schedules->groupBy('academic_group_id') as $groupSchedules) {
            $slots = $groupSchedules->groupBy(
                fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5),
            )->sortKeys();

            $idx = 0;
            foreach ($slots as $slotRows) {
                $idx++;
                /** @var KbmSchedule $first */
                $first = $slotRows->first();
                $slotKey = ($first->academic_group_id ?? '0')
                    .'|'.substr($first->start_time, 0, 5)
                    .'-'.substr($first->end_time, 0, 5);
                $holiday = $holidaysById->get($first->id) ?? $holidaysBySlot->get($slotKey);

                $result[] = [
                    'academic' => $first->academicGroup?->name ?? 'Akademik',
                    'label' => 'KBM '.$idx,
                    'start' => substr($first->start_time, 0, 5),
                    'end' => substr($first->end_time, 0, 5),
                    'is_holiday' => $holiday !== null,
                    'holiday_reason' => $holiday?->reason,
                ];
            }
        }

        usort($result, fn (array $a, array $b): int => strcmp($a['start'], $b['start']));

        return $result;
    }

    /**
     * @return array<int, array{key: string, title: string, description: string, count: int, href: string, tone: string}>
     */
    private function notificationsFor($user): array
    {
        if (! $user || ! in_array($user->role->value, ['admin', 'supervisor', 'akademik', 'pengajar'], true)) {
            return [];
        }

        $role = $user->role->value;
        $items = [];

        if ($role === 'pengajar') {
            $todaySubs = TeacherSubstitution::query()
                ->with(['originalTeacher:id,name', 'teachingGroup:id,name'])
                ->whereDate('substitution_date', now()->toDateString())
                ->where('substitute_teacher_id', $user->id)
                ->get();

            if ($todaySubs->isNotEmpty()) {
                $names = $todaySubs->pluck('originalTeacher.name')->filter()->unique()->implode(', ');
                $items[] = [
                    'key' => 'today_substitutions',
                    'title' => 'Tugas Pengajar Pengganti Hari Ini',
                    'description' => 'Menggantikan '.$names.' di Absensi Santri.',
                    'count' => $todaySubs->count(),
                    'href' => '/pengajar/student-attendance',
                    'tone' => 'izin',
                ];
            }
        } else {
            $pendingLeaves = TeacherAttendance::query()
                ->where('approval_status', ApprovalStatus::Pending)
                ->count();

            if ($pendingLeaves > 0) {
                $items[] = [
                    'key' => 'pending_leaves',
                    'title' => 'Izin Pengajar Menunggu ACC',
                    'description' => "{$pendingLeaves} pengajuan izin perlu keputusan.",
                    'count' => $pendingLeaves,
                    'href' => match ($role) {
                        'supervisor' => '/supervisor/leave-requests',
                        'akademik' => '/akademik/leave-requests',
                        default => '/admin/attendance/pengajar',
                    },
                    'tone' => 'izin',
                ];
            }
        }

        $today = now()->toDateString();
        $todayStudentAlfaQuery = StudentAttendance::query()
            ->where('status', 'alfa')
            ->whereDate('attendance_date', $today);

        if ($role === 'pengajar') {
            $teacherGroupIds = $user->teachingGroups()->pluck('teaching_groups.id')->all();
            $todayStudentAlfaQuery->whereIn('teaching_group_id', $teacherGroupIds ?: [0]);
        } elseif ($role === 'akademik') {
            $ledIds = $user->ledAcademicGroups()->pluck('id')->all();
            $allowedIds = $ledIds !== [] ? $ledIds : $user->academicGroupIds();
            $todayStudentAlfaQuery->whereHas(
                'teachingGroup',
                fn ($query) => $query->whereIn('academic_group_id', $allowedIds ?: [0]),
            );
        }

        $todayStudentAlfa = $todayStudentAlfaQuery->distinct('student_id')->count('student_id');
        $todayTeacherAlfa = TeacherAttendance::query()
            ->where('status', 'alfa')
            ->whereDate('attendance_date', $today)
            ->when(
                in_array($role, ['supervisor', 'akademik'], true),
                fn ($query) => $query->whereIn(
                    'teacher_id',
                    $role === 'akademik'
                        ? $this->academicTeacherIds($user)
                        : User::query()->whereIn('role', [UserRole::Pengajar, UserRole::Supervisor, UserRole::Akademik])->pluck('id')->all(),
                ),
            )
            ->distinct('teacher_id')
            ->count('teacher_id');

        if ($todayStudentAlfa > 0 || $todayTeacherAlfa > 0) {
            $items[] = [
                'key' => 'today_alfa_summary',
                'title' => 'Alfa Hari Ini',
                'description' => "{$todayStudentAlfa} anak alfa · {$todayTeacherAlfa} pengajar alfa.",
                'count' => $todayStudentAlfa + $todayTeacherAlfa,
                'href' => match ($role) {
                    'supervisor' => '/supervisor/monitoring',
                    'akademik' => '/akademik/monitoring',
                    'pengajar' => '/pengajar/student-attendance',
                    default => '/admin/students',
                },
                'tone' => 'alfa',
            ];
        }

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $alfaStudentsQuery = StudentAttendance::query()
            ->where('status', 'alfa')
            ->whereBetween('attendance_date', [$monthStart, $monthEnd]);

        if ($role === 'pengajar') {
            $teacherGroupIds = $user->teachingGroups()->pluck('teaching_groups.id')->all();
            $alfaStudentsQuery->whereIn('teaching_group_id', $teacherGroupIds ?: [0]);
        }

        $alfaStudents = $alfaStudentsQuery
            ->select('student_id')
            ->groupBy('student_id')
            ->havingRaw('count(*) >= 3')
            ->get()
            ->count();

        if ($alfaStudents > 0) {
            $items[] = [
                'key' => 'alfa_students',
                'title' => 'Santri Sering Alfa (min. 3×)',
                'description' => "{$alfaStudents} santri perlu pemantauan bulan ini.",
                'count' => $alfaStudents,
                'href' => match ($role) {
                    'supervisor' => '/supervisor/monitoring',
                    'akademik' => '/akademik/reports',
                    'pengajar' => '/pengajar/reports',
                    default => '/admin/students',
                },
                'tone' => 'alfa',
            ];
        }

        $todayHolidays = KbmHoliday::query()
            ->with('academicGroup:id,name')
            ->whereDate('holiday_date', now()->toDateString())
            ->get();

        if ($todayHolidays->isNotEmpty()) {
            $reasons = $todayHolidays->pluck('reason')->filter()->unique()->implode(', ');
            $academics = $todayHolidays->pluck('academicGroup.name')->filter()->unique()->implode(', ');
            $items[] = [
                'key' => 'today_holidays',
                'title' => 'KBM Libur Hari Ini',
                'description' => 'KBM libur karena '.$reasons.($academics !== '' ? " ({$academics})" : ''),
                'count' => $todayHolidays->count(),
                'href' => match ($role) {
                    'supervisor' => '/supervisor/holidays',
                    'akademik' => '/akademik/student-attendance',
                    'pengajar' => '/pengajar/student-attendance',
                    default => '/admin/attendance?tab=libur',
                },
                'tone' => 'izin',
            ];
        }

        $recentNotes = SupervisorNote::query()
            ->with('author:id,name')
            ->whereDate('note_date', '>=', now()->subDays(7)->toDateString())
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        foreach ($recentNotes as $note) {
            $items[] = [
                'key' => 'supervisor_note_'.$note->id,
                'title' => $note->title ?: 'Catatan Koordinasi',
                'description' => Str::limit($note->content, 80),
                'count' => 1,
                'href' => $user->role->value === 'supervisor' ? '/supervisor/monitoring' : null,
                'tone' => 'neutral',
                'modal' => [
                    'title' => $note->title ?: 'Catatan Koordinasi',
                    'author' => $note->author?->name ?? 'Supervisor',
                    'date' => $note->note_date?->locale('id')->translatedFormat('l, j F Y') ?? '',
                    'content' => $note->content,
                ],
            ];
        }

        return $items;
    }
}
