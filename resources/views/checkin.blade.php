@extends('layout')
@section('title', 'Daftar hadir di majlis | MBIP')
@section('body')
<main class="container event-content py-5"><section class="panel tropical-form">
    <p class="eyebrow">{{ config('invitation.title') }}</p><h1>Daftar hadir di majlis</h1>
    @include('feedback')
    @if(now('Asia/Kuala_Lumpur')->toDateString() === substr(config('invitation.starts_at'), 0, 10))
    <form method="post" action="{{ request()->fullUrl() }}">@csrf
        <label for="number" class="form-label">Nombor pekerja</label>
        <input class="form-control" id="number" name="staff_no" required maxlength="32" autofocus>
        <button class="btn btn-emerald mt-3">Sahkan kehadiran saya</button>
    </form>
    @else<p>Daftar hadir dibuka pada 15 Disember 2026.</p>@endif
</section></main>
@endsection
