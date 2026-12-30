<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\RecapReportBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $academicGroups = AcademicGroup::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $isSupervisorScope = $request->query('scope') === 'supervisor';
        $filters = $this->filters($request);
        if ($isSupervisorScope) {
            $filters['academic_group_id'] = null;
        } elseif (! $filters['academic_group_id']) {
            $filters['academic_group_id'] = $academicGroups->first()?->id;
        }
        $academicFilter = $filters['academic_group_id'];

        return Inertia::render('admin/Reports', [
            'scope' => $isSupervisorScope ? 'supervisor' : 'academic',
            'reportTypes' => collect(RecapReportBuilder::TYPES)
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'filters' => $filters,
            'options' => [
                'students' => Student::query()
                    ->when($academicFilter, fn ($q) => $q->where('current_academic_group_id', $academicFilter))
                    ->orderBy('name')
                    ->get(['id', 'nis', 'name'])
                    ->map(fn (Student $s): array => ['id' => $s->id, 'label' => $s->name.' ('.$s->nis.')'])
                    ->all(),
                'academicGroups' => $academicGroups->all(),
                'teachingGroups' => TeachingGroup::query()
                    ->with('academicGroup:id,name')
                    ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
                    ->orderBy('name')
                    ->get()
                    ->map(fn (TeachingGroup $g): array => [
                        'id' => $g->id,
                        'label' => $g->name.($g->academicGroup ? ' — '.$g->academicGroup->name : ''),
                    ])
                    ->all(),
                'teachers' => User::query()
                    ->where('role', 'pengajar')
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn (User $u): array => ['id' => $u->id, 'label' => $u->name])
                    ->all(),
            ],
        ]);
    }

    public function recapPdf(Request $request, RecapReportBuilder $builder): SymfonyResponse
    {
        $filters = $this->filters($request);
        $data = $builder->build($filters);
        $preview = $request->boolean('preview');

        $pdf = Pdf::loadView('pdf.recap-report', $data)
            ->setPaper('a4')
            ->output();

        $filename = 'laporan-'.implode('-', [
            $filters['type'],
            $filters['start_date'],
            $filters['end_date'],
        ]).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($preview ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function recapData(Request $request, RecapReportBuilder $builder): JsonResponse
    {
        $filters = $this->filters($request);

        return response()->json($builder->build($filters));
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $type = (string) $request->query('type', 'santri');

        if (! array_key_exists($type, RecapReportBuilder::TYPES)) {
            $type = 'santri';
        }

        $start = $this->date($request->query('start_date')) ?? CarbonImmutable::now()->startOfMonth()->toDateString();
        $end = $this->date($request->query('end_date')) ?? CarbonImmutable::now()->toDateString();

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        return [
            'type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'student_id' => $request->integer('student_id') ?: null,
            'academic_group_id' => $request->integer('academic_group_id') ?: null,
            'teaching_group_id' => $request->integer('teaching_group_id') ?: null,
            'teacher_id' => $request->integer('teacher_id') ?: null,
            'include_notes' => $request->boolean('include_notes'),
            'include_absence_notes' => $request->boolean('include_absence_notes'),
            'include_leave_notes' => $request->boolean('include_leave_notes'),
            'include_tests' => $request->boolean('include_tests'),
            'include_promotions' => $request->boolean('include_promotions'),
        ];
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
