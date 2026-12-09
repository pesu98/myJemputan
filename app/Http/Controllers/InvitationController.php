<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InvitationController extends Controller
{
    public function show(string $token)
    {
        $department = $this->department($token);

        return response()->view('invitation', compact('department'))
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }

    public function register(Request $request, string $token)
    {
        $department = $this->department($token);
        abort_if(now()->greaterThanOrEqualTo(config('invitation.starts_at')), 410, 'RSVP telah ditutup.');
        $data = $request->validate([
            'staff_no' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]+$/'],
            'name' => ['required', 'string', 'max:160'],
            'attendance' => ['required', 'in:yes,no'],
        ]);
        $number = strtoupper($data['staff_no']);
        $staff = DB::table('staff')->where('staff_no', $number)->first();
        $directoryAvailable = config('invitation.directory_required') || DB::table('staff')->exists();

        if ($directoryAvailable && (! $staff || $staff->department_id !== $department->id)) {
            throw ValidationException::withMessages(['staff_no' => 'Butiran staf tidak sepadan. Sila hubungi PIC jabatan.']);
        }

        $status = $data['attendance'] === 'yes' ? 'pending' : 'declined';
        try {
            DB::table('rsvps')->insert([
                'department_id' => $department->id,
                'staff_no' => $number,
                'name' => $staff->name ?? $data['name'],
                'status' => $staff ? 'unverified' : $status,
                'requested_status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A duplicate may request a fresh verification link for the original response.
        }

        if ($staff) {
            $rsvp = DB::table('rsvps')->where('staff_no', $number)
                ->where('department_id', $department->id)->where('status', 'unverified')->first();
            if ($rsvp) {
                $link = URL::temporarySignedRoute('verify', now()->addHours(24), ['id' => $rsvp->id]);
                try {
                    Mail::raw("Buka pautan ini untuk mengesahkan RSVP myJemputan MBIP. Pautan sah selama 24 jam.\n\n".$link,
                        fn ($message) => $message->to($staff->email)->subject('Sahkan RSVP myJemputan MBIP'));
                } catch (TransportExceptionInterface $exception) {
                    report($exception);
                }
            }
        }

        return redirect()->to(route('invitation', ['token' => $token]).'#rsvp', 303)->with('notice', $staff
            ? 'Sila semak e-mel rasmi anda untuk pengesahan. Hubungi PIC jika pautan telah tamat atau RSVP pernah dihantar.'
            : 'Respons anda dihantar. Hubungi PIC jabatan untuk menyemak keputusan atau mengemas kini respons.');
    }

    public function confirmation(Request $request, int $id)
    {
        abort_unless(DB::table('rsvps')->where('id', $id)->exists(), 404);

        return response()->view('verify', ['action' => $request->fullUrl()])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }

    public function verify(int $id)
    {
        abort_if(now()->greaterThanOrEqualTo(config('invitation.starts_at')), 410, 'RSVP telah ditutup.');
        $rsvp = DB::table('rsvps')->where('id', $id)->first();
        abort_unless($rsvp, 404);

        DB::table('rsvps')->where('id', $id)->where('status', 'unverified')->update([
            'status' => $rsvp->requested_status,
            'verified_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->to(route('invitation', ['token' => DB::table('departments')->where('id', $rsvp->department_id)->value('token')]).'#rsvp', 303)
            ->with('notice', 'Pengesahan e-mel selesai. Permohonan tempat tertakluk kepada kelulusan PIC.');
    }

    private function department(string $token): object
    {
        abort_unless(preg_match('/^[a-f0-9]{48}$/D', $token), 404);
        $department = DB::table('departments')->where('token', $token)->first();
        abort_unless($department, 404);

        return $department;
    }
}
