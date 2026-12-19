<?php

namespace App\Http\Controllers\Reports;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentReportBuilder;
use App\Services\Telegram\TelegramNotifier;
use App\Support\Period;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StudentReportController extends Controller
{
    public function __construct(
        private StudentReportBuilder $builder,
        private TelegramNotifier $telegram,
    ) {}

    public function pdf(Request $request, Student $student): SymfonyResponse
    {
        $user = $request->user();

        abort_unless($this->canAccess($user, $student), 403);

        $period = Period::fromRequest($request);
        $preview = $request->boolean('preview');
        $data = $this->builder->build($student, $period);

        $pdf = Pdf::loadView('pdf.student-report', $data)
            ->setPaper('a4')
            ->output();

        $suffix = $period->isYearly() ? (string) $period->year : sprintf('%04d-%02d', $period->year, $period->month);
        $filename = 'laporan-'.Str::slug($student->nis.'-'.$student->name.'-'.$suffix).'.pdf';

        if (! $preview) {
            $this->telegram->reportExported($student, $period, $user);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($preview ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function canAccess(User $user, Student $student): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Pengajar) {
            return $student->teachingGroups()->where('teaching_groups.teacher_id', $user->id)->exists();
        }

        if ($user->role === UserRole::Akademik) {
            $groupIds = $user->academicGroups()->pluck('academic_groups.id')->all();

            if ($groupIds === []) {
                return true;
            }

            return $student->teachingGroups()->whereIn('teaching_groups.academic_group_id', $groupIds)->exists();
        }

        return false;
    }
}
