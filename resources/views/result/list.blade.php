@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - ' . $extend['title'])

@section('content')

    <div class="">
        <div class="px-6 lg:px-10 py-6">

            {{-- ALERT CONTAINER --}}
            <div id="alertContainer" class="fixed top-16 right-1 md:right-5 z-[100] w-full max-w-sm pointer-events-none">
            </div>

            {{-- FILA 1: TÍTULO + ACCIONES --}}
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">

                    <div class="space-y-1.5">
                        <h1 class="text-xl font-bold text-slate-800 leading-none">
                            {{ $extend['title'] }}
                        </h1>
                        <p class="text-sm text-gray-500 mt-0.5 font-normal">
                            Gestiona los registros de {{ strtolower($extend['title']) }}.
                        </p>
                    </div>


                    <div class="flex-shrink-0">
                        <x-btn-add href="{{ route($extend['controller'] . '.form') }}" label="Nuevo resultado" />
                    </div>

                </div>
            </div>

            {{-- TOOLBAR --}}
            <div class="bg-white mb-0" style="border: 1px solid #e8edf2; border-bottom: none; border-radius: 8px 8px 0 0;">

                {{-- FILA 1: Búsqueda + Contador + Export --}}
                <div class="px-4 py-2.5 flex items-center gap-2" style="border-bottom: 1px solid #f1f5f9;">

                    {{-- Buscador --}}
                    <div class="flex items-center gap-2 px-3 h-10 rounded-md flex-1 min-w-0"
                        style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                        <span class="material-symbols-outlined text-[16px] flex-shrink-0" id="searchIcon"
                            style="color: #94a3b8;">search</span>
                        <input type="text" id="searchInput" placeholder="Buscar por nombre o DNI..."
                            class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                            onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)'; document.getElementById('searchIcon').style.color='rgb(0,176,202)';"
                            onblur="this.parentElement.style.borderColor='#e2e8f0'; document.getElementById('searchIcon').style.color='#94a3b8';">
                        <button id="btnClearSearch" class="hidden flex-shrink-0" style="color: #94a3b8;"
                            onmouseover="this.style.color='rgb(220,50,50)';" onmouseout="this.style.color='#94a3b8';">
                            <span class="material-symbols-outlined text-[15px]">close</span>
                        </button>
                    </div>

                    {{-- Contador --}}
                    <p class="text-xs font-medium hidden sm:block flex-shrink-0 whitespace-nowrap" style="color: #94a3b8;">
                        <span class="font-black text-slate-600" id="totalRecord">{{ $extend['totalRecord'] }}</span>
                        registros
                    </p>

                    {{-- Exportar PDF --}}
                    <button id="btn-export-pdf"
                        class="flex items-center gap-1 h-8 px-2.5 rounded-lg text-xs font-semibold transition-all active:scale-95 flex-shrink-0"
                        style="background: rgba(239,68,68,0.08); color: rgb(220,50,50); border: 1px solid rgba(239,68,68,0.2);"
                        onmouseover="this.style.background='rgba(239,68,68,0.15)';"
                        onmouseout="this.style.background='rgba(239,68,68,0.08)';" title="Exportar PDF">
                        <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                        <span class="hidden sm:inline">PDF</span>
                    </button>

                </div>

                {{-- FILA 2: Filtros en una sola línea (scroll horizontal en mobile) --}}
                <div class="filters-bar px-4 py-2 flex items-center gap-2"
                    style="border-bottom: 1px solid #f1f5f9; overflow-x: auto; scrollbar-width: none; -ms-overflow-style: none;">

                    {{-- Filtro olimpiada (Periodo - Olimpiada) --}}
                    <div class="flex-shrink-0" style="width: 260px;">
                        <select id="olympicFilter" class="tom-select">
                            <option value="">Todas las olimpiadas</option>
                            @foreach ($olympics as $olympic)
                                <option value="{{ $olympic->codolympic }}"
                                    {{ isset($defaultOlympic) && $defaultOlympic?->codolympic === $olympic->codolympic ? 'selected' : '' }}>
                                    {{ $olympic->period->name ?? 'Sin periodo' }} - {{ $olympic->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filtro colegio --}}
                    <div id="schoolFilterWrap" class="flex-shrink-0" style="width: 220px;">
                        <select id="schoolFilter" class="tom-select">
                            <option value="">Todos los colegios</option>
                        </select>
                    </div>

                    {{-- Filtro grado --}}
                    <div class="flex-shrink-0" style="width: 200px;">
                        <select id="gradeFilter" class="tom-select">
                            <option value="">Todos los grados</option>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->codgrade }}">{{ $grade->name_large }} — {{ $grade->level->name_large }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filtro sección --}}
                    <div id="sectionFilterWrap" class="flex-shrink-0" style="width: 160px;">
                        <select id="sectionFilter" class="tom-select">
                            <option value="">Todas las secciones</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->codsection }}">{{ $section->name_large }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Limpiar filtros --}}
                    <button id="btn-clear-filters"
                        class="res-hidden h-7 px-2.5 rounded-md text-[11px] font-semibold transition-all flex-shrink-0 flex items-center gap-1"
                        style="color: #94a3b8; border: 1px solid #e2e8f0;"
                        onmouseover="this.style.color='rgb(220,50,50)'; this.style.borderColor='rgba(220,50,50,0.3)';"
                        onmouseout="this.style.color='#94a3b8'; this.style.borderColor='#e2e8f0';"
                        title="Limpiar filtros">
                        <span class="material-symbols-outlined text-[13px]">filter_list_off</span>
                        <span class="hidden sm:inline">Limpiar</span>
                    </button>

                </div>
            </div>

            {{-- TABLA --}}
            <div id="tableContainer" class="bg-white overflow-hidden relative"
                style="border: 1px solid #e8edf2; border-radius: 0 0 8px 8px;">

                {{-- SPINNER --}}
                <div id="loadingSpinner"
                    class="hidden absolute inset-0 z-20 flex flex-col items-center justify-center gap-3"
                    style="background: rgba(255,255,255,0.95); backdrop-filter: blur(2px);">
                    <div class="relative w-8 h-8">
                        <div class="absolute inset-0 rounded-full border-2" style="border-color: rgba(0,176,202,0.1);"></div>
                        <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(20,80,200);"></div>
                        <div class="absolute inset-1 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(190,214,0); animation-direction: reverse; animation-duration: 0.6s;"></div>
                    </div>
                    <p class="text-[10px] font-black uppercase tracking-[0.2em] animate-pulse"
                        style="color: rgba(0,176,202,0.6);">Cargando...</p>
                </div>

                {{-- TABLA DESKTOP --}}
                <div class="overflow-x-auto custom-scrollbar">
                    <table id="recordContainer" class="hidden md:table w-full text-left min-w-[700px]">
                        <thead>
                            <tr style="border-bottom: 1px solid #e8edf2; background: #f8fafc;">
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">N° Documento</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Nombre completo</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Colegio</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Grado / Secc.</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Puntaje</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Registro</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center w-24">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="bg-white divide-y" style="divide-color: #f1f5f9;"></tbody>
                    </table>
                </div>

                {{-- CARDS MOBILE --}}
                <div id="cardContainer" class="md:hidden divide-y bg-white"></div>

                {{-- SIN RESULTADOS --}}
                <div id="noResults" class="hidden flex-col items-center justify-center py-16 px-6 text-center">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center mb-3 bg-slate-100">
                        <span class="material-symbols-outlined text-[20px] text-slate-400">emoji_events</span>
                    </div>
                    <p class="text-sm font-black text-slate-600 mb-0.5">Sin coincidencias</p>
                    <p class="text-xs text-slate-400">Intenta con otro término de búsqueda o ajusta los filtros</p>
                </div>

                {{-- PAGINACIÓN --}}
                <div id="pagination" class="px-5 py-3 bg-slate-50/50" style="border-top: 1px solid #e8edf2;"></div>
            </div>

        </div>
    </div>

    {{-- MODAL ELIMINAR --}}
    <div id="deleteModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center px-4 transition-all duration-300"
        style="background: rgba(0,20,40,0.4); backdrop-filter: blur(4px);">
        <div class="modal-content scale-95 opacity-0 w-full max-w-[340px] bg-white rounded-xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2; box-shadow: 0 20px 40px rgba(0,0,0,0.12);">

            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 bg-red-50">
                    <span class="material-symbols-outlined text-[17px] text-red-500">warning</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">¿Eliminar resultado?</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Esta acción no se puede deshacer</p>
                </div>
            </div>

            <div class="px-5 py-4">
                <p class="text-sm text-slate-500 leading-relaxed">
                    ¿Estás seguro de que deseas eliminar este resultado <strong class="text-slate-700">permanentemente</strong>?
                </p>
            </div>

            <div class="px-5 pb-4 flex gap-2">
                <button id="btnCancelDelete"
                    class="flex-1 h-9 rounded-lg text-xs font-bold text-slate-600 transition-all active:scale-95 bg-slate-100 hover:bg-slate-200">
                    Cancelar
                </button>
                <button id="btnConfirmDelete"
                    class="flex-1 h-9 rounded-lg text-white text-xs font-bold transition-all active:scale-95"
                    style="background: rgb(220,50,50);" onmouseover="this.style.background='rgb(200,30,30)';"
                    onmouseout="this.style.background='rgb(220,50,50)';">
                    Eliminar
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL GENERANDO PDF --}}
    <div id="pdfGeneratingModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-[60] flex items-center justify-center px-4 transition-all duration-300"
        style="background: rgba(0,20,40,0.45); backdrop-filter: blur(4px);">
        <div class="modal-content scale-95 opacity-0 w-full max-w-[300px] bg-white rounded-xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2; box-shadow: 0 20px 40px rgba(0,0,0,0.12);">

            <div class="px-6 py-8 flex flex-col items-center gap-4 text-center">
                <div class="relative w-12 h-12 flex-shrink-0">
                    <div class="absolute inset-0 rounded-full border-4" style="border-color: rgba(220,50,50,0.12);">
                    </div>
                    <div class="absolute inset-0 rounded-full border-4 border-transparent animate-spin"
                        style="border-top-color: rgb(220,50,50);"></div>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">Generando PDF</p>
                    <p class="text-[11px] text-slate-400 mt-1.5 leading-relaxed">
                        Esto puede tardar unos segundos. Por favor, espera...
                    </p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .filters-bar::-webkit-scrollbar { display: none; }
        .res-hidden { display: none !important; }
    </style>

    <script>
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords    = {{ $extend['totalRecord'] }};
        var countRecords    = {{ count($data) }};
        var keyword         = null;
        var user_verified   = "{{ Auth::user()->verified ?? 0 }}";
    </script>

@endsection