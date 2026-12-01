{{-- Modal alasan (tolak/batal): <button data-modal="id" data-action="url" data-name="..."> --}}
@props(['id', 'title', 'field', 'label', 'button' => 'Kirim', 'danger' => true])
<div class="modal-bg" id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-t"><div class="modal">
  <form method="post" action="#">@csrf
    <div class="modal-head"><h3 id="{{ $id }}-t" class="mb-0">{{ $title }}</h3><button type="button" class="btn btn-ghost btn-sm" data-close aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body"><p class="muted" data-fill="name"></p><div class="form-group mb-0"><label class="form-label">{{ $label }} <span class="req">*</span></label><textarea class="form-control" name="{{ $field }}" required minlength="5" maxlength="1000" placeholder="Tuliskan alasan yang jelas...">{{ old($field) }}</textarea>
    @error($field)<div class="invalid-msg">{{ $message }}</div>@enderror</div></div>
    <div class="modal-foot"><button type="button" class="btn btn-outline" data-close>Batal</button><button class="btn {{ $danger ? 'btn-danger' : 'btn-primary' }}">{{ $button }}</button></div>
  </form></div></div>
