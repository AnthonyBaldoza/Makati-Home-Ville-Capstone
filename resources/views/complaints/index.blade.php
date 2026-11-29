@extends('layouts.app')
@section('title', 'Complaints')
@section('content')
    <div class="page-head">
        <h1>Complaints</h1>
        <a class="btn" href="{{ route('complaints.create') }}">File a complaint</a>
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
        <tbody>
            @forelse ($complaints as $complaint)
                <tr>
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
            @empty
                <tr><td colspan="6">No complaints yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
@endsection