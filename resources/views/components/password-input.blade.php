@props(['id', 'name', 'autocomplete' => 'off'])

<div class="pw-field">
    <input type="password" id="{{ $id }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required>
    <button type="button" class="pw-toggle" aria-label="Show password" aria-pressed="false"
            onclick="const i = document.getElementById('{{ $id }}'); const show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.setAttribute('aria-pressed', show); this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');">
        <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 4.06-5.06M9.9 4.24A9.1 9.1 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg>
    </button>
</div>

@once
    <style>
        .pw-field { position: relative; margin-bottom: 14px; }
        .pw-field input { margin-bottom: 0; padding-right: 48px; }
        .pw-toggle { position: absolute; top: 50%; right: 6px; display: grid; place-items: center; width: 38px; height: 38px; transform: translateY(-50%); background: none; border: 0; border-radius: 10px; color: #5d6b63; cursor: pointer; }
        .pw-toggle:hover { background: rgba(31, 77, 58, 0.1); color: #1f4d3a; }
        .pw-toggle svg { width: 20px; height: 20px; }
        .pw-toggle .eye-off { display: none; }
        .pw-toggle[aria-pressed="true"] .eye-on { display: none; }
        .pw-toggle[aria-pressed="true"] .eye-off { display: block; }
    </style>
@endonce
