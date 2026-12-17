<nav class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        {{-- Unified Brand Logo --}}
        <a href="{{ route('dashboard') }}" class="flex items-center">
            <x-application-logo />
        </a>

        {{-- Right Actions: New Post CTA + Resident Dropdown --}}
        <div class="flex items-center gap-3">
            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-new-post'))"
                    style="background-color: #3B49DF; color: #ffffff;"
                    class="px-4 py-2 rounded-md text-sm font-semibold shadow-sm hover:opacity-95 transition cursor-pointer">
                New Post
            </button>

            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="inline-flex items-center gap-2 px-3.5 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                        <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-bold inline-flex items-center justify-center uppercase">
                            {{ substr(auth()->user()->name, 0, 1) }}
                        </span>
                        <span>{{ auth()->user()->name }}</span>
                        @if (auth()->user()->isAdmin())
                            <span style="background-color: #FEF3C7; color: #92400E;"
                            class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide">
                            Admin
                            </span>
                        @endif
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <x-dropdown-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-dropdown-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</nav>