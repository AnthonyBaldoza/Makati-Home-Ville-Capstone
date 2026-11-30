@props(['roles' => ['Resident', 'HOA Admin', 'Facility Staff'], 'selected' => null, 'legend' => 'Login as'])

@php
    $icons = [
        'Resident' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'HOA Admin' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'Facility Staff' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    ];
@endphp

<fieldset class="role-picker">
    <legend>{{ $legend }}</legend>
    @foreach ($roles as $roleName)
        <label class="role-option">
            <input type="radio" name="role" value="{{ $roleName }}" @checked($selected === $roleName) required>
            <span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$roleName] ?? $icons['Resident'] !!}</svg>
                {{ $roleName }}
            </span>
        </label>
    @endforeach
</fieldset>
