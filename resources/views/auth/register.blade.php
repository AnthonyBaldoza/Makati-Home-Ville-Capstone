@extends('layouts.app')
@section('title', 'Register | Makati Home Ville')
@section('bare', '1')
@section('content')
    <x-auth-shell title="Create your account" subtitle="Residents need their block and lot. HOA Admin and Facility Staff need an access code.">

        @if ($errors->any())
            <ul class="error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <x-role-picker legend="Register as" :roles="$roles" :selected="old('role', 'Resident')" />

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>

            <div id="resident-fields" class="field-row">
                <div>
                    <label for="block">Block</label>
                    <input type="text" id="block" name="block" value="{{ old('block') }}">
                </div>
                <div>
                    <label for="lot">Lot</label>
                    <input type="text" id="lot" name="lot" value="{{ old('lot') }}">
                </div>
            </div>

            <label for="mobile_number">Mobile Number (09XXXXXXXXX)</label>
            <input type="text" id="mobile_number" name="mobile_number" value="{{ old('mobile_number') }}" inputmode="numeric" autocomplete="tel" required>

            <div id="code-field" hidden>
                <label for="access_code">Access code (From the HOA)</label>
                <input type="password" id="access_code" name="access_code" autocomplete="off">
            </div>

            <label for="password">Password</label>
            <x-password-input id="password" name="password" autocomplete="new-password" />

            <label for="password_confirmation">Confirm Password</label>
            <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" />

            <button type="submit" class="btn">Register</button>
        </form>

        <p>Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </x-auth-shell>

    <script>
        const roleRadios = document.querySelectorAll('input[name="role"]');

        function toggleFields() {
            const selected = document.querySelector('input[name="role"]:checked');
            const isResident = !selected || selected.value === 'Resident';
            document.getElementById('resident-fields').hidden = !isResident;
            document.getElementById('code-field').hidden = isResident;
        }

        roleRadios.forEach((radio) => radio.addEventListener('change', toggleFields));
        toggleFields();
    </script>
@endsection
