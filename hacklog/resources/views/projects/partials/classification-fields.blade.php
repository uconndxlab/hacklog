@php
    $project = $project ?? null;
    $selectedDepartmentId = old('department_id', $project?->department_id);
    $selectedNestedId = old('nested_department_id', $project?->nested_department_id);
    $selectedMajorOfficeId = old('major_office_id', $project?->major_office_id);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="project_type" class="hl-label">Project Type</label>
        <select
            class="hl-select @error('project_type') !border-red-500 @enderror"
            id="project_type"
            name="project_type">
            <option value="">Select type…</option>
            @foreach(\App\Models\Project::typeLabels() as $value => $label)
                <option value="{{ $value }}" @selected(old('project_type', $project?->project_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('project_type')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="major_office_id" class="hl-label">Top Level School or Major Office</label>
        <select
            class="hl-select @error('major_office_id') !border-red-500 @enderror"
            id="major_office_id"
            name="major_office_id">
            <option value="">Select office…</option>
            @foreach($majorOffices as $office)
                <option value="{{ $office->id }}" @selected((string) $selectedMajorOfficeId === (string) $office->id)>{{ $office->name }}</option>
            @endforeach
        </select>
        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
            Manage the list in
            <a href="{{ route('major-offices.index') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Major Offices</a>.
        </p>
        @error('major_office_id')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="department_id" class="hl-label">Home Department</label>
        <select
            class="hl-select @error('department_id') !border-red-500 @enderror"
            id="department_id"
            name="department_id"
            hx-get="{{ route('departments.nested-options') }}"
            hx-target="#nested_department_id"
            hx-include="[name='department_id']"
            hx-swap="innerHTML"
            hx-on::after-swap="document.getElementById('nested_department_id').disabled = !this.value">
            <option value="">Select department…</option>
            @foreach($homeDepartments as $department)
                <option value="{{ $department->id }}" @selected((string) $selectedDepartmentId === (string) $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
            Manage the list in
            <a href="{{ route('departments.index') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Departments</a>.
        </p>
        @error('department_id')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="nested_department_id" class="hl-label">Nested Department</label>
        <select
            class="hl-select disabled:opacity-50 disabled:cursor-not-allowed @error('nested_department_id') !border-red-500 @enderror"
            id="nested_department_id"
            name="nested_department_id"
            @disabled(!$selectedDepartmentId)>
            @include('departments.partials.nested-options', [
                'nestedDepartments' => $nestedDepartments,
                'selectedNestedId' => $selectedNestedId,
                'departmentSelected' => (bool) $selectedDepartmentId,
            ])
        </select>
        @error('nested_department_id')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="client_pi" class="hl-label">Client / PI</label>
        <input
            type="text"
            class="hl-input @error('client_pi') !border-red-500 @enderror"
            id="client_pi"
            name="client_pi"
            value="{{ old('client_pi', $project?->client_pi ?? '') }}"
            maxlength="255">
        @error('client_pi')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="client_category" class="hl-label">Client Category</label>
        <select
            class="hl-select @error('client_category') !border-red-500 @enderror"
            id="client_category"
            name="client_category">
            <option value="">Select category…</option>
            @foreach(\App\Models\Project::CLIENT_CATEGORY_LABELS as $value => $label)
                <option value="{{ $value }}" @selected(old('client_category', $project?->client_category) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('client_category')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
        <label for="uconn_affiliation" class="hl-label">UConn Affiliation</label>
        <select
            class="hl-select @error('uconn_affiliation') !border-red-500 @enderror"
            id="uconn_affiliation"
            name="uconn_affiliation">
            <option value="">Select affiliation…</option>
            @foreach(\App\Models\Project::AFFILIATION_LABELS as $value => $label)
                <option value="{{ $value }}" @selected(old('uconn_affiliation', $project?->uconn_affiliation) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('uconn_affiliation')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="lane" class="hl-label">Lane</label>
        <select
            class="hl-select @error('lane') !border-red-500 @enderror"
            id="lane"
            name="lane">
            <option value="">Select lane…</option>
            @foreach(\App\Models\Project::LANE_LABELS as $value => $label)
                <option value="{{ $value }}" @selected(old('lane', $project?->lane) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('lane')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="sponsor" class="hl-label">Sponsor</label>
        <input
            type="text"
            class="hl-input @error('sponsor') !border-red-500 @enderror"
            id="sponsor"
            name="sponsor"
            value="{{ old('sponsor', $project?->sponsor ?? '') }}"
            maxlength="255">
        @error('sponsor')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="grant_value" class="hl-label">Grant Value</label>
        <div class="flex items-stretch">
            <span class="inline-flex items-center px-2.5 rounded-l-md border border-r-0 border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900 text-xs font-medium text-zinc-500 dark:text-zinc-400">$</span>
            <input
                type="number"
                step="0.01"
                min="0"
                class="hl-input !rounded-l-none tabular-nums @error('grant_value') !border-red-500 @enderror"
                id="grant_value"
                name="grant_value"
                value="{{ old('grant_value', $project?->grant_value ?? '') }}"
                placeholder="Optional amount">
        </div>
        @error('grant_value')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col justify-center">
        <span class="hl-label">Grant</span>
        <label class="inline-flex items-center gap-2 mt-1 cursor-pointer" for="has_grant">
            <input
                type="checkbox"
                class="rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500"
                id="has_grant"
                name="has_grant"
                value="1"
                @checked(old('has_grant', $project?->has_grant))>
            <span class="text-sm text-zinc-800 dark:text-zinc-200">Has a grant</span>
        </label>
        @error('has_grant')
            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
        @enderror
    </div>
</div>
