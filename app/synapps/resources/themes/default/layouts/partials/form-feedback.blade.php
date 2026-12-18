@if(session('success'))
    <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
@endif
@if($errors->any())
    <ul role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
@endif
