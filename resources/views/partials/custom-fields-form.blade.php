{{-- Custom Fields Form Partial --}}
{{-- Usage: @include('partials.custom-fields-form', ['customFields' => $customFields, 'customFieldValues' => $customFieldValues ?? collect()]) --}}
@if(isset($customFields) && $customFields->count())
    <hr class="my-3">
    <h6 class="fw-semibold text-primary"><i class="bi bi-input-cursor-text me-2"></i>Custom Fields</h6>

    @foreach($customFields as $cf)
        @php
            $cfValue = old('custom_field.' . $cf->id, isset($customFieldValues) ? ($customFieldValues[$cf->id] ?? '') : '');
            $columnClass = $cf->field_type === 'textarea' ? 'col-md-12' : 'col-md-4';
        @endphp
        <div class="{{ $columnClass }}">
            <label class="form-label">
                {{ $cf->name }}
                @if($cf->is_required) <span class="text-danger">*</span> @endif
            </label>

            @switch($cf->field_type)
                @case('text')
                    <input type="text" name="custom_field[{{ $cf->id }}]" class="form-control"
                        value="{{ $cfValue }}" {{ $cf->is_required ? 'required' : '' }}>
                    @break
                @case('textarea')
                    <textarea name="custom_field[{{ $cf->id }}]" class="form-control" rows="2"
                        {{ $cf->is_required ? 'required' : '' }}>{{ $cfValue }}</textarea>
                    @break
                @case('number')
                    <input type="number" name="custom_field[{{ $cf->id }}]" class="form-control"
                        value="{{ $cfValue }}" step="any" {{ $cf->is_required ? 'required' : '' }}>
                    @break
                @case('date')
                    <input type="date" name="custom_field[{{ $cf->id }}]" class="form-control"
                        value="{{ $cfValue }}" {{ $cf->is_required ? 'required' : '' }}>
                    @break
                @case('select')
                    <select name="custom_field[{{ $cf->id }}]" class="form-select" {{ $cf->is_required ? 'required' : '' }}>
                        <option value="">-- Select --</option>
                        @foreach($cf->options_array as $opt)
                            <option value="{{ $opt }}" {{ $cfValue == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                    @break
                @case('checkbox')
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="custom_field[{{ $cf->id }}]" value="1"
                            id="cf_{{ $cf->id }}" {{ $cfValue == '1' ? 'checked' : '' }}>
                        <label class="form-check-label" for="cf_{{ $cf->id }}">Yes</label>
                    </div>
                    @break
            @endswitch
        </div>
    @endforeach
@endif
