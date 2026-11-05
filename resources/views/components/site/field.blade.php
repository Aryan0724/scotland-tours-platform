@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'help' => null])
<div class="field">
    <label for="f-{{ $name }}">{{ $label }}@if ($required) <span class="req">*</span>@endif</label>
    <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" @if ($required) required @endif {{ $attributes }} @error($name) aria-invalid="true" aria-describedby="e-{{ $name }}" @enderror>
    @if ($help)<span class="help">{{ $help }}</span>@endif
    @error($name)<span class="msg err" id="e-{{ $name }}">{{ $message }}</span>@enderror
</div>
