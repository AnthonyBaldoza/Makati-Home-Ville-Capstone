@props(['title', 'subtitle' => null])

<div class="auth-page">
    <div class="auth-card">
        <section class="auth-main">
            <a class="auth-brand" href="{{ url('/') }}">
                <span class="auth-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
                </span>
                Makati Home Ville
            </a>

            <div class="auth-form">
                <h1>{{ $title }}</h1>
                @if ($subtitle)
                    <p class="auth-sub">{{ $subtitle }}</p>
                @endif

                {{ $slot }}
            </div>

            <p class="auth-foot">Makati Home Ville Homeowners Association, Dayap, Calauan, Laguna</p>
        </section>

        <aside class="auth-visual" aria-hidden="true">
            <div class="visual-copy">
                <h2>Your community, all in one place</h2>
                <p>Announcements, complaints, reservations, and events for every homeowner.</p>
            </div>

            <div class="chip chip-amber">
                <strong>Community Meeting</strong>
                <span>Saturday, 4:00 PM</span>
            </div>
            <div class="chip chip-dark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-6"/></svg>
                <div>
                    <strong>Complaint resolved</strong>
                    <span>Garbage collection</span>
                </div>
            </div>
            <div class="chip chip-light">
                <strong>Community House</strong>
                <span class="chip-ok">Reservation approved</span>
            </div>

            <svg class="visual-art" viewBox="0 0 400 170" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" preserveAspectRatio="xMidYMax meet">
                <path d="M0 160h400"/>
                <path d="M24 160v-52l36-28 36 28v52"/><path d="M50 160v-26h20v26"/><path d="M90 132v-14h-12"/>
                <path d="M118 160V92l48-36 48 36v68"/><path d="M152 160v-34h28v34"/><path d="M152 100h28"/><path d="M134 112h10v14h-10z"/>
                <path d="M236 160v-56l34-26 34 26v56"/><path d="M262 160v-24h18v24"/>
                <path d="M330 160v-40l30-22 30 22v40"/><path d="M352 160v-20h16v20"/>
                <path d="M104 160v-22"/><circle cx="104" cy="128" r="9"/>
                <path d="M318 160v-18"/><circle cx="318" cy="134" r="7"/>
            </svg>
        </aside>
    </div>
</div>
