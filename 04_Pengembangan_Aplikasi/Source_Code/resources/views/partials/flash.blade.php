<div class="toast-stack" role="status" aria-live="polite">
  @if(session('success') && !($hideSuccess ?? false))<div class="toast"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div></div>@endif
  @if(session('error'))<div class="toast err"><i class="bi bi-x-circle-fill"></i><div>{{ session('error') }}</div></div>@endif
  @if($errors->any() && ! $errors->has('login') && !($hideValidationSummary ?? false))<div class="toast err"><i class="bi bi-exclamation-triangle-fill"></i><div>@foreach(array_slice($errors->all(), 0, 3) as $msg)<div>{{ $msg }}</div>@endforeach @if($errors->count() > 3)<div>dan {{ $errors->count() - 3 }} kesalahan lainnya.</div>@endif</div></div>@endif
</div>
