<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ResultResource;
use App\Models\ClassArm;
use App\Models\Result;
use App\Models\Student;
use App\Services\GradingService;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResultController extends Controller
{
    public function __construct(private ResultService $results, private GradingService $grading) {}

    /** The score sheet for one class+subject+term. */
    public function index(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer'],
        ]);
        $this->ensureCanTeach($request, (int) $data['subject_id'], (int) $data['class_arm_id']);

        $rows = Result::with('student:id,name,reg_number')
            ->where('class_arm_id', $data['class_arm_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('term_id', $data['term_id'])
            ->get();

        return ResultResource::collection($rows);
    }

    /** Bulk save scores (draft). */
    public function bulkUpsert(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id'   => ['required', 'integer'],
            'term_id'      => ['required', 'integer'],
            'scores'       => ['required', 'array', 'min:1'],
            'scores.*.student_id' => ['required', 'integer'],
            'scores.*.ca1'  => ['required', 'integer', 'min:0', 'max:20'],
            'scores.*.ca2'  => ['required', 'integer', 'min:0', 'max:20'],
            'scores.*.exam' => ['required', 'integer', 'min:0', 'max:60'],
        ]);

        // Teachers can only enter results for open terms.
        // School admins can always save (to fix mistakes on closed terms).
        if ($request->user()->isTeacher()) {
            $term = \App\Models\Term::find($data['term_id']);
            abort_unless(
                $term && $term->is_open,
                403,
                'This term is closed. The school admin must open it before results can be entered.'
            );
        }

        $this->ensureCanTeach($request, (int) $data['subject_id'], (int) $data['class_arm_id']);

        $this->results->upsertScores(
            $request->user()->school_id,
            (int) $data['class_arm_id'],
            (int) $data['subject_id'],
            (int) $data['term_id'],
            $request->user()->id,
            $data['scores']
        );

        return response()->json(['data' => ['message' => 'Scores saved.']]);
    }

    /** Submit for approval — computes grades + positions and locks the sheet. */
    public function submit(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer'],
        ]);
        $this->ensureCanTeach($request, (int) $data['subject_id'], (int) $data['class_arm_id']);

        $this->results->submitSheet($request->user()->school_id, (int) $data['class_arm_id'], (int) $data['subject_id'], (int) $data['term_id']);

        return response()->json(['data' => ['message' => 'Submitted for approval']]);
    }

    /** Admin approves a submitted sheet. */
    public function approve(Request $request)
{
    abort_unless(
        $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
        403
    );

    $data = $request->validate([
        'class_arm_id' => ['required', 'integer'],
        'subject_id'   => ['required', 'integer'],
        'term_id'      => ['required', 'integer'],
    ]);

    Result::where('school_id', $request->user()->school_id)
        ->where('class_arm_id', $data['class_arm_id'])
        ->where('subject_id', $data['subject_id'])
        ->where('term_id', $data['term_id'])
        ->update([
            'status'      => 'approved',
            'approved_at' => now(),
        ]);

    return response()->json(['data' => ['message' => 'Results approved.']]);
}

    /** Assembled report card for one student + term (parent or staff). */
    public function reportCard(Request $request, Student $student)
    {
        // Authorization
        $isGuardian = \App\Models\Guardian::where('user_id', $request->user()->id)
            ->where('student_id', $student->id)->exists();
        $isFormTeacher = \App\Models\ClassArm::where('form_teacher_id', $request->user()->id)
            ->where('id', $student->class_arm_id)->exists();

        abort_unless(
            $request->user()->isSchoolAdmin()
            || $request->user()->isSuperAdmin()
            || $isGuardian
            || $isFormTeacher,
            403
        );

        $termId  = (int) $request->query('term_id');
        $term    = \App\Models\Term::find($termId);
        $session = $term ? \App\Models\AcademicSession::find($term->academic_session_id) : null;
        $classArm = \App\Models\ClassArm::find($student->class_arm_id);

        // 3rd term detection by position in session
        $sessionTerms = $session
            ? \App\Models\Term::where('academic_session_id', $session->id)
                ->where('school_id', $request->user()->school_id)
                ->orderBy('id')->get()
            : collect();

        $termPosition = $sessionTerms->values()->search(fn ($t) => $t->id === $termId);
        $isThirdTerm  = $termPosition !== false && $termPosition >= 2;
        if (! $isThirdTerm) {
            $isThirdTerm = (bool) preg_match('/3rd|third|term.{0,2}3/i', strtolower($term?->name ?? ''));
        }

        // This student's results for this term
        $results = Result::where('student_id', $student->id)
            ->where('term_id', $termId)
            ->where('school_id', $request->user()->school_id)
            ->with('subject:id,name,code')
            ->get();

        // Class-level results for stats (highest, lowest, avg per subject)
        $classResults = Result::where('class_arm_id', $student->class_arm_id)
            ->where('term_id', $termId)
            ->where('school_id', $request->user()->school_id)
            ->get()
            ->groupBy('subject_id');

        // Class position: rank all students by their total across all subjects
        $studentTotals = Result::where('class_arm_id', $student->class_arm_id)
            ->where('term_id', $termId)
            ->where('school_id', $request->user()->school_id)
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->sum('total'))
            ->sortDesc()
            ->values();

        $myTotal      = $results->sum('total');
        $classSize    = $studentTotals->count();
        $classPos     = $studentTotals->search($myTotal);
        $classPosition = $classPos !== false ? $classPos + 1 : null;

        // Attendance from database
        $attQuery = \App\Models\Attendance::where('student_id', $student->id)
            ->where('school_id', $request->user()->school_id);
        if ($term?->starts_on) $attQuery->where('date', '>=', $term->starts_on);
        if ($term?->ends_on)   $attQuery->where('date', '<=', $term->ends_on);
        $att         = $attQuery->get();
        $daysPresent = $att->whereIn('status', ['present', 'late'])->count();
        $daysAbsent  = $att->where('status', 'absent')->count();
        $daysOpened  = $daysPresent + $daysAbsent;

        // Skills and remarks
        $skills  = \App\Models\StudentSkill::where('student_id', $student->id)
            ->where('term_id', $termId)->first();
        $remarks = \App\Models\StudentRemark::where('student_id', $student->id)
            ->where('term_id', $termId)->first();

        // 3rd term: all session results for cumulative columns
        $allSessionResults = collect();
        if ($isThirdTerm && $sessionTerms->count() > 0) {
            $allSessionResults = Result::where('student_id', $student->id)
                ->whereIn('term_id', $sessionTerms->pluck('id'))
                ->with('subject:id,name')
                ->get()
                ->groupBy('subject_id');
        }

        $gradeRemark = fn ($g) => match ($g) {
            'A1'            => 'Excellent',
            'B2'            => 'Very Good',
            'B3'            => 'Good',
            'C4','C5','C6'  => 'Credit',
            'D7','E8'       => 'Pass',
            default         => 'Fail',
        };

        // Build subject rows
        $subjectRows = $results->sortBy(fn ($r) => $r->subject?->name)->map(
            function ($r) use ($classResults, $isThirdTerm, $allSessionResults, $sessionTerms, $gradeRemark) {
                $classTotals = $classResults->get($r->subject_id, collect())->pluck('total');
                $row = [
                    'subject'   => $r->subject?->name,
                    'code'      => $r->subject?->code,
                    'ca1'       => $r->ca1,
                    'ca2'       => $r->ca2,
                    'exam'      => $r->exam,
                    'total'     => $r->total,
                    'grade'     => $r->grade ?? '—',
                    'remark'    => $gradeRemark($r->grade ?? ''),
                    'position'  => $r->position,
                    'highest'   => $classTotals->max() ?? 0,
                    'lowest'    => $classTotals->min() ?? 0,
                    'class_avg' => $classTotals->count() > 0
                        ? round($classTotals->avg(), 1) : 0,
                ];

                if ($isThirdTerm) {
                    $termTotals = [];
                    foreach ($sessionTerms->sortBy('id') as $t) {
                        $tr = $allSessionResults->get($r->subject_id, collect())
                            ->firstWhere('term_id', $t->id);
                        $termTotals[] = ['term_name' => $t->name, 'total' => $tr?->total ?? 0];
                    }
                    $vals = array_column($termTotals, 'total');
                    $row['term_totals'] = $termTotals;
                    $row['cumulative']  = round(array_sum($vals) / 3, 1);
                }

                return $row;
            }
        )->values();

        $count = $subjectRows->count();
        $avg   = $count > 0 ? round($myTotal / $count, 1) : 0;

        $gradeFromAvg = function (float $a): string {
            if ($a >= 75) return 'A1'; if ($a >= 70) return 'B2';
            if ($a >= 65) return 'B3'; if ($a >= 60) return 'C4';
            if ($a >= 55) return 'C5'; if ($a >= 50) return 'C6';
            if ($a >= 45) return 'D7'; if ($a >= 40) return 'E8';
            return 'F9';
        };

        $cumulativeAvg = null;
        if ($isThirdTerm && $count > 0) {
            $cumulativeAvg = round($subjectRows->sum('cumulative') / $count, 1);
        }

        $school = \App\Models\School::find($request->user()->school_id);

        return response()->json([
            'data' => [
                'student' => [
                    'id'              => $student->id,
                    'name'            => $student->name,
                    'class'           => $student->class_label,
                    'reg_number'      => $student->reg_number,
                    'gender'          => $student->gender,
                ],
                'school' => [
                    'name'    => $school?->name,
                    'address' => $school?->address,
                    'motto'   => $school?->motto,
                    'phone'   => $school?->phone,
                    'email'   => $school?->email,
                ],
                'term' => [
                    'name'          => $term?->name,
                    'session'       => $session?->name,
                    'is_third_term' => $isThirdTerm,
                ],
                'class' => [
                    'label'        => $classArm?->label,
                    'form_teacher' => \App\Models\User::find($classArm?->formTeacherId)?->name,
                    'size'         => $classSize,
                ],
                'attendance' => [
                    'days_opened'  => $daysOpened,
                    'days_present' => $daysPresent,
                    'days_absent'  => $daysAbsent,
                ],
                'subjects' => $subjectRows,
                'summary'  => [
                    'total_score'        => $myTotal,
                    'obtainable'         => $count * 100,
                    'average'            => $avg,
                    'grade'              => $gradeFromAvg($avg),
                    'position'           => $classPosition,
                    'class_size'         => $classSize,
                    'cumulative_average' => $cumulativeAvg,
                    'is_third_term'      => $isThirdTerm,
                ],
                'skills'  => $skills,
                'remarks' => $remarks ? [
                    'teacher_remark'   => $remarks->teacher_remark,
                    'principal_remark' => $remarks->principal_remark,
                    'next_term_begins' => $remarks->next_term_begins?->format('d M, Y'),
                ] : null,
            ],
        ]);
    }

    private function ensureCanTeach(Request $request, int $subjectId, int $classArmId): void
    {
        $user = $request->user();
        if ($user->isSchoolAdmin() || $user->isSuperAdmin()) return;
        // A teacher may only touch a (subject, class) pair they're assigned to.
        abort_unless($user->isTeacher() && $user->teaches($subjectId, $classArmId), 403,
            'You are not assigned to teach this subject in this class.');
    }

    /** Pending sheets: submitted but not yet approved. Admin use only. */
    public function pending(Request $request)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $rows = Result::where('status', 'submitted')
            ->where('school_id', $request->user()->school_id)
            ->with(['subject:id,name', 'classArm:id,label', 'term:id,name'])
            ->get()
            ->groupBy(fn ($r) => "{$r->class_arm_id}_{$r->subject_id}_{$r->term_id}")
            ->map(function ($group) {
                $first = $group->first();
                return [
                    'class_arm_id'  => $first->class_arm_id,
                    'subject_id'    => $first->subject_id,
                    'term_id'       => $first->term_id,
                    'class_label'   => $first->classArm?->label,
                    'subject_name'  => $first->subject?->name,
                    'term_name'     => $first->term?->name,
                    'student_count' => $group->count(),
                    'teacher_name'  => \App\Models\User::find($first->teacher_id)?->name,
                ];
            })
            ->values();

        return response()->json(['data' => $rows]);
    }

    /** Full report card data for every student in a class for a given term */
    public function classReport(Request $request)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $classArmId = (int) $request->query('class_arm_id');
        $termId     = (int) $request->query('term_id');

        abort_if(!$classArmId || !$termId, 422, 'class_arm_id and term_id are required.');

        $school  = $request->user()->school;
        $term    = \App\Models\Term::find($termId);
        $class   = \App\Models\ClassArm::find($classArmId);
        $session = $term
            ? \App\Models\AcademicSession::find($term->academic_session_id)
            : null;

        

        // Get all terms in this session, ordered oldest first
        $sessionTerms = $session
            ? \App\Models\Term::where('academic_session_id', $session->id)
                ->where('school_id', $request->user()->school_id)
                ->orderBy('id')
                ->get()
            : collect();

        // Detect 3rd term by POSITION in session (most reliable)
        // Position 0 = 1st term, 1 = 2nd term, 2 = 3rd term
        $termPosition = $sessionTerms->values()->search(fn ($t) => $t->id === $termId);
        $isThirdTerm  = $termPosition !== false && $termPosition >= 2;

        // Fallback: also check by name in case terms exist outside a session
        if (! $isThirdTerm) {
            $termName    = strtolower($term?->name ?? '');
            $isThirdTerm = (bool) preg_match('/3rd|third|term.{0,2}3/i', $termName);
        }

        $allTermIds = $sessionTerms->pluck('id')->toArray();

        $students = \App\Models\Student::where('school_id', $request->user()->school_id)
            ->where('class_arm_id', $classArmId)
            ->orderBy('name')
            ->get();


        // Fetch skills and remarks for all students in this class at once
        $skillsMap  = \App\Models\StudentSkill::where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $remarksMap = \App\Models\StudentRemark::where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');
            
        $skillsMap  = \App\Models\StudentSkill::where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $remarksMap = \App\Models\StudentRemark::where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        // Current term results
        $currentResults = \App\Models\Result::where('school_id', $request->user()->school_id)
            ->where('class_arm_id', $classArmId)
            ->where('term_id', $termId)
            ->with('subject:id,name')
            ->get()
            ->groupBy('student_id');

        // All session results (needed for cumulative on 3rd term)
        $allSessionResults = collect();
        if ($isThirdTerm && count($allTermIds) > 0) {
            $allSessionResults = \App\Models\Result::where('school_id', $request->user()->school_id)
                ->where('class_arm_id', $classArmId)
                ->whereIn('term_id', $allTermIds)
                ->with('subject:id,name')
                ->get()
                ->groupBy(fn ($r) => "{$r->student_id}_{$r->subject_id}");
        }

        $orderedTerms = $sessionTerms->values();

        $reports = $students->map(function ($student) use (
            $currentResults, $allSessionResults, $isThirdTerm, $orderedTerms, $skillsMap, $remarksMap
        ) {
            $studentResults = $currentResults->get($student->id, collect());
            $count = $studentResults->count();
            $avg   = $count > 0
                ? round($studentResults->sum('total') / $count, 1)
                : 0;

            $subjects = $studentResults
                ->sortBy(fn ($r) => $r->subject?->name)
                ->map(function ($r) use ($student, $allSessionResults, $isThirdTerm, $orderedTerms) {
                    $row = [
                        'subject'  => $r->subject?->name,
                        'ca1'      => $r->ca1,
                        'ca2'      => $r->ca2,
                        'exam'     => $r->exam,
                        'total'    => $r->total,
                        'grade'    => $r->grade,
                        'position' => $r->position,
                        'cumulative'  => null,
                        'term_totals' => null,
                    ];

                    if ($isThirdTerm) {
                        $termTotals = [];

                        foreach ($orderedTerms as $t) {
                            $key    = "{$student->id}_{$r->subject_id}";
                            $result = $allSessionResults->get($key, collect())
                                ->firstWhere('term_id', $t->id);

                            $termTotals[] = [
                                'term_name' => $t->name,
                                'total'     => $result?->total ?? 0,
                            ];
                        }

                        $values          = array_column($termTotals, 'total');
                        $cumulative      = round(array_sum($values) / 3, 1);
                        $row['term_totals'] = $termTotals;
                        $row['cumulative']  = $cumulative;
                    }

                    return $row;
                })
                ->values();

            $cumulativeAvg = null;
            if ($isThirdTerm && $subjects->count() > 0) {
                $cumulativeAvg = round(
                    $subjects->sum('cumulative') / $subjects->count(),
                    1
                );
            }

            $skills  = $skillsMap->get($student->id);
            $remarks = $remarksMap->get($student->id);

            return [
                'student' => [
                    'id'         => $student->id,
                    'name'       => $student->name,
                    'class'      => $student->class_label,
                    'reg_number' => $student->reg_number,
                    'gender'     => $student->gender,
                ],
                'subjects'           => $subjects,
                'average'            => $avg,
                'cumulative_average' => $cumulativeAvg,
                'is_third_term'      => $isThirdTerm,
                'total_subjects'     => $count,
                'skills'  => $skills ? [
                    'punctuality'         => $skills->punctuality,
                    'neatness'            => $skills->neatness,
                    'politeness'          => $skills->politeness,
                    'honesty'             => $skills->honesty,
                    'reliability'         => $skills->reliability,
                    'leadership'          => $skills->leadership,
                    'cooperation'         => $skills->cooperation,
                    'self_control'        => $skills->self_control,
                    'responsibility'      => $skills->responsibility,
                    'initiative'          => $skills->initiative,
                    'perseverance'        => $skills->perseverance,
                    'attentiveness'       => $skills->attentiveness,
                    'handwriting'         => $skills->handwriting,
                    'verbal_fluency'      => $skills->verbal_fluency,
                    'sports'              => $skills->sports,
                    'artistic_creativity' => $skills->artistic_creativity,
                    'handling_tools'      => $skills->handling_tools,
                    'drawing_painting'    => $skills->drawing_painting,
                ] : null,
                'remarks' => $remarks ? [
                    'teacher_remark'   => $remarks->teacher_remark,
                    'principal_remark' => $remarks->principal_remark,
                    'next_term_begins' => $remarks->next_term_begins?->format('d M, Y'),
                ] : null,
                'attendance' => [
                    'days_opened'  => 0,
                    'days_present' => 0,
                    'days_absent'  => 0,
                ],
            ];
        });

        return response()->json([
            'data' => [
                'school' => [
                    'name'    => $school->name,
                    'address' => $school->address,
                    'motto'   => $school->motto,
                ],
                'term' => [
                    'name'           => $term?->name,
                    'session'        => $session?->name,
                    'is_third_term'  => $isThirdTerm,
                    'term_position'  => $termPosition,
                ],
                'class'    => $class?->label,
                'students' => $reports->values(),
            ],
        ]);
    }
}
