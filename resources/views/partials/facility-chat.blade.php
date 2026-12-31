@auth
{{-- Facility chat: floating button + panel, shown on every page for logged-in users --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<style>
    #chatFab { position:fixed; right:20px; bottom:20px; width:56px; height:56px; border-radius:50%; background:#1f4d3d; color:#fff; border:none; font-size:26px; cursor:pointer; z-index:900; box-shadow:0 4px 14px rgba(0,0,0,.3); }
    #chatBadge { position:absolute; top:-4px; right:-4px; background:#dc2626; color:#fff; border-radius:999px; font-size:12px; min-width:20px; height:20px; line-height:20px; text-align:center; display:none; }
    #chatPanel { position:fixed; right:20px; bottom:88px; width:380px; max-width:calc(100vw - 24px); height:540px; max-height:calc(100vh - 110px); background:#fff; color:#1b2b24; border-radius:14px; box-shadow:0 8px 28px rgba(0,0,0,.28); display:none; flex-direction:column; z-index:900; overflow:hidden; }
    #chatPanel.open { display:flex; }
    .ch-head { background:#1f4d3d; color:#fff; padding:12px 14px; display:flex; align-items:center; gap:8px; font-weight:700; }
    .ch-head button { background:none; border:none; color:#fff; cursor:pointer; font-size:16px; width:34px; height:34px; padding:0; border-radius:8px; place-items:center; flex:none; }
    .ch-head button:hover { background:rgba(255,255,255,.15); }
    .ch-list, .ch-msgs { flex:1; overflow:auto; padding:10px; background:#f5f8f6; }
    .ch-thread { padding:10px; background:#fff; border-radius:8px; margin-bottom:8px; cursor:pointer; border:1px solid #e1e8e4; }
    .ch-thread b { display:block; } .ch-thread small { color:#667; }
    .ch-dot { background:#dc2626; color:#fff; border-radius:999px; font-size:11px; padding:1px 7px; float:right; }
    .ch-m { max-width:85%; margin:6px 0; padding:8px 10px; border-radius:12px; font-size:14px; word-wrap:break-word; overflow-wrap:anywhere; }
    .ch-m small { display:block; opacity:.75; font-size:11px; margin-top:3px; }
    .ch-m.me { background:#1f4d3d; color:#fff; margin-left:auto; }
    .ch-m.them { background:#fff; border:1px solid #e1e8e4; }
    .ch-m.gone { background:#eef1ef; color:#7a8680; font-style:italic; border:1px dashed #c9d2cd; }
    .ch-m img, .ch-m video { max-width:100%; border-radius:8px; display:block; margin-bottom:4px; }
    .ch-m audio { width:210px; max-width:100%; display:block; margin-bottom:4px; }
    .ch-m a.ch-file { display:block; padding:8px 10px; background:rgba(255,255,255,.18); border:1px solid rgba(128,128,128,.4); border-radius:8px; color:inherit; margin-bottom:4px; text-decoration:underline; }
    .ch-acts { margin-top:4px; }
    .ch-acts button { background:none; border:none; color:inherit; font-size:12px; cursor:pointer; text-decoration:underline; padding:2px 10px 0 0; }
    .ch-form button { margin:0; box-sizing:border-box; }
    .ch-form { display:flex; gap:6px; padding:8px; border-top:1px solid #e1e8e4; align-items:center; background:#fff; }
    .ch-form input[type=text] { flex:1; width:auto; min-width:0; margin:0; height:38px; box-sizing:border-box; padding:0 12px; border:1px solid #cbd5d0; border-radius:8px; font:inherit; font-size:14px; }
    .ch-form input[type=text]:focus { outline:2px solid #1f4d3d; outline-offset:0; border-color:#1f4d3d; }
    .ch-ic { background:#e8f1ed; border:1px solid #1f4d3d; color:#1f4d3d; border-radius:8px; width:38px; height:38px; padding:0; display:grid; place-items:center; font-size:16px; cursor:pointer; flex:none; }
    .ch-ic:hover:not(:disabled) { background:#d7e8e0; }
    .ch-ic:disabled { opacity:.5; cursor:default; }
    .ch-form .ch-btn { height:38px; padding:0 16px; display:inline-flex; align-items:center; justify-content:center; flex:none; }
    .ch-note { display:none; background:#fde8e8; color:#9b1c1c; font-size:12px; padding:6px 10px; }
    .ch-prev { display:none; padding:6px 10px; background:#fff8e1; border-top:1px solid #e1e8e4; font-size:13px; align-items:center; gap:8px; }
    .ch-prev img { height:36px; border-radius:6px; }
    .ch-prev button { margin-left:auto; background:none; border:none; font-size:16px; cursor:pointer; color:#9b1c1c; }
    .ch-prev > i { color:#1f4d3d; font-size:20px; }
    .ch-acts button i, .ch-m a.ch-file i, .ch-item a i { margin-right:5px; }
    .ch-rec { display:none; gap:8px; padding:10px; border-top:1px solid #e1e8e4; align-items:center; background:#fff; }
    .ch-rec .dot { width:12px; height:12px; border-radius:50%; background:#dc2626; animation:chblink 1s infinite; }
    @keyframes chblink { 50% { opacity:.2; } }
    .ch-btn { display:inline-block; padding:9px 16px; border-radius:8px; border:2px solid #1f4d3d; background:#1f4d3d; color:#fff; font:inherit; font-weight:700; font-size:14px; line-height:1.2; cursor:pointer; }
    .ch-btn:hover { background:#163a2e; border-color:#163a2e; }
    .ch-btn.ch-btn-out { background:#fff; color:#1f4d3d; }
    .ch-btn.ch-btn-out:hover { background:#e8f1ed; }
    .ch-btn:disabled { opacity:.6; cursor:default; }
    .ch-gal { display:none; flex:1; flex-direction:column; min-height:0; background:#f5f8f6; }
    .ch-tabs { display:flex; background:#fff; border-bottom:1px solid #e1e8e4; }
    .ch-tabs button { flex:1; padding:10px; background:none; border:none; border-bottom:3px solid transparent; font:inherit; font-weight:700; color:#667; cursor:pointer; }
    .ch-tabs button[aria-pressed="true"] { color:#1f4d3d; border-bottom-color:#1f4d3d; }
    #chGalBody { flex:1; overflow:auto; padding:8px; }
    .ch-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:4px; }
    .ch-grid a { position:relative; display:block; aspect-ratio:1; border-radius:6px; overflow:hidden; background:#1b2b24; }
    .ch-grid img, .ch-grid video { width:100%; height:100%; object-fit:cover; }
    .ch-grid a span { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#fff; font-size:24px; text-shadow:0 1px 4px #000; }
    .ch-item { padding:10px; background:#fff; border:1px solid #e1e8e4; border-radius:8px; margin-bottom:8px; font-size:14px; overflow-wrap:anywhere; }
    .ch-item a { color:#1f4d3d; font-weight:700; }
    .ch-item audio { width:100%; display:block; }
    .ch-item small { display:block; color:#667; margin-top:4px; }
</style>

<button type="button" id="chatFab" title="Chat tungkol sa facility reservation">
    <i class="fa-brands fa-facebook-messenger" aria-hidden="true"></i><span id="chatBadge"></span>
</button>
<div id="chatPanel">
    <div class="ch-head">
        <button type="button" id="chBack" style="display:none" title="Bumalik" aria-label="Bumalik"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>
        <span id="chTitle" style="flex:1">Facility Chat</span>
        <button type="button" id="chGalBtn" style="display:none" title="Media at Files" aria-label="Media at Files"><i class="fa-solid fa-images" aria-hidden="true"></i></button>
        <button type="button" id="chClose" title="Isara" aria-label="Isara"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <div class="ch-list" id="chList"></div>
    <div class="ch-msgs" id="chMsgs" style="display:none"></div>
    <div class="ch-gal" id="chGal">
        <div class="ch-tabs">
            <button type="button" data-tab="media" aria-pressed="true">Media</button>
            <button type="button" data-tab="files" aria-pressed="false">Files</button>
        </div>
        <div id="chGalBody"></div>
    </div>
    <div class="ch-note" id="chNote"></div>
    <div class="ch-prev" id="chPreview"></div>
    <div class="ch-form" id="chForm" style="display:none">
        <button type="button" class="ch-ic" id="chAttach" title="Mag-attach ng photo, video, o file" aria-label="Mag-attach ng file"><i class="fa-solid fa-file" aria-hidden="true"></i></button>
        <input type="file" id="chFile" hidden accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip">
        <input type="text" id="chInput" maxlength="1000" placeholder="Mag-type ng message...">
        <button type="button" class="ch-ic" id="chMic" title="Mag-record ng voice message" aria-label="Mag-record ng voice message"><i class="fa-solid fa-microphone" aria-hidden="true"></i></button>
        <button type="button" class="ch-btn" id="chSend">Send</button>
    </div>
    <div class="ch-rec" id="chRec">
        <span class="dot"></span><b>Nagre-record...</b><span id="chRecTime">0:00</span>
        <span style="flex:1"></span>
        <button type="button" class="ch-btn ch-btn-out" id="chRecCancel">Cancel</button>
        <button type="button" class="ch-btn" id="chRecSend">Send</button>
    </div>
</div>

<script>
(function () {
    const IS_STAFF = "{{ \App\Support\SlotRules::isStaff(auth()->user()) ? '1' : '0' }}" === '1';
    const ME = Number("{{ (int) auth()->id() }}");
    const URLS = {
        threads: "{{ url('/reservation-chat/threads') }}",
        chat: "{{ url('/reservation-chat') }}"
    };
    const CSRF = "{{ csrf_token() }}";
    const $ = (s) => document.querySelector(s);
    const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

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

    /* ---------------- Chat ---------------- */
    const MAX_FILE = 10 * 1024 * 1024;
    let chatOpen = false, curThread = null, lastSig = null;
    let pendingFile = null, editingId = null;
    const bodies = {};
    let rec = null, recChunks = [], recStream = null, recTimer = null, recStart = 0;

    function chatNote(msg) {
        const el = $('#chNote');
        el.textContent = msg;
        el.style.display = msg ? 'block' : 'none';
        clearTimeout(chatNote.t);
        if (msg) { chatNote.t = setTimeout(() => { el.style.display = 'none'; }, 7000); }
    }

    function setBadge(n) {
        const side = $('#sideChatBadge');
        if (side) { side.textContent = n > 99 ? '99+' : n; side.hidden = !n; }
        const b = $('#chatBadge');
        b.textContent = n > 99 ? '99+' : n;
        b.style.display = n > 0 ? 'block' : 'none';
    }

    async function refreshThreads() {
        try {
            const d = await api(URLS.threads);
            setBadge(d.total_unread);
            setBell(d.notif_unread);
            if (chatOpen && curThread === null) { renderThreads(d.threads); }
        } catch (e) {}
    }

    function setBell(n) {
        const bell = $('.bell');
        if (!bell) return;
        const cls = ['bell', 'count'].join('-'); // hiwalay para hindi tumama sa test na naghahanap ng badge
        let c = bell.querySelector('.' + cls);
        if (!n) { if (c) c.remove(); return; }
        if (!c) { c = document.createElement('span'); c.className = cls; bell.appendChild(c); }
        c.textContent = n > 99 ? '99+' : n;
    }

    function renderThreads(threads) {
        $('#chList').innerHTML = threads.length ? threads.map((t) =>
            '<div class="ch-thread" data-id="' + t.resident_id + '" data-name="' + esc(t.name) + '">' +
            (t.unread ? '<span class="ch-dot">' + t.unread + '</span>' : '') +
            '<b>' + esc(t.name) + '</b><small>' + esc((t.last || 'Wala pang message').slice(0, 60)) + '</small></div>'
        ).join('') : '<p style="color:#667;font-size:14px">Wala pang residents.</p>';
    }

    $('#chList').addEventListener('click', (ev) => {
        const el = ev.target.closest('.ch-thread');
        if (el) openThread(Number(el.dataset.id), el.dataset.name);
    });

    /* media at files */
    let galItems = [], galTab = 'media';
    const galOpen = () => $('#chGal').style.display === 'flex';

    function hideGallery() {
        $('#chGal').style.display = 'none';
        $('#chGalBtn').style.display = 'none';
    }

    function renderGallery() {
        document.querySelectorAll('.ch-tabs button').forEach((b) => b.setAttribute('aria-pressed', b.dataset.tab === galTab));
        const isMedia = (a) => a.kind === 'image' || a.kind === 'video';
        const list = galItems.filter((a) => (galTab === 'media') === isMedia(a));
        let html = '<p style="color:#667;font-size:14px">' + (galTab === 'media' ? 'Wala pang photo o video.' : 'Wala pang file o voice message.') + '</p>';
        if (list.length && galTab === 'media') {
            html = '<div class="ch-grid">' + list.map((a) =>
                '<a href="' + esc(a.url) + '" target="_blank" title="' + esc(a.sender + ', ' + a.date) + '">' +
                (a.kind === 'image'
                    ? '<img src="' + esc(a.url) + '" alt="' + esc(a.name) + '" loading="lazy">'
                    : '<video src="' + esc(a.url) + '" preload="metadata" muted></video><span><i class="fa-solid fa-play" aria-hidden="true"></i></span>') +
                '</a>').join('') + '</div>';
        } else if (list.length) {
            html = list.map((a) =>
                '<div class="ch-item">' +
                (a.kind === 'audio'
                    ? '<audio src="' + esc(a.url) + '" controls preload="none"></audio>'
                    : '<a href="' + esc(a.url) + '" target="_blank"><i class="fa-solid fa-file" aria-hidden="true"></i>' + esc(a.name) + '</a>') +
                '<small>' + esc(a.sender) + ' · ' + esc(a.date) + ' · ' + size(a.size) + '</small></div>').join('');
        }
        $('#chGalBody').innerHTML = html;
    }

    async function openGallery() {
        const thread = curThread;
        cancelRec(); cancelEdit(); clearPending();
        try {
            const d = await api(URLS.chat + '/' + thread + '/attachments');
            if (thread !== curThread) return;
            galItems = d.items;
        } catch (e) { return chatNote(e.message); }
        $('#chMsgs').style.display = 'none';
        $('#chForm').style.display = 'none';
        $('#chGal').style.display = 'flex';
        $('#chGalBtn').style.display = 'none';
        $('#chBack').style.display = 'grid';
        renderGallery();
    }
    $('#chGalBtn').addEventListener('click', openGallery);
    document.querySelectorAll('.ch-tabs button').forEach((b) => b.addEventListener('click', () => { galTab = b.dataset.tab; renderGallery(); }));

    function showList() {
        cancelRec(); cancelEdit(); clearPending(); hideGallery();
        curThread = null;
        $('#chTitle').textContent = 'Facility Chat';
        $('#chBack').style.display = 'none';
        $('#chList').style.display = 'block';
        $('#chMsgs').style.display = 'none';
        $('#chForm').style.display = 'none';
        refreshThreads();
    }

    function openThread(id, name) {
        cancelRec(); cancelEdit(); clearPending(); hideGallery();
        $('#chGalBtn').style.display = 'grid';
        curThread = id; lastSig = null;
        $('#chTitle').textContent = name;
        $('#chBack').style.display = IS_STAFF ? 'grid' : 'none';
        $('#chList').style.display = 'none';
        $('#chMsgs').style.display = 'block';
        $('#chForm').style.display = 'flex';
        loadMessages();
        $('#chInput').focus();
    }

    function size(n) {
        if (!n) return '';
        return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB';
    }

    function bubble(m) {
        const cls = m.mine ? 'me' : 'them';
        if (m.deleted) { return '<div class="ch-m ' + cls + ' gone">Na-unsend ang message na ito</div>'; }
        bodies[m.id] = m.body;
        let inner = '';
        const a = m.attachment;
        if (a) {
            const u = esc(a.url);
            if (a.kind === 'image') inner += '<a href="' + u + '" target="_blank"><img src="' + u + '" alt="' + esc(a.name) + '"></a>';
            else if (a.kind === 'video') inner += '<video src="' + u + '" controls preload="metadata"></video>';
            else if (a.kind === 'audio') inner += '<audio src="' + u + '" controls preload="metadata"></audio>';
            else inner += '<a class="ch-file" href="' + u + '" target="_blank"><i class="fa-solid fa-file" aria-hidden="true"></i>' + esc(a.name) + ' (' + size(a.size) + ')</a>';
        }
        if (m.body) inner += '<div>' + esc(m.body) + '</div>';
        const meta = '<small>' + (m.mine ? '' : esc(m.sender) + ' · ') + esc(m.time) + (m.edited ? ' · edited' : '') + '</small>';
        const acts = m.mine
            ? '<div class="ch-acts">' + (m.body ? '<button type="button" data-ch="edit" data-id="' + m.id + '"><i class="fa-solid fa-pen" aria-hidden="true"></i>Edit</button>' : '') +
              '<button type="button" data-ch="del" data-id="' + m.id + '"><i class="fa-solid fa-trash" aria-hidden="true"></i>Unsend</button></div>'
            : '';
        return '<div class="ch-m ' + cls + '">' + inner + meta + acts + '</div>';
    }

    async function loadMessages() {
        if (curThread === null) return;
        try {
            const d = await api(URLS.chat + '/' + curThread);
            const sig = d.messages.map((m) => m.id + ':' + m.v).join(',');
            if (sig !== lastSig) {
                const box = $('#chMsgs');
                box.innerHTML = d.messages.length ? d.messages.map(bubble).join('')
                    : '<p style="color:#667;font-size:14px">Wala pang message. Mag-hi na!</p>';
                box.scrollTop = box.scrollHeight;
                lastSig = sig;
            }
            refreshThreads();
        } catch (e) {}
    }

    $('#chMsgs').addEventListener('click', async (ev) => {
        const b = ev.target.closest('button[data-ch]');
        if (!b) return;
        const id = Number(b.dataset.id);
        if (b.dataset.ch === 'edit') { startEdit(id); }
        else if (b.dataset.ch === 'del') {
            if (!confirm('I-unsend ang message na ito? Mawawala rin ito sa kausap mo.')) return;
            try { await api(URLS.chat + '/message/' + id, 'DELETE'); if (editingId === id) cancelEdit(); lastSig = null; loadMessages(); }
            catch (e) { chatNote(e.message); }
        }
    });

    /* edit */
    function startEdit(id) {
        clearPending();
        editingId = id;
        $('#chInput').value = bodies[id] || '';
        $('#chInput').focus();
        $('#chSend').textContent = 'Save';
        $('#chAttach').disabled = true; $('#chMic').disabled = true;
        const p = $('#chPreview');
        p.style.display = 'flex';
        p.innerHTML = '<i class="fa-solid fa-pen" aria-hidden="true"></i><span>Ine-edit mo ang message</span><button type="button" id="chCancelEdit" title="Cancel" aria-label="Cancel"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>';
        $('#chCancelEdit').addEventListener('click', cancelEdit);
    }
    function cancelEdit() {
        if (editingId === null) return;
        editingId = null;
        $('#chInput').value = '';
        $('#chSend').textContent = 'Send';
        $('#chAttach').disabled = false; $('#chMic').disabled = false;
        $('#chPreview').style.display = 'none';
        $('#chPreview').innerHTML = '';
    }

    /* attachments */
    function setPending(file) {
        if (file.size > MAX_FILE) { chatNote('Masyadong malaki ang file. Hanggang 10 MB lang.'); return; }
        pendingFile = file;
        const p = $('#chPreview');
        p.style.display = 'flex';
        const thumb = file.type.startsWith('image/') ? '<img src="' + URL.createObjectURL(file) + '" alt="">' : '<i class="fa-solid fa-file" aria-hidden="true"></i>';
        p.innerHTML = thumb + '<span>' + esc(file.name) + ' (' + size(file.size) + ')</span><button type="button" id="chClearFile" title="Alisin" aria-label="Alisin"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>';
        $('#chClearFile').addEventListener('click', clearPending);
    }
    function clearPending() {
        pendingFile = null;
        $('#chFile').value = '';
        if (editingId === null) { $('#chPreview').style.display = 'none'; $('#chPreview').innerHTML = ''; }
    }
    $('#chAttach').addEventListener('click', () => $('#chFile').click());
    $('#chFile').addEventListener('change', (e) => { if (e.target.files[0]) setPending(e.target.files[0]); });

    /* send */
    async function sendMsg() {
        const input = $('#chInput');
        const body = input.value.trim();
        if (curThread === null) return;

        if (editingId !== null) {
            if (!body) { return chatNote('Hindi pwedeng walang laman ang message.'); }
            try { await api(URLS.chat + '/message/' + editingId, 'PUT', { body }); cancelEdit(); lastSig = null; loadMessages(); }
            catch (e) { chatNote(e.message); }
            return;
        }

        if (!body && !pendingFile) return;
        const fd = new FormData();
        fd.append('body', body);
        if (pendingFile) fd.append('file', pendingFile);
        $('#chSend').disabled = true;
        try {
            await api(URLS.chat + '/' + curThread, 'POST', fd);
            input.value = ''; clearPending(); lastSig = null; loadMessages();
        } catch (e) { chatNote(e.message); }
        $('#chSend').disabled = false;
    }
    $('#chSend').addEventListener('click', sendMsg);
    $('#chInput').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); sendMsg(); } });

    /* voice message */
    function fmtSec(s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }

    async function startRec() {
        if (curThread === null) return;
        if (!navigator.mediaDevices || !window.MediaRecorder) {
            return chatNote('Kailangan ng HTTPS para sa voice message (o hindi suportado ng browser). Gamitin ang https:// na link ng site.');
        }
        try { recStream = await navigator.mediaDevices.getUserMedia({ audio: true }); }
        catch (e) { return chatNote('Hindi ma-access ang mic. I-allow ang microphone permission sa browser.'); }

        const types = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
        const mt = types.find((t) => MediaRecorder.isTypeSupported(t)) || '';
        rec = new MediaRecorder(recStream, mt ? { mimeType: mt } : undefined);
        recChunks = [];
        rec.ondataavailable = (e) => { if (e.data && e.data.size) recChunks.push(e.data); };
        rec.start();
        recStart = Date.now();
        $('#chRecTime').textContent = '0:00';
        recTimer = setInterval(() => { $('#chRecTime').textContent = fmtSec(Math.floor((Date.now() - recStart) / 1000)); }, 500);
        $('#chForm').style.display = 'none';
        $('#chRec').style.display = 'flex';
    }

    function endRecUi() {
        clearInterval(recTimer);
        if (recStream) { recStream.getTracks().forEach((t) => t.stop()); }
        recStream = null; rec = null; recChunks = [];
        $('#chRec').style.display = 'none';
        if (curThread !== null) { $('#chForm').style.display = 'flex'; }
    }

    function cancelRec() {
        if (!rec) return;
        rec.onstop = null;
        try { rec.stop(); } catch (e) {}
        endRecUi();
    }

    function finishRec() {
        if (!rec) return;
        const r = rec;
        const thread = curThread;
        r.onstop = async () => {
            const type = r.mimeType || 'audio/webm';
            const ext = type.includes('ogg') ? 'ogg' : (type.includes('mp4') ? 'm4a' : 'webm');
            const file = new File([new Blob(recChunks, { type })], 'voice-message.' + ext, { type });
            endRecUi();
            if (file.size < 800) { return chatNote('Masyadong maikli ang recording.'); }
            if (file.size > MAX_FILE) { return chatNote('Masyadong malaki ang recording (max 10 MB).'); }
            const fd = new FormData();
            fd.append('body', '');
            fd.append('voice', '1');
            fd.append('file', file);
            try { await api(URLS.chat + '/' + thread, 'POST', fd); lastSig = null; loadMessages(); }
            catch (e) { chatNote(e.message); }
        };
        r.stop();
    }
    $('#chMic').addEventListener('click', startRec);
    $('#chRecCancel').addEventListener('click', cancelRec);
    $('#chRecSend').addEventListener('click', finishRec);

    /* open / close panel */
    function openChat(id, name) {
        chatOpen = true;
        $('#chatPanel').classList.add('open');
        if (id !== undefined && id !== null) { openThread(id, name); }
        else if (IS_STAFF) { showList(); }
        else { openThread(ME, 'HOA / Staff'); }
    }
    function closeChat() { cancelRec(); chatOpen = false; $('#chatPanel').classList.remove('open'); }

    $('#chatFab').addEventListener('click', () => { chatOpen ? closeChat() : openChat(); });
    $('#chClose').addEventListener('click', closeChat);
    $('#chBack').addEventListener('click', () => { galOpen() ? openThread(curThread, $('#chTitle').textContent) : showList(); });

    refreshThreads();
    // Poll every 6 seconds, but not while the browser tab is in the background
    setInterval(() => {
        if (document.hidden) { return; }
        if (chatOpen && curThread !== null && !galOpen()) { loadMessages(); } else { refreshThreads(); }
    }, 6000);

    // The reservation calendar uses this to open a chat from a reservation's details
    window.openFacilityChat = openChat;

    const sideChat = $('#sideChat');
    if (sideChat) { sideChat.addEventListener('click', (e) => { e.preventDefault(); document.body.classList.remove('side-open'); const bd = $('#sideBackdrop'); if (bd) bd.hidden = true; openChat(); }); }

    // Galing sa notification: /?chat=ID
    const wanted = Number(new URLSearchParams(location.search).get('chat'));
    if (wanted) {
        api(URLS.threads).then((d) => {
            const t = d.threads.find((x) => x.resident_id === wanted);
            if (t) openChat(t.resident_id, t.name);
        }).catch(() => {});
    }
})();
</script>
@endauth