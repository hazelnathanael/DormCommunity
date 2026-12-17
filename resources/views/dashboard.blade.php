<x-app-layout>
    <div x-data="{ newPostOpen: {{ $errors->any() ? 'true' : 'false' }} }"
        @open-new-post.window="newPostOpen = true"
        @keydown.window.ctrl.k.prevent="$refs.heroSearch.focus()"
        @keydown.window.meta.k.prevent="$refs.heroSearch.focus()"
        class="min-h-screen bg-[#FAFAFA] text-gray-900">

        {{-- SINGLE COMPACT STATS & ACTIVE RESIDENTS BAR --}}
        <div class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-4 py-3 text-xs text-gray-500">
                <div class="flex items-center gap-5">
                    <span><strong class="text-gray-900 font-bold">{{ number_format($stats['total']) }}</strong> Reports</span>
                    <span><strong class="text-gray-900 font-bold">{{ number_format($stats['comments']) }}</strong> Replies</span>
                    <span><strong class="text-gray-900 font-bold">{{ number_format($stats['members']) }}</strong> Residents</span>
                </div>

                <div class="flex items-center gap-2.5">
                    <span class="text-gray-400">Active Residents</span>
                    <div class="flex items-center gap-1.5">
                        @foreach ($recentMembers as $member)
                            <span title="{{ $member->name }}"
                                class="w-7 h-7 rounded-full bg-gray-800 text-white text-[11px] font-bold inline-flex items-center justify-center uppercase shadow-xs">
                                {{ substr($member->name, 0, 1) }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Flash Status Banner --}}
        @if (session('status'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                <div class="p-3.5 rounded-lg bg-indigo-600 text-white text-sm font-medium shadow-sm flex items-center justify-between">
                    <span>✅ {{ session('status') }}</span>
                </div>
            </div>
        @endif

        {{-- WARM CREAM HERO BANNER --}}
        <section style="background-color: #FDF6EE;" class="border-b border-amber-100/80 py-12 px-4">
            <div class="max-w-3xl mx-auto text-center">
                <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight">
                    Welcome to DormCommunity!
                </h1>
                <p class="mt-2.5 text-sm sm:text-base text-gray-600">
                    Report dorm facility problems, confirm active issues, and track fixes across your building.
                </p>

                {{-- Centered Floating Search Bar --}}
                <form method="GET" action="{{ route('dashboard') }}" class="mt-7 max-w-xl mx-auto">
                    @if (request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif

                    <div class="bg-white rounded-lg shadow-md border border-gray-200/90 px-4 py-3 flex items-center gap-3 focus-within:ring-2 focus-within:ring-indigo-500">
                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                        <input x-ref="heroSearch"
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Search rooms, floors, towers, or dorm issues..."
                            class="w-full border-0 p-0 text-sm text-gray-800 placeholder-gray-400 focus:ring-0">
                        @if (request('search'))
                            <a href="{{ route('dashboard', array_filter(['category' => request('category'), 'status' => request('status')])) }}"
                            class="text-xs text-gray-400 hover:text-gray-700 font-semibold">
                                Clear
                            </a>
                        @else
                            <span class="text-xs text-gray-400 font-mono shrink-0">Ctrl K</span>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        {{-- MAIN CONTENT CONTAINER --}}
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

            {{-- TACTILE OFFSET-SHADOW CATEGORY CARDS --}}
            <section>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-gray-900">What issue are you looking for?</h2>
                    @if (request()->hasAny(['category', 'status', 'search']))
                        <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                            Show all reports →
                        </a>
                    @endif
                </div>

                @php
                    $categoryCards = [
                        [
                            'key'   => 'water_dispenser',
                            'icon'  => '🚰',
                            'bg'    => '#E0F2FE',
                            'title' => 'Water Dispenser',
                            'desc'  => 'Empty gallons, leaks, or broken heating & cooling',
                        ],
                        [
                            'key'   => 'broken_ac',
                            'icon'  => '❄️',
                            'bg'    => '#FEF3C7',
                            'title' => 'AC & Cooling',
                            'desc'  => 'Warm air, water drips, or noisy room units',
                        ],
                        [
                            'key'   => 'wifi_problem',
                            'icon'  => '📶',
                            'bg'    => '#EDE9FE',
                            'title' => 'Wi-Fi & Network',
                            'desc'  => 'Dead zones, slow speeds, or router dropouts',
                        ],
                        [
                            'key'   => 'dirty_toilet',
                            'icon'  => '🚽',
                            'bg'    => '#FCE7F3',
                            'title' => 'Restroom & Sanitation',
                            'desc'  => 'Cleaning requests, clogs, or plumbing leaks',
                        ],
                        [
                            'key'   => 'broken_lamp',
                            'icon'  => '💡',
                            'bg'    => '#FEF9C3',
                            'title' => 'Lights & Power',
                            'desc'  => 'Flickering hallway lights or dead wall outlets',
                        ],
                        [
                            'key'   => 'damaged_chair',
                            'icon'  => '🪑',
                            'bg'    => '#FFEDD5',
                            'title' => 'Dorm Furniture',
                            'desc'  => 'Broken study chairs, desks, or door locks',
                        ],
                        [
                            'key'   => 'overflowing_trash',
                            'icon'  => '🗑️',
                            'bg'    => '#DCFCE7',
                            'title' => 'Trash & Waste',
                            'desc'  => 'Full corridor bins needing immediate pickup',
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($categoryCards as $card)
                        @php
                            $isActiveCat = request('category') === $card['key'];
                            $targetUrl = $isActiveCat
                                ? route('dashboard', array_filter(['status' => request('status'), 'search' => request('search')]))
                                : route('dashboard', array_filter(['category' => $card['key'], 'status' => request('status'), 'search' => request('search')]));
                        @endphp

                        <a href="{{ $targetUrl }}"
                        style="box-shadow: 4px 4px 0px #111827;"
                        class="block bg-white border-2 border-gray-900 rounded-lg p-6 text-center transition transform hover:-translate-y-0.5 {{ $isActiveCat ? 'ring-2 ring-indigo-500 bg-indigo-50/30' : '' }}">
                            <div style="background-color: {{ $card['bg'] }};"
                                class="w-12 h-12 rounded-xl border-2 border-gray-900 flex items-center justify-center text-2xl mx-auto mb-3.5">
                                {{ $card['icon'] }}
                            </div>
                            <h3 class="font-bold text-sm text-gray-900">{{ $card['title'] }}</h3>
                            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">{{ $card['desc'] }}</p>
                        </a>
                    @endforeach
                </div>
            </section>

            {{-- TWO-COLUMN BOTTOM SECTION: TOPIC FEED + URGENT SPOTLIGHT --}}
            <section class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

                {{-- LEFT 2 COLUMNS: MOST ACTIVE DORM REPORTS --}}
                <div class="lg:col-span-2 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-gray-900">
                            {{ request('category') ? 'Filtered Dorm Reports' : 'Most active dorm reports' }}
                        </h2>

                        {{-- Single Status Filter Bar --}}
                        <div class="flex items-center gap-1.5 text-xs">
                            @foreach (['' => 'All', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved'] as $stKey => $stLabel)
                                <a href="{{ route('dashboard', array_filter(['status' => $stKey, 'category' => request('category'), 'search' => request('search')])) }}"
                                class="px-2.5 py-1 rounded-md font-semibold transition
                                {{ request('status', '') === $stKey ? 'bg-gray-900 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-100' }}">
                                    {{ $stLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    @php
                        $icons = [
                            'water_dispenser' => '🚰',
                            'broken_lamp' => '💡',
                            'dirty_toilet' => '🚽',
                            'broken_ac' => '❄️',
                            'damaged_chair' => '🪑',
                            'wifi_problem' => '📶',
                            'overflowing_trash' => '🗑️',
                        ];
                    @endphp

                    <div class="bg-white border border-gray-200 rounded-xl divide-y divide-gray-200 shadow-xs">
                        @forelse ($reports as $report)
                            @php
                                $isAdmin = auth()->user()->isAdmin();
                                $isReportOwner = $report->user_id === auth()->id();
                                $canManageReport = $isReportOwner || $isAdmin;
                            @endphp

                            <div x-data="{
                                    editingReport: false,
                                    showComments: {{ $report->comments->count() > 0 ? 'true' : 'false' }},
                                    upvoted: {{ $report->isUpvotedBy(auth()->user()) ? 'true' : 'false' }},
                                    upvotesCount: {{ $report->upvotes_count }},
                                    urgency: '{{ $report->urgency }}',
                                    loadingVote: false,
                                    async toggleVote() {
                                        if (this.loadingVote) return;
                                        this.loadingVote = true;
                                        try {
                                            const res = await fetch('{{ route('reports.upvote', $report) }}', {
                                                method: 'POST',
                                                headers: {
                                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                    'Accept': 'application/json',
                                                    'Content-Type': 'application/json'
                                                }
                                            });
                                            if (res.ok) {
                                                const data = await res.json();
                                                this.upvoted = data.upvoted;
                                                this.upvotesCount = data.count;
                                                this.urgency = data.urgency;
                                            }
                                        } finally {
                                            this.loadingVote = false;
                                        }
                                    }
                                }"
                                class="p-5 hover:bg-gray-50/60 transition {{ $report->status === 'resolved' ? 'opacity-75' : '' }}">

                                {{-- Top Row: Avatar + Title + Status Indicator + Reply/Upvote Counters --}}
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex items-start gap-3.5 min-w-0">
                                        <div class="w-9 h-9 rounded-full bg-gray-900 text-white text-xs font-bold flex items-center justify-center shrink-0 uppercase mt-0.5">
                                            {{ substr($report->user->name, 0, 1) }}
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-base">{{ $icons[$report->category] ?? '📌' }}</span>
                                                <h3 class="font-semibold text-gray-900 text-base leading-snug">
                                                    {{ $report->title }}
                                                </h3>

                                                @if ($report->status === 'resolved')
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                                        ✓ Resolved
                                                    </span>
                                                @elseif ($report->status === 'in_progress')
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                                                        ● In Progress
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800">
                                                        ? Open
                                                    </span>
                                                @endif

                                                <span x-text="urgency"
                                                    :class="{
                                                        'bg-red-100 text-red-700': urgency === 'critical',
                                                        'bg-orange-100 text-orange-700': urgency === 'high',
                                                        'bg-amber-100 text-amber-800': urgency === 'medium',
                                                        'bg-emerald-100 text-emerald-700': urgency === 'low'
                                                    }"
                                                    class="px-2 py-0.5 rounded text-[11px] font-bold uppercase">
                                                    {{ $report->urgency }}
                                                </span>
                                            </div>

                                            <p class="text-xs text-gray-500 mt-1">
                                                📍 <strong class="text-gray-700">{{ $report->location }}</strong>
                                                • by {{ $report->user->name }}
                                                @if ($isReportOwner)
                                                    <span class="text-indigo-600 font-semibold">(You)</span>
                                                @endif
                                                • {{ $report->created_at->diffForHumans() }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Right Side Counters: Comments + AJAX Me Too Upvote (No Page Reload) --}}
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button"
                                                @click="showComments = !showComments"
                                                title="Toggle resident updates"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium text-gray-500 hover:bg-gray-100 transition cursor-pointer">
                                            💬 <span>{{ $report->comments->count() }}</span>
                                        </button>

                                        <button type="button"
                                                @click="toggleVote()"
                                                :disabled="loadingVote"
                                                :style="upvoted ? 'background-color:#3B49DF;color:#ffffff;' : ''"
                                                :class="upvoted ? 'border-indigo-600 text-white' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-100'"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-xs font-semibold border transition cursor-pointer">
                                            👍 <span x-text="upvotesCount">{{ $report->upvotes_count }}</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Body & Photo --}}
                                <div x-show="!editingReport" class="mt-3 pl-12 space-y-3">
                                    <p class="text-sm text-gray-700 leading-relaxed">{{ $report->description }}</p>

                                    @if ($report->image_path)
                                        <div>
                                            <img src="{{ str_starts_with($report->image_path, 'http') ? $report->image_path : route('media.show', ['path' => $report->image_path]) }}"                                                alt="Report photo"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                                                class="rounded-lg max-h-60 object-cover border border-gray-200">
                                            <div style="display: none;" class="items-center gap-2 px-3 py-2 rounded-lg bg-gray-100 text-gray-500 text-xs">
                                                <span>📷 Photo stored locally on the uploader's device</span>
                                            </div>
                                        </div>
                                    @endif

                                    <template x-if="urgency === 'medium' && '{{ $report->status }}' !== 'resolved'">
                                        <p class="text-xs text-gray-500 bg-gray-100/80 px-3 py-1.5 rounded-md inline-block">
                                            🔥 <strong x-text="Math.min(upvotesCount, 5)"></strong>/5 resident confirmations to auto-escalate to <strong>HIGH</strong> urgency
                                        </p>
                                    </template>
                                </div>

                                {{-- Owner-Only Inline Edit Form --}}
                                @if ($canManageReport)
                                    <form x-show="editingReport"
                                        style="display: none;"
                                        action="{{ route('reports.update', $report) }}" method="POST"
                                        class="mt-3 ml-12 bg-gray-50 p-4 rounded-lg border border-gray-200 space-y-3">
                                        @csrf
                                        @method('PATCH')
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-700">Category</label>
                                                <select name="category" class="mt-1 w-full rounded-md border-gray-300 text-xs" required>
                                                    <option value="water_dispenser" @selected($report->category === 'water_dispenser')>🚰 Broken Water Dispenser</option>
                                                    <option value="broken_lamp" @selected($report->category === 'broken_lamp')>💡 Broken Lamp</option>
                                                    <option value="dirty_toilet" @selected($report->category === 'dirty_toilet')>🚽 Dirty Toilet</option>
                                                    <option value="broken_ac" @selected($report->category === 'broken_ac')>❄️ Broken AC</option>
                                                    <option value="damaged_chair" @selected($report->category === 'damaged_chair')>🪑 Damaged Chair</option>
                                                    <option value="wifi_problem" @selected($report->category === 'wifi_problem')>📶 Wi-Fi Problem</option>
                                                    <option value="overflowing_trash" @selected($report->category === 'overflowing_trash')>🗑️ Overflowing Trash</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-700">Urgency</label>
                                                <select name="urgency" class="mt-1 w-full rounded-md border-gray-300 text-xs" required>
                                                    <option value="low" @selected($report->urgency === 'low')>🟢 Low</option>
                                                    <option value="medium" @selected($report->urgency === 'medium')>🟡 Medium</option>
                                                    <option value="high" @selected($report->urgency === 'high')>🟠 High</option>
                                                    <option value="critical" @selected($report->urgency === 'critical')>🔴 Critical</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-700">Title</label>
                                                <input type="text" name="title" value="{{ $report->title }}"
                                                    class="mt-1 w-full rounded-md border-gray-300 text-xs" required>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-700">Location</label>
                                                <input type="text" name="location" value="{{ $report->location }}"
                                                    class="mt-1 w-full rounded-md border-gray-300 text-xs" required>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700">Details</label>
                                            <textarea name="description" rows="2" class="mt-1 w-full rounded-md border-gray-300 text-xs" required>{{ $report->description }}</textarea>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <button type="submit"
                                                    style="background-color: #3B49DF; color: #ffffff;"
                                                    class="px-3.5 py-1.5 text-xs font-semibold rounded-md">
                                                Save Changes
                                            </button>
                                            <button type="button" @click="editingReport = false"
                                                    class="px-3.5 py-1.5 bg-gray-200 text-gray-700 text-xs font-semibold rounded-md">
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                @endif

                                {{-- Owner-Only Status & Post Actions --}}
                                <div class="mt-3 pl-12 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    @if ($canManageReport)
                                        <form action="{{ route('reports.status', $report) }}" method="POST" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            @if ($isAdmin && !$isReportOwner)<span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase" style="background-color:#FEF3C7;color:#92400E;">Admin</span>@endif
                                            <span class="text-gray-500 font-medium">Set status:</span>
                                            <select name="status" onchange="this.form.submit()"
                                                    class="rounded-md border-gray-300 text-xs py-1">
                                                <option value="open" @selected($report->status === 'open')>Open</option>
                                                <option value="in_progress" @selected($report->status === 'in_progress')>In Progress</option>
                                                <option value="resolved" @selected($report->status === 'resolved')>Resolved</option>
                                            </select>
                                        </form>

                                        <div class="flex items-center gap-3">
                                            <button type="button" @click="editingReport = !editingReport"
                                                    class="font-semibold text-indigo-600 hover:underline">
                                                <span x-text="editingReport ? 'Close Edit' : 'Edit Post'"></span>
                                            </button>
                                            <form action="{{ route('reports.destroy', $report) }}" method="POST"
                                                onsubmit="return confirm('Delete this report?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-semibold text-red-600 hover:underline">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-gray-400">Managed by {{ $report->user->name }}</span>
                                    @endif
                                </div>

                                {{-- Resident Replies / Comments Thread --}}
                                <div x-show="showComments"
                                    @if ($report->comments->count() === 0) style="display: none;" @endif
                                    class="mt-3 pl-12 pt-3 border-t border-gray-100 space-y-2.5">
                                    @foreach ($report->comments as $comment)
                                        @php
                                            $isCommentOwner = $comment->user_id === auth()->id();
                                            $canManageComment = $isCommentOwner || $isAdmin;
                                        @endphp

                                        <div x-data="{ editingComment: false }"
                                            class="bg-gray-50 px-3.5 py-2.5 rounded-lg text-xs border border-gray-200/70">
                                            <div class="flex items-center justify-between gap-2">
                                                <div>
                                                    <strong class="text-gray-900">{{ $comment->user->name }}</strong>
                                                    @if ($isCommentOwner)
                                                        <span class="text-indigo-600 font-semibold">(You)</span>
                                                    @endif
                                                    <span class="text-gray-400 ml-1">{{ $comment->created_at->diffForHumans() }}</span>
                                                </div>

                                                @if ($canManageComment)
                                                    <div class="flex items-center gap-2">
                                                        <button type="button" @click="editingComment = !editingComment"
                                                                class="font-semibold text-indigo-600 hover:underline">
                                                            Edit
                                                        </button>
                                                        <form action="{{ route('comments.destroy', $comment) }}" method="POST"
                                                            onsubmit="return confirm('Delete this comment?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="font-semibold text-red-600 hover:underline">
                                                                Delete
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </div>

                                            <p x-show="!editingComment" class="text-gray-700 mt-1 text-sm">{{ $comment->body }}</p>

                                            @if ($canManageComment)
                                                <form x-show="editingComment"
                                                    style="display: none;"
                                                    action="{{ route('comments.update', $comment) }}" method="POST"
                                                    class="mt-2 flex gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="text" name="body" value="{{ $comment->body }}"
                                                        class="flex-1 rounded-md border-gray-300 text-xs" required>
                                                    <button type="submit"
                                                            style="background-color: #3B49DF; color: #ffffff;"
                                                            class="px-3 py-1 text-xs font-semibold rounded-md">
                                                        Save
                                                    </button>
                                                    <button type="button" @click="editingComment = false"
                                                            class="px-2.5 py-1 bg-gray-200 text-gray-700 text-xs font-semibold rounded-md">
                                                        Cancel
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach

                                    <form action="{{ route('reports.comments.store', $report) }}" method="POST" class="flex gap-2">
                                        @csrf
                                        <input type="text" name="body" placeholder="Reply or post a live update..."
                                            class="flex-1 rounded-md border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500" required>
                                        <button type="submit"
                                                style="background-color: #111827; color: #ffffff;"
                                                class="px-3.5 py-1.5 text-xs font-semibold rounded-md hover:opacity-90">
                                            Reply
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-12 text-center">
                                <p class="text-sm font-semibold text-gray-800">No dorm reports yet.</p>
                                <p class="text-xs text-gray-500 mt-1">Click <strong>New Post</strong> in the top right to report an issue.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- RIGHT SIDEBAR: DARK INDIGO URGENT SPOTLIGHT CARD --}}
                <div class="space-y-5">
                    <div style="background-color: #1E1B4B;" class="rounded-xl p-6 text-white shadow-md space-y-4">
                        <span class="inline-block px-2.5 py-1 rounded text-xs font-semibold border border-indigo-400/50 text-indigo-100">
                            🚨 Urgent Alerts ({{ $stats['urgent'] }})
                        </span>

                        <h3 class="text-lg font-bold leading-snug">
                            Active High-Priority Dorm Issues
                        </h3>

                        @if ($urgentAlerts->count() > 0)
                            <div class="space-y-2.5">
                                @foreach ($urgentAlerts as $alert)
                                    <div class="bg-white/10 rounded-lg p-3 text-xs space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-amber-300 uppercase">{{ $alert->urgency }}</span>
                                            <span class="text-indigo-200">{{ $alert->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="font-semibold text-white text-sm">{{ $alert->title }}</p>
                                        <p class="text-indigo-200">📍 {{ $alert->location }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-indigo-200 leading-relaxed">
                                All clear! No critical or high-urgency facility outages are active right now.
                            </p>
                        @endif

                        <button type="button"
                                @click="newPostOpen = true"
                                class="w-full py-2.5 px-4 rounded-md bg-white text-gray-900 font-bold text-xs hover:bg-indigo-50 transition cursor-pointer">
                            + Report a Dorm Problem
                        </button>
                    </div>

                    {{-- Board Summary Card --}}
                    <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-3">
                        <h4 class="font-bold text-sm text-gray-900">How DormCommunity Works</h4>
                        <ul class="space-y-2 text-xs text-gray-600 leading-relaxed">
                            <li>• Click <strong>👍</strong> on active issues to confirm you are also affected.</li>
                            <li>• <strong>5 confirmations</strong> automatically escalate a Medium issue to <strong>High</strong> urgency.</li>
                            <li>• Only the <strong>original poster</strong> or an <strong>admin</strong> can mark an issue as In Progress or Resolved.</li>                        </ul>
                    </div>
                </div>
            </section>
        </div>

        {{-- NEW POST MODAL DIALOG (HIDDEN INLINE UNTIL OPENED TO PREVENT FLASH) --}}
        <div x-show="newPostOpen"
            style="{{ $errors->any() ? '' : 'display: none;' }}"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="newPostOpen = false"
                class="bg-white w-full max-w-lg rounded-xl shadow-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-lg text-gray-900">New Dorm Issue Report</h3>
                        <p class="text-xs text-gray-500">Alert residents and dorm staff about a broken facility.</p>
                    </div>
                    <button type="button" @click="newPostOpen = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold">
                        ×
                    </button>
                </div>

                @if ($errors->any())
                    <div class="mx-6 mt-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase">Category</label>
                            <select name="category" class="mt-1 w-full rounded-md border-gray-300 text-sm" required>
                                <option value="water_dispenser">🚰 Broken Water Dispenser</option>
                                <option value="broken_lamp">💡 Broken Lamp</option>
                                <option value="dirty_toilet">🚽 Dirty Toilet</option>
                                <option value="broken_ac">❄️ Broken AC</option>
                                <option value="damaged_chair">🪑 Damaged Chair</option>
                                <option value="wifi_problem">📶 Wi-Fi Problem</option>
                                <option value="overflowing_trash">🗑️ Overflowing Trash</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase">Urgency Level</label>
                            <select name="urgency" class="mt-1 w-full rounded-md border-gray-300 text-sm" required>
                                <option value="low">🟢 Low</option>
                                <option value="medium" selected>🟡 Medium</option>
                                <option value="high">🟠 High</option>
                                <option value="critical">🔴 Critical</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase">Short Title</label>
                        <input type="text" name="title" placeholder="e.g., AC leaking water in Room 402"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase">Exact Location</label>
                        <input type="text" name="location" placeholder="e.g., Tower A, 4th Floor, Room 402"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase">Details</label>
                        <textarea name="description" rows="3" placeholder="Describe what happened..."
                                class="mt-1 w-full rounded-md border-gray-300 text-sm" required></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase">Photo Evidence (Optional)</label>
                        <input type="file" name="image" accept="image/*"
                            class="mt-1 block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button" @click="newPostOpen = false"
                                class="px-4 py-2 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button type="submit"
                                style="background-color: #3B49DF; color: #ffffff;"
                                class="px-5 py-2 rounded-md text-xs font-bold shadow-sm hover:opacity-95 cursor-pointer">
                            Publish Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>