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

                </div>
            </div>

            {{-- TOOLBAR --}}
            <div class="bg-white mb-0" style="border: 1px solid #e8edf2; border-bottom: none; border-radius: 8px 8px 0 0;">

                {{-- FILA 1: Búsqueda + Export --}}
                <div class="px-4 py-2.5 flex items-center gap-2 flex-wrap" style="border-bottom: 1px solid #f1f5f9;">

                    {{-- Buscador --}}
                    <div class="flex items-center gap-2 px-3 h-10 rounded-md flex-1 min-w-[160px] max-w-xs"
                        style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                        <span class="material-symbols-outlined text-[16px] flex-shrink-0 transition-colors" id="searchIcon"
                            style="color: #94a3b8;">search</span>
                        <input type="text" id="searchInput" placeholder="Buscar por nombre o DNI..."
                            class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                            onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)'; document.getElementById('searchIcon').style.color='rgb(20,80,200)';"
                            onblur="this.parentElement.style.borderColor='#e2e8f0'; document.getElementById('searchIcon').style.color='#94a3b8';">
                        <button id="btnClearSearch" class="hidden flex-shrink-0" style="color: #94a3b8;"
                            onmouseover="this.style.color='rgb(220,50,50)';" onmouseout="this.style.color='#94a3b8';">
                            <span class="material-symbols-outlined text-[15px]">close</span>
                        </button>
                    </div>

                    <div class="flex-1 hidden sm:block"></div>

                    {{-- Contador --}}
                    <p class="text-xs font-medium hidden sm:block flex-shrink-0" style="color: #94a3b8;">
                        <span class="font-black text-slate-600" id="totalRecord">{{ $extend['totalRecord'] }}</span>
                        registros
                    </p>

                    {{-- Exportar --}}
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <button id="btn-export-pdf"
                            class="flex items-center gap-1 h-8 px-2.5 rounded-lg text-xs font-semibold transition-all active:scale-95"
                            style="background: rgba(239,68,68,0.08); color: rgb(220,50,50); border: 1px solid rgba(239,68,68,0.2);"
                            onmouseover="this.style.background='rgba(239,68,68,0.15)';"
                            onmouseout="this.style.background='rgba(239,68,68,0.08)';" title="Exportar PDF">
                            <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                            <span class="hidden md:inline">PDF</span>
                        </button>
                    </div>
                    {{-- ✅ NUEVO BOTÓN --}}
                    <button id="btn-ver-becas"
                        class="flex items-center gap-1 h-8 px-2.5 rounded-lg text-xs font-semibold transition-all active:scale-95"
                        style="background: rgba(20,80,200,0.07); color: rgb(20,80,200); border: 1px solid rgba(20,80,200,0.2);"
                        onmouseover="this.style.background='rgba(20,80,200,0.14)';"
                        onmouseout="this.style.background='rgba(20,80,200,0.07)';" title="Ver modalidades de beca">
                        <span class="material-symbols-outlined text-[15px]">workspace_premium</span>
                        <span class="hidden md:inline">Becas</span>
                    </button>

                    {{-- Botón toggle filtros (mobile) --}}
                    <button id="btn-toggle-filters"
                        class="flex items-center gap-1 h-8 px-2.5 rounded-lg text-xs font-semibold transition-all flex-shrink-0 sm:hidden"
                        style="background: #f4f6f8; color: #64748b; border: 1px solid #e2e8f0;">
                        <span class="material-symbols-outlined text-[15px]">tune</span>
                        Filtros
                    </button>
                </div>

                {{-- FILA 2: Filtros --}}
                <div id="filters-row" class="px-4 py-2 flex flex-wrap items-center gap-2"
                    style="border-bottom: 1px solid #f1f5f9;">

                    <span
                        class="text-[10px] font-bold uppercase tracking-widest hidden sm:block flex-shrink-0 text-slate-500">Filtros:</span>

                    {{-- Filtro olimpiada (Periodo - Olimpiada) --}}
                    <div class="flex-shrink-0" style="min-width: 240px;">
                        <select id="olympicFilter" class="tom-select">
                            <option value="">Todas las olimpiadas</option>
                            @foreach ($olympics as $olympic)
                                <option value="{{ $olympic->codolympic }}"
                                    {{ isset($defaultOlympic) && $defaultOlympic?->codolympic === $olympic->codolympic ? 'selected' : '' }}>
                                    {{ $olympic->period->name ?? 'Sin periodo' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filtro colegio (dinámico según olimpiada) --}}
                    <div id="schoolFilterWrap" class="flex-shrink-0" style="min-width: 180px;">
                        <select id="schoolFilter" class="tom-select">
                            <option value="">Todos los colegios</option>
                        </select>
                    </div>

                    {{-- Filtro grado --}}
                    <div class="flex-shrink-0" style="min-width: 160px;">
                        <select id="gradeFilter" class="tom-select">
                            <option value="">Todos los grados</option>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->codgrade }}">{{ $grade->name_large }} -
                                    ({{ $grade->level->name_large }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filtro sección --}}
                    <div id="sectionFilterWrap" class="flex-shrink-0" style="min-width: 130px;">
                        <select id="sectionFilter" class="tom-select">
                            <option value="">Todas las secciones</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->codsection }}">{{ $section->name_large }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filtro tipo de beca --}}
                    <div class="flex-shrink-0" style="min-width: 160px;">
                        <select id="scholarshipFilter" class="tom-select">
                            <option value="">Todos los tipos</option>
                            <option value="BC">Beca completa</option>
                            <option value="BM">Media beca</option>
                        </select>
                    </div>

                    {{-- Limpiar filtros --}}
                    <button id="btn-clear-filters"
                        class="res-hidden h-7 px-2.5 rounded-md text-[11px] font-semibold transition-all flex-shrink-0 flex items-center gap-1"
                        style="color: #94a3b8; border: 1px solid #e2e8f0;"
                        onmouseover="this.style.color='rgb(220,50,50)'; this.style.borderColor='rgba(220,50,50,0.3)';"
                        onmouseout="this.style.color='#94a3b8'; this.style.borderColor='#e2e8f0';">
                        <span class="material-symbols-outlined text-[13px]">filter_list_off</span>
                        Limpiar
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
                        <div class="absolute inset-0 rounded-full border-2" style="border-color: rgba(0,176,202,0.1);">
                        </div>
                        <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(20,80,200);"></div>
                        <div class="absolute inset-1 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(190,214,0); animation-direction: reverse; animation-duration: 0.6s;">
                        </div>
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
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Celular</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Colegio</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Grado / Secc.</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Tipo de beca</th>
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
                    ¿Estás seguro de que deseas eliminar este resultado <strong
                        class="text-slate-700">permanentemente</strong>?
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

    {{-- ══════════════════════════════════════════
     MODAL: INFORMACIÓN DE BECAS
══════════════════════════════════════════ --}}
    <div id="becasModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-start justify-center px-3 py-4 sm:py-8 transition-all duration-300 overflow-y-auto"
        style="background: rgba(0,20,40,0.45); backdrop-filter: blur(4px);">

        <div id="becasModalContent"
            class="scale-95 opacity-0 w-full max-w-3xl bg-white rounded-2xl overflow-hidden transition-all duration-300 my-auto"
            style="border: 1px solid #e8edf2; box-shadow: 0 24px 60px rgba(0,0,0,0.15);">

            {{-- HEADER --}}
            <div class="px-5 sm:px-7 py-4 flex items-center justify-between"
                style="background: linear-gradient(135deg, rgb(20,80,200) 0%, rgb(0,176,202) 100%);">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                        style="background: rgba(255,255,255,0.18);">
                        <span class="material-symbols-outlined text-[20px] text-white">workspace_premium</span>
                    </div>
                    <div>
                        <p class="text-sm font-black text-white leading-tight">Modalidades de Beca</p>
                        <p class="text-[11px] text-white/70 mt-0.5">CTI – Universidad Nacional de San Martín</p>
                    </div>
                </div>
                <button id="btn-close-becas" class="w-8 h-8 rounded-lg flex items-center justify-center transition-all"
                    style="background: rgba(255,255,255,0.15);"
                    onmouseover="this.style.background='rgba(255,255,255,0.28)';"
                    onmouseout="this.style.background='rgba(255,255,255,0.15)';">
                    <span class="material-symbols-outlined text-[18px] text-white">close</span>
                </button>
            </div>

            {{-- TABS --}}
            <div class="flex gap-0 px-5 sm:px-7 pt-4 pb-0 border-b" style="border-color: #e8edf2;">
                @php
                    $tabs = [
                        ['id' => 'tab-primaria', 'label' => 'Primaria'],
                        ['id' => 'tab-sec-low', 'label' => 'Secundaria I–III'],
                        ['id' => 'tab-sec-high', 'label' => 'Secundaria IV–V'],
                    ];
                @endphp
                @foreach ($tabs as $i => $tab)
                    <button class="beca-tab px-3 sm:px-5 py-2.5 text-xs font-bold transition-all border-b-2 -mb-px"
                        data-tab="{{ $tab['id'] }}"
                        style="{{ $i === 0
                            ? 'border-color: rgb(20,80,200); color: rgb(20,80,200);'
                            : 'border-color: transparent; color: #94a3b8;' }}">
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- CONTENIDO TABS --}}
            <div class="px-5 sm:px-7 py-5 space-y-4 max-h-[70vh] overflow-y-auto custom-scrollbar">

                {{-- ── TAB: PRIMARIA ── --}}
                <div id="tab-primaria" class="beca-panel space-y-4">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Aplica para estudiantes de nivel <strong class="text-slate-700">Primaria</strong>.
                        Duración: <strong class="text-slate-700">80 horas académicas (2 meses)</strong>.
                        Clases presenciales <strong class="text-slate-700">sábados y domingos</strong>.
                    </p>

                    {{-- Cursos disponibles --}}
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Cursos disponibles
                        </p>
                        <div class="rounded-xl overflow-hidden" style="border: 1px solid #e8edf2;">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e8edf2;">
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500">Curso</th>
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500 hidden sm:table-cell">
                                            Nivel</th>
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500">Horario</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="divide-color: #f1f5f9;">
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Computación</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">8:00 a.m. – 10:00 a.m. | 4:00 p.m. –
                                            6:00 p.m.</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Diseño Gráfico con IA</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">10:00 a.m. – 12:00 p.m. | 2:00 p.m. –
                                            4:00 p.m.</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Ensamblaje y Mantenimiento</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">8:00 a.m. – 10:00 a.m.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Becas --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Beca Completa --}}
                        <div class="rounded-xl p-4 space-y-2" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black"
                                    style="background: #16a34a; color: white;">BECA COMPLETA</span>
                            </div>
                            <p class="text-xs text-green-800 leading-relaxed">
                                El CTI cubre el <strong>100% del costo total</strong> del curso.<br>
                                Único pago: <strong>S/ 50.00</strong> por los 2 Certificados (Básico e Intermedio).
                            </p>
                        </div>
                        {{-- Media Beca --}}
                        <div class="rounded-xl p-4 space-y-2" style="background: #fffbeb; border: 1px solid #fde68a;">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black"
                                    style="background: #d97706; color: white;">MEDIA BECA</span>
                            </div>
                            <p class="text-xs text-amber-800 leading-relaxed">
                                El CTI cubre el <strong>50% del costo</strong> (valorizado en S/ 360.00).<br>
                                El becario abona: <strong>S/ 90.00 mensuales</strong> (con facilidades de pago).<br>
                                Incluye <strong>Certificado Básico e Intermedio</strong>.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- ── TAB: SECUNDARIA I-III ── --}}
                <div id="tab-sec-low" class="beca-panel hidden space-y-4">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Aplica para estudiantes de <strong class="text-slate-700">1°, 2° y 3° de Secundaria</strong>.
                        Duración: <strong class="text-slate-700">80 horas académicas (2 meses)</strong>.
                        Clases presenciales <strong class="text-slate-700">sábados y domingos</strong>.
                    </p>

                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Cursos disponibles
                        </p>
                        <div class="rounded-xl overflow-hidden" style="border: 1px solid #e8edf2;">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e8edf2;">
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500">Curso</th>
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500 hidden sm:table-cell">
                                            Nivel</th>
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500">Horario</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="divide-color: #f1f5f9;">
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Computación</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">8:00 a.m. – 10:00 a.m. | 4:00 p.m. –
                                            6:00 p.m.</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Diseño Gráfico con IA</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">10:00 a.m. – 12:00 p.m. | 2:00 p.m. –
                                            4:00 p.m.</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Ensamblaje y Mantenimiento</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">8:00 a.m. – 10:00 a.m.</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2.5 font-medium text-slate-700">Programación Web</td>
                                        <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell">Básico e Intermedio
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-500">10:00 a.m. – 12:00 p.m.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl p-4 space-y-2" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black"
                                style="background: #16a34a; color: white;">BECA COMPLETA</span>
                            <p class="text-xs text-green-800 leading-relaxed">
                                El CTI cubre el <strong>100% del costo total</strong> del curso.<br>
                                Único pago: <strong>S/ 50.00</strong> por los 2 Certificados (Básico e Intermedio).
                            </p>
                        </div>
                        <div class="rounded-xl p-4 space-y-2" style="background: #fffbeb; border: 1px solid #fde68a;">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black"
                                style="background: #d97706; color: white;">MEDIA BECA</span>
                            <p class="text-xs text-amber-800 leading-relaxed">
                                El CTI cubre el <strong>50% del costo</strong> (valorizado en S/ 360.00).<br>
                                El becario abona: <strong>S/ 90.00 mensuales</strong> (con facilidades de pago).<br>
                                Incluye <strong>Certificado Básico e Intermedio</strong>.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- ── TAB: SECUNDARIA IV-V ── --}}
                <div id="tab-sec-high" class="beca-panel hidden space-y-4">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Aplica para estudiantes de <strong class="text-slate-700">4° y 5° de Secundaria</strong> — Programa
                        de Inducción Universitaria.
                        Duración: <strong class="text-slate-700">30 horas académicas (5 semanas)</strong>.
                        Clases presenciales <strong class="text-slate-700">sábados y domingos</strong>.
                    </p>

                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Programas por
                            carrera</p>
                        <div class="rounded-xl overflow-hidden" style="border: 1px solid #e8edf2;">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e8edf2;">
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500">Programa</th>
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500">Carreras</th>
                                        <th class="px-3 py-2 text-left font-semibold text-slate-500 hidden sm:table-cell">
                                            Horario</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ([['Cs. Económicas y Emp.', 'Administración · Contabilidad · Economía · Turismo', '8:00 a.m. – 10:00 a.m.'], ['Cs. Agrarias y Ambientales', 'Agronomía · Ing. Ambiental · Ing. Agroindustrial', '2:00 p.m. – 4:00 p.m.'], ['Ing. Civil y Arq.', 'Ing. Civil · Arquitectura', '8:00 a.m. – 10:00 a.m.'], ['Cs. de la Salud', 'Medicina · Enfermería · Obstetricia', '10:00 a.m. – 12:00 p.m. | 2:00 p.m. – 4:00 p.m.'], ['Derecho', 'Derecho', '10:00 a.m. – 12:00 p.m.'], ['Sistemas', 'Ing. de Sistemas', '10:00 a.m. – 12:00 p.m.']] as $prog)
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td class="px-3 py-2.5 font-medium text-slate-700 whitespace-nowrap">
                                                {{ $prog[0] }}</td>
                                            <td class="px-3 py-2.5 text-slate-500" style="font-size:10px;">
                                                {{ $prog[1] }}</td>
                                            <td class="px-3 py-2.5 text-slate-500 hidden sm:table-cell whitespace-nowrap">
                                                {{ $prog[2] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl p-4 space-y-2" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black"
                                style="background: #16a34a; color: white;">BECA COMPLETA</span>
                            <p class="text-xs text-green-800 leading-relaxed">
                                El CTI cubre el <strong>100% del costo total</strong> del programa.<br>
                                Único pago: <strong>S/ 30.00</strong> por el Certificado de participación.
                            </p>
                        </div>
                        <div class="rounded-xl p-4 space-y-2" style="background: #fffbeb; border: 1px solid #fde68a;">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black"
                                style="background: #d97706; color: white;">MEDIA BECA</span>
                            <p class="text-xs text-amber-800 leading-relaxed">
                                El CTI cubre el <strong>50% del costo</strong> (valorizado en S/ 240.00).<br>
                                El becario abona: <strong>S/ 120.00</strong> por el programa.<br>
                                Incluye <strong>Certificado de participación</strong>.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- FOOTER MODAL --}}
            <div class="px-5 sm:px-7 py-3.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2"
                style="background: #f8fafc; border-top: 1px solid #e8edf2;">
                <p class="text-[10px] text-slate-400 leading-relaxed">
                    Inicio de clases: <strong class="text-slate-600">05 de septiembre de 2026</strong> &nbsp;·&nbsp;
                    Consultas: <strong class="text-slate-600">916 413 447</strong> · <strong class="text-slate-600">947
                        724 579</strong>
                </p>
                <button id="btn-close-becas-footer"
                    class="h-8 px-4 rounded-lg text-xs font-bold text-white transition-all active:scale-95 flex-shrink-0"
                    style="background: rgb(20,80,200);" onmouseover="this.style.background='rgb(15,60,170)';"
                    onmouseout="this.style.background='rgb(20,80,200)';">
                    Cerrar
                </button>
            </div>

        </div>
    </div>

    <script>
        (function() {
            // ── Abrir / cerrar modal ──
            const modal = document.getElementById('becasModal');
            const content = document.getElementById('becasModalContent');

            function openModal() {
                modal.classList.remove('opacity-0', 'pointer-events-none');
                setTimeout(() => {
                    content.classList.remove('scale-95', 'opacity-0');
                }, 10);
            }

            function closeModal() {
                content.classList.add('scale-95', 'opacity-0');
                setTimeout(() => modal.classList.add('opacity-0', 'pointer-events-none'), 280);
            }

            document.getElementById('btn-ver-becas').addEventListener('click', openModal);
            document.getElementById('btn-close-becas').addEventListener('click', closeModal);
            document.getElementById('btn-close-becas-footer').addEventListener('click', closeModal);

            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeModal();
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeModal();
            });

            // ── Tabs ──
            document.querySelectorAll('.beca-tab').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    // Ocultar todos los panels
                    document.querySelectorAll('.beca-panel').forEach(function(p) {
                        p.classList.add('hidden');
                    });
                    // Resetear estilos de tabs
                    document.querySelectorAll('.beca-tab').forEach(function(b) {
                        b.style.borderColor = 'transparent';
                        b.style.color = '#94a3b8';
                    });
                    // Mostrar el panel activo
                    const target = btn.dataset.tab;
                    document.getElementById(target).classList.remove('hidden');
                    btn.style.borderColor = 'rgb(20,80,200)';
                    btn.style.color = 'rgb(20,80,200)';
                });
            });
        })();
    </script>

    <style>
        @media (max-width: 640px) {
            #filters-row {
                display: none;
            }

            #filters-row.open {
                display: flex;
            }
        }

        .res-hidden {
            display: none !important;
        }
    </style>

    <script>
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords = {{ $extend['totalRecord'] }};
        var countRecords = {{ count($data) }};
        var keyword = null;
        var user_verified = "{{ Auth::user()->verified ?? 0 }}";
    </script>

@endsection
