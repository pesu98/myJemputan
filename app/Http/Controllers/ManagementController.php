<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManagementController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials + ['role' => fn ($query) => $query->whereIn('role', ['admin', 'pic'])])) {
            throw ValidationException::withMessages(['email' => 'Maklumat log masuk tidak sah.']);
        }
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $this->authorizeDepartment($user, $user->department_id);
        $admin = $user->role === 'admin';
        $departmentId = $admin ? $request->integer('department') : $user->department_id;
        $departments = DB::table('departments')
            ->when(! $admin, fn ($q) => $q->where('departments.id', $user->department_id))
            ->leftJoinSub(DB::table('rsvps')->selectRaw('department_id, count(*) as approved')
                ->where('status', 'approved')->groupBy('department_id'), 'totals', 'totals.department_id', '=', 'departments.id')
            ->select('departments.*', 'totals.approved')->orderBy('departments.id')->get();
        $responses = DB::table('rsvps')->join('departments', 'departments.id', '=', 'rsvps.department_id')
            ->select('rsvps.*', 'departments.name as department')
            ->when($departmentId, fn ($q) => $q->where('rsvps.department_id', $departmentId))
            ->latest('rsvps.id')->paginate(30)->withQueryString();

        return response()->view('dashboard', compact('admin', 'departments', 'responses', 'departmentId'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function decide(Request $request, int $id)
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected,pending']]);
        $decision = $data['decision'];
        $departmentId = DB::table('rsvps')->where('id', $id)->value('department_id');
        abort_unless($departmentId, 404);
        $this->authorizeDepartment($request->user(), $departmentId);

        DB::transaction(function () use ($request, $id, $departmentId, $decision) {
            // Lock the common parent before reading the quota or approved count.
            $department = DB::table('departments')->where('id', $departmentId)->lockForUpdate()->first();
            $rsvp = DB::table('rsvps')->where('id', $id)->lockForUpdate()->first();
            abort_unless($rsvp && $department, 404);
            if ($rsvp->status === $decision) {
                return;
            }

            if (! in_array($rsvp->status, ['pending', 'approved', 'rejected'], true)) {
                throw ValidationException::withMessages(['decision' => 'Respons ini belum layak diputuskan.']);
            }

            if ($decision === 'approved' && DB::table('rsvps')->where('department_id', $departmentId)
                ->where('status', 'approved')->count() >= $department->quota) {
                throw ValidationException::withMessages(['decision' => 'Kuota jabatan telah penuh.']);
            }

            DB::table('rsvps')->where('id', $id)->update([
                'status' => $decision,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'updated_at' => now(),
            ]);
        }, attempts: 3);

        return back(303)->with('notice', 'Keputusan disimpan.');
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Jabatan', 'No. staf', 'Nama', 'Status', 'E-mel disahkan pada', 'Keputusan pada'], escape: '');
            $rows = DB::table('rsvps')->join('departments', 'departments.id', '=', 'rsvps.department_id')
                ->select('departments.name as department', 'rsvps.staff_no', 'rsvps.name', 'rsvps.status', 'rsvps.verified_at', 'rsvps.decided_at')
                ->orderBy('rsvps.id')->cursor();
            foreach ($rows as $row) {
                $safe = array_map(function ($value) {
                    $value = (string) $value;

                    return preg_match('/^[\s\p{Cf}]*[=+@\-]|^[\t\r\n]/u', $value) ? "'".$value : $value;
                }, (array) $row);
                fputcsv($output, $safe, escape: '');
            }
            fclose($output);
        }, 'myjemputan-rsvp.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function authorizeDepartment($user, ?int $departmentId): void
    {
        abort_unless($user->role === 'admin'
            || ($user->role === 'pic' && $departmentId !== null && (int) $user->department_id === $departmentId), 403);
    }
}
