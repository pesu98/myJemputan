@extends('layout')
@section('title', 'Pengurusan | myJemputan MBIP')
@section('body')
<header class="brandbar">
    <div class="container d-flex justify-content-between align-items-center">
        <span class="wordmark"><img src="{{ asset('mbip.png') }}" width="33" height="32" alt="">myJemputan <strong>MBIP</strong></span>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-success">Log keluar</button></form>
    </div>
</header>
<main class="container py-4 py-md-5">
    <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between mb-4">
        <div><h1>Pengurusan jemputan</h1><p class="mb-0">{{ config('invitation.title') }}</p></div>
        @if($admin)<a class="btn btn-emerald" href="{{ route('report') }}">Muat turun laporan kehadiran (PDF)</a><a class="btn btn-emerald" href="{{ route('export') }}">Eksport semua RSVP (CSV)</a>@endif
    </div>
    @include('feedback')
    @if($admin && $departments->sum('quota') !== config('invitation.quota_total'))
        <p class="alert alert-warning">Jumlah kuota dalam sistem {{ $departments->sum('quota') }} berbeza daripada jumlah kuota yang ditetapkan {{ config('invitation.quota_total') }}.</p>
    @endif
    <section class="panel mb-4">
        <h2 class="h4">Kuota jabatan</h2>
        <p><a href="{{ route('shared') }}">Buka jemputan semua jabatan</a> · <a rel="noreferrer" href="https://wa.me/?text={{ rawurlencode(config('invitation.title').' '.route('shared')) }}">Kongsi melalui WhatsApp</a></p>
        <p>{{ $departments->sum('approved') }} daripada {{ $departments->sum('quota') }} tempat diluluskan</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Jabatan</th><th>Diluluskan / kuota</th></tr></thead>
                <tbody>
                @foreach($departments as $department)
                    <tr><td>{{ $department->name }}</td><td>{{ $department->approved ?? 0 }} / {{ $department->quota }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($admin)
    <details class="panel mb-4"><summary>Kad jemputan VIP</summary>
        <ul class="mt-3">@foreach($vips as $vip)<li class="mb-2"><a href="{{ route('vip', $vip->short_code) }}">{{ $vip->name }}</a> · {{ match($vip->attendance) { 'yes' => 'Hadir', 'no' => 'Tidak Hadir', default => 'Belum menjawab' } }} <form method="post" action="{{ route('vip.update', $vip->id) }}" class="d-inline">@csrf
            <select name="attendance" aria-label="Pinda RSVP {{ $vip->name }}"><option value="" disabled @selected(!$vip->attendance)>Pilih respons</option><option value="yes" @selected($vip->attendance === 'yes')>Hadir</option><option value="no" @selected($vip->attendance === 'no')>Tidak Hadir</option></select>
            <button class="btn btn-sm btn-outline-success">Simpan pindaan</button></form></li>@endforeach</ul>
    </details>
    <details class="panel mb-4"><summary>Kod QR daftar hadir di lokasi</summary>
        <p class="mt-3">Paparkan kod ini di pintu masuk pada 15 Disember. Staf mengimbas kod dan memasukkan nombor pekerja.</p>
        <img width="250" height="250" style="max-width:100%;height:auto" src="{{ $qr }}" alt="Kod QR daftar hadir">
        <a href="{{ $checkInUrl }}">Buka daftar hadir</a>
    </details>
    @endif
    <section class="panel">
        <h2 class="h4">Respons RSVP</h2>
        @if($admin)
            <form class="d-flex gap-2 align-items-end mb-3" method="get" action="{{ route('dashboard') }}">
                <div><label for="department" class="form-label">Jabatan</label>
                    <select class="form-select" name="department" id="department">
                        <option value="0">Semua jabatan</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected($departmentId === $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-outline-success">Tapis</button>
            </form>
        @endif
        @php($labels = ['pending' => 'Menunggu keputusan', 'approved' => 'Diluluskan', 'rejected' => 'Ditolak', 'declined' => 'Tidak dapat hadir', 'unverified' => 'Menunggu pengesahan e-mel'])
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Staf</th><th>Jabatan</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody>
            @forelse($responses as $rsvp)
                <tr>
                    <td><strong>{{ $rsvp->name }}</strong><br><small>{{ $rsvp->staff_no }}</small></td>
                    <td>{{ $rsvp->department }}</td>
                    <td>{{ $labels[$rsvp->status] }} {{ $rsvp->checked_in_at ? '· Telah daftar hadir' : '' }}<br><small>{{ $rsvp->verified_at ? 'E-mel disahkan' : '' }}</small></td>
                    <td>
                        @if(! $rsvp->checked_in_at && in_array($rsvp->status, ['pending','approved','rejected','declined'], true))
                            <form class="d-flex gap-2 flex-wrap" method="post" action="{{ route('decide', $rsvp->id) }}" aria-label="Keputusan untuk {{ $rsvp->name }}">
                                @csrf
                                @if($rsvp->status !== 'approved')<button name="decision" value="approved" class="btn btn-sm btn-emerald">Luluskan</button>@endif
                                @if($rsvp->status !== 'rejected')<button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Tolak</button>@endif
                                @if($rsvp->status !== 'declined')<button name="decision" value="declined" class="btn btn-sm btn-outline-secondary">Tidak Hadir</button>@endif
                                @if($rsvp->status !== 'pending')<button name="decision" value="pending" class="btn btn-sm btn-outline-secondary">Buka semula</button>@endif
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada respons.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $responses->links('pagination::bootstrap-5') }}
    </section>
</main>
@endsection