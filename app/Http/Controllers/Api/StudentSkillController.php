<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentSkill;
use App\Models\StudentRemark;
use App\Models\Result;
use Illuminate\Http\Request;

class StudentSkillController extends Controller
{
    /** Get skills + remarks for a student in a term */
    public function show(Request $request, Student $student)
    {
        $termId = (int) $request->query('term_id');

        $skills  = StudentSkill::where('student_id', $student->id)
            ->where('term_id', $termId)->first();

        $remarks = StudentRemark::where('student_id', $student->id)
            ->where('term_id', $termId)->first();

        return response()->json([
            'data' => [
                'skills'  => $skills,
                'remarks' => $remarks,
            ],
        ]);
    }

    /** Save (upsert) skills for a student in a term */
    public function saveSkills(Request $request, Student $student)
    {
        // Form teacher or school admin can fill skills
        abort_unless(
            in_array($request->user()->role, ['school_admin', 'teacher', 'super_admin']),
            403
        );

        $data = $request->validate([
            'term_id'            => ['required', 'integer', 'exists:terms,id'],
            'punctuality'        => ['integer', 'min:0', 'max:5'],
            'neatness'           => ['integer', 'min:0', 'max:5'],
            'politeness'         => ['integer', 'min:0', 'max:5'],
            'honesty'            => ['integer', 'min:0', 'max:5'],
            'reliability'        => ['integer', 'min:0', 'max:5'],
            'leadership'         => ['integer', 'min:0', 'max:5'],
            'cooperation'        => ['integer', 'min:0', 'max:5'],
            'self_control'       => ['integer', 'min:0', 'max:5'],
            'responsibility'     => ['integer', 'min:0', 'max:5'],
            'initiative'         => ['integer', 'min:0', 'max:5'],
            'perseverance'       => ['integer', 'min:0', 'max:5'],
            'attentiveness'      => ['integer', 'min:0', 'max:5'],
            'handwriting'        => ['integer', 'min:0', 'max:5'],
            'verbal_fluency'     => ['integer', 'min:0', 'max:5'],
            'sports'             => ['integer', 'min:0', 'max:5'],
            'artistic_creativity'=> ['integer', 'min:0', 'max:5'],
            'handling_tools'     => ['integer', 'min:0', 'max:5'],
            'drawing_painting'   => ['integer', 'min:0', 'max:5'],
        ]);

        StudentSkill::updateOrCreate(
            [
                'student_id' => $student->id,
                'term_id'    => $data['term_id'],
            ],
            array_merge($data, [
                'school_id' => $request->user()->school_id,
                'filled_by' => $request->user()->id,
            ])
        );

        return response()->json(['data' => ['message' => 'Skills saved.']]);
    }

    /** Save remarks for a student */
    public function saveRemarks(Request $request, Student $student)
    {
        abort_unless(
            in_array($request->user()->role, ['school_admin', 'teacher', 'super_admin']),
            403
        );

        $data = $request->validate([
            'term_id'           => ['required', 'integer', 'exists:terms,id'],
            'teacher_remark'    => ['nullable', 'string', 'max:500'],
            'principal_remark'  => ['nullable', 'string', 'max:500'],
            'next_term_begins'  => ['nullable', 'date'],
        ]);

        // Only admins can set principal remark
        if (! $request->user()->isSchoolAdmin() && ! $request->user()->isSuperAdmin()) {
            unset($data['principal_remark']);
        }

        StudentRemark::updateOrCreate(
            [
                'student_id' => $student->id,
                'term_id'    => $data['term_id'],
            ],
            array_merge($data, [
                'school_id' => $request->user()->school_id,
            ])
        );

        return response()->json(['data' => ['message' => 'Remarks saved.']]);
    }

    /** Get all students in the form teacher's class with skills filled status */
    public function formClassOverview(Request $request)
    {
        $user   = $request->user();
        $termId = (int) $request->query('term_id');

        // Find the class this teacher is form teacher of
        $classArm = \App\Models\ClassArm::where('form_teacher_id', $user->id)
            ->where('school_id', $user->school_id)
            ->first();

        if (! $classArm) {
            return response()->json(['data' => ['class' => null, 'students' => []]]);
        }

        $students = Student::where('class_arm_id', $classArm->id)
            ->where('school_id', $user->school_id)
            ->orderBy('name')
            ->get();

        // Get all results for this class and term
        $results = Result::where('class_arm_id', $classArm->id)
            ->where('term_id', $termId)
            ->where('school_id', $user->school_id)
            ->with('subject:id,name')
            ->get()
            ->groupBy('student_id');

        // Get all skills for this class and term
        $skills = StudentSkill::where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        // Get all remarks
        $remarks = StudentRemark::where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        // Attendance
        $attendances = \App\Models\Attendance::where('school_id', $user->school_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id');

        $studentData = $students->map(function ($s) use ($results, $skills, $remarks, $attendances) {
            $studentResults = $results->get($s->id, collect());
            $total = $studentResults->sum('total');
            $count = $studentResults->count();
            $att   = $attendances->get($s->id, collect());

            return [
                'id'          => $s->id,
                'name'        => $s->name,
                'reg_number'  => $s->reg_number,
                'gender'      => $s->gender,
                'total'       => $total,
                'subjects'    => $count,
                'average'     => $count > 0 ? round($total / $count, 1) : 0,
                'days_present'=> $att->whereIn('status', ['present', 'late'])->count(),
                'days_absent' => $att->where('status', 'absent')->count(),
                'has_skills'  => $skills->has($s->id),
                'has_remark'  => $remarks->has($s->id),
                'skills'      => $skills->get($s->id),
                'remarks'     => $remarks->get($s->id),
                'subject_results' => $studentResults->sortBy(fn ($r) => $r->subject?->name)->map(fn ($r) => [
                    'subject' => $r->subject?->name,
                    'total'   => $r->total,
                    'grade'   => $r->grade,
                ])->values(),
            ];
        });

        return response()->json([
            'data' => [
                'class'    => [
                    'id'    => $classArm->id,
                    'label' => $classArm->label,
                    'level' => $classArm->level,
                ],
                'students' => $studentData,
            ],
        ]);
    }
}