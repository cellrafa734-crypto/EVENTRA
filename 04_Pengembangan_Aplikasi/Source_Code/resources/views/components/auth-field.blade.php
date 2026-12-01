@props([
  'name',
  'label',
  'type' => 'text',
  'icon' => 'bi-input-cursor-text',
  'required' => false,
  'hint' => null,
  'value' => null,
  'options' => [],
  'autocomplete' => null,
  'inputmode' => null,
  'placeholder' => '',
  'minlength' => null,
  'maxlength' => null,
  'pattern' => null,
  'datalist' => null,
  'rows' => 4,
  'strength' => false,
])
@php
  $id = 'f-'.$name;
  $hasError = $errors->has($name);
  $resolvedValue = old($name, $value);
@endphp
<div class="form-group au-field @if($hasError) au-has-error @endif" data-au-field="{{ $name }}" data-au-stagger>
  <label class="form-label" for="{{ $id }}">
    {{ $label }} @if($required)<span class="au-required-mark" aria-hidden="true">*</span>@endif
  </label>
  <div class="input-icon au-input-wrap @if($type === 'textarea') au-textarea-wrap @endif">
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @if($type === 'select')
      <select
        class="form-select au-control @if($hasError) is-invalid au-invalid @endif"
        id="{{ $id }}"
        name="{{ $name }}"
        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
        aria-describedby="hint-{{ $name }} error-{{ $name }} client-error-{{ $name }}"
        @if($required) required @endif
        @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes }}
      >
        @foreach($options as $optionValue => $optionLabel)
          <option value="{{ $optionValue }}" @selected((string)$resolvedValue === (string)$optionValue)>{{ $optionLabel }}</option>
        @endforeach
      </select>
    @elseif($type === 'textarea')
      <textarea
        class="form-control au-control @if($hasError) is-invalid au-invalid @endif"
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
        aria-describedby="hint-{{ $name }} error-{{ $name }} client-error-{{ $name }}"
        @if($required) required @endif
        @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if($maxlength) maxlength="{{ $maxlength }}" @endif
        {{ $attributes }}
      >{{ $resolvedValue }}</textarea>
    @else
      <input
        class="form-control au-control @if($type === 'password') au-password-control @endif @if($hasError) is-invalid au-invalid @endif"
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        value="{{ $type === 'password' ? '' : $resolvedValue }}"
        placeholder="{{ $placeholder }}"
        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
        aria-describedby="hint-{{ $name }} error-{{ $name }} client-error-{{ $name }} @if($type === 'password') caps-{{ $name }} @endif"
        @if($required) required @endif
        @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if($inputmode) inputmode="{{ $inputmode }}" @endif
        @if($minlength) minlength="{{ $minlength }}" @endif
        @if($maxlength) maxlength="{{ $maxlength }}" @endif
        @if($pattern) pattern="{{ $pattern }}" @endif
        @if($datalist) list="{{ $datalist }}" @endif
        @if($type === 'password') data-au-password @endif
        @if($strength) data-au-password-strength @endif
        {{ $attributes }}
      >
    @endif
    @if($type === 'password')
      <button
        class="au-password-toggle"
        type="button"
        aria-label="Tampilkan kata sandi"
        aria-pressed="false"
        aria-controls="{{ $id }}"
        data-au-password-toggle
      >
        <i class="bi bi-eye" aria-hidden="true"></i>
      </button>
    @endif
  </div>

  @if($strength)
    <div class="au-password-strength">
      <div class="au-strength-meter" role="meter" aria-label="Kekuatan kata sandi" aria-valuemin="0" aria-valuemax="4" aria-valuenow="0" aria-valuetext="Belum diisi" data-au-strength-meter>
        <span></span><span></span><span></span><span></span>
      </div>
      <small class="au-strength-label" data-au-strength-label>Kekuatan kata sandi</small>
    </div>
    <ul class="au-password-rules" aria-label="Syarat kata sandi">
      <li data-au-password-rule="length"><i class="bi bi-circle" aria-hidden="true"></i>Minimal 8 karakter</li>
      <li data-au-password-rule="letter"><i class="bi bi-circle" aria-hidden="true"></i>Mengandung huruf</li>
      <li data-au-password-rule="number"><i class="bi bi-circle" aria-hidden="true"></i>Mengandung angka</li>
    </ul>
  @endif

  <div class="au-help" id="hint-{{ $name }}">{{ $hint }}</div>
  <div class="au-error" id="error-{{ $name }}" role="alert" data-au-server-error @if(!$hasError) hidden @endif>
    @if($hasError)
      <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
      <span>{{ $errors->first($name) }}</span>
    @endif
  </div>
  <div class="au-error" id="client-error-{{ $name }}" role="alert" data-au-client-error hidden></div>
  @if($type === 'password')
    <p class="au-caps-warning" id="caps-{{ $name }}" role="status" aria-live="polite" hidden>
      <i class="bi bi-capslock-fill" aria-hidden="true"></i> Caps Lock aktif
    </p>
  @endif
  @if($attributes->has('data-au-username'))
    <p class="au-username-status" data-au-username-status aria-live="polite">
      Gunakan 3–30 karakter huruf, angka, atau strip.
    </p>
  @endif
</div>
