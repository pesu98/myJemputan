@if(session('notice'))
    <p class="alert alert-success" role="status">{{ session('notice') }}</p>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif