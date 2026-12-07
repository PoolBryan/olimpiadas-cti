<nav
    class="navbar flex justify-between items-center bg-white h-[60px] mx-0 md:mx-6 md:mt-2.5 mt-0 px-4 md:px-3 top-0 z-30  rounded-none md:rounded-xl border-b md:border border-gray-100 ">

    {{-- ── IZQUIERDA: Toggle + Título página ── --}}
    <div class="flex items-center gap-3">

        {{-- Toggle sidebar — desktop --}}
        <button
            class="menubar hidden md:flex items-center justify-center w-8 h-8 rounded-lg text-gray-800 hover:bg-gray-100 hover:text-gray-600 transition-all active:scale-95">
            <span class="material-symbols-outlined text-[22px]">dock_to_right</span>
        </button>

        {{-- Separador — desktop --}}
        <div class="hidden md:block h-4 w-px bg-gray-200"></div>

        {{-- Título de la página actual --}}
        @hasSection('navbar_breadcrumb')
            @yield('navbar_breadcrumb')
        @else
            <span class="text-sm font-normal text-gray-500">
                {{ $extend['title'] ?? 'Dashboard' }}
            </span>
        @endif {{-- ← esto, NO @endsection --}}

    </div>

    {{-- ── DERECHA: Server time + Badge sesión ── --}}
    <div class="flex items-center gap-2">

        {{-- Badge sesión activa — mobile --}}
        @isset($opening)
            @if ($opening)
                <div
                    class="flex md:hidden items-center gap-1.5 px-2 py-1 rounded-full text-sm font-semibold bg-emerald-50 border border-emerald-200 text-emerald-700">
                    <span class="relative flex h-[6px] w-[6px] flex-shrink-0">
                        <span
                            class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-60"></span>
                        <span class="relative inline-flex rounded-full h-[6px] w-[6px] bg-emerald-500"></span>
                    </span>
                    Activa
                </div>
            @endif
        @endisset

        {{-- Server time — desktop --}}
        <div
            class="hidden md:flex items-center gap-0 rounded-xl overflow-hidden border bg-gray-50 border-gray-200 text-[12px] font-medium text-gray-500">
            <div class="flex items-center gap-1.5 px-3 py-1.5 border-r border-gray-200 text-gray-800 ">
                <span class="material-symbols-outlined text-sm text-gray-400">schedule</span>
                <span>Servidor:</span>
                <span id="navServerTime" class="tabular-nums font-semibold">--:--:--</span>
            </div>

            <div class="px-3 py-1.5 text-gray-800">
                {{ config('app.timezone', 'UTC') }}
            </div>

        </div>

        {{-- Usuario — solo mobile (desktop está en sidebar footer) --}}
        <div class="flex items-center gap-1.5 md:hidden">
            <div class="w-10 h-10 rounded-full overflow-hidden flex-shrink-0 border border-gray-200">
                <img src="{{ $authUser->person->photo_url }}"
                    class="w-full h-full object-cover" alt="{{ $authUser->person->firstname }}">
            </div>

            <button onclick="document.getElementById('logout-form').submit()"
                class="flex items-center justify-center w-10 h-10 rounded-full text-red-600 hover:bg-red-50 transition-all active:scale-95"
                title="Cerrar sesión">
                <span class="material-symbols-outlined text-[20px]">logout</span>
            </button>
        </div>
    </div>
</nav>

<script>
    {{-- Reloj en tiempo real --}}
        (function() {
            const el = document.getElementById('navServerTime');
            if (!el) return;

            function tick() {
                const now = new Date();
                el.textContent = now.toLocaleTimeString('es-PE', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });
            }
            tick();
            setInterval(tick, 1000);
        })();
</script>
