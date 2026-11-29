@extends('layouts.app')
@section('title', $announcement->title . ' | Makati Home Ville')
@section('content')
    <div class="card">
        <h1>{{ $announcement->title }}</h1>
        <small class="meta">By {{ $announcement->user->name }} on {{ $announcement->created_at->format('M d, Y') }}</small>
        <p>{{ $announcement->body }}</p>

        @if ($announcement->attachments->isNotEmpty())
            <div class="attachments">
                @foreach ($announcement->attachments as $file)
                    @if ($file->isVideo())
                        <video controls preload="metadata" src="{{ route('attachments.show', $file) }}"></video>
                    @else
                        <img src="{{ route('attachments.show', $file) }}" alt="{{ $file->original_name }}" loading="lazy">
                    @endif
                @endforeach
            </div>
        @endif

        @if (auth()->user()->role->name === 'HOA Admin')
            <div class="actions">
                <a class="btn" href="{{ route('announcements.edit', $announcement) }}">Edit</a>

                <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Delete this announcement?')">Delete</button>
                </form>
            </div>
        @endif
    </div>

    <a class="back-link" href="{{ route('announcements.index') }}">Back to announcements</a>
@endsection