{{--
    Users/Advisors as a check-box list, so one application can be assigned to several of them.
    $users     list of users to offer
    $selected  ids that start ticked (optional)
    $emptyText shown when there is nobody to offer (optional)
--}}
@php
    $selectedIds = collect($selected ?? [])->map(fn ($id) => (int) $id)->all();
@endphp
@if (collect($users)->isEmpty())
    <div class="assign-user-empty">{{ $emptyText ?? 'No Users/Advisors are available for this consultancy.' }}</div>
@else
    <div class="assign-user-tools">
        <label class="assign-user-all">
            <input type="checkbox" class="form-check-input" data-assign-all>
            <span>Select all</span>
        </label>
        <span class="assign-user-count" data-assign-count></span>
    </div>
    <div class="assign-user-list">
        @foreach ($users as $u)
            <label class="assign-user-item">
                <input type="checkbox" class="form-check-input" name="user_ids[]" value="{{ $u->id }}" {{ in_array((int) $u->id, $selectedIds, true) ? 'checked' : '' }}>
                <span class="assign-user-name">{{ $u->name }}</span>
                <span class="assign-user-meta">{{ $u->designation ?: 'User' }} · ID {{ $u->id }}</span>
            </label>
        @endforeach
    </div>
@endif
