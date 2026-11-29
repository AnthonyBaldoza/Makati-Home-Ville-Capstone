@extends('layouts.app')
@section('title', 'File a Complaint')
@section('content')
    <div class="card">
        <h1>File a Complaint</h1>

        <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data">
            @csrf

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}">
            @error('title') <p class="error">{{ $message }}</p> @enderror

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5">{{ old('description') }}</textarea>
            @error('description') <p class="error">{{ $message }}</p> @enderror

            <label for="media">Photos or videos (optional, up to 5, 20 MB each)</label>
            <input type="file" id="media" name="media[]" accept="image/*,video/*" multiple>
            <div id="media-preview" class="gallery gallery-preview" hidden></div>
            @error('media') <p class="error">{{ $message }}</p> @enderror
            @error('media.*') <p class="error">{{ $message }}</p> @enderror

            <div class="actions">
                <button type="submit" class="btn">Submit</button>
                <a href="{{ route('complaints.index') }}">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var input = document.getElementById('media');
            var box = document.getElementById('media-preview');
            input.addEventListener('change', function () {
                box.innerHTML = '';
                Array.prototype.forEach.call(input.files, function (file) {
                    if (file.type.indexOf('image/') !== 0) return;
                    var img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    box.appendChild(img);
                });
                box.hidden = box.children.length === 0;
            });
        })();
    </script>
@endsection