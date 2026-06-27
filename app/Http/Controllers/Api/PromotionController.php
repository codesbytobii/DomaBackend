<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Models\ClassArm;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * End-of-session promotions. school_admin only. The run() endpoint is wrapped in
 * a transaction and processed in chunks so promoting a large school is atomic
 * and memory-safe.
 *
 * Decisions per student: promote | repeat | graduate.
 */
class PromotionController extends Controller
{
    public function preview(Request $request, ClassArm $class)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);

        return response()->json([
            'data' => [
                'class' => $class->label,
                'next' => $class->next_class_label,
                'students' => StudentResource::collection($class->students()->orderBy('name')->get()),
            ],
        ]);
    }

    public function run(Request $request, ClassArm $class)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.student_id' => ['required', 'integer'],
            'decisions.*.action' => ['required', 'in:promote,repeat,graduate'],
        ]);

        $map = collect($validated['decisions'])->keyBy('student_id');
        $promoted = 0; $graduated = 0; $repeated = 0;

        DB::transaction(function () use ($class, $map, &$promoted, &$graduated, &$repeated) {
            // Resolve / auto-create the destination class once.
            $target = null;
            if ($class->next_class_label && $class->next_class_label !== 'Graduated') {
                $target = ClassArm::firstOrCreate(
                    ['label' => $class->next_class_label],
                    ['class_name' => $class->next_class_label, 'arm' => '', 'level' => $class->level, 'capacity' => $class->capacity]
                );
            }

            // chunkById keeps memory flat regardless of class size.
            $class->students()->chunkById(200, function ($students) use ($map, $target, &$promoted, &$graduated, &$repeated) {
                foreach ($students as $student) {
                    $action = $map[$student->id]['action'] ?? 'promote';
                    if ($action === 'repeat') { $repeated++; continue; }
                    if ($action === 'graduate' || ! $target) {
                        $student->update(['status' => 'graduated', 'class_arm_id' => null]);
                        $graduated++;
                        continue;
                    }
                    $student->update(['class_arm_id' => $target->id, 'class_label' => $target->label]);
                    $promoted++;
                }
            });
        });

        return response()->json(['data' => compact('promoted', 'graduated', 'repeated')]);
    }
}
