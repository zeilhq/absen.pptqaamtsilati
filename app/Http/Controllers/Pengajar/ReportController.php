<?php

namespace App\Http\Controllers\Pengajar;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('shared/Reports', [
            'students' => Student::query()
                ->with(['teachingGroups.teacher', 'teachingGroups.academicGroup'])
                ->whereHas('teachingGroups', fn ($query) => $query->where('teaching_groups.teacher_id', $user->id))
                ->orderBy('name')
                ->get()
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->name,
                    'status' => $student->status->value,
                    'status_label' => $student->status->label(),
                    'groups' => $student->teachingGroups->map(fn ($group): array => [
                        'name' => $group->name,
                        'teacher' => $group->teacher?->name,
                        'academic_group' => $group->academicGroup?->name,
                    ])->values()->all(),
                ])->all(),
            'scopeLabel' => 'Santri kelompok pengajar Anda',
        ]);
    }
}
