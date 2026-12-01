@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'options' => null, 'placeholder' => '', 'rows' => 4, 'attrs' => ''])
@php $val = old($name, $value); @endphp
<div class="form-group">
  <label class="form-label" for="f-{{ $name }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
  @if($type === 'select')
    <select class="form-select @error($name) is-invalid @enderror" id="f-{{ $name }}" name="{{ $name }}" {!! $attrs !!}>
      @foreach($options as $k => $o)<option value="{{ $k }}" @selected((string)$val === (string)$k)>{{ $o }}</option>@endforeach
    </select>
  @elseif($type === 'textarea')
    <textarea class="form-control @error($name) is-invalid @enderror" id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}" {!! $attrs !!}>{{ $val }}</textarea>
  @else
    <input class="form-control @error($name) is-invalid @enderror" id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' || $type === 'file' ? '' : $val }}" placeholder="{{ $placeholder }}" {!! $attrs !!} @if($required && $type!=='file') required @endif>
  @endif
  @if($hint)<div class="hint">{{ $hint }}</div>@endif
  @error($name)<div class="invalid-msg"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>@enderror
</div>
