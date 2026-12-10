<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvitationController extends Controller
{
    public function show(string $token)
    {
        $this->department($token);

        return to_route('shared');
    }

    public function register(string $token)
    {
        $this->department($token);

        return redirect()->to(route('shared').'#rsvp', 303)->with('notice', 'Sila lengkapkan RSVP melalui pautan jemputan bersama.');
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
