@extends('layouts.app')

@section('title', 'Create User')

@section('content')
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li>
                <a href="{{ route('users.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">Users</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">Create User</li>
        </ol>
    </nav>

    <div class="max-w-2xl">
        {{-- Page Header --}}
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Create User</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                @if(config('hacklog_auth.driver') === 'entra')
                    Add a new team member using their NetID
                @else
                    Add a new team member with email and password
                @endif
            </p>
        </div>

        {{-- Form Card --}}
        <div class="hl-card">
            <div class="hl-card-body p-5">
                <form action="{{ route('users.store') }}" method="POST" id="createUserForm" autocomplete="off" class="space-y-4">
                    @csrf

                    @if(config('hacklog_auth.driver') === 'entra')
                        {{-- Entra Authentication: Search for user by NetID --}}
                        <div>
                            <label for="search" class="hl-label">Search User</label>
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    class="hl-input flex-1"
                                    id="search"
                                    placeholder="Search by name or NetID"
                                    autocomplete="off"
                                    data-lpignore="true"
                                    data-1p-ignore="true">
                                <button type="button" class="hl-btn hl-btn-secondary shrink-0" id="searchBtn">
                                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="9" r="5.5"/>
                                        <path d="m16.5 16.5-3.5-3.5"/>
                                    </svg>
                                    Search
                                </button>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Search by name or NetID to find users in the directory.</p>
                        </div>

                        {{-- Search results dropdown --}}
                        <div id="searchResults" class="d-none rounded-lg border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 divide-y divide-zinc-100 dark:divide-zinc-800 overflow-y-auto shadow-sm" style="max-height: 400px;">
                        </div>

                        <div>
                            <label for="netid_display" class="hl-label">Selected NetID</label>
                            <input
                                type="text"
                                class="hl-input font-mono bg-zinc-50 dark:bg-zinc-900/60 @error('netid') !border-red-500 @enderror"
                                id="netid_display"
                                value="{{ old('netid') }}"
                                readonly
                                placeholder="Search and select a user above">
                            <input type="hidden" id="netid" name="netid" value="{{ old('netid') }}" required>
                            @error('netid')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- LDAP lookup result display --}}
                        <div id="userPreview" class="d-none rounded-lg border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/70 dark:bg-indigo-950/30 p-4 text-sm text-zinc-800 dark:text-zinc-200">
                            <h6 class="text-xs font-semibold uppercase tracking-wider text-indigo-700 dark:text-indigo-300 mb-2">Directory Lookup Result</h6>
                            <div class="space-y-1 text-[13px]">
                                <p class="m-0"><span class="font-medium text-zinc-900 dark:text-zinc-100">Name:</span> <span id="previewName"></span></p>
                                <p class="m-0"><span class="font-medium text-zinc-900 dark:text-zinc-100">Email:</span> <span id="previewEmail"></span></p>
                                <p class="m-0" id="previewDepartmentRow" style="display: none;"><span class="font-medium text-zinc-900 dark:text-zinc-100">Department:</span> <span id="previewDepartment"></span></p>
                                <p class="m-0" id="previewTitleRow" style="display: none;"><span class="font-medium text-zinc-900 dark:text-zinc-100">Title:</span> <span id="previewTitle"></span></p>
                                <p class="m-0" id="previewPhoneRow" style="display: none;"><span class="font-medium text-zinc-900 dark:text-zinc-100">Phone:</span> <span id="previewPhone"></span></p>
                            </div>
                            <details class="mt-3">
                                <summary class="text-xs text-zinc-500 dark:text-zinc-400 cursor-pointer select-none">Raw LDAP Attributes (for testing)</summary>
                                <pre id="previewRawAttributes" class="mt-2 mb-0 text-xs font-mono bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 text-zinc-700 dark:text-zinc-300 p-2.5 rounded overflow-y-auto" style="max-height: 300px;"></pre>
                            </details>
                        </div>

                        <div id="lookupError" class="hl-flash hl-flash-warning d-none !mb-0">
                            <div class="hl-flash-body">
                                <strong>Warning:</strong> <span id="errorMessage"></span>
                            </div>
                        </div>
                    @else
                        {{-- Local Authentication: Manual entry --}}
                        <div>
                            <label for="name" class="hl-label">Name</label>
                            <input
                                type="text"
                                class="hl-input @error('name') !border-red-500 @enderror"
                                id="name"
                                name="name"
                                value="{{ old('name') }}"
                                autocomplete="off"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                required>
                            @error('name')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="hl-label">Email</label>
                            <input
                                type="email"
                                class="hl-input @error('email') !border-red-500 @enderror"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                autocomplete="off"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                readonly
                                onfocus="this.removeAttribute('readonly');"
                                required>
                            @error('email')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="hl-label">Password</label>
                                <input
                                    type="password"
                                    class="hl-input @error('password') !border-red-500 @enderror"
                                    id="password"
                                    name="password"
                                    autocomplete="new-password"
                                    data-lpignore="true"
                                    data-1p-ignore="true"
                                    readonly
                                    onfocus="this.removeAttribute('readonly');"
                                    required>
                                @error('password')
                                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                                @enderror
                                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Minimum 8 characters</p>
                            </div>

                            <div>
                                <label for="password_confirmation" class="hl-label">Confirm Password</label>
                                <input
                                    type="password"
                                    class="hl-input"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    data-lpignore="true"
                                    data-1p-ignore="true"
                                    readonly
                                    onfocus="this.removeAttribute('readonly');"
                                    required>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="nicknames" class="hl-label">Nicknames</label>
                        <input
                            type="text"
                            class="hl-input @error('nicknames') !border-red-500 @enderror"
                            id="nicknames"
                            name="nicknames"
                            value="{{ old('nicknames') }}"
                            autocomplete="off"
                            data-lpignore="true"
                            data-1p-ignore="true">
                        @error('nicknames')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Optional. Comma-separated. Used when searching for this user.</p>
                    </div>

                    <div>
                        <label for="role" class="hl-label">Role</label>
                        <select
                            class="hl-select @error('role') !border-red-500 @enderror"
                            id="role"
                            name="role"
                            required>
                            <option value="">Select Role</option>
                            <option value="team" {{ old('role') == 'team' ? 'selected' : '' }}>Team (Internal staff, sees all projects)</option>
                            <option value="client" {{ old('role') == 'client' ? 'selected' : '' }}>Client (External user, sees only shared projects)</option>
                            <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin (Full system access)</option>
                        </select>
                        @error('role')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Role determines default project visibility</p>
                    </div>

                    <div class="pt-1">
                        <label for="active" class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 dark:bg-zinc-900"
                                id="active"
                                name="active"
                                value="1"
                                {{ old('active', true) ? 'checked' : '' }}>
                            <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Active</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                        <button type="submit" class="hl-btn hl-btn-primary" id="submitBtn" @if(config('hacklog_auth.driver') === 'entra') disabled @endif>
                            Create User
                        </button>
                        <a href="{{ route('users.index') }}" class="hl-btn hl-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Info Card --}}
        <div class="hl-card mt-4">
            <div class="hl-card-body">
                <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">How This Works</h6>
                @if(config('hacklog_auth.driver') === 'entra')
                    <ul class="list-disc pl-4 m-0 space-y-1 text-[13px] text-zinc-600 dark:text-zinc-400">
                        <li>Search for a user by name or NetID</li>
                        <li>Select the user from the search results</li>
                        <li>Their name and email will be automatically populated from the directory</li>
                        <li>Choose their role and activation status</li>
                        <li>The user will be able to log in using their NetID via Entra authentication</li>
                    </ul>
                @else
                    <ul class="list-disc pl-4 m-0 space-y-1 text-[13px] text-zinc-600 dark:text-zinc-400">
                        <li>Enter the user's name and email address</li>
                        <li>Set a temporary password (user can reset it later)</li>
                        <li>Choose their role and activation status</li>
                        <li>The user will be able to log in using their email and password</li>
                    </ul>
                @endif
            </div>
        </div>
    </div>

@if(config('hacklog_auth.driver') === 'entra')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search');
    const searchBtn = document.getElementById('searchBtn');
    const searchResults = document.getElementById('searchResults');
    const netidInput = document.getElementById('netid');
    const netidDisplay = document.getElementById('netid_display');
    const submitBtn = document.getElementById('submitBtn');
    const userPreview = document.getElementById('userPreview');
    const lookupError = document.getElementById('lookupError');
    const previewName = document.getElementById('previewName');
    const previewEmail = document.getElementById('previewEmail');
    const errorMessage = document.getElementById('errorMessage');

    let selectedUser = null;

    // Search for users
    function performSearch() {
        const searchTerm = searchInput.value.trim();

        if (!searchTerm || searchTerm.length < 2) {
            searchResults.classList.add('d-none');
            return;
        }

        // Show loading state
        searchBtn.disabled = true;
        searchResults.innerHTML = '<div class="px-3.5 py-2.5 text-sm text-zinc-500 dark:text-zinc-400">Searching...</div>';
        searchResults.classList.remove('d-none');

        // Make AJAX request to search users
        fetch('{{ route("users.search") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ search: searchTerm })
        })
        .then(response => response.json())
        .then(data => {
            if (data.results && data.results.length > 0) {
                // Display results
                searchResults.innerHTML = '';
                data.results.forEach(user => {
                    const item = document.createElement('a');
                    item.href = '#';
                    item.className = 'block px-3.5 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/70 transition-colors no-underline';
                    item.innerHTML = `
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${escapeHtml(user.name)}</span>
                            <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">${escapeHtml(user.netid)}</span>
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">${escapeHtml(user.email)}</div>
                    `;
                    item.addEventListener('click', function(e) {
                        e.preventDefault();
                        selectUser(user);
                    });
                    searchResults.appendChild(item);
                });
            } else {
                searchResults.innerHTML = '<div class="px-3.5 py-2.5 text-sm text-zinc-500 dark:text-zinc-400">No users found matching your search.</div>';
            }
        })
        .catch(error => {
            searchResults.innerHTML = '<div class="px-3.5 py-2.5 text-sm text-red-600 dark:text-red-400">Error searching for users. Please try again.</div>';
        })
        .finally(() => {
            searchBtn.disabled = false;
        });
    }

    // Select a user from search results
    function selectUser(user) {
        selectedUser = user;
        netidInput.value = user.netid;
        netidDisplay.value = user.netid;
        previewName.textContent = user.name;
        previewEmail.textContent = user.email;

        // Show department if available
        if (user.department) {
            document.getElementById('previewDepartment').textContent = user.department;
            document.getElementById('previewDepartmentRow').style.display = 'block';
        } else {
            document.getElementById('previewDepartmentRow').style.display = 'none';
        }

        // Show title if available
        if (user.title) {
            document.getElementById('previewTitle').textContent = user.title;
            document.getElementById('previewTitleRow').style.display = 'block';
        } else {
            document.getElementById('previewTitleRow').style.display = 'none';
        }

        // Show phone if available
        if (user.phone) {
            document.getElementById('previewPhone').textContent = user.phone;
            document.getElementById('previewPhoneRow').style.display = 'block';
        } else {
            document.getElementById('previewPhoneRow').style.display = 'none';
        }

        // Show raw attributes for testing
        if (user._raw_attributes) {
            document.getElementById('previewRawAttributes').textContent = JSON.stringify(user._raw_attributes, null, 2);
        } else {
            // Fallback: show the entire user object
            document.getElementById('previewRawAttributes').textContent = JSON.stringify(user, null, 2);
        }

        userPreview.classList.remove('d-none');
        lookupError.classList.add('d-none');
        searchResults.classList.add('d-none');
        submitBtn.disabled = false;
        searchInput.value = ''; // Clear search
    }

    // Helper function to escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Search button click
    searchBtn.addEventListener('click', performSearch);

    // Search on Enter key
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            performSearch();
        }
    });

    // Hide search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target) && !searchBtn.contains(e.target)) {
            searchResults.classList.add('d-none');
        }
    });

    // Reset selection when netid is cleared
    netidInput.addEventListener('input', function() {
        if (!netidInput.value.trim()) {
            selectedUser = null;
            netidDisplay.value = '';
            userPreview.classList.add('d-none');
            lookupError.classList.add('d-none');
            submitBtn.disabled = true;
        }
    });

    // Prevent form submission without selecting a user
    document.getElementById('createUserForm').addEventListener('submit', function(e) {
        if (!netidInput.value || !netidInput.value.trim()) {
            e.preventDefault();
            alert('Please search for and select a user before creating.');
            return false;
        }
    });
});
</script>
@endif

@endsection
