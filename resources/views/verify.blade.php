@extends('layout')
@section('body')
<main class="container event-content py-5">
    <section class="panel login-box mx-auto">
        <h1 class="h2">Sahkan e-mel rasmi</h1>
        <p>Tekan butang di bawah untuk mengesahkan respons RSVP anda.</p>
        <form method="post" action="{{ $action }}">
            @csrf
            <button class="btn btn-emerald">Sahkan RSVP</button>
        </form>
    </section>
</main>
@endsection