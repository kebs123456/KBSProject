<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\UserAccount;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DashboardExportController extends Controller
{
    public function admin(string $format): Response
    {
        return $this->download($format, [
            'title' => 'Admin Dashboard Report',
            'role' => 'Administrator',
            'metrics' => [
                ['label' => 'Students', 'value' => Student::count()],
                ['label' => 'Teachers', 'value' => UserAccount::where('role', 'teacher')->count()],
                ['label' => 'Total Users', 'value' => UserAccount::count()],
            ],
            'students' => Student::with('degree', 'userAccount')->orderBy('last_name')->get(),
            'teachers' => UserAccount::where('role', 'teacher')->orderBy('username')->get(),
        ], 'admin-dashboard-report');
    }

    public function teacher(string $format): Response
    {
        return $this->download($format, [
            'title' => 'Teacher Dashboard Report',
            'role' => 'Teacher',
            'metrics' => [
                ['label' => 'Students', 'value' => Student::count()],
                ['label' => 'Active Student Accounts', 'value' => UserAccount::where('role', 'student')->where('is_active', true)->count()],
            ],
            'students' => Student::with('degree', 'userAccount')->orderBy('last_name')->get(),
            'teachers' => collect(),
        ], 'teacher-dashboard-report');
    }

    public function student(Request $request, string $format): Response
    {
        $student = Student::with('degree', 'userAccount')
            ->where('user_account_id', $request->session()->get('user_account_id'))
            ->first();

        return $this->download($format, [
            'title' => 'Student Dashboard Report',
            'role' => 'Student',
            'metrics' => [
                ['label' => 'Profile Status', 'value' => $student ? 'Linked' : 'Pending'],
            ],
            'studentProfile' => $student,
            'students' => $student ? collect([$student]) : collect(),
            'teachers' => collect(),
        ], 'student-dashboard-report');
    }

    private function download(string $format, array $data, string $filename): Response
    {
        abort_unless(in_array($format, ['pdf', 'excel'], true), 404);

        $data['generatedAt'] = now();

        if ($format === 'pdf') {
            return Pdf::loadView('exports.dashboard', $data)
                ->setPaper('a4', 'landscape')
                ->download($filename.'.pdf');
        }

        return response()
            ->view('exports.dashboard', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'.xls"');
    }
}
