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
        @if($admin)<a class="btn btn-emerald" href="{{ route('export') }}">Eksport semua RSVP (CSV)</a>@endif
    </div>
    @include('feedback')
    @if($admin && $departments->sum('quota') !== config('invitation.printed_total'))
        <p class="alert alert-warning">Jumlah kuota dalam sistem {{ $departments->sum('quota') }} berbeza daripada jumlah bercetak {{ config('invitation.printed_total') }}.</p>
    @endif
    <section class="panel mb-4">
        <h2 class="h4">Kuota dan pautan jabatan</h2>
        <p>{{ $departments->sum('approved') }} daripada {{ $departments->sum('quota') }} tempat diluluskan</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Jabatan</th><th>Diluluskan / kuota</th><th>Pautan jemputan</th></tr></thead>
                <tbody>
                @foreach($departments as $department)
                    @php($url = route('invitation', ['token' => $department->token]))
                    <tr>
                        <td>{{ $department->name }}</td><td>{{ $department->approved ?? 0 }} / {{ $department->quota }}</td>
                        <td><div class="d-flex gap-3">
                            <a href="{{ $url }}">Buka kad</a>
                            <a href="https://wa.me/?text={{ rawurlencode(config('invitation.title')."\n".$department->name."\n".$url) }}" rel="noreferrer">WhatsApp</a>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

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
                    <td>{{ $labels[$rsvp->status] }}<br><small>{{ $rsvp->verified_at ? 'E-mel disahkan' : '' }}</small></td>
                    <td>
                        @if(in_array($rsvp->status, ['pending','approved','rejected'], true))
                            <form class="d-flex gap-2 flex-wrap" method="post" action="{{ route('decide', $rsvp->id) }}" aria-label="Keputusan untuk {{ $rsvp->name }}">
                                @csrf
                                @if($rsvp->status !== 'approved')<button name="decision" value="approved" class="btn btn-sm btn-emerald">Luluskan</button>@endif
                                @if($rsvp->status !== 'rejected')<button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Tolak</button>@endif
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