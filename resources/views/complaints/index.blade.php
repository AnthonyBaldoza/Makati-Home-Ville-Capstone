@extends('layouts.app')
@section('title', 'Complaints')
@section('content')
    <div class="page-head">
        <h1>Complaints</h1>
        <a class="btn" href="{{ route('complaints.create') }}">File a complaint</a>
    </div>

    @if ($complaints->isEmpty())
        <div class="empty-state">
            <h2>No complaints yet</h2>
            <p>
                @if (auth()->user()->role->name === 'HOA Admin')
                    Complaints filed by residents will show up here.
                @else
                    Report a problem in the community and follow its status here.
                @endif
            </p>
            @if (auth()->user()->role->name !== 'HOA Admin')
                <a class="btn" href="{{ route('complaints.create') }}">File your first complaint</a>
            @endif
        </div>
    @else
    <div class="filter-bar">
        <input type="search" id="complaint-search" placeholder="Search by title or name" aria-label="Search complaints">
        <select id="complaint-status" aria-label="Filter by status">
            <option value="">All statuses</option>
            @foreach (\App\Models\Complaint::STATUSES as $status)
                <option value="{{ $status }}">{{ $status }}</option>
            @endforeach
        </select>
        <select id="complaint-sort" aria-label="Sort complaints">
            <option value="new">Newest first</option>
            <option value="old">Oldest first</option>
        </select>
        <span class="filter-count" id="complaint-count" aria-live="polite"></span>
    </div>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Photo</th>
                <th>Title</th>
                <th>Filed by</th>
                <th>Status</th>
                <th>Date</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="complaint-rows">
            @foreach ($complaints as $complaint)
                <tr data-title="{{ strtolower($complaint->title) }}"
                    data-user="{{ strtolower($complaint->user->name) }}"
                    data-status="{{ $complaint->status }}"
                    data-time="{{ $complaint->created_at->timestamp }}">
                    <td>
                        @php
                            $cover = $complaint->attachments->first(fn ($f) => ! $f->isVideo());
                            $total = $complaint->attachments->count();
                        @endphp
                        <a class="thumb" href="{{ route('complaints.show', $complaint) }}" aria-label="Open complaint: {{ $complaint->title }}">
                            @if ($cover)
                                <img src="{{ route('attachments.show', $cover) }}" alt="" loading="lazy">
                            @elseif ($total)
                                <span class="thumb-empty">Video</span>
                            @else
                                <span class="thumb-empty">No photo</span>
                            @endif
                            @if ($total > 1)
                                <span class="thumb-count">{{ $total }}</span>
                            @endif
                        </a>
                    </td>
                    <td>{{ $complaint->title }}</td>
                    <td>{{ $complaint->user->name }}</td>
                    <td><span class="status {{ $complaint->statusClass() }}">{{ $complaint->status }}</span></td>
                    <td>{{ $complaint->created_at->format('M d, Y') }}</td>
                    <td><a href="{{ route('complaints.show', $complaint) }}">View</a></td>
                </tr>
            @endforeach
            <tr id="complaint-none" hidden><td colspan="6">No complaints match your search.</td></tr>
        </tbody>
    </table>
    </div>

    <script>
        (function () {
            var body = document.getElementById('complaint-rows');
            var rows = Array.prototype.slice.call(body.querySelectorAll('tr[data-time]'));
            var none = document.getElementById('complaint-none');
            var search = document.getElementById('complaint-search');
            var status = document.getElementById('complaint-status');
            var sort = document.getElementById('complaint-sort');
            var count = document.getElementById('complaint-count');

            function apply() {
                var q = search.value.trim().toLowerCase();
                var shown = 0;
                rows.sort(function (a, b) {
                    var d = Number(b.dataset.time) - Number(a.dataset.time);
                    return sort.value === 'old' ? -d : d;
                });
                rows.forEach(function (row) {
                    var ok = (!q || row.dataset.title.indexOf(q) !== -1 || row.dataset.user.indexOf(q) !== -1)
                        && (!status.value || row.dataset.status === status.value);
                    row.hidden = !ok;
                    if (ok) shown++;
                    body.insertBefore(row, none);
                });
                none.hidden = shown !== 0;
                count.textContent = 'Showing ' + shown + ' of ' + rows.length;
            }

            search.addEventListener('input', apply);
            status.addEventListener('change', apply);
            sort.addEventListener('change', apply);
            apply();
        })();
    </script>
    @endif
@endsection