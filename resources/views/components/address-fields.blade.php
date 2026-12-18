<fieldset {{ $attributes->merge(['data-bd-geo-address' => '']) }}>
    @foreach ($options as $field => $fieldOptions)
        @continue($field === 'union' && !$showUnion)
        @continue($field === 'postCode' && !$showPostCode)
        <label>
            <span>{{ $labels[$field] }}</span>
            <select
                name="{{ $name }}[{{ $field }}]"
                data-bd-geo-field="{{ $field }}"
                @disabled($fieldOptions === [])
            >
                <option value="">{{ $selectLabel }}</option>
                @foreach ($fieldOptions as $option)
                    <option value="{{ $option['value'] }}" @selected($selected[$field] === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
        </label>
    @endforeach

    @if ($showStreet)
        <label>
            <span>{{ $labels['street'] }}</span>
            <input name="{{ $name }}[street]" type="text" value="{{ $values['street'] ?? '' }}">
        </label>
    @endif

    <script type="application/json" data-bd-geo-options>{!! json_encode($dependentOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
</fieldset>
