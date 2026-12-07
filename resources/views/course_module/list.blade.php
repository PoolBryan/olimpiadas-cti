@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'Olimpiadas Escolares') . ' - ' . $extend['title'])

@section('content')
    <div class="px-4 lg:px-10 py-6">

        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>

        {{-- ENCABEZADO --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-xl font-bold text-slate-800 leading-none">{{ $extend['title'] }}</h1>
                <p class="text-sm text-slate-400 mt-1">Gestiona los módulos agrupados por curso</p>
            </div>
            <x-btn-add href="{{ route($extend['controller'] . '.form') }}" label="Gestionar módulos" />
        </div>

        {{-- BÚSQUEDA --}}
        <div class="mb-4">
            <div class="flex items-center gap-2 px-3 py-2 rounded-lg max-w-xs"
                style="background: white; border: 1px solid #e2e8f0;">
                <span class="material-symbols-outlined text-[16px] flex-shrink-0" id="searchIcon" style="color: #94a3b8;">search</span>
                <input type="text" id="searchInput" placeholder="Buscar curso o módulo..."
                    class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                    onfocus="document.getElementById('searchIcon').style.color='rgb(0,176,202)';"
                    onblur="document.getElementById('searchIcon').style.color='#94a3b8';">
            </div>
        </div>

        {{-- LISTA AGRUPADA POR CURSO --}}
        <div id="courseList" class="flex flex-col gap-4">

            @forelse ($courses as $course)
                @php $mods = $course->courseModules; @endphp
                <div class="course-group bg-white rounded-lg overflow-hidden"
                    style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);"
                    data-course="{{ strtolower($course->name . ' ' . $course->code) }}">

                    {{-- Header del curso --}}
                    <div class="px-5 py-3.5 flex items-center justify-between gap-4"
                        style="border-bottom: {{ $mods->count() > 0 ? '1px solid #f1f5f9' : 'none' }}; background: #fafbfc;">

                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                                style="background: rgba(0,176,202,0.1);">
                                <span class="material-symbols-outlined text-[16px]" style="color: rgb(0,140,165);">book</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-700 leading-none truncate">{{ $course->name }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $course->code }}</p>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0"
                                style="background: rgba(0,176,202,0.1); color: rgb(0,140,165);">
                                {{ $mods->count() }} {{ $mods->count() === 1 ? 'módulo' : 'módulos' }}
                            </span>
                        </div>

                        <a href="{{ route($extend['controller'] . '.form', $course->codcourse) }}"
                            class="flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-medium transition-all flex-shrink-0 active:scale-95"
                            style="background: rgba(0,176,202,0.08); color: rgb(0,140,165); border: 1px solid rgba(0,176,202,0.2);"
                            onmouseover="this.style.background='rgb(0,176,202)'; this.style.color='white'; this.style.borderColor='rgb(0,176,202)';"
                            onmouseout="this.style.background='rgba(0,176,202,0.08)'; this.style.color='rgb(0,140,165)'; this.style.borderColor='rgba(0,176,202,0.2)';">
                            <span class="material-symbols-outlined text-[14px]">edit_note</span>
                            <span class="hidden sm:inline">Gestionar</span>
                        </a>
                    </div>

                    {{-- Módulos del curso --}}
                    @if ($mods->count() > 0)
                        <div class="divide-y" style="divide-color: #f8fafc;">
                            @foreach ($mods as $mod)
                                <div class="module-item px-5 py-2.5 flex items-center gap-3"
                                    data-module="{{ strtolower($mod->name) }}">

                                    {{-- Número de orden --}}
                                    <span class="w-5 h-5 rounded flex items-center justify-center text-[10px] font-black flex-shrink-0"
                                        style="background: #f1f5f9; color: #94a3b8;">
                                        {{ $mod->order }}
                                    </span>

                                    {{-- Nombre --}}
                                    <span class="flex-1 text-sm text-slate-700 min-w-0 truncate">{{ $mod->name }}</span>

                                    {{-- Badge estado --}}
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0"
                                        style="{{ $mod->status === 'A'
                                            ? 'background: rgba(34,197,94,0.1); color: rgb(22,163,74);'
                                            : 'background: rgba(148,163,184,0.15); color: #64748b;' }}">
                                        {{ $mod->status === 'A' ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-5 py-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[15px] text-slate-300">info</span>
                            <p class="text-xs text-slate-400">Sin módulos aún. <a href="{{ route($extend['controller'] . '.form', $course->codcourse) }}" class="text-cyan-500 hover:underline">Agregar módulos</a></p>
                        </div>
                    @endif

                </div>
            @empty
                <div class="flex flex-col items-center justify-center py-20 text-center">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-4"
                        style="background: rgba(0,176,202,0.08);">
                        <span class="material-symbols-outlined text-[24px]" style="color: rgb(0,176,202);">view_module</span>
                    </div>
                    <p class="text-sm font-bold text-slate-600 mb-1">Sin módulos registrados</p>
                    <p class="text-xs text-slate-400 mb-4">Comienza creando los módulos para tus cursos</p>
                    <a href="{{ route($extend['controller'] . '.form') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-white text-xs rounded-lg"
                        style="background: rgb(0,176,202);">
                        <span class="material-symbols-outlined text-[14px]">add</span>
                        Gestionar módulos
                    </a>
                </div>
            @endforelse

        </div>

        {{-- Sin resultados de búsqueda --}}
        <div id="noSearchResults" class="hidden flex-col items-center justify-center py-16 text-center">
            <span class="material-symbols-outlined text-[32px] text-slate-300 mb-3">search_off</span>
            <p class="text-sm font-semibold text-slate-500">Sin coincidencias</p>
            <p class="text-xs text-slate-400 mt-1">Intenta con otro término</p>
        </div>

    </div>

    <style>
        .course-group.filtered-hidden { display: none !important; }
    </style>

    <script>
        const controller    = "{{ $extend['controller'] }}";
        const totalRecords  = {{ $extend['totalRecord'] }};

        // Búsqueda en tiempo real
        document.getElementById('searchInput').addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            const groups = document.querySelectorAll('.course-group');
            let visible = 0;

            groups.forEach(group => {
                const courseText  = group.dataset.course ?? '';
                const moduleTexts = [...group.querySelectorAll('.module-item')].map(m => m.dataset.module ?? '');
                const matches     = !q || courseText.includes(q) || moduleTexts.some(t => t.includes(q));

                group.classList.toggle('filtered-hidden', !matches);
                if (matches) visible++;
            });

            document.getElementById('noSearchResults').style.display = visible === 0 ? 'flex' : 'none';
        });
    </script>

@endsection
