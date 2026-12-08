@if(session('ok'))<p class="alert ok" role="status">{{ session('ok') }}</p>@endif
@if($errors->any())<ul class="alert err" role="alert">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
