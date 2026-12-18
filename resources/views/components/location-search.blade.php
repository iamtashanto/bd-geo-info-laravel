@props([
    'endpoint',
    'name' => 'location',
    'language' => 'en',
    'label' => null,
])

<div {{ $attributes->merge(['data-bd-geo-search' => '', 'data-endpoint' => $endpoint, 'data-language' => $language]) }}>
    <label>
        {{ $label ?? ($language === 'bn' ? 'বাংলাদেশের ঠিকানা খুঁজুন' : 'Search Bangladesh locations') }}
        <input data-bd-geo-query type="search" autocomplete="off">
    </label>
    <input data-bd-geo-location type="hidden" name="{{ $name }}">
    <ul data-bd-geo-results aria-live="polite" hidden></ul>
</div>
