@extends('layouts.app')
@section('title', 'Facility Reservations')
@section('content')
<style>
    /* Sariling buttons: laging kita, hindi nakadepende sa hover */
    .rv-btn, .rv-btn-out, .rv-btn-danger {
        display:inline-block; padding:9px 16px; border-radius:8px; font:inherit; font-weight:700; font-size:14px;
        cursor:pointer; text-decoration:none; line-height:1.2; border:2px solid #1f4d3d;
    }
    .rv-btn { background:#1f4d3d; color:#fff; }
    .rv-btn:hover { background:#163a2e; border-color:#163a2e; color:#fff; }
    .rv-btn-out { background:#fff; color:#1f4d3d; }
    .rv-btn-out:hover { background:#e8f1ed; color:#1f4d3d; }
    .rv-btn-danger { background:#b91c1c; border-color:#b91c1c; color:#fff; }
    .rv-btn-danger:hover { background:#991b1b; border-color:#991b1b; color:#fff; }

    .rv-bar { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin:12px 0; }
    .rv-bar select { padding:8px 10px; border:1px solid #cbd5d0; border-radius:8px; }
    .rv-alert { padding:10px 14px; border-radius:8px; margin:8px 0; font-size:14px; }
    .rv-alert.err { background:#fde8e8; color:#9b1c1c; border:1px solid #f5b5b5; }
    .rv-alert.ok { background:#e3f4ea; color:#1f5c4d; border:1px solid #b6dfc6; }
    .rv-legend { display:flex; gap:14px; flex-wrap:wrap; font-size:13px; margin-top:10px; }
    .rv-legend i { display:inline-block; width:12px; height:12px; border-radius:3px; margin-right:5px; vertical-align:middle; }
    .rv-modal { position:fixed; inset:0; background:rgba(0,0,0,.45); display:none; align-items:center; justify-content:center; z-index:1000; padding:16px; }
    .rv-modal.open { display:flex; }
    .rv-box { background:#fff; color:#1b2b24; border-radius:12px; padding:20px; width:100%; max-width:440px; max-height:90vh; overflow:auto; }
    .rv-box label { display:block; font-weight:700; font-size:13px; margin:12px 0 4px; }
    .rv-box input, .rv-box select, .rv-box textarea { width:100%; padding:9px 10px; border:1px solid #cbd5d0; border-radius:8px; box-sizing:border-box; font:inherit; }
    .rv-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:16px; }
    .rv-err { color:#9b1c1c; background:#fde8e8; border-radius:8px; padding:8px 10px; margin-top:10px; font-size:13px; display:none; }
    .rv-badge { display:inline-block; padding:2px 10px; border-radius:999px; color:#fff; font-size:12px; }
    .rv-row { margin:6px 0; font-size:14px; }
    .fc-event { cursor:pointer; }

</style>

<div class="page-head">
    <h1>Facility Reservations</h1>
    <div class="actions">
        <button type="button" class="btn" id="btnNew">Reserve a facility</button>
        <a class="btn btn-outline" href="{{ route('reservations.list') }}">Table view</a>
    </div>
</div>

<div class="card">
    <div class="cal-bar">
        <select id="facilityFilter" aria-label="Filter by facility">
            <option value="">All facilities</option>
            @foreach ($facilities as $f)
                <option value="{{ $f->id }}">{{ $f->name }}</option>
            @endforeach
        </select>
        <div class="cal-legend">
            <span style="--dot:#1f5c4d">Approved</span>
            <span style="--dot:#b8860b">Pending</span>
            <span style="--dot:#b91c1c">Declined</span>
            <span style="--dot:#7f1d1d">Full (no slots left)</span>
        </div>
    </div>

    <div id="rvAlert" class="rv-alert" hidden></div>
    <div id="calendar"></div>
</div>

{{-- Reserve / Edit form --}}
<div class="rv-modal" id="formModal">
    <div class="rv-box">
        <h3 id="formTitle" style="margin:0">Reserve a facility</h3>
        <input type="hidden" id="fId">

        <label>Facility</label>
        <select id="fFacility">
            @foreach ($facilities as $f)
                <option value="{{ $f->id }}">{{ $f->name }}</option>
            @endforeach
        </select>

        <label>Date</label>
        <input type="date" id="fDate">

        <label>Start time</label>
        <input type="time" id="fStart">

        <label>End time</label>
        <input type="time" id="fEnd">

        <label>Purpose</label>
        <input type="text" id="fPurpose" maxlength="255">

        <p style="font-size:13px;color:#667;margin:10px 0 0" id="fNote"></p>
        <div class="rv-err" id="fErr"></div>

        <div class="rv-actions">
            <button type="button" class="rv-btn" id="fSave">Save</button>
            <button type="button" class="rv-btn-out" data-close="formModal">Close</button>
        </div>
    </div>
</div>

{{-- Details / Review --}}
<div class="rv-modal" id="detailModal">
    <div class="rv-box">
        <h3 style="margin:0" id="dTitle">Reservation</h3>
        <div id="dBody"></div>

        <div id="declineBox" style="display:none">
            <label>Bakit idedecline? (kailangan)</label>
            <textarea id="declineMsg" rows="3" maxlength="500" placeholder="Halimbawa: May activity na po sa oras na yan..."></textarea>
        </div>
        <div class="rv-err" id="dErr"></div>

        <div class="rv-actions" id="dActions"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
(function () {
    const IS_STAFF = "{{ $isStaff ? '1' : '0' }}" === '1';
    const ME = Number("{{ (int) auth()->id() }}");
    const URLS = {
        feed: "{{ route('reservations.calendar.feed') }}",
        store: "{{ route('reservations.calendar.store') }}",
        base: "{{ url('/reservations-calendar') }}"
    };
    const CSRF = "{{ csrf_token() }}";
    const $ = (s) => document.querySelector(s);
    const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const todayStr = new Date().toLocaleDateString('en-CA');
    const COLORS = { Approved: '#1f5c4d', Pending: '#b8860b', Declined: '#b91c1c' };
    let fullKeys = new Set();
    let current = null;

    async function api(url, method, body) {
        const isForm = body instanceof FormData;
        const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' };
        if (body && !isForm) { headers['Content-Type'] = 'application/json'; }
        const res = await fetch(url, { method: method || 'GET', headers, body: body ? (isForm ? body : JSON.stringify(body)) : null });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (!res.ok) {
            let msg = data.message || 'May error. Subukan ulit.';
            if (data.errors) { msg = Object.values(data.errors)[0][0]; }
            throw new Error(msg);
        }
        return data;
    }

    function showAlert(msg, type) {
        const el = $('#rvAlert');
        el.textContent = msg;
        el.className = 'rv-alert ' + (type === 'ok' ? 'ok' : 'err');
        el.hidden = false;
        clearTimeout(showAlert.t);
        showAlert.t = setTimeout(() => { el.hidden = true; }, 7000);
    }
    function showErr(sel, msg) { const el = $(sel); el.textContent = msg; el.style.display = msg ? 'block' : 'none'; }
    function openModal(id) { $('#' + id).classList.add('open'); }
    function closeModal(id) { $('#' + id).classList.remove('open'); }
    document.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => closeModal(b.dataset.close)));

    function pretty(t) {
        const [h, m] = t.split(':').map(Number);
        return ((h % 12) || 12) + ':' + String(m).padStart(2, '0') + ' ' + (h >= 12 ? 'PM' : 'AM');
    }

    /* ---------------- Calendar ---------------- */
    const cal = new FullCalendar.Calendar($('#calendar'), {
        initialView: 'dayGridMonth',
        height: 'auto',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
        buttonText: { today: 'Today', dayGridMonth: 'Calendar', listMonth: 'List' },
        events: (info, ok, fail) => {
            const q = new URLSearchParams({ start: info.startStr, end: info.endStr, facility_id: $('#facilityFilter').value });
            api(URLS.feed + '?' + q.toString()).then((events) => {
                fullKeys = new Set(events.filter((e) => e.extendedProps && e.extendedProps.type === 'full')
                    .map((e) => e.extendedProps.facility_id + '|' + e.extendedProps.date));
                ok(events);
            }).catch((e) => { showAlert(e.message, 'err'); fail(e); });
        },
        dateClick: (info) => {
            if (info.dateStr < todayStr) { return showAlert('Hindi na pwedeng mag-reserve sa nakaraang date.', 'err'); }
            const f = $('#facilityFilter').value;
            if (f && fullKeys.has(f + '|' + info.dateStr)) {
                return showAlert('OCCUPIED / FULL na ang date na ito. Wala nang available na oras. Pumili ng ibang date.', 'err');
            }
            openForm(null, info.dateStr);
        },
        eventClick: (info) => {
            info.jsEvent.preventDefault();
            const p = info.event.extendedProps;
            if (p.type === 'full') {
                return showAlert('OCCUPIED / FULL na ang date na ito para sa facility na iyon. Sa ibang date lang may bakante.', 'err');
            }
            openDetails(p);
        }
    });
    cal.render();
    $('#facilityFilter').addEventListener('change', () => cal.refetchEvents());

    /* ---------------- Reserve / Edit form ---------------- */
    function openForm(p, dateStr) {
        showErr('#fErr', '');
        $('#fId').value = p ? p.reservation_id : '';
        $('#formTitle').textContent = p ? 'I-edit ang reservation' : 'Reserve a facility';
        $('#fFacility').value = p ? p.facility_id : ($('#facilityFilter').value || $('#fFacility').options[0].value);
        $('#fDate').value = p ? p.date : (dateStr || todayStr);
        $('#fStart').value = p ? p.start : '09:00';
        $('#fEnd').value = p ? p.end : '10:00';
        $('#fPurpose').value = p ? (p.purpose || '') : '';
        $('#fNote').textContent = IS_STAFF
            ? 'Auto-Approved ang reservation mo bilang HOA/Staff.'
            : 'Magiging Pending muna ito hanggang ma-approve ng HOA/Staff.';
        openModal('formModal');
    }
    $('#btnNew').addEventListener('click', () => openForm(null, todayStr));

    $('#fSave').addEventListener('click', async () => {
        showErr('#fErr', '');
        const id = $('#fId').value;
        const body = {
            facility_id: $('#fFacility').value,
            reservation_date: $('#fDate').value,
            start_time: $('#fStart').value,
            end_time: $('#fEnd').value,
            purpose: $('#fPurpose').value
        };
        try {
            const d = await api(id ? URLS.base + '/' + id : URLS.store, id ? 'PUT' : 'POST', body);
            closeModal('formModal');
            cal.refetchEvents();
            showAlert(d.message || 'Na-save!', 'ok');
        } catch (e) { showErr('#fErr', e.message); }
    });

    /* ---------------- Details / Approve / Decline ---------------- */
    function openDetails(p) {
        current = p;
        showErr('#dErr', '');
        $('#declineBox').style.display = 'none';
        $('#declineMsg').value = '';

        $('#dTitle').textContent = p.facility;
        $('#dBody').innerHTML =
            '<div class="rv-row"><b>Reserved by:</b> ' + esc(p.user_name) + '</div>' +
            '<div class="rv-row"><b>Date:</b> ' + esc(p.date) + '</div>' +
            '<div class="rv-row"><b>Oras:</b> ' + pretty(p.start) + ' - ' + pretty(p.end) + '</div>' +
            '<div class="rv-row"><b>Purpose:</b> ' + esc(p.purpose || '-') + '</div>' +
            '<div class="rv-row"><b>Status:</b> <span class="rv-badge" style="background:' + (COLORS[p.status] || '#555') + '">' + esc(p.status) + '</span></div>' +
            (p.status === 'Declined' && p.decline_message
                ? '<div class="rv-row" style="background:#fde8e8;padding:8px 10px;border-radius:8px"><b>Dahilan ng decline:</b> ' + esc(p.decline_message) + '</div>' : '');

        const owner = p.user_id === ME;
        const canEdit = owner && (IS_STAFF || p.status === 'Pending');
        const btn = [];
        if (IS_STAFF && !owner) {
            if (p.status !== 'Approved') btn.push('<button type="button" class="rv-btn" data-act="approve">✔ Approve</button>');
            if (p.status !== 'Declined') btn.push('<button type="button" class="rv-btn-danger" data-act="decline">✖ Decline</button>');
            btn.push('<button type="button" class="rv-btn-out" data-act="chat">💬 Message</button>');
        }
        if (!IS_STAFF && owner) { btn.push('<button type="button" class="rv-btn-out" data-act="chat">💬 Chat HOA/Staff</button>'); }
        if (canEdit) {
            btn.push('<button type="button" class="rv-btn-out" data-act="edit">✏️ Edit</button>');
            btn.push('<button type="button" class="rv-btn-danger" data-act="delete">🗑 Delete</button>');
        }
        btn.push('<button type="button" class="rv-btn-out" data-act="close">Close</button>');
        $('#dActions').innerHTML = btn.join('');
        openModal('detailModal');
    }

    $('#dActions').addEventListener('click', async (ev) => {
        const act = ev.target.dataset.act;
        if (!act || !current) return;
        showErr('#dErr', '');

        try {
            if (act === 'close') { closeModal('detailModal'); }
            else if (act === 'edit') { closeModal('detailModal'); openForm(current); }
            else if (act === 'chat') {
                closeModal('detailModal');
                window.openFacilityChat(IS_STAFF ? current.user_id : ME, IS_STAFF ? current.user_name : 'HOA / Staff');
            }
            else if (act === 'delete') {
                if (!confirm('Siguradong buburahin ang reservation na ito?')) return;
                const d = await api(URLS.base + '/' + current.reservation_id, 'DELETE');
                closeModal('detailModal'); cal.refetchEvents(); showAlert(d.message, 'ok');
            }
            else if (act === 'approve') {
                const d = await api(URLS.base + '/' + current.reservation_id + '/review', 'POST', { action: 'approve' });
                closeModal('detailModal'); cal.refetchEvents(); showAlert(d.message, 'ok');
            }
            else if (act === 'decline') {
                $('#declineBox').style.display = 'block';
                ev.target.dataset.act = 'confirm-decline';
                ev.target.textContent = 'Confirm Decline';
                $('#declineMsg').focus();
            }
            else if (act === 'confirm-decline') {
                const msg = $('#declineMsg').value.trim();
                if (!msg) { return showErr('#dErr', 'Mag-type muna ng message kung bakit idedecline bago ituloy.'); }
                const d = await api(URLS.base + '/' + current.reservation_id + '/review', 'POST', { action: 'decline', message: msg });
                closeModal('detailModal'); cal.refetchEvents(); showAlert(d.message, 'ok');
            }
        } catch (e) { showErr('#dErr', e.message); }
    });

})();
</script>
@endsection
