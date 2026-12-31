@extends('layouts.app')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<style>

  :root {
  --mhv-primary: #1f4d3a;       
  --mhv-primary-dark: #163a2b;
  --mhv-bg: #ecf0eb;           
  --mhv-card: #ffffff;
  --mhv-text: #111111;
  --mhv-border: #d5dcd6;

  --c-meeting:  #1f4d3a;
  --c-cleanup:  #2e9e5b;
  --c-seminar:  #c98a1b;
  --c-barangay: #3b6ea5;
}

  .btn-mhv { background: var(--mhv-primary); color: #fff; border: 1px solid var(--mhv-primary); padding: 9px 16px; border-radius: 8px; cursor: pointer; font: inherit; font-size: 14px; font-weight: 700; }
  .btn-mhv:hover { background: var(--mhv-primary-dark); border-color: var(--mhv-primary-dark); }
  .btn-mhv.btn-danger { background: #b42318; border-color: #b42318; }
  .btn-mhv.btn-light { background: #fff; border-color: var(--mhv-primary); color: var(--mhv-primary); }
  .btn-mhv.btn-light:hover { background: #e4efe9; }

  /* Calendar colors per type */
  .fc .ev-meeting  { background: var(--c-meeting);  border-color: var(--c-meeting); }
  .fc .ev-cleanup  { background: var(--c-cleanup);  border-color: var(--c-cleanup); }
  .fc .ev-seminar  { background: var(--c-seminar);  border-color: var(--c-seminar); }
  .fc .ev-barangay { background: var(--c-barangay); border-color: var(--c-barangay); }
     .fc .fc-daygrid-event { padding: 2px 4px; border-radius: 6px; white-space: normal; }
  .fc .fc-daygrid-event,
  .fc .fc-daygrid-event .fc-event-time,
  .fc .fc-daygrid-event .fc-event-title { color: #fff; font-size: 12px; }

  /* Modal */
  .ce-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
  .ce-modal.open { display: flex; }
  .ce-box { background: #fff; border-radius: 12px; padding: 22px; width: 100%; max-width: 460px; max-height: 90vh; overflow-y: auto; }
  .ce-box h3 { margin-top: 0; color: var(--mhv-primary-dark); }
  .ce-box label { display: block; font-size: 13px; margin: 10px 0 4px; font-weight: 600; }
  .ce-box input, .ce-box select, .ce-box textarea { width: 100%; padding: 8px; border: 1px solid var(--mhv-border); border-radius: 8px; font-size: 14px; box-sizing: border-box; }
  .ce-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; }
  .ce-error { color: #c0392b; font-size: 13px; margin-top: 8px; white-space: pre-line; }
</style>

<div class="page-head">
  <h1>Community Events</h1>
  @if($canManage)
    <button type="button" class="btn" id="btnAdd">Add event</button>
  @endif
</div>

<div class="card">
  <div class="cal-bar">
    <div class="cal-legend">
      <span style="--dot:var(--c-meeting)">Community Meeting</span>
      <span style="--dot:var(--c-cleanup)">Clean-up Drive</span>
      <span style="--dot:var(--c-seminar)">Seminar</span>
      <span style="--dot:var(--c-barangay)">Barangay Activity</span>
    </div>
  </div>

  <div id="calendar"></div>
</div>

{{-- Modal: Add/Edit (staff) o Details (resident) --}}
<div class="ce-modal" id="evModal">
  <div class="ce-box">
    <h3 id="modalTitle">Event Details</h3>
    <input type="hidden" id="evId">

    <label>Title</label>
    <input id="evTitle">

    <label>Type</label>
    <select id="evType">
      <option value="meeting">Community Meeting</option>
      <option value="cleanup">Clean-up Drive</option>
      <option value="seminar">Seminar</option>
      <option value="barangay">Barangay Activity</option>
    </select>

    <label>Start</label>
    <input type="datetime-local" id="evStart">

   <label>End</label>
    <input type="datetime-local" id="evEnd">

    <label>Location</label>
    <input id="evLocation">

    <label>Description</label>
    <textarea id="evDesc" rows="3"></textarea>

    <div class="ce-error" id="evError"></div>

    <div class="ce-actions">
      @if($canManage)
        <button class="btn-mhv btn-danger" id="btnDelete" style="display:none">Delete</button>
        <button class="btn-mhv" id="btnSave">Save</button>
      @endif
      <button class="btn-mhv btn-light" id="btnClose">Close</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
const CAN_MANAGE = @json($canManage);
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const $ = id => document.getElementById(id);
const fields = ['evTitle','evType','evStart','evEnd','evLocation','evDesc'];

function toInput(d) { // Date -> "YYYY-MM-DDTHH:mm"
  if (!d) return '';
  const p = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
}

function openModal({ id = '', title = '', type = 'meeting', start = '', end = '', location = '', desc = '' }) {
  $('evId').value = id; $('evTitle').value = title; $('evType').value = type;
  $('evStart').value = start; $('evEnd').value = end;
  $('evLocation').value = location; $('evDesc').value = desc;
  $('evError').textContent = '';
  $('modalTitle').textContent = CAN_MANAGE ? (id ? 'Edit Event' : 'Add Event') : 'Event Details';
  fields.forEach(f => $(f).disabled = !CAN_MANAGE);
  if (CAN_MANAGE) $('btnDelete').style.display = id ? 'inline-block' : 'none';
  $('evModal').classList.add('open');
}
const closeModal = () => $('evModal').classList.remove('open');

async function send(url, method, body) {
  const res = await fetch(url, {
    method,
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: body ? JSON.stringify(body) : undefined,
  });
  if (!res.ok) {
    const data = await res.json().catch(() => ({}));
    throw new Error(data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'May error. Subukan ulit.'));
  }
  return res;
}

const calendar = new FullCalendar.Calendar($('calendar'), {
    initialView: window.innerWidth < 700 ? 'listMonth' : 'dayGridMonth',
  eventDisplay: 'block',
  displayEventEnd: true,
  height: 'auto',
  headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
  buttonText: { today: 'Today', month: 'Calendar', list: 'List' },
  events: '{{ route("community-events.feed") }}',
  eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
  noEventsText: 'Wala pang naka-schedule na activity.',

  eventClick(info) {
    const e = info.event, p = e.extendedProps;
    openModal({
      id: e.id, title: e.title, type: p.type,
      start: toInput(e.start), end: toInput(e.end),
      location: p.location || '', desc: p.description || '',
    });
  },
    dateClick(info) {
    if (!CAN_MANAGE) return;
    const day = info.dateStr.slice(0, 10);
    openModal({ start: day + 'T09:00', end: day + 'T10:00' });
  },
});
calendar.render();

// Pick up events added by someone else without needing a manual page refresh
setInterval(() => { if (!document.hidden) calendar.refetchEvents(); }, 30000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) calendar.refetchEvents(); });

$('btnClose').onclick = closeModal;
if (CAN_MANAGE) {
  $('btnAdd').onclick = () => openModal({});

  $('btnSave').onclick = async () => {
    const id = $('evId').value;
    const body = {
      title: $('evTitle').value, type: $('evType').value,
            start_at: $('evStart').value, end_at: $('evEnd').value,
      location: $('evLocation').value, description: $('evDesc').value,
    };
    try {
      await send(id ? `/community-events/${id}` : '/community-events', id ? 'PUT' : 'POST', body);
      closeModal(); calendar.refetchEvents();
    } catch (err) { $('evError').textContent = err.message; }
  };

  $('btnDelete').onclick = async () => {
    if (!confirm('I-delete ang event na ito?')) return;
    try {
      await send(`/community-events/${$('evId').value}`, 'DELETE');
      closeModal(); calendar.refetchEvents();
    } catch (err) { $('evError').textContent = err.message; }
  };
}
</script>
@endsection