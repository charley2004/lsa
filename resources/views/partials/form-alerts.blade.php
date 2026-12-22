@if (session('status'))
    <div class="alert alert--success" role="status"><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
    <div class="alert alert--error" role="alert"><p>Please check the {{ $errors->count() === 1 ? 'field' : 'fields' }} below.</p></div>
@endif
