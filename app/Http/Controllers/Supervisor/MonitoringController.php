<?php

namespace App\Http\Controllers\Supervisor;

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
        $dateString = is_string($request->query('date')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('date')) === 1
            ? CarbonImmutable::parse($request->query('date'))->toDateString()
            : now()->toDateString();
        $date = CarbonImmutable::parse($dateString);

        $alfaToday = StudentAttendance::query()
            ->with(['student', 'teachingGroup.teacher', 'schedule'])
            ->where('status', 'alfa')
            ->whereDate('attendance_date', $dateString)
            ->orderBy('id')
            ->get()
            ->map(fn (StudentAttendance $a): array => [
                'id' => $a->id,
                'student' => $a->student?->name,
                'nis' => $a->student?->nis,
                'teaching_group' => $a->teachingGroup?->name,
                'teacher' => $a->teachingGroup?->teacher?->name,
                'time' => $a->schedule?->timeRange(),
                'notes' => $a->notes,
            ])->all();

        $unrecordedRows = $unrecorded->forDate($date)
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

        return Inertia::render('supervisor/Monitoring', [
            'date' => $dateString,
            'dateLabel' => $date->locale('id')->translatedFormat('l, j F Y'),
            'alfaToday' => $alfaToday,
            'unrecorded' => $unrecordedRows,
            'notes' => $notes,
            'today' => now()->toDateString(),
        ]);
    }

    public function storeNote(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:1000'],
            'note_date' => ['nullable', 'date'],
        ]);

        SupervisorNote::query()->create([
            'author_id' => $request->user()->id,
            'note_date' => $data['note_date'] ?? now()->toDateString(),
            'title' => filled($data['title'] ?? null) ? trim((string) $data['title']) : null,
            'content' => trim($data['content']),
        ]);

        return back()->with('success', 'Catatan koordinasi berhasil ditambahkan.');
    }

    public function destroyNote(SupervisorNote $note): RedirectResponse
    {
        $note->delete();

        return back()->with('success', 'Catatan koordinasi dihapus.');
    }
}
