@extends('layouts.app')

@section('content')
    <div class="card">
        <h2 class="heading-top-reset">{{ $pageTitle }}</h2>
        <p class="muted mt-8 mb-16">{{ $pageDescription }}</p>

        <div class="grid mb-16">
            <div>
                <div class="label">Department</div>
                <div class="input">{{ $department?->name ?: '—' }}</div>
            </div>
            @if($programStudy)
                <div>
                    <div class="label">Program Study</div>
                    <div class="input">{{ $programStudy->name }}{{ $programStudy->academic_degree ? ' (' . $programStudy->academic_degree . ')' : '' }}</div>
                </div>
            @endif
            @if(isset($supportUnit) && $supportUnit)
                <div>
                    <div class="label">Support Unit</div>
                    <div class="input">{{ $supportUnit->name }}</div>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ $submitUrl }}">
            @csrf

            <div class="mb-16" id="multi-user-picker" data-search-url="{{ route('users.search') }}">
                <div class="row-between">
                    <label class="label" for="user_search">Search &amp; Select Users</label>
                    <div class="form-inline">
                        <button class="btn btn-secondary btn-sm" type="button" id="clear_all_users">Clear Selected</button>
                    </div>
                </div>

                <div class="user-picker mb-12">
                    <input
                        class="input"
                        id="user_search"
                        type="text"
                        placeholder="Type at least 2 characters (name or email) to search users"
                        autocomplete="off"
                    >
                    <div id="multi_user_results" class="user-picker-results"></div>
                </div>

                <div class="label text-sm">Selected Users (<span id="selected_user_count">{{ $selectedUsers->count() }}</span>)</div>
                <div id="selected_users_list" class="max-h-220">
                    @forelse($selectedUsers as $user)
                        @php
                            $primaryAffiliation = $user->primaryAffiliation;
                            $currentAffiliation = $primaryAffiliation?->programStudy?->name
                                ?? $primaryAffiliation?->department?->name
                                ?? 'No primary affiliation';
                        @endphp
                        <div class="row-between mb-12" data-selected-user-id="{{ $user->id }}">
                            <div>
                                <div class="text-strong">{{ $user->name }}</div>
                                <div class="muted text-xs">{{ $user->email }} — {{ $currentAffiliation }}</div>
                                <input type="hidden" name="user_ids[]" value="{{ $user->id }}">
                            </div>
                            <button class="btn btn-secondary btn-sm js-remove-selected-user" type="button">Remove</button>
                        </div>
                    @empty
                        <div class="muted text-sm" id="selected_users_empty">No users selected yet. Search above to add one or more users.</div>
                    @endforelse
                </div>

                @error('user_ids')
                    <div class="muted text-red mt-4">{{ $message }}</div>
                @enderror
                @error('user_ids.*')
                    <div class="muted text-red mt-4">{{ $message }}</div>
                @enderror
            </div>

            <div class="checkbox-row mb-16">
                <input type="checkbox" id="is_primary" name="is_primary" value="1" {{ old('is_primary') ? 'checked' : '' }}>
                <label for="is_primary">Set as primary affiliation</label>
            </div>
            <div class="muted text-sm mb-16">{{ $primaryHint }}</div>
            @error('is_primary')
                <div class="muted text-red mb-16">{{ $message }}</div>
            @enderror

            <div class="flex">
                <button class="btn" type="submit">Attach User</button>
                <a class="btn btn-secondary" href="{{ $cancelUrl }}">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const container = document.getElementById('multi-user-picker');
            const searchInput = document.getElementById('user_search');
            const resultsBox = document.getElementById('multi_user_results');
            const selectedList = document.getElementById('selected_users_list');
            const selectedCount = document.getElementById('selected_user_count');
            const clearAllButton = document.getElementById('clear_all_users');

            if (! container || ! searchInput || ! resultsBox || ! selectedList || ! selectedCount) {
                return;
            }

            const searchUrl = container.getAttribute('data-search-url');
            let timerId;
            let activeRequest;

            function updateCountAndEmptyState() {
                const rows = selectedList.querySelectorAll('[data-selected-user-id]');
                selectedCount.textContent = String(rows.length);

                let emptyEl = document.getElementById('selected_users_empty');
                if (rows.length === 0 && ! emptyEl) {
                    emptyEl = document.createElement('div');
                    emptyEl.id = 'selected_users_empty';
                    emptyEl.className = 'muted text-sm';
                    emptyEl.textContent = 'No users selected yet. Search above to add one or more users.';
                    selectedList.appendChild(emptyEl);
                } else if (rows.length > 0 && emptyEl) {
                    emptyEl.remove();
                }
            }

            function addSelectedUser(item) {
                const userId = String(item.id ?? '');
                if (! userId || selectedList.querySelector(`[data-selected-user-id="${CSS.escape(userId)}"]`)) {
                    return;
                }

                const row = document.createElement('div');
                row.className = 'row-between mb-12';
                row.setAttribute('data-selected-user-id', userId);

                const info = document.createElement('div');

                const nameEl = document.createElement('div');
                nameEl.className = 'text-strong';
                nameEl.textContent = String(item.name ?? item.label ?? '');

                const metaEl = document.createElement('div');
                metaEl.className = 'muted text-xs';
                metaEl.textContent = `${String(item.email ?? '')} — ${String(item.affiliation ?? 'No primary affiliation')}`;

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'user_ids[]';
                hidden.value = userId;

                info.appendChild(nameEl);
                info.appendChild(metaEl);
                info.appendChild(hidden);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn btn-secondary btn-sm js-remove-selected-user';
                removeBtn.textContent = 'Remove';

                row.appendChild(info);
                row.appendChild(removeBtn);
                selectedList.appendChild(row);
                updateCountAndEmptyState();
            }

            function renderResults(items) {
                resultsBox.textContent = '';

                if (! items.length) {
                    const empty = document.createElement('div');
                    empty.className = 'user-picker-empty';
                    empty.textContent = 'No users found.';
                    resultsBox.appendChild(empty);
                    resultsBox.classList.add('show');
                    return;
                }

                items.forEach(function (item) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'user-picker-option';
                    button.textContent = `${String(item.name ?? '')} (${String(item.email ?? '')}) — ${String(item.affiliation ?? 'No primary affiliation')}`;
                    button.addEventListener('click', function () {
                        addSelectedUser(item);
                        searchInput.value = '';
                        resultsBox.classList.remove('show');
                    });
                    resultsBox.appendChild(button);
                });

                resultsBox.classList.add('show');
            }

            searchInput.addEventListener('input', function () {
                const query = searchInput.value.trim();
                clearTimeout(timerId);

                if (query.length < 2) {
                    resultsBox.classList.remove('show');
                    return;
                }

                timerId = setTimeout(function () {
                    if (activeRequest) {
                        activeRequest.abort();
                    }

                    const controller = new AbortController();
                    activeRequest = controller;

                    fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: controller.signal,
                    })
                        .then((response) => response.ok ? response.json() : { data: [] })
                        .then((payload) => {
                            if (! controller.signal.aborted) {
                                renderResults(Array.isArray(payload.data) ? payload.data : []);
                            }
                        })
                        .catch((error) => {
                            if (error.name !== 'AbortError') {
                                resultsBox.classList.remove('show');
                            }
                        });
                }, 180);
            });

            selectedList.addEventListener('click', function (event) {
                const removeBtn = event.target.closest('.js-remove-selected-user');
                if (! removeBtn) {
                    return;
                }

                const row = removeBtn.closest('[data-selected-user-id]');
                if (row) {
                    row.remove();
                    updateCountAndEmptyState();
                }
            });

            if (clearAllButton) {
                clearAllButton.addEventListener('click', function () {
                    selectedList.querySelectorAll('[data-selected-user-id]').forEach((row) => row.remove());
                    updateCountAndEmptyState();
                });
            }

            document.addEventListener('click', function (event) {
                if (! container.contains(event.target)) {
                    resultsBox.classList.remove('show');
                }
            });
        })();
    </script>
@endsection
