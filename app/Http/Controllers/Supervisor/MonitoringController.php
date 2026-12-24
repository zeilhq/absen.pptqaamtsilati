<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\StudentAttendance;
use App\Models\SupervisorNote;
use App\Services\UnrecordedSessions;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function index(Request $request, UnrecordedSessions $unrecorded): Response
    {
        $user = $request->user();
        $role = $user?->role;

        $allowedAcademicIds = null;
        if ($role === UserRole::Akademik && $user) {
            $ledIds = $user->ledAcademicGroups()->pluck('id')->all();
            $allowedAcademicIds = $ledIds !== [] ? $ledIds : $user->academicGroupIds();
        }

        $dateString = is_string($request->query('date')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('date')) === 1
            ? CarbonImmutable::parse($request->query('date'))->toDateString()
            : now()->toDateString();
        $date = CarbonImmutable::parse($dateString);

        $alfaToday = StudentAttendance::query()
            ->with(['student', 'teachingGroup.teacher', 'teachingGroup.academicGroup', 'schedule', 'followedUpBy:id,name'])
            ->where('status', 'alfa')
            ->whereDate('attendance_date', $dateString)
            ->when(
                $allowedAcademicIds !== null,
                fn ($q) => $q->whereHas('teachingGroup', fn ($g) => $g->whereIn('academic_group_id', $allowedAcademicIds ?: [0])),
            )
            ->orderBy('is_followed_up')
            ->orderBy('id')
            ->get()
            ->map(fn (StudentAttendance $a): array => [
                'id' => $a->id,
                'student' => $a->student?->name,
                'nis' => $a->student?->nis,
                'teaching_group' => $a->teachingGroup?->name,
                'academic_group' => $a->teachingGroup?->academicGroup?->name,
                'teacher' => $a->teachingGroup?->teacher?->name,
                'time' => $a->schedule?->timeRange(),
                'notes' => $a->notes,
                'is_followed_up' => (bool) $a->is_followed_up,
                'follow_up_notes' => $a->follow_up_notes,
                'followed_up_by' => $a->followedUpBy?->name,
                'followed_up_at' => $a->followed_up_at?->toIso8601String(),
            ])->all();

        $unrecordedRows = $unrecorded->forDate($date, onlyPastGrace: true)
            ->when(
                $allowedAcademicIds !== null,
                fn ($collection) => $collection->filter(
                    fn (array $session): bool => in_array((int) $session['group']->academic_group_id, $allowedAcademicIds, true),
                ),
            )
            ->map(fn (array $session): array => [
                'teaching_group' => $session['group']->name,
                'teacher' => $session['teacher']->name,
                'schedule' => $session['schedule']->timeRange(),
                'is_custom' => $session['schedule']->is_custom,
                'students_count' => $session['students_count'],
            ])->values()->all();

        $notes = SupervisorNote::query()
            ->with('author:id,name')
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (SupervisorNote $note): array => [
                'id' => $note->id,
                'title' => $note->title,
                'content' => $note->content,
                'note_date' => $note->note_date?->toDateString(),
                'author' => $note->author?->name,
                'author_id' => $note->author_id,
                'created_at' => $note->created_at?->toIso8601String(),
            ])->all();

        $baseUrl = match ($role) {
            UserRole::Admin => '/admin/monitoring',
            UserRole::Akademik => '/akademik/monitoring',
            default => '/supervisor/monitoring',
        };

        $canManage = in_array($role, [UserRole::Admin, UserRole::Supervisor], true);

        return Inertia::render('supervisor/Monitoring', [
            'baseUrl' => $baseUrl,
            'canManage' => $canManage,
            'date' => $dateString,
            'dateLabel' => $date->locale('id')->translatedFormat('l, j F Y'),
            'alfaToday' => $alfaToday,
            'unrecorded' => $unrecordedRows,
            'notes' => $notes,
            'today' => now()->toDateString(),
        ]);
    }

    public function followUp(Request $request, StudentAttendance $studentAttendance): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user?->role, [UserRole::Admin, UserRole::Supervisor], true), 403);

        $data = $request->validate([
            'is_followed_up' => ['required', 'boolean'],
            'follow_up_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $isFollowedUp = (bool) $data['is_followed_up'];

        $studentAttendance->update([
            'is_followed_up' => $isFollowedUp,
            'follow_up_notes' => filled($data['follow_up_notes'] ?? null) ? trim((string) $data['follow_up_notes']) : null,
            'followed_up_by' => $isFollowedUp ? $user->id : null,
            'followed_up_at' => $isFollowedUp ? now() : null,
        ]);

        return back()->with(
            'success',
            $isFollowedUp
                ? 'Tindak lanjut santri alfa ditandai sudah ditindak.'
                : 'Status tindak lanjut dikembalikan menjadi belum ditindak.',
        );
    }

    public function storeNote(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user?->role, [UserRole::Admin, UserRole::Supervisor], true), 403);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:1000'],
            'note_date' => ['nullable', 'date'],
        ]);

        SupervisorNote::query()->create([
            'author_id' => $user->id,
            'note_date' => $data['note_date'] ?? now()->toDateString(),
            'title' => filled($data['title'] ?? null) ? trim((string) $data['title']) : null,
            'content' => trim($data['content']),
        ]);

        return back()->with('success', 'Catatan koordinasi berhasil ditambahkan.');
    }

    public function destroyNote(Request $request, SupervisorNote $note): RedirectResponse
    {
        abort_unless(in_array($request->user()?->role, [UserRole::Admin, UserRole::Supervisor], true), 403);

        $note->delete();

        return back()->with('success', 'Catatan koordinasi dihapus.');
    }
}
