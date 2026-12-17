@extends('layouts.app')

@section('title', 'Edit Resource - ' . $project->name)

@section('content')
    <div class="max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('projects.resources.index', $project) }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">← Back to Resources</a>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mt-1.5 mb-0.5">Edit Resource</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">{{ $project->name }}</p>
        </div>

        <div class="hl-card">
            <div class="hl-card-body">
                <form action="{{ route('projects.resources.update', [$project, $resource]) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="title" class="hl-label">Title</label>
                        <input type="text" class="hl-input @error('title') !border-red-500 @enderror" id="title" name="title" value="{{ old('title', $resource->title) }}" required>
                        @error('title')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="type" class="hl-label">Type</label>
                        <select class="hl-select @error('type') !border-red-500 @enderror" id="type" name="type" required>
                            <option value="">Select type...</option>
                            <option value="link" {{ old('type', $resource->type) === 'link' ? 'selected' : '' }}>Link</option>
                            <option value="note" {{ old('type', $resource->type) === 'note' ? 'selected' : '' }}>Note</option>
                        </select>
                        @error('type')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="url-field" style="display: none;">
                        <label for="url" class="hl-label">URL</label>
                        <input type="url" class="hl-input @error('url') !border-red-500 @enderror" id="url" name="url" value="{{ old('url', $resource->url) }}">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Enter the full URL including http:// or https://</p>
                        @error('url')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="content-field" style="display: none;">
                        <label for="content" class="hl-label">Content</label>
                        <input id="content" type="hidden" name="content" value="{{ old('content', $resource->content) }}">
                        <trix-editor input="content" class="@error('content') is-invalid @enderror"></trix-editor>
                        @error('content')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" class="hl-btn hl-btn-primary">Update Resource</button>
                        <a href="{{ route('projects.resources.index', $project) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Toggle fields based on resource type
        const typeSelect = document.getElementById('type');
        const urlField = document.getElementById('url-field');
        const contentField = document.getElementById('content-field');
        const urlInput = document.getElementById('url');
        const contentInput = document.getElementById('content');

        function toggleFields() {
            const selectedType = typeSelect.value;

            if (selectedType === 'link') {
                urlField.style.display = 'block';
                contentField.style.display = 'none';
                urlInput.required = true;
                contentInput.required = false;
            } else if (selectedType === 'note') {
                urlField.style.display = 'none';
                contentField.style.display = 'block';
                urlInput.required = false;
                contentInput.required = true;
            } else {
                urlField.style.display = 'none';
                contentField.style.display = 'none';
                urlInput.required = false;
                contentInput.required = false;
            }
        }

        typeSelect.addEventListener('change', toggleFields);

        // Initialize on page load
        toggleFields();

        // Trix attachment upload handler
        (function() {
            const trixEditor = document.querySelector('trix-editor[input="content"]');
            if (!trixEditor) return;

            const uploadUrl = '{{ route("projects.resources.trix", [$project, $resource]) }}';

            trixEditor.addEventListener('trix-attachment-add', function(event) {
                const attachment = event.attachment;
                if (!attachment.file) return;

                const formData = new FormData();
                formData.append('file', attachment.file);

                fetch(uploadUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error('Upload failed: ' + response.statusText);
                    return response.json();
                })
                .then(data => {
                    if (data.url && data.href) {
                        attachment.setAttributes({ url: data.url, href: data.href });
                    } else {
                        throw new Error('Invalid response from server');
                    }
                })
                .catch(error => {
                    console.error('Trix upload error:', error);
                    attachment.remove();
                    alert('Failed to upload file: ' + error.message);
                });
            });
        })();
    </script>
    @endpush
@endsection
