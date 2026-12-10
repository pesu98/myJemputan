@extends('layout')
@section('title', config('invitation.title').' | myJemputan MBIP')
@php
    $url = $vip ? route('vip', $vip->short_code) : route('shared');
    $description = 'Jemputan MBIP · 15 Disember 2026 · 7.30 malam · '.config('invitation.venue');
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
            <p class="recipient"><span>Khas buat</span>{{ $vip->name ?? "Warga MBIP" }}</p>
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
            <p class="invited">Sukacitanya menjemput YB Dato’/ YBhg. Datuk/ Datin/ Tuan/ Puan</p>
            <p class="department">{{ $vip->name ?? "Warga MBIP" }} @if($vip)<small class="d-block">{{ $vip->role }}</small>@endif</p>
            <h1>Malam Sanjungan Budi,<br><em>Sejambak Bakti</em></h1>
            <p class="event-date">5 Rejab 1448 Hijrah<br><time datetime="{{ config('invitation.starts_at') }}">Selasa, 15 Disember 2026 · 7.30 malam</time><br><a href="#lokasi">{{ config('invitation.venue') }}</a></p>
            <div class="countdown" id="countdown" data-start="{{ config('invitation.starts_at') }}" hidden>
                <p class="eyebrow">Menjelang majlis</p>
                <div class="countdown-units" role="timer" aria-live="off">
                    @foreach(['Hari', 'Jam', 'Minit', 'Saat'] as $unit)
                        <div><strong data-unit>00</strong><span>{{ $unit }}</span></div>
                    @endforeach
                </div>
            </div>
            <a class="d-block mb-2" href="#aturcara">Lihat aturcara majlis</a>
            <a href="#rsvp" class="btn btn-emerald px-4">{{ $closed ? 'Lihat status RSVP' : 'Jawab jemputan' }}</a>
        </div>
    </section>

    <div class="container event-content py-4 py-md-5">
        <div class="event-facts">
            <div><span class="eyebrow">Tema pakaian</span><strong>{{ config('invitation.theme') }}</strong></div>
            <button type="button" id="music-toggle" class="btn btn-outline-success btn-sm" aria-pressed="false">Mainkan muzik</button>
        </div>
        <details id="lokasi" class="panel mt-4">
            <summary>Lokasi majlis</summary>
            @php($place = rawurlencode(config('invitation.venue').' Iskandar Puteri Johor'))
            <p class="mt-3">{{ config('invitation.venue') }}</p>
            <iframe title="Peta lokasi majlis" data-src="https://maps.google.com/maps?q={{ $place }}&amp;output=embed" referrerpolicy="no-referrer" style="width:100%;height:250px;border:0"></iframe>
            <div class="mt-2"><a href="https://www.google.com/maps/search/?api=1&amp;query={{ $place }}" rel="noreferrer">Google Maps ↗</a>
            </div>
        </details>
        @unless($vip)
        <details id="kuota" class="panel mt-4" data-url="{{ route('quotas') }}">
            <summary>Kuota semasa setiap jabatan</summary>
            <p class="quota-status mt-3" role="status"></p>
            <table class="table"><thead><tr><th>Jabatan</th><th>Diisi</th><th>Kuota</th><th>Baki</th></tr></thead><tbody></tbody></table>
        </details>
        @endunless
        <details class="panel mt-4" id="aturcara">
            <summary>Atur cara majlis</summary>
            <a class="d-block mt-3" href="{{ asset('aturcara.webp') }}" aria-label="Besarkan poster atur cara majlis">
                <img class="w-100 h-auto" src="{{ asset('aturcara.webp') }}" width="1680" height="2152" loading="lazy" alt="Aturcara Malam Sanjungan Budi, Sejambak Bakti">
            </a>
            <details class="programme-text mt-3">
                <summary>Baca versi teks</summary>
                <table class="table mt-3">
                    <thead><tr><th scope="col">Masa</th><th scope="col">Keterangan</th></tr></thead>
                    <tbody>
                        @foreach(config('invitation.programme') as [$time, $items])
                            <tr><th scope="row">{{ $time }}</th><td>
                                @foreach($items as $item)
                                    <p class="mb-2">{{ $item }}</p>
                                @endforeach
                            </td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </details>
        <section id="rsvp" class="tropical-form panel mt-4" aria-labelledby="rsvp-heading">
            <h2 id="rsvp-heading">Pengesahan kehadiran</h2>
            @include('feedback')
            @if(session('show_programme'))<a href="#aturcara">Sila lihat aturcara</a>@endif
            @if($closed)
                <p class="mb-0">RSVP telah ditutup.</p>
            @else
                @unless($vip)<p>Masukkan nombor pekerja untuk menyemak nama dan kuota jabatan anda.</p>@endunless
                <form method="post" action="{{ $url }}#rsvp">
                    @csrf
                    @unless($vip)
                    <label for="staff-no" class="form-label">Nombor pekerja</label>
                    <input id="staff-no" class="form-control" name="staff_no" maxlength="32" pattern="[A-Za-z0-9\-]+" required value="{{ old('staff_no') }}" data-url="{{ route('lookup') }}">
                    <div class="row g-3 mt-1">
                        <div class="col-md-6"><label for="staff-name">Nama penuh</label><input id="staff-name" class="form-control" readonly></div>
                        <div class="col-md-6"><label for="staff-department">Jabatan</label><input id="staff-department" class="form-control" readonly></div>
                    </div>
                    <p id="staff-message" class="small mt-2" role="status"></p>
                    @endunless
                    <fieldset class="mt-3">
                        <legend class="form-label fs-6">Kehadiran</legend>
                        <div class="form-check"><input class="form-check-input" type="radio" name="attendance" id="yes" value="yes" required @checked(old('attendance') === 'yes')><label class="form-check-label" for="yes">Hadir</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="attendance" id="no" value="no" required @checked(old('attendance') === 'no')><label class="form-check-label" for="no">Tidak Hadir</label></div>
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