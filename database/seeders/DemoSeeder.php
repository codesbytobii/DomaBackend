<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\ClassArm;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportCardTemplate;
use App\Models\Result;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubscriptionPlan;
use App\Models\TeachingAssignment;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    private function grade(int $t): string
    {
        return match (true) {
            $t >= 75 => 'A1', $t >= 70 => 'B2', $t >= 65 => 'B3', $t >= 60 => 'C4',
            $t >= 55 => 'C5', $t >= 50 => 'C6', $t >= 45 => 'D7', $t >= 40 => 'E8', default => 'F9',
        };
    }

    public function run(): void
    {
        /* ---- Platform: report card templates ---- */
        foreach ([
            ['classic', 'Classic', 'Traditional bordered Nigerian report sheet.', 'classic', ['Starter', 'School Suite', 'Full School']],
            ['minimal', 'Minimal', 'Compact monochrome layout for bulk printing.', 'minimal', ['Starter', 'School Suite', 'Full School']],
            ['modern', 'Modern', 'Clean tiles with colour-coded grades.', 'modern', ['School Suite', 'Full School']],
            ['branded', 'Branded (Premium)', 'School crest, custom colours, watermark.', 'branded', ['Full School']],
        ] as [$key, $name, $desc, $base, $packages]) {
            ReportCardTemplate::create(['key' => $key, 'name' => $name, 'description' => $desc, 'base' => $base, 'packages' => $packages]);
        }

        /* ---- Super Admin ---- */
        User::create(['name' => 'Tobi (Platform)', 'email' => 'admin@sembly.com', 'password' => 'sembly2025', 'role' => 'super_admin']);

        /* ---- Starter subscription plan catalog (super_admin can edit/replace these) ---- */
        $starterPlan = SubscriptionPlan::create([
            'name' => 'Starter', 'mrr' => 35000, 'billing_cycle' => 'monthly',
            'description' => 'For small nursery/primary schools under 300 students.',
            'features' => ['results', 'attendance'],
        ]);
        $suitePlan = SubscriptionPlan::create([
            'name' => 'School Suite', 'mrr' => 90000, 'billing_cycle' => 'monthly',
            'description' => 'Most popular — for mid-size private schools.',
            'features' => ['results', 'fees', 'attendance', 'timetable', 'parent_portal', 'communication'],
        ]);
        SubscriptionPlan::create([
            'name' => 'Full School (Annual)', 'mrr' => 1500000, 'billing_cycle' => 'annual',
            'description' => 'All modules, for large schools or school groups. Billed yearly.',
            'features' => array_keys(\App\Http\Controllers\Api\Platform\SubscriptionPlanController::MODULES),
        ]);

        /* ---- Greenfield Academy + people ---- */
        $school = School::create([
            'name' => 'Greenfield Academy', 'slug' => 'greenfield', 'subdomain' => 'greenfield',
            'plan' => $suitePlan->name, 'subscription_plan_id' => $suitePlan->id, 'status' => 'active', 'mrr' => $suitePlan->mrr,
            'email' => 'hello@greenfield.edu.ng', 'address' => '14 Awolowo Road, Ikoyi, Lagos',
            'motto' => 'Knowledge · Character · Service', 'default_template_id' => 'classic',
            'renews_at' => now()->addMonths(1),
        ]);
        $sid = $school->id;

        $admin = User::create(['school_id' => $sid, 'name' => 'Adunola Bakare', 'email' => 'adunola@greenfield.edu.ng', 'password' => 'password', 'role' => 'school_admin']);
        $teacher = User::create(['school_id' => $sid, 'name' => 'Mr. Bayo Ojo', 'email' => 'b.ojo@greenfield.edu.ng', 'password' => 'password', 'role' => 'teacher', 'subject' => 'Mathematics', 'form_class' => 'JSS1B']);
        $parent = User::create(['school_id' => $sid, 'name' => 'James Okafor', 'email' => 'james.okafor@gmail.com', 'password' => 'password', 'role' => 'parent']);
        User::create(['school_id' => $sid, 'name' => 'Mrs. Grace Eze', 'email' => 'g.eze@greenfield.edu.ng', 'password' => 'password', 'role' => 'teacher', 'subject' => 'English', 'form_class' => 'JSS1A']);

        /* ---- Academic calendar ---- */
        $session = AcademicSession::create(['school_id' => $sid, 'name' => '2024/2025', 'is_current' => true, 'start_date' => '2024-09-09', 'end_date' => '2025-07-25']);
        Term::create(['school_id' => $sid, 'academic_session_id' => $session->id, 'name' => '1st Term', 'is_current' => false]);
        $term2 = Term::create(['school_id' => $sid, 'academic_session_id' => $session->id, 'name' => '2nd Term', 'is_current' => true]);
        Term::create(['school_id' => $sid, 'academic_session_id' => $session->id, 'name' => '3rd Term', 'is_current' => false]);

        /* ---- Subjects ---- */
        $subjects = collect(['Mathematics', 'English Language', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies', 'Yoruba', 'Agric Science'])
            ->mapWithKeys(fn ($n) => [$n => Subject::create(['school_id' => $sid, 'name' => $n, 'code' => strtoupper(substr($n, 0, 3))])]);

        /* ---- Classes ---- */
        $classDefs = [
            ['JSS1', 'A', 'Junior', 'JSS2A'], ['JSS1', 'B', 'Junior', 'JSS2B'], ['JSS2', 'A', 'Junior', 'JSS3A'],
            ['JSS3', 'A', 'Junior', 'SS1A'], ['SS1', 'A', 'Senior', 'SS2A'], ['SS2', 'A', 'Senior', 'SS3A'],
            ['SS3', 'A', 'Senior', 'Graduated'],
        ];
        $classes = collect();
        foreach ($classDefs as [$cn, $arm, $level, $next]) {
            $c = ClassArm::create(['school_id' => $sid, 'class_name' => $cn, 'arm' => $arm, 'label' => $cn . $arm, 'level' => $level, 'capacity' => 35, 'next_class_label' => $next, 'form_teacher_id' => $teacher->id]);
            $classes[$c->label] = $c;
        }

        /* ---- Teaching assignments (Bayo teaches Maths in JSS1A, JSS2A) ---- */
        foreach (['JSS1A', 'JSS2A'] as $lbl) {
            TeachingAssignment::create(['school_id' => $sid, 'teacher_id' => $teacher->id, 'subject_id' => $subjects['Mathematics']->id, 'class_arm_id' => $classes[$lbl]->id]);
        }

        /* ---- Students (Okafor children + a spread) ---- */
        $chidinma = Student::create(['school_id' => $sid, 'class_arm_id' => $classes['JSS2A']->id, 'class_label' => 'JSS2A', 'reg_number' => 'GFA/25/0001', 'name' => 'Chidinma Okafor', 'gender' => 'Female', 'parent_name' => 'Okafor Family', 'parent_phone' => '+2348035550100']);
        $daniel = Student::create(['school_id' => $sid, 'class_arm_id' => $classes['SS1A']->id, 'class_label' => 'SS1A', 'reg_number' => 'GFA/25/0002', 'name' => 'Daniel Okafor', 'gender' => 'Male', 'parent_name' => 'Okafor Family', 'parent_phone' => '+2348035550100']);

        Guardian::create(['school_id' => $sid, 'user_id' => $parent->id, 'student_id' => $chidinma->id, 'relationship' => 'father']);
        Guardian::create(['school_id' => $sid, 'user_id' => $parent->id, 'student_id' => $daniel->id, 'relationship' => 'father']);

        $first = ['Emeka', 'Aisha', 'Tunde', 'Ngozi', 'Bola', 'Ifeoma', 'Yusuf', 'Funke', 'Obinna', 'Halima', 'Segun', 'Amaka'];
        $last = ['Bello', 'Adeyemi', 'Eze', 'Mohammed', 'Olawale', 'Nwankwo', 'Ibrahim', 'Adeniyi'];
        $labels = $classes->keys()->values();
        for ($i = 0; $i < 24; $i++) {
            $label = $labels[$i % $labels->count()];
            Student::create([
                'school_id' => $sid, 'class_arm_id' => $classes[$label]->id, 'class_label' => $label,
                'reg_number' => 'GFA/25/' . str_pad($i + 3, 4, '0', STR_PAD_LEFT),
                'name' => $first[$i % count($first)] . ' ' . $last[($i * 3) % count($last)],
                'gender' => $i % 2 ? 'Male' : 'Female', 'status' => 'active',
                'parent_name' => $last[$i % count($last)] . ' Family', 'parent_phone' => '+23480' . (10000000 + $i * 137),
            ]);
        }

        /* ---- Results for Chidinma (current term, approved) ---- */
        $scores = [['Mathematics', 16, 15, 47], ['English Language', 15, 14, 43], ['Basic Science', 13, 12, 40], ['Social Studies', 12, 11, 35], ['Civic Education', 17, 16, 48], ['Computer Studies', 18, 17, 53], ['Yoruba', 11, 12, 31], ['Agric Science', 14, 13, 42]];
        foreach ($scores as [$subj, $ca1, $ca2, $exam]) {
            $total = $ca1 + $ca2 + $exam;
            Result::create([
                'school_id' => $sid, 'student_id' => $chidinma->id, 'subject_id' => $subjects[$subj]->id,
                'class_arm_id' => $classes['JSS2A']->id, 'term_id' => $term2->id, 'teacher_id' => $teacher->id,
                'ca1' => $ca1, 'ca2' => $ca2, 'exam' => $exam, 'total' => $total, 'grade' => $this->grade($total),
                'position' => 4, 'status' => 'approved', 'approved_at' => now(),
            ]);
        }

        /* ---- Invoices + payments ---- */
        $inv1 = Invoice::create(['school_id' => $sid, 'student_id' => $chidinma->id, 'term_id' => $term2->id, 'invoice_no' => 'INV-2502-001', 'total_amount' => 325000, 'paid_amount' => 0, 'balance' => 325000, 'status' => 'unpaid', 'due_date' => '2025-02-14']);
        Payment::create(['school_id' => $sid, 'invoice_id' => $inv1->id, 'amount' => 180000, 'method' => 'transfer', 'reference' => 'SEED-CHID-001', 'status' => 'success', 'paid_at' => now()->subDays(20)]);
        $inv1->recalculate();

        $inv2 = Invoice::create(['school_id' => $sid, 'student_id' => $daniel->id, 'term_id' => $term2->id, 'invoice_no' => 'INV-2502-002', 'total_amount' => 360000, 'paid_amount' => 0, 'balance' => 360000, 'status' => 'unpaid', 'due_date' => '2025-02-14']);
        Payment::create(['school_id' => $sid, 'invoice_id' => $inv2->id, 'amount' => 360000, 'method' => 'paystack', 'reference' => 'SEED-DAN-001', 'status' => 'success', 'paid_at' => now()->subDays(25)]);
        $inv2->recalculate();

        /* ---- Attendance (recent days) ---- */
        $statuses = ['present', 'present', 'late', 'present', 'absent'];
        foreach ([$chidinma, $daniel] as $kid) {
            foreach ($statuses as $d => $st) {
                Attendance::create(['school_id' => $sid, 'student_id' => $kid->id, 'class_arm_id' => $kid->class_arm_id, 'date' => now()->subDays(5 - $d)->toDateString(), 'status' => $st, 'marked_by' => $teacher->id]);
            }
        }

        /* ---- Announcements ---- */
        Announcement::create(['school_id' => $sid, 'title' => 'Mid-Term Break', 'body' => 'School closes Friday 21st Feb and resumes Monday 3rd March.', 'channel' => 'SMS + In-app', 'audience' => 'all', 'sent_by' => $admin->id, 'recipients_count' => 312]);
        Announcement::create(['school_id' => $sid, 'title' => 'PTA Meeting', 'body' => 'Termly PTA meeting holds Saturday 15th Feb at 10am.', 'channel' => 'SMS', 'audience' => 'parents', 'sent_by' => $admin->id, 'recipients_count' => 312]);

        /* ---- Other platform schools (for the Super Admin console) ---- */
        $others = [
            ['Brightstars College', 'brightstars', 'Full School', 'active', 150000],
            ['Little Saints School', 'littlesaints', 'Starter', 'active', 35000],
            ['Hilltop Academy', 'hilltop', 'School Suite', 'trial', 90000],
            ['Crown Heights School', 'crownheights', 'Full School', 'past_due', 150000],
        ];
        foreach ($others as [$name, $sub, $plan, $status, $mrr]) {
            $s = School::create(['name' => $name, 'slug' => $sub, 'subdomain' => $sub, 'plan' => $plan, 'status' => $status, 'mrr' => $mrr, 'renews_at' => now()->addMonths(1)]);
            User::create(['school_id' => $s->id, 'name' => 'Owner of ' . $name, 'email' => 'owner@' . $sub . '.edu.ng', 'password' => 'password', 'role' => 'school_admin']);
        }
    }
}