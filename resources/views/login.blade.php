@extends('layout')
@section('body')
<main class="container event-content py-5">
    <section class="panel login-box mx-auto">
        <img class="mb-3" src="{{ asset('mbip.png') }}" width="61" height="58" alt="Jata MBIP">
        <h1 class="h2">Log masuk pengurusan</h1>
        <p>myJemputan MBIP</p>
        @include('feedback')
        <form method="post" action="{{ route('login') }}">
            @csrf
            <label class="form-label" for="email">E-mel</label>
            <input class="form-control mb-3" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            <label class="form-label" for="password">Kata laluan</label>
            <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="btn btn-emerald w-100">Log masuk</button>
        </form>
    </section>
</main>
@endsection