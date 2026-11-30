@extends('layouts.app')
@section('title', 'Announcements | Makati Home Ville')
@section('content')
    <div class="page-head">
        <h1>Announcements</h1>
        @if (auth()->user()->role->name === 'HOA Admin')
            <a class="btn" href="{{ route('announcements.create') }}">New Announcement</a>
        @endif
    </div>

    @forelse ($announcements as $announcement)
        <article class="card announce">
            <div class="announce-top">
                <h2>
                    <a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a>
                </h2>
                @if ($loop->first)
                    <span class="status s-done">Latest</span>
                @endif
            </div>
            <p class="meta">
                Posted by {{ $announcement->user->name }} on {{ $announcement->created_at->format('M d, Y') }}
                ({{ $announcement->created_at->diffForHumans() }})
            </p>
            <p class="announce-excerpt">{{ \Illuminate\Support\Str::limit(trim(strip_tags($announcement->body)), 180) }}</p>
            <a class="announce-more" href="{{ route('announcements.show', $announcement) }}">Read more</a>
        </article>
    @empty
        <div class="empty-state">
            <h2>No announcements yet</h2>
            <p>Notices from the HOA will show up here.</p>
        </div>
    @endforelse
@endsection
