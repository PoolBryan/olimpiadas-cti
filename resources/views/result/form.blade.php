@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'Olimpiadas Escolares') . ' - ' . $extend['title'])
@section('navbar_breadcrumb')
    <div class="flex items-center justify-between gap-4 flex-1">

        <div class="flex items-center gap-3">
            {{-- Breadcrumb --}}
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route($extend['controller'] . '.list') }}"
                    class="font-medium text-slate-400 hover:text-slate-600 transition-colors">
                    {{ $extend['title'] }}
                </a>
                <span class="material-symbols-outlined text-md text-slate-300">chevron_right</span>
                <span class="font-semibold text-slate-700">
                    {{ isset($user) ? 'Editar' : 'Nuevo' }}
                </span>
            </div>
        </div>
    </div>
@endsection
@section('content')
    <div class="px-2 md:px-7 py-0">

        {{-- TOPBAR --}}
        <div class="px-6 lg:px-10 pt-4 flex items-center gap-4">

            {{-- Separador + toggle modo (solo en creación) --}}
            @if (!isset($result))
                {{-- Toggle Individual / Bloque --}}
                <div class="flex items-center gap-1 p-0.5 rounded-lg flex-shrink-0"
                    style="background: #f1f5f9; border: 1px solid #e2e8f0;">
                    <button id="btn-mode-single" type="button"
                        class="mode-btn flex items-center gap-1.5 h-7 px-3 rounded-md text-[11px] font-bold transition-all"
                        style="background: white; color: rgb(20,80,200); box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
                        <span class="material-symbols-outlined text-[13px]">person</span>
                        Individual
                    </button>
                    <button id="btn-mode-bulk" type="button"
                        class="mode-btn flex items-center gap-1.5 h-7 px-3 rounded-md text-[11px] font-bold transition-all"
                        style="color: #94a3b8;">
                        <span class="material-symbols-outlined text-[13px]">groups</span>
                        Por bloque
                    </button>
                </div>
            @endif
        </div>

        {{-- ALERT CONTAINER --}}
        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>
        {{-- CONTENIDO --}}
        <div class="px-6 lg:px-10 pb-4">
            <form id="mainForm" class="space-y-4" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" id="recordId" value="{{ $result->codresult ?? '' }}">
                <input type="hidden" name="codresult" value="{{ $result->codresult ?? '' }}">
                {{-- Campo modo: "single" o "bulk" --}}
                <input type="hidden" id="inputMode" name="mode" value="single">
                <select id="_dummy_type_select" class="hidden">
                    <option value="" data-td="DNI" selected>DNI</option>
                </select>

                {{-- ══════════════════════════════════════════════════════════════
                     CARD: IDENTIFICACIÓN DE OLIMPIADA
                ══════════════════════════════════════════════════════════════ --}}
                <div class="bg-white rounded-lg overflow-hidden"
                    style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                    <div class="px-6 py-3 flex items-center justify-between"
                        style="border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
                        <div>
                            <p class="text-sm font-bold uppercase text-slate-700 mb-0">
                                Identificación de olimpiada
                            </p>
                            <p class="text-xs text-slate-400 mt-1.5">
                                Selecciona Colegio-Olimpiada, Grado y Sección.
                            </p>
                        </div>
                        {{-- Indicador de modo (bulk) --}}
                        {{-- <span id="bulk-mode-badge"
                            class="hidden px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider"
                            style="background: rgba(20,80,200,0.08); color: rgb(20,80,200); border: 1px solid rgba(20,80,200,0.15);">
                            <span class="material-symbols-outlined text-[11px] align-middle">groups</span>
                            Edición por bloque
                        </span> --}}

                        <div id="bulk-load-panel" class="hidden">
                            <button type="button" id="btnLoadBulk"
                                class="flex items-center gap-2 h-9 px-4 rounded-lg text-xs font-normal text-white transition-all active:scale-95"
                                style="background: rgb(20,80,200); box-shadow: 0 2px 8px rgba(0,176,202,0.2);"
                                onmouseover="this.style.background='rgb(0,140,165)'"
                                onmouseout="this.style.background='rgb(20,80,200)'">
                                <span class="material-symbols-outlined text-[15px]">sync</span>
                                Cargar registros
                            </button>
                        </div>
                    </div>

                    <div class="p-6 space-y-4">

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                            {{-- Colegio - Olimpiada --}}
                            <div class="space-y-1.5">
                                <label for="codolympic_school" class="flex items-center gap-1 text-xs text-slate-500">
                                    Colegio - Olimpiada <span class="text-red-400">*</span>
                                </label>
                                <select id="codolympic_school" name="codolympic_school"
                                    class="tom-select w-full h-10 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <option value="">Seleccione...</option>
                                    @foreach ($OlympicSchools as $OlympicSchool)
                                        <option value="{{ $OlympicSchool->codolympic_school }}"
                                            {{ isset($result) && $result->codolympic_school == $OlympicSchool->codolympic_school ? 'selected' : '' }}>
                                            {{ $OlympicSchool->school->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="codolympic_school"></span>
                            </div>

                            {{-- Grado --}}
                            <div class="space-y-1.5">
                                <label for="codgrade" class="flex items-center gap-1 text-xs text-slate-500">
                                    Grado <span class="text-red-400">*</span>
                                </label>
                                <select id="codgrade" name="codgrade"
                                    class="tom-select w-full h-10 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <option value="">Seleccione...</option>
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->codgrade }}"
                                            {{ isset($result) && $result->codgrade == $grade->codgrade ? 'selected' : '' }}>
                                            {{ $grade->name_large }} - ({{ $grade->level->name_large }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="codgrade"></span>
                            </div>

                            {{-- Sección --}}
                            <div class="space-y-1.5">
                                <label for="codsection" class="flex items-center gap-1 text-xs text-slate-500">
                                    Sección <span class="text-red-400">*</span>
                                </label>
                                <select id="codsection" name="codsection"
                                    class="tom-select w-full h-10 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <option value="">Seleccione...</option>
                                    @foreach ($sections as $section)
                                        <option value="{{ $section->codsection }}"
                                            {{ isset($result) && $result->codsection == $section->codsection ? 'selected' : '' }}>
                                            {{ $section->name_large }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="codsection"></span>
                            </div>

                        </div>

                        {{-- ══════════════════════════════════════════════════════
                             PANEL CARGA POR BLOQUE (solo en modo bulk)
                        ══════════════════════════════════════════════════════ --}}
                        <div id="bulk-load-panel" class="hidden">
                            <button type="button" id="btnLoadBulk"
                                class="flex items-center gap-2 h-9 px-4 rounded-lg text-xs font-bold text-white transition-all active:scale-95"
                                style="background: rgb(20,80,200); box-shadow: 0 2px 8px rgba(0,176,202,0.2);"
                                onmouseover="this.style.background='rgb(0,140,165)'"
                                onmouseout="this.style.background='rgb(20,80,200)'">
                                <span class="material-symbols-outlined text-[15px]">download</span>
                                Cargar registros del bloque
                            </button>
                            <p class="text-[11px] text-slate-400 mt-1.5">
                                Selecciona Colegio-Olimpiada, Grado y Sección, luego haz clic para cargar todos los
                                resultados de ese bloque.
                            </p>
                        </div>

                        {{-- TABLA DE ESTUDIANTES --}}
                        <div class="rounded-lg overflow-hidden md:block hidden" style="border: 1px solid #e8edf2;">

                            {{-- Header tabla --}}
                            <div class="px-4 py-2.5 flex items-center justify-between"
                                style="background: #f8fafc; border-bottom: 1px solid #e8edf2;">

                                <div class="grid gap-3 flex-1 mr-4"
                                    style="grid-template-columns: 180px 1fr 120px 120px 160px;">
                                    <span class="text-[11px] font-bold uppercase text-slate-400">DNI</span>
                                    <span class="text-[11px] font-bold uppercase text-slate-400">Nombres y Apellidos</span>
                                    <span class="text-[11px] font-bold uppercase text-slate-400 text-center">Celular</span>
                                    <span class="text-[11px] font-bold uppercase text-slate-400 text-center">Puntaje</span>
                                    <span class="text-[11px] font-bold uppercase text-slate-400 text-center">Beca</span>
                                </div>

                                {{-- Botón agregar filas (solo en modo individual y creación) --}}
                                <div id="btn-add-rows-wrap" class="{{ isset($result) ? 'hidden' : '' }} flex-shrink-0 flex items-center gap-2">
                                    @if (!isset($result))
                                        <button type="button" id="btnFetchExternal"
                                            class="flex items-center gap-1.5 h-7 px-3 rounded-md text-[11px] font-semibold text-white transition-all active:scale-95"
                                            style="background: rgb(34,150,90);"
                                            title="Traer estudiantes del sistema de asistencia del colegio"
                                            onmouseover="this.style.background='rgb(22,120,72)'"
                                            onmouseout="this.style.background='rgb(34,150,90)'">
                                            <span class="material-symbols-outlined text-[13px]">cloud_download</span>
                                            Traer estudiantes
                                        </button>
                                        <button type="button" id="btnAddRows"
                                            class="flex items-center gap-1 h-7 px-3 rounded-md text-[11px] font-semibold text-white transition-all active:scale-95"
                                            style="background: rgb(20,80,200);"
                                            onmouseover="this.style.background='rgb(0,140,165)'"
                                            onmouseout="this.style.background='rgb(20,80,200)'">
                                            <span class="material-symbols-outlined text-[13px]">add</span>
                                        </button>
                                    @else
                                        {{-- <span class="text-[10px] font-semibold px-2 py-1 rounded"
                                            style="background: rgba(245,158,11,0.1); color: rgb(180,100,0);">
                                            Editando 1 estudiante
                                        </span> --}}
                                    @endif
                                </div>

                                {{-- Contador de filas (modo bulk) --}}
                                {{-- <div id="bulk-row-count" class="hidden flex-shrink-0">
                                    <span class="text-[10px] font-semibold px-2 py-1 rounded"
                                        style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                                        <span id="bulk-count-num">0</span> estudiantes cargados
                                    </span>
                                </div> --}}
                            </div>

                            {{-- Rows de estudiantes --}}
                            <div id="studentsRows" class="divide-y divide-slate-50">
                                {{-- Estado vacío (modo bulk antes de cargar) --}}
                                <div id="bulk-empty-state"
                                    class="hidden flex-col items-center justify-center py-10 gap-2">
                                    <span class="material-symbols-outlined text-[28px] text-slate-300">groups</span>
                                    <p class="text-xs text-slate-400 font-medium">Selecciona los filtros y haz clic en
                                        "Cargar registros del bloque"</p>
                                </div>
                            </div>

                        </div>

                        {{-- Dropdown búsqueda por nombre --}}
                        <div id="nameSearchDropdown" class="hidden fixed z-50 bg-white rounded-lg overflow-hidden"
                            style="border: 1px solid #e2e8f0; box-shadow: 0 8px 24px rgba(0,0,0,0.10); min-width: 300px; max-height: 240px; overflow-y: auto;">
                            <div id="nameSearchResults"></div>
                        </div>

                    </div>

                    {{-- Card footer --}}
                    <div class="px-6 py-4 flex flex-col-reverse sm:flex-row items-center justify-between gap-3"
                        style="border-top: 1px solid #f1f5f9; background: #fafbfc;">

                        <p class="text-[11px] text-slate-400">
                            <span class="text-red-400">*</span> Campos obligatorios
                        </p>

                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <a href="{{ request('redirect') ?? route($extend['controller'] . '.list') }}"
                                class="flex-1 sm:flex-none h-9 px-5 flex items-center justify-center gap-1.5 text-xs font-medium text-slate-600 rounded-lg transition-all bg-slate-100 hover:bg-slate-200 active:scale-95">
                                <span class="material-symbols-outlined text-[15px]">chevron_left</span>
                                Volver
                            </a>
                            <button type="submit" id="btnSubmit"
                                class="flex-1 sm:flex-none h-9 px-6 flex items-center justify-center gap-1.5 text-white text-xs font-medium rounded-lg transition-all duration-200 active:scale-95"
                                style="background: rgb(20,80,200); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                                onmouseover="if(!this.disabled){ this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; }"
                                onmouseout="if(!this.disabled){ this.style.background='rgb(20,80,200)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; }">
                                <span class="material-symbols-outlined text-[15px]" id="btnSubmitIcon">save</span>
                                <span
                                    id="btnSubmitText">{{ isset($result) ? 'Actualizar registro' : 'Guardar resultados' }}</span>
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <style>
        #btnSubmit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
        }

        #btnSubmit.loading {
            background: #94a3b8 !important;
            box-shadow: none !important;
        }

        .mode-btn.active {
            background: white;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
    </style>

    <script>
        var controller = "{{ $extend['controller'] }}";
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords = {{ $extend['totalRecord'] }};
        var recordId = "{{ $result->codresult ?? '' }}";

        window.editData =
            @if (isset($result))
                {
                    codresult: {{ $result->codresult }},
                    codolympic_school: {{ $result->codolympic_school }},
                    codgrade: {{ $result->codgrade }},
                    codsection: {{ $result->codsection }},
                    codstudent: {{ $result->codstudent }},
                    score: {{ $result->score ?? 'null' }},
                    student: {
                        person: {
                            identify_number: "{{ $result->student?->person?->identify_number ?? '' }}",
                            firstname: "{{ $result->student?->person?->firstname ?? '' }}",
                            lastname_father: "{{ $result->student?->person?->lastname_father ?? '' }}",
                            lastname_mom: "{{ $result->student?->person?->lastname_mom ?? '' }}",
                            phone: "{{ $result->student?->person?->phone ?? '' }}",
                        }
                    },
                    type_scholarship: "{{ $result->type_scholarship ?? 'SB' }}",
                }
            @else
                {}
            @endif ;
    </script>

@endsection
