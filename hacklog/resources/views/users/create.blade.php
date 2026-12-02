@extends('layouts.app')

@section('title', 'Create User')

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
        <li class="breadcrumb-item active" aria-current="page">Create User</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="mb-4">
            <h1 class="mb-1">Create User</h1>
            <p class="text-muted mb-0">
                @if(config('hacklog_auth.driver') === 'entra')
                    Add a new team member using their NetID
                @else
                    Add a new team member with email and password
                @endif
            </p>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>There were some errors with your submission:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('users.store') }}" method="POST" id="createUserForm">
                    @csrf

                    @if(config('hacklog_auth.driver') === 'entra')
                        {{-- Entra Authentication: Search for user by NetID --}}
                        <div class="mb-3">
                            <label for="search" class="form-label">Search User</label>
                            <div class="input-group">
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="search" 
                                    placeholder="Search by name or NetID"
                                    autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary" id="searchBtn">
                                    <i class="bi bi-search"></i> Search
                                </button>
                            </div>
                            <div class="form-text">Search by name or NetID to find users in the directory.</div>
                        </div>

                        <!-- Search results dropdown -->
                        <div id="searchResults" class="list-group mb-3 d-none" style="max-height: 400px; overflow-y: auto;">
                        </div>

                        <div class="mb-3">
                            <label for="netid_display" class="form-label">Selected NetID</label>
                            <input 
                                type="text" 
                                class="form-control @error('netid') is-invalid @enderror" 
                                id="netid_display" 
                                value="{{ old('netid') }}" 
                                readonly
                                placeholder="Search and select a user above">
                            <input type="hidden" id="netid" name="netid" value="{{ old('netid') }}" required>
                            @error('netid')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- LDAP lookup result display -->
                        <div id="userPreview" class="alert alert-info d-none">
                            <h6>Directory Lookup Result:</h6>
                            <p class="mb-1"><strong>Name:</strong> <span id="previewName"></span></p>
                            <p class="mb-1"><strong>Email:</strong> <span id="previewEmail"></span></p>
                            <p class="mb-1" id="previewDepartmentRow" style="display: none;"><strong>Department:</strong> <span id="previewDepartment"></span></p>
                            <p class="mb-1" id="previewTitleRow" style="display: none;"><strong>Title:</strong> <span id="previewTitle"></span></p>
                            <p class="mb-0" id="previewPhoneRow" style="display: none;"><strong>Phone:</strong> <span id="previewPhone"></span></p>
                            <details class="mt-2">
                                <summary class="text-muted small" style="cursor: pointer;">Raw LDAP Attributes (for testing)</summary>
                                <pre id="previewRawAttributes" class="mt-2 mb-0 small" style="max-height: 300px; overflow-y: auto; background: #f8f9fa; padding: 10px; border-radius: 4px;"></pre>
                            </details>
                        </div>

                        <div id="lookupError" class="alert alert-warning d-none">
                            <strong>Warning:</strong> <span id="errorMessage"></span>
                        </div>
                    @else
                        {{-- Local Authentication: Manual entry --}}
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input 
                                type="text" 
                                class="form-control @error('name') is-invalid @enderror" 
                                id="name" 
                                name="name" 
                                value="{{ old('name') }}" 
                                required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input 
                                type="email" 
                                class="form-control @error('email') is-invalid @enderror" 
                                id="email" 
                                name="email" 
                                value="{{ old('email') }}" 
                                required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input 
                                type="password" 
                                class="form-control @error('password') is-invalid @enderror" 
                                id="password" 
                                name="password" 
                                required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Minimum 8 characters</div>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirm Password</label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password_confirmation" 
                                name="password_confirmation" 
                                required>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="nicknames" class="form-label">Nicknames</label>
                        <input
                            type="text"
                            class="form-control @error('nicknames') is-invalid @enderror"
                            id="nicknames"
                            name="nicknames"
                            value="{{ old('nicknames') }}">
                        @error('nicknames')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Optional. Comma-separated. Used when searching for this user.</div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select 
                            class="form-select @error('role') is-invalid @enderror" 
                            id="role" 
                            name="role" 
                            required>
                            <option value="">Select Role</option>
                            <option value="team" {{ old('role') == 'team' ? 'selected' : '' }}>Team (Internal staff, sees all projects)</option>
                            <option value="client" {{ old('role') == 'client' ? 'selected' : '' }}>Client (External user, sees only shared projects)</option>
                            <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin (Full system access)</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Role determines default project visibility</div>
                    </div>

                    <div class="mb-3 form-check">
                        <input 
                            type="checkbox" 
                            class="form-check-input" 
                            id="active" 
                            name="active" 
                            value="1"
                            {{ old('active', true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="active">
                            Active
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="submitBtn" @if(config('hacklog_auth.driver') === 'entra') disabled @endif>
                            Create User
                        </button>
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body">
                <h6 class="card-title">How This Works</h6>
                @if(config('hacklog_auth.driver') === 'entra')
                    <ul class="mb-0">
                        <li>Search for a user by name or NetID</li>
                        <li>Select the user from the search results</li>
                        <li>Their name and email will be automatically populated from the directory</li>
                        <li>Choose their role and activation status</li>
                        <li>The user will be able to log in using their NetID via Entra authentication</li>
                    </ul>
                @else
                    <ul class="mb-0">
                        <li>Enter the user's name and email address</li>
                        <li>Set a temporary password (user can reset it later)</li>
                        <li>Choose their role and activation status</li>
                        <li>The user will be able to log in using their email and password</li>
                    </ul>
                @endif
            </div>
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
        searchResults.innerHTML = '<div class="list-group-item">Searching...</div>';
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
                    item.className = 'list-group-item list-group-item-action';
                    item.innerHTML = `
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">${escapeHtml(user.name)}</h6>
                            <small class="text-muted">${escapeHtml(user.netid)}</small>
                        </div>
                        <small class="text-muted">${escapeHtml(user.email)}</small>
                    `;
                    item.addEventListener('click', function(e) {
                        e.preventDefault();
                        selectUser(user);
                    });
                    searchResults.appendChild(item);
                });
            } else {
                searchResults.innerHTML = '<div class="list-group-item">No users found matching your search.</div>';
            }
        })
        .catch(error => {
            searchResults.innerHTML = '<div class="list-group-item text-danger">Error searching for users. Please try again.</div>';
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
