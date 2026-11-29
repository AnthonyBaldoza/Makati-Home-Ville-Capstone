@extends('layouts.app')
@section('title', $complaint->title)
@section('content')
    <div class="card">
        <div class="page-head">
            <h1>{{ $complaint->title }}</h1>
            <span class="status {{ $complaint->statusClass() }}">{{ $complaint->status }}</span>
        </div>
        <p class="meta">Filed by {{ $complaint->user->name }} on {{ $complaint->created_at->format('M d, Y') }}</p>
        <p class="complaint-text">{{ $complaint->description }}</p>

        @if ($complaint->attachments->isNotEmpty())
            <div class="gallery">
                @foreach ($complaint->attachments as $file)
                    @if ($file->isVideo())
                        <video controls preload="metadata" src="{{ route('attachments.show', $file) }}"></video>
                    @else
                        <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener" aria-label="Open full size: {{ $file->original_name }}">
                            <img src="{{ route('attachments.show', $file) }}" alt="{{ $file->original_name }}" loading="lazy">
                        </a>
                    @endif
                @endforeach
            </div>
        @else
            <p class="meta">No photos or videos were attached.</p>
        @endif
    </div>

    @if (auth()->user()->role->name === 'HOA Admin')
        <div class="card">
            <form method="POST" action="{{ route('complaints.status', $complaint) }}">
                @csrf
                @method('PUT')

                <label for="status">Update status</label>
                <select id="status" name="status">
                    @foreach (\App\Models\Complaint::STATUSES as $status)
                        <option value="{{ $status }}" @selected($complaint->status === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                @error('status') <p class="error">{{ $message }}</p> @enderror

                <button type="submit" class="btn">Save</button>
            </form>
        </div>
    @endif

    <a class="back-link" href="{{ route('complaints.index') }}">Back to complaints</a>
@endsection