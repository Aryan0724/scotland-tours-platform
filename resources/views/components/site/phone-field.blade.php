@props(['countries', 'country' => 'GB', 'number' => null, 'help' => 'Optional. We send a code to confirm it, then use it for trip updates.'])
<div class="field">
    <label for="f-phone">Mobile number</label>
    <div class="phone-row">
        <select name="phone_country" aria-label="Country code">
            @foreach ($countries as $c)
                <option value="{{ $c['code'] }}" @selected(old('phone_country', $country) === $c['code'])>{{ $c['name'] }} ({{ $c['dial'] }})</option>
            @endforeach
        </select>
        <input id="f-phone" name="phone" type="tel" autocomplete="tel-national" value="{{ old('phone', $number) }}" placeholder="7700 900000" @error('phone') aria-invalid="true" @enderror>
    </div>
    @if ($help)<span class="help">{{ $help }}</span>@endif
    @error('phone')<span class="msg err">{{ $message }}</span>@enderror
</div>
