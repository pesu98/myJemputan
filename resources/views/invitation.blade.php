@extends('layout')
@section('title', config('invitation.title').' | myJemputan MBIP')
@php
    $url = route('invitation', ['token' => $department->token]);
    $description = $department->name.' · 15 Disember 2026 · 7.30 malam · '.config('invitation.venue');
    $share = 'https://wa.me/?text='.rawurlencode(config('invitation.title')."\n".$description."\n".$url);
    $closed = now()->greaterThanOrEqualTo(config('invitation.starts_at'));
@endphp
@section('meta')
    <meta property="og:type" content="website">
    <meta property="og:locale" content="ms_MY">
    <meta property="og:title" content="{{ config('invitation.title') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $url }}">
    <meta property="og:image" content="{{ asset('preview.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Kad jemputan Malam Sanjungan Budi, Sejambak Bakti">
@endsection
@section('body')
<script src="{{ asset('invitation.js') }}" defer></script>
@if(! $errors->any() && ! session('notice'))
    <dialog id="envelope" aria-labelledby="envelope-title">
        <div class="stationery">
            <p class="issuer">Majlis Bandaraya Iskandar Puteri</p>
            <p id="envelope-title">Malam Sanjungan Budi,<br><em>Sejambak Bakti</em></p>
            <div class="sealed-letter" aria-hidden="true">
                <div class="envelope-flap"></div>
                <img src="{{ asset('mbip.png') }}" alt="" width="60" height="57">
            </div>
            <p class="recipient"><span>Khas buat warga</span>{{ $department->name }}</p>
            <form method="dialog"><button class="open-invite" autofocus>Buka jemputan <span aria-hidden="true">&#8599;</span></button></form>
        </div>
    </dialog>
@endif
<main id="kad" class="invitation-page" tabindex="-1">
    <section class="cover">
        <div class="cover-inner text-center">
            <img class="crest" src="{{ asset('mbip.png') }}" width="80" height="76" alt="Jata Majlis Bandaraya Iskandar Puteri">
            <p class="eyebrow">Majlis Bandaraya Iskandar Puteri</p>
            <div class="flourish" aria-hidden="true">✦</div>
            <p class="invited">Sukacitanya menjemput warga</p>
            <p class="department">{{ $department->name }}</p>
            <h1>Malam Sanjungan Budi,<br><em>Sejambak Bakti</em></h1>
            <p class="event-date"><time datetime="{{ config('invitation.starts_at') }}">Selasa, 15 Disember 2026 · 7.30 malam</time><br>{{ config('invitation.venue') }}</p>
            <a href="#rsvp" class="btn btn-emerald px-4">{{ $closed ? 'Lihat status RSVP' : 'Jawab jemputan' }}</a>
        </div>
    </section>

    <div class="container event-content py-4 py-md-5">
        <div class="countdown" id="countdown" data-start="{{ config('invitation.starts_at') }}" hidden>
            <p class="eyebrow">Menjelang majlis</p>
            <div class="countdown-units" role="timer" aria-live="off">
                @foreach(['Hari', 'Jam', 'Minit', 'Saat'] as $unit)
                    <div><strong data-unit>00</strong><span>{{ $unit }}</span></div>
                @endforeach
            </div>
        </div>
        <div class="event-facts" id="lokasi">
            <div><span class="eyebrow">Tema pakaian</span><strong>{{ config('invitation.theme') }}</strong></div>
            <div><span class="eyebrow">Kuota jabatan</span><strong>{{ $department->quota }} orang</strong></div>
            <a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode(config('invitation.venue')) }}" rel="noreferrer">Lihat lokasi ↗</a>
        </div>
        <details class="panel mt-4">
            <summary>Atur cara majlis</summary>
            <dl class="programme mb-0 mt-3">
                @foreach(config('invitation.programme') as $time => $item)
                    <div><dt>{{ $time }}</dt><dd>{{ $item }}</dd></div>
                @endforeach
            </dl>
        </details>
        <section id="rsvp" class="panel mt-4" aria-labelledby="rsvp-heading">
            <h2 id="rsvp-heading">Pengesahan kehadiran</h2>
            @include('feedback')
            @if($closed)
                <p class="mb-0">RSVP telah ditutup.</p>
            @else
                <p>Permohonan tempat tertakluk kepada kelulusan PIC dan kuota jabatan.</p>
                <form method="post" action="{{ route('rsvp', ['token' => $department->token]) }}#rsvp">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="name" class="form-label">Nama penuh</label>
                            <input id="name" class="form-control" name="name" autocomplete="name" maxlength="160" required value="{{ old('name') }}">
                        </div>
                        <div class="col-md-5">
                            <label for="staff-no" class="form-label">Nombor staf</label>
                            <input id="staff-no" class="form-control" name="staff_no" maxlength="32" pattern="[A-Za-z0-9\-]+" required value="{{ old('staff_no') }}">
                        </div>
                    </div>
                    <fieldset class="mt-3">
                        <legend class="form-label fs-6">Kehadiran</legend>
                        <div class="form-check"><input class="form-check-input" type="radio" name="attendance" id="yes" value="yes" required @checked(old('attendance') === 'yes')><label class="form-check-label" for="yes">Mohon tempat</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="attendance" id="no" value="no" required @checked(old('attendance') === 'no')><label class="form-check-label" for="no">Tidak dapat hadir</label></div>
                    </fieldset>
                    <button class="btn btn-emerald mt-3">Hantar RSVP</button>
                </form>
            @endif
        </section>
        <p class="text-center small mt-4 mb-0">Majlis Bandaraya Iskandar Puteri</p>
    </div>
</main>
<nav class="invite-dock" aria-label="Pintasan jemputan">
    <a href="#kad">Kad</a>
    <a href="#lokasi">Lokasi</a>
    <a href="#rsvp">RSVP</a>
    <a href="{{ $share }}" rel="noreferrer">WhatsApp &#8599;</a>
</nav>
@endsection