@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{-- success messages are written by the app (user text is escaped in the controller) --}}
        <i class="bi bi-check-circle"></i> {!! session('success') !!}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle"></i> Please fix the following:
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
