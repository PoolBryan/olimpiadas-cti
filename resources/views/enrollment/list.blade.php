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

                    <div class="flex items-center gap-2 flex-shrink-0">

                        @if (optional(Auth::user()->profile)->name_short === 'suadmin')

                            {{-- DROPDOWN: REPORTES (PDF + Excel) --}}
                            <div class="relative">
                                <button type="button" id="btnToggleReportes"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-white text-sm rounded-lg transition-all duration-200 active:scale-95"
                                    style="background: rgb(71,85,105); box-shadow: 0 2px 8px rgba(71,85,105,0.3);"
                                    onmouseover="this.style.background='rgb(51,65,85)';"
                                    onmouseout="this.style.background='rgb(71,85,105)';">
                                    <span class="material-symbols-outlined text-[16px]">summarize</span>
                                    <span class="whitespace-nowrap">Reportes</span>
                                    <span class="material-symbols-outlined text-[16px] action-dropdown-chevron transition-transform">expand_more</span>
                                </button>
                                <div id="menuReportes"
                                    class="action-dropdown-menu hidden absolute right-0 mt-2 w-40 bg-white rounded-lg overflow-hidden z-30"
                                    style="border: 1px solid #e8edf2; box-shadow: 0 8px 24px rgba(0,0,0,0.12);">
                                    <a id="btn-export-pdf"
                                        class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 cursor-pointer transition-colors"
                                        onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';">
                                        <span class="material-symbols-outlined text-[16px]" style="color: rgb(220,50,50);">picture_as_pdf</span>
                                        PDF
                                    </a>
                                    <a id="btn-export-excel"
                                        class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 cursor-pointer transition-colors"
                                        onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';">
                                        <span class="material-symbols-outlined text-[16px]" style="color: rgb(22,163,74);">table_view</span>
                                        Excel
                                    </a>
                                </div>
                            </div>

                            {{-- DROPDOWN: CARNETS (Masivo + Regenerar) --}}
                            <div class="relative">
                                <button type="button" id="btnToggleCarnets"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-white text-sm rounded-lg transition-all duration-200 active:scale-95"
                                    style="background: rgb(5,150,105); box-shadow: 0 2px 8px rgba(5,150,105,0.3);"
                                    onmouseover="this.style.background='rgb(4,120,87)';"
                                    onmouseout="this.style.background='rgb(5,150,105)';">
                                    <span class="material-symbols-outlined text-[16px]">contact_emergency</span>
                                    <span class="whitespace-nowrap">Carnets</span>
                                    <span class="material-symbols-outlined text-[16px] action-dropdown-chevron transition-transform">expand_more</span>
                                </button>
                                <div id="menuCarnets"
                                    class="action-dropdown-menu hidden absolute right-0 mt-2 w-52 bg-white rounded-lg overflow-hidden z-30"
                                    style="border: 1px solid #e8edf2; box-shadow: 0 8px 24px rgba(0,0,0,0.12);">
                                    <button type="button" id="btnMassiveCarnet" disabled
                                        class="w-full flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 text-left transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                        onmouseover="if(!this.disabled){this.style.background='#f8fafc';}" onmouseout="this.style.background='';">
                                        <span class="material-symbols-outlined text-[16px]" style="color: rgb(5,150,105);">contact_emergency</span>
                                        Carnet Masivo
                                    </button>
                                    <button type="button" id="btnRegenerateCarnets" disabled
                                        class="w-full flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 text-left transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                        onmouseover="if(!this.disabled){this.style.background='#f8fafc';}" onmouseout="this.style.background='';">
                                        <span class="material-symbols-outlined text-[16px]" style="color: rgb(217,119,6);">autorenew</span>
                                        Regenerar Carnets
                                    </button>
                                </div>
                            </div>

                            <x-btn-add href="{{ route($extend['controller'] . '.form') }}" label="Nueva Inscripción" />
                        @endif
                    </div>

                </div>
            </div>

            {{-- TOOLBAR --}}
            <div class="bg-white mb-0" style="border: 1px solid #e8edf2; border-bottom: none; border-radius: 8px 8px 0 0;">

                {{-- FILA 1: Búsqueda + Filtros + Contador --}}
                <div class="px-4 py-2.5 flex items-center gap-2 flex-wrap" style="border-bottom: 1px solid #f1f5f9;">

                    {{-- Buscador --}}
                    <div class="flex items-center gap-2 px-3 h-10 rounded-md flex-1 min-w-[160px] max-w-xs"
                        style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                        <span class="material-symbols-outlined text-[16px] flex-shrink-0 transition-colors" id="searchIcon"
                            style="color: #94a3b8;">search</span>
                        <input type="text" id="searchInput" placeholder="Buscar estudiante..."
                            class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                            onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)'; document.getElementById('searchIcon').style.color='rgb(20,80,200)';"
                            onblur="this.parentElement.style.borderColor='#e2e8f0'; document.getElementById('searchIcon').style.color='#94a3b8';">
                        <button id="btnClearSearch" class="hidden flex-shrink-0" style="color: #94a3b8;"
                            onmouseover="this.style.color='rgb(220,50,50)';" onmouseout="this.style.color='#94a3b8';">
                            <span class="material-symbols-outlined text-[15px]">close</span>
                        </button>
                    </div>

                    {{-- Filtro Periodo --}}
                    <div class="w-full sm:w-48 flex-shrink-0">
                        <select id="filterPeriod" data-placeholder="Todos los periodos" class="tom-select">
                            <option value="">Todos los periodos</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->codperiod }}">{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filtro Curso --}}
                    <div class="w-full sm:w-64 flex-shrink-0">
                        <select id="filterCourse" data-placeholder="Todos los cursos" class="tom-select">
                            <option value="">Todos los cursos</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->codcourse }}">
                                    {{ $course->code }} — {{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex-1 hidden sm:block"></div>

                    {{-- Contador --}}
                    <p class="text-xs font-medium hidden sm:block flex-shrink-0" style="color: #94a3b8;">
                        <span class="font-black text-slate-600" id="totalRecord">
                            {{ $extend['totalRecord'] }}
                        </span> registros
                    </p>

                </div>
            </div>

            {{-- TABLA --}}
            <div id="tableContainer" class="bg-white overflow-hidden relative"
                style="border: 1px solid #e8edf2; border-radius: 0 0 8px 8px;">

                <div id="mobileSelectionBar"
                    class="md:hidden flex items-center gap-3 px-4 py-3 bg-slate-50 border-b border-slate-200">

                    <input type="checkbox" id="selectAllMobile" class="w-4 h-4 rounded border-slate-300 cursor-pointer"
                        style="accent-color: rgb(0,176,202);">

                    <span class="text-sm font-medium text-slate-600">
                        Seleccionar todos
                    </span>

                </div>

                {{-- SPINNER --}}
                <div id="loadingSpinner"
                    class="hidden absolute inset-0 z-20 flex flex-col items-center justify-center gap-3"
                    style="background: rgba(255,255,255,0.95); backdrop-filter: blur(2px);">
                    <div class="relative w-8 h-8">
                        <div class="absolute inset-0 rounded-full border-2" style="border-color: rgba(0,176,202,0.1);">
                        </div>
                        <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(20,80,200);"></div>
                        <div class="absolute inset-1 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(190,214,0); animation-direction: reverse; animation-duration: 0.6s;">
                        </div>
                    </div>
                    <p class="text-[10px] font-black uppercase tracking-[0.2em] animate-pulse"
                        style="color: rgba(0,176,202,0.6);">Sincronizando...</p>
                </div>

                {{-- TABLA DESKTOP --}}
                <div class="overflow-x-auto custom-scrollbar">
                    <table id="recordContainer" class="hidden md:table w-full text-left min-w-[700px]">
                        <thead>
                            <tr style="border-bottom: 1px solid #e8edf2; background: #f8fafc;">
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center w-14">
                                    <input type="checkbox" id="selectAll"
                                        class="w-4 h-4 rounded border-slate-300 cursor-pointer"
                                        style="accent-color: rgb(0,176,202);">
                                </th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Foto</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Documento</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Estudiante</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Celular</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Curso</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Periodo</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Carnet</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center w-28">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="bg-white divide-y"></tbody>
                    </table>
                </div>

                {{-- CARDS MOBILE --}}
                <div id="cardContainer" class="md:hidden divide-y bg-white"></div>

                {{-- SIN RESULTADOS --}}
                <div id="noResults" class="hidden flex-col items-center justify-center py-16 px-6 text-center">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center mb-3 bg-slate-100">
                        <span class="material-symbols-outlined text-[20px] text-slate-400">search_off</span>
                    </div>
                    <p class="text-sm font-black text-slate-600 mb-0.5">Sin coincidencias</p>
                    <p class="text-xs text-slate-400">Intenta con otro término o filtro</p>
                </div>

                {{-- PAGINACIÓN --}}
                <div id="pagination" class="px-5 py-3 bg-slate-50/50" style="border-top: 1px solid #e8edf2;"></div>

            </div>
        </div>
    </div>

    {{-- MODAL PREVIEW CARNET --}}
    <div id="previewModal" class="fixed inset-0 z-[110] hidden overflow-hidden"
        style="background: rgba(15,25,50,0.9); backdrop-filter: blur(8px);">
        <span
            class="material-symbols-outlined absolute top-5 right-5 text-4xl text-white cursor-pointer z-[120] transition-colors"
            id="closePreviewModal" onmouseover="this.style.color='rgb(20,80,200)'"
            onmouseout="this.style.color='white'">close</span>
        <div class="flex justify-center items-center w-full h-full p-4">
            <div class="bg-white p-2 rounded-xl shadow-2xl overflow-hidden" style="max-width: 90%; max-height: 90%;">
                <img id="previewImg" src="" alt="Carnet" class="max-w-full max-h-[80vh] object-contain">
            </div>
        </div>
    </div>

    {{-- MODAL REGENERAR CARNETS --}}
    <div id="regenerateModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-[120] flex items-center justify-center px-4 transition-all duration-300"
        style="background: rgba(0,20,40,0.5); backdrop-filter: blur(4px);">
        <div class="modal-regen-content scale-95 opacity-0 w-full max-w-sm bg-white rounded-2xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2; box-shadow: 0 24px 48px rgba(0,0,0,0.15);">

            {{-- Estado: procesando --}}
            <div id="regenStateLoading" class="px-6 py-8 flex flex-col items-center gap-4 text-center">
                <div class="relative w-12 h-12">
                    <div class="absolute inset-0 rounded-full border-2" style="border-color: rgba(245,158,11,0.15);"></div>
                    <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin"
                        style="border-top-color: rgb(245,158,11);"></div>
                    <div class="absolute inset-1 rounded-full border-2 border-transparent animate-spin"
                        style="border-top-color: rgb(180,100,0); animation-direction: reverse; animation-duration: 0.7s;"></div>
                </div>
                <div>
                    <p class="text-sm font-bold text-slate-800" id="regenLoadingTitle">Regenerando carnets...</p>
                    <p class="text-xs text-slate-400 mt-1">Esto puede tomar varios minutos. No cierres la página.</p>
                </div>
            </div>

            {{-- Estado: resultado --}}
            <div id="regenStateResult" class="hidden">
                <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                    <div id="regenResultIcon"
                        class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[20px]" id="regenResultIconSymbol">check_circle</span>
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-800 leading-none" id="regenResultTitle">Proceso completado</p>
                        <p class="text-[11px] text-slate-400 mt-0.5" id="regenResultSub"></p>
                    </div>
                </div>

                <div class="px-5 py-4">
                    <div class="flex gap-3 mb-3">
                        <div class="flex-1 rounded-xl px-3 py-3 text-center" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <p class="text-xl font-black text-green-600" id="regenOkCount">0</p>
                            <p class="text-[10px] text-green-700 font-medium mt-0.5">Regenerados</p>
                        </div>
                        <div class="flex-1 rounded-xl px-3 py-3 text-center" style="background: #fff7ed; border: 1px solid #fed7aa;">
                            <p class="text-xl font-black text-orange-500" id="regenFailCount">0</p>
                            <p class="text-[10px] text-orange-700 font-medium mt-0.5">Con error</p>
                        </div>
                    </div>

                    <div id="regenErrorList" class="hidden text-[11px] text-slate-500 max-h-28 overflow-y-auto rounded-lg p-2"
                        style="background: #fef2f2; border: 1px solid #fecaca;">
                    </div>
                </div>

                <div class="px-5 pb-5">
                    <button id="btnCloseRegenModal"
                        class="w-full h-10 rounded-xl text-sm font-bold text-white transition-all active:scale-95"
                        style="background: rgb(20,80,200);"
                        onmouseover="this.style.background='rgb(190,214,0)';"
                        onmouseout="this.style.background='rgb(20,80,200)';">
                        Cerrar
                    </button>
                </div>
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
                    <p class="text-sm font-black text-slate-800 leading-none">¿Eliminar inscripción?</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Esta acción no se puede deshacer</p>
                </div>
            </div>

            <div class="px-5 py-4">
                <p class="text-sm text-slate-500 leading-relaxed">
                    ¿Estás seguro de que deseas eliminar esta inscripción
                    <strong class="text-slate-700">permanentemente</strong>?
                    El carnet del estudiante será regenerado si tiene otros cursos activos.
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

    <script>
        var controller = "{{ $extend['controller'] }}";
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords = {{ $extend['totalRecord'] }};
        var keyword = null;
    </script>

@endsection
