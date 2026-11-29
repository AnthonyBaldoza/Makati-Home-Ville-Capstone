@props(['title', 'subtitle' => null])

<div class="auth-page">
    <aside class="auth-aside">
        <a class="auth-brand" href="{{ url('/') }}">
            <span class="auth-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
            </span>
            Makati Home Ville
        </a>

        <div class="auth-pitch">
            <h2>The homeowners portal for Dayap, Calauan, Laguna</h2>
            <ul>
                <li><strong>Announcements</strong> Read notices from the HOA.</li>
                <li><strong>Complaints</strong> Report a problem with photos or video and follow its status.</li>
                <li><strong>Reservations</strong> Request the Community House for your event.</li>
            </ul>
        </div>

        <svg class="auth-art" viewBox="0 0 320 140" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10 130h300"/>
            <path d="M30 130V80l40-30 40 30v50"/><path d="M58 130v-28h24v28"/>
            <path d="M130 130V70l50-38 50 38v60"/><path d="M165 130v-34h30v34"/><path d="M165 60h30"/>
            <path d="M250 130V88l32-24 32 24v42"/><path d="M272 130v-22h20v22"/>
        </svg>
    </aside>

    <section class="auth-main">
        <div class="auth-form">
            <h1>{{ $title }}</h1>
            @if ($subtitle)
                <p class="auth-sub">{{ $subtitle }}</p>
            @endif

            {{ $slot }}
        </div>
    </section>
</div>
