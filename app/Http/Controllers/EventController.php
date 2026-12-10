<?php

namespace App\Http\Controllers;

use App\Services\StaffDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    private const NUMBER = ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]+$/D'];

    private function vipGuest(string $token): object
    {
        $column = strlen($token) === 16 ? 'short_code' : 'token';

        return DB::table('vip_guests')->where($column, $token)->firstOrFail();
    }

    public function show(?string $token = null)
    {
        $vip = $token !== null ? $this->vipGuest($token) : null;
        if ($vip && $token !== $vip->short_code) {
            return to_route('vip', $vip->short_code)->header('Referrer-Policy', 'no-referrer');
        }

        return response()->view('invitation', compact('vip'))->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function lookup(Request $request, StaffDirectory $directory)
    {
        $number = $request->validate(['staff_no' => self::NUMBER])['staff_no'];
        $staff = $directory->employee(strtoupper($number));

        return response()->json(['name' => $staff['name'], 'department' => $staff['department']])->header('Cache-Control', 'no-store');
    }

    public function register(Request $request, StaffDirectory $directory, ?string $token = null)
    {
        abort_if(now()->greaterThanOrEqualTo(config('invitation.starts_at')), 410, 'RSVP telah ditutup.');
        $answer = $request->validate(['attendance' => 'required|in:yes,no'])['attendance'];
        $duplicate = 'Maklum balas telah direkodkan. Untuk pindaan, hubungi Encik Ahmad Zakwan bin Abdul Hamid di talian 011-62100025.';
        if ($token) {
            $guest = $this->vipGuest($token);
            $saved = DB::table('vip_guests')->where('id', $guest->id)->whereNull('attendance')
                ->update(['attendance' => $answer, 'responded_at' => now()]);
            $url = route('vip', $guest->short_code);
        } else {
            $number = strtoupper($request->validate(['staff_no' => self::NUMBER])['staff_no']);
            $staff = $directory->employee($number);
            try {
                $saved = DB::transaction(function () use ($number, $staff, $answer) {
                    $department = DB::table('departments')->where('id', $staff['department_id'])->lockForUpdate()->firstOrFail();
                    if (DB::table('rsvps')->where('staff_no', $number)->exists()) {
                        return false;
                    }
                    $status = $answer === 'yes' ? 'approved' : 'declined';
                    if ($answer === 'yes' && DB::table('rsvps')->where('department_id', $department->id)
                        ->where('status', 'approved')->count() >= $department->quota) {
                        throw ValidationException::withMessages(['attendance' => 'Kuota jabatan telah penuh. Sila hubungi urus setia.']);
                    }

                    return DB::table('rsvps')->insert([
                        'staff_no' => $number, 'department_id' => $department->id, 'name' => $staff['name'],
                        'status' => $status, 'requested_status' => $status, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }, 3);
            } catch (UniqueConstraintViolationException) {
                $saved = false;
            }
            $url = route('shared');
        }

        return redirect()->to($url.'#rsvp', 303)->with('notice', ! $saved ? $duplicate : ($answer === 'yes'
            ? 'Maklumbalas diterima, sila hadir mengikut aturcara yang telah ditetapkan.'
            : 'Maklumbalas diterima. Sekiranya YB Dato’/ YBhg. Datuk/ Datin/ Tuan/ Puan ingin mengubah maklumbalas sila hubungi Encik Ahmad Zakwan bin Abdul Hamid di talian 011-62100025. Terima kasih'))
            ->with('show_programme', $saved && $answer === 'yes');
    }

    public function quotas()
    {
        $seats = DB::table('rsvps')->selectRaw('department_id, count(*) as used')->where('status', 'approved')->groupBy('department_id');
        $rows = DB::table('departments')->leftJoinSub($seats, 'seats', 'seats.department_id', '=', 'departments.id')
            ->orderBy('name')->get(['name', 'quota', DB::raw('coalesce(used, 0) as used')]);

        return response()->json($rows)->header('Cache-Control', 'no-store');
    }

    public function checkIn(Request $request)
    {
        abort_unless(now('Asia/Kuala_Lumpur')->isSameDay(CarbonImmutable::parse(config('invitation.starts_at'))), 403, 'Daftar hadir dibuka pada hari majlis.');
        $number = strtoupper($request->validate(['staff_no' => self::NUMBER])['staff_no']);
        $query = DB::table('rsvps')->where('staff_no', $number)->where('status', 'approved');
        $saved = (clone $query)->whereNull('checked_in_at')->update(['checked_in_at' => now(), 'updated_at' => now()]);
        if (! $saved && ! $query->exists()) {
            throw ValidationException::withMessages(['staff_no' => 'Tiada tempat yang disahkan untuk nombor ini. Sila rujuk urus setia.']);
        }

        return back(303)->with('notice', $saved ? 'Kehadiran di majlis telah disahkan.' : 'Kehadiran telah direkodkan sebelum ini.');
    }
}
