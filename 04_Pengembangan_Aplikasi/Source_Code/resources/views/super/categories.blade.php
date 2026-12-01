@extends('layouts.dashboard')
@section('title','Kategori Event')
@section('content')
@php
  $icons = ['bi-mic','bi-tools','bi-trophy','bi-balloon','bi-easel','bi-people','bi-heart-pulse','bi-cpu','bi-palette','bi-book','bi-megaphone','bi-calendar-event',
            'bi-music-note-beamed','bi-camera','bi-camera-video','bi-film','bi-laptop','bi-code-slash','bi-controller','bi-brush','bi-lightbulb','bi-rocket-takeoff',
            'bi-globe','bi-mortarboard','bi-award','bi-star','bi-puzzle','bi-building','bi-chat-dots','bi-headphones','bi-joystick','bi-journal-text',
            'bi-graph-up','bi-bar-chart','bi-cup-hot','bi-bicycle','bi-flag','bi-gift','bi-ticket-perforated','bi-translate','bi-tree','bi-shield-check','bi-speaker','bi-emoji-smile'];
  $total = $categories->count();
  $active = $categories->where('is_active', true)->count();
  $eventSum = (int) $categories->sum('events_count');
  $maxEvents = max(1, (int) $categories->max('events_count'));
  $top = $categories->sortByDesc('events_count')->first();
  $addSubmitted = $errors->any() && ! old('_edit');
  $forms = collect([null])->concat($categories);
@endphp
<link rel="stylesheet" href="{{ asset('assets/css/pages/categories.css') }}">

<div class="pg-cat" data-pg-cat>
  <header class="pg-cat-head">
    <div>
      <h1>Kategori Event</h1>
      <p>Koleksi kategori yang tersedia untuk semua kampus.</p>
    </div>
    <button type="button" class="ds-button ds-button-primary" data-modal="m-add"><i class="bi bi-plus-lg"></i> Tambah Kategori</button>
  </header>

  <section class="pg-cat-stats" aria-label="Ringkasan kategori">
    <div class="pg-cat-stat"><span>Total kategori</span><strong data-ds-count="{{ $total }}">{{ $total }}</strong></div>
    <div class="pg-cat-stat"><span>Aktif</span><strong data-ds-count="{{ $active }}">{{ $active }}</strong></div>
    <div class="pg-cat-stat"><span>Event terkait</span><strong data-ds-count="{{ $eventSum }}">{{ $eventSum }}</strong></div>
    <div class="pg-cat-stat"><span>Terpopuler</span><strong class="is-text">{{ $top && $top->events_count > 0 ? $top->name : '—' }}</strong></div>
  </section>

  <div class="pg-cat-toolbar">
    <p class="pg-cat-count">{{ $total }} kategori</p>
    <div class="pg-cat-views" role="group" aria-label="Tampilan">
      <button type="button" data-pg-view="grid" aria-pressed="true"><i class="bi bi-grid"></i> Kartu</button>
      <button type="button" data-pg-view="list" aria-pressed="false"><i class="bi bi-list-ul"></i> Daftar</button>
    </div>
  </div>

  @if($categories->isEmpty())
    <div class="pg-cat-empty">
      <x-empty icon="bi-tags" text="Belum ada kategori."/>
      <button type="button" class="ds-button ds-button-primary" data-modal="m-add"><i class="bi bi-plus-lg"></i> Tambah kategori pertama</button>
    </div>
  @endif

  <div class="pg-cat-grid" data-pg-wrap data-view="grid">
    @foreach($categories as $c)
    @php $share = $eventSum > 0 ? round($c->events_count / $eventSum * 100) : 0; @endphp
    <article class="pg-cat-card ds-spotlight{{ $c->is_active ? '' : ' is-off' }}" data-ds-spotlight data-tone="{{ $loop->index % 5 }}" style="--i:{{ min($loop->index, 10) }}">
      <div class="pg-cat-main">
        <span class="pg-cat-badge"><i class="bi {{ $c->icon }}"></i></span>
        <div class="pg-cat-text">
          <h2>{{ $c->name }}</h2>
          <p>{{ $c->description ?: 'Belum ada deskripsi.' }}</p>
        </div>
      </div>
      <div class="pg-cat-usage">
        <div class="pg-cat-usage-top"><span><strong>{{ $c->events_count }}</strong> event</span><small>{{ $share }}%</small></div>
        <span class="pg-cat-track"><i style="--fill:{{ round($c->events_count / $maxEvents * 100) }}%"></i></span>
      </div>
      <div class="pg-cat-foot">
        <form method="post" action="{{ route('super.categories.update',$c) }}" class="pg-cat-toggle">
          @csrf @method('PUT')
          <input type="hidden" name="_edit" value="{{ $c->id }}">
          <input type="hidden" name="name" value="{{ $c->name }}">
          <input type="hidden" name="icon" value="{{ $c->icon }}">
          <input type="hidden" name="description" value="{{ $c->description }}">
          <label class="pg-cat-switch">
            <input type="checkbox" name="is_active" value="1" role="switch" @checked($c->is_active) aria-label="Kategori {{ $c->name }} aktif" data-pg-autosubmit>
            <span class="pg-cat-switch-ui" aria-hidden="true"></span>
            <em class="is-on">Aktif</em><em class="is-off">Nonaktif</em>
          </label>
          <noscript><button class="btn btn-outline btn-sm">Simpan</button></noscript>
        </form>
        <div class="pg-cat-actions">
          <button type="button" class="btn btn-outline btn-sm" data-modal="m-e{{ $c->id }}"><i class="bi bi-pencil"></i> Edit</button>
          @if($c->events_count > 0)
            <span title="Masih dipakai {{ $c->events_count }} event. Nonaktifkan saja."><button type="button" class="btn btn-soft-danger btn-sm" disabled aria-label="Tidak bisa dihapus, masih dipakai {{ $c->events_count }} event"><i class="bi bi-trash"></i></button></span>
          @else
            <form method="post" action="{{ route('super.categories.destroy',$c) }}">@csrf @method('DELETE')
              <button class="btn btn-soft-danger btn-sm" data-confirm="Hapus kategori {{ $c->name }}?" aria-label="Hapus {{ $c->name }}"><i class="bi bi-trash"></i></button>
            </form>
          @endif
        </div>
      </div>
    </article>
    @endforeach
  </div>
</div>

{{-- Satu modal untuk tambah ($c = null) dan satu per kategori untuk edit --}}
@foreach($forms as $c)
@php
  $isAdd = $c === null;
  $id = $isAdd ? 'm-add' : 'm-e'.$c->id;
  $submitted = $isAdd ? $addSubmitted : ($errors->any() && (int) old('_edit') === $c->id);
  $val = fn ($key, $fallback) => $submitted ? old($key, $fallback) : $fallback;
  $curIcon = $val('icon', $isAdd ? 'bi-calendar-event' : $c->icon);
  $curName = $val('name', $isAdd ? '' : $c->name);
  $curDesc = $val('description', $isAdd ? '' : $c->description);
  $curActive = $submitted ? (bool) old('is_active') : ($isAdd ? true : $c->is_active);
  $list = in_array($curIcon, $icons) ? $icons : array_merge([$curIcon], $icons);
  $tone = $isAdd ? $categories->count() % 5 : ($categories->search(fn ($x) => $x->id === $c->id) % 5);
@endphp
<div class="modal-bg {{ $submitted ? 'open' : '' }}" id="{{ $id }}">
  <div class="modal pg-cat-modal">
    <form method="post" class="pg-cat-form" data-tone="{{ $tone }}" action="{{ $isAdd ? route('super.categories.store') : route('super.categories.update',$c) }}">
      @csrf
      @unless($isAdd) @method('PUT') <input type="hidden" name="_edit" value="{{ $c->id }}"> @endunless
      <div class="modal-head"><h3 class="mb-0">{{ $isAdd ? 'Tambah Kategori Global' : 'Edit Kategori' }}</h3></div>
      <div class="modal-body pg-cat-modal-body">
        <div class="pg-cat-fields">
          <div class="form-group">
            <label class="form-label" for="{{ $id }}-name">Nama <span class="req">*</span></label>
            <input class="form-control @if($submitted && $errors->has('name')) is-invalid @endif" id="{{ $id }}-name" name="name" value="{{ $curName }}" maxlength="100" required data-pv="name" @if($submitted && $errors->has('name')) aria-describedby="{{ $id }}-name-err" @endif>
            @if($submitted) @error('name')<div class="invalid-msg" id="{{ $id }}-name-err" role="alert"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>@enderror @endif
          </div>
          <div class="form-group">
            <label class="form-label" for="{{ $id }}-desc">Deskripsi</label>
            <textarea class="form-control" id="{{ $id }}-desc" name="description" rows="2" maxlength="500" data-pv="desc">{{ $curDesc }}</textarea>
            <div class="hint pg-cat-counter"><span data-pv-count>{{ mb_strlen((string) $curDesc) }}</span>/500</div>
            @if($submitted) @error('description')<div class="invalid-msg" role="alert">{{ $message }}</div>@enderror @endif
          </div>
          <fieldset class="form-group pg-cat-iconset">
            <legend class="form-label">Ikon</legend>
            <div class="pg-cat-iconsearch"><i class="bi bi-search"></i><input type="search" placeholder="Cari ikon…" aria-label="Cari ikon" data-pv-iconsearch></div>
            <div class="pg-cat-icons" role="radiogroup" aria-label="Pilih ikon">
              @foreach($list as $ic)
              <label class="pg-cat-icon" title="{{ $ic }}" data-name="{{ $ic }}">
                <input type="radio" name="icon" value="{{ $ic }}" aria-label="{{ $ic }}" @checked($curIcon === $ic) data-pv="icon">
                <span><i class="bi {{ $ic }}"></i></span>
              </label>
              @endforeach
            </div>
            @if($submitted) @error('icon')<div class="invalid-msg" role="alert">{{ $message }}</div>@enderror @endif
          </fieldset>
          @unless($isAdd)
          <label class="check"><input type="checkbox" name="is_active" value="1" @checked($curActive)> Aktif</label>
          @endunless
        </div>
        <aside class="pg-cat-previewcol" aria-label="Pratinjau">
          <p class="pg-cat-previewlabel">Pratinjau di landing</p>
          <div class="pg-cat-preview">
            <span class="pg-cat-preview-ico"><i class="bi {{ $curIcon }}" data-pv-icon></i></span>
            <strong data-pv-name>{{ $curName ?: 'Nama kategori' }}</strong>
            <small data-pv-desc>{{ $curDesc ?: 'Deskripsi singkat kategori.' }}</small>
          </div>
        </aside>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-outline" data-close>Batal</button><button class="ds-button ds-button-primary">{{ $isAdd ? 'Tambah' : 'Simpan' }}</button></div>
    </form>
  </div>
</div>
@endforeach

<script type="module" src="{{ asset('assets/js/pages/categories.js') }}"></script>
@endsection