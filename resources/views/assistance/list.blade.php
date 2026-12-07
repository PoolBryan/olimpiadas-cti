@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - ' . $extend['title'])

@section('content')

    <div class="">
        <div class="px-6 lg:px-10 py-6">

            <div id="alertContainer" class="fixed top-20 right-1 md:right-5 z-[100] w-full max-w-sm pointer-events-none">
            </div>

            {{-- TÍTULO + ACCIONES --}}
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">

                    <div class="space-y-1.5">
                        <h1 class="text-xl font-bold text-slate-800 leading-none">{{ $extend['title'] }}</h1>
                        <p class="text-sm text-gray-500 mt-0.5 font-normal">
                            Gestiona los registros de {{ strtolower($extend['title']) }}.
                        </p>
                    </div>

                    @php
                        $openSessions = $openSessions ?? collect();
                        $courses = $courses ?? collect();
                        $activeSessions = $openSessions->whereNotNull('codcourse');
                        $pendingCourses = $courses->filter(
                            fn($c) => !$openSessions->firstWhere('codcourse', $c->codcourse),
                        );
                    @endphp

                    <div class="flex flex-col md:flex-row gap-2 w-full sm:w-auto">

                        {{-- Chips sesiones activas --}}
                        @if ($activeSessions->isNotEmpty())
                            <div class="flex flex-col md:flex-row flex-wrap gap-2 w-full md:w-auto">
                                @foreach ($activeSessions as $session)
                                    @php $course = $courses->firstWhere('codcourse', $session->codcourse); @endphp
                                    @if ($course)
                                        <div class="flex flex-col md:flex-row md:items-center gap-2.5 md:gap-2.5 pl-3 pr-3 md:pr-2.5 py-2.5 md:py-2 rounded-lg w-full md:w-auto md:min-w-[220px] md:max-w-[340px]"
                                            style="background: rgba(34,197,94,0.08); border: 1px solid rgba(34,197,94,0.28);">

                                            {{-- Fila 1: dot + nombre + hora --}}
                                            <div class="flex items-center gap-2.5">
                                                {{-- Dot animado --}}
                                                <span class="relative flex h-2.5 w-2.5 mt-0.5 shrink-0">
                                                    <span
                                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                                    <span
                                                        class="relative inline-flex rounded-full h-2.5 w-2.5 bg-green-500"></span>
                                                </span>

                                                {{-- Nombre + hora --}}
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-bold text-green-800 truncate leading-tight">
                                                        {{ $course->code }} - {{ $course->name }}
                                                    </p>
                                                    <p class="text-[11px] mt-0.5 leading-none"
                                                        style="color: rgba(21,128,61,0.65);">
                                                        Abierta desde
                                                        {{ \Carbon\Carbon::parse($session->time_opening)->format('h:i A') }}
                                                    </p>
                                                </div>
                                            </div>

                                            {{-- Fila 2 en mobile / misma fila en desktop: botones --}}
                                            <div class="flex items-center gap-2 md:gap-1.5 flex-shrink-0 mt-2.5 md:mt-0">

                                                <a href="{{ route($extend['controller'] . '.take') }}"
                                                    class="flex-1 md:flex-none flex items-center justify-center h-11 md:w-[30px] md:h-[30px] rounded-lg md:rounded-[9px] transition-all active:scale-95"
                                                    style="background: rgba(0,176,202,0.10); color: rgb(0,140,165);"
                                                    onmouseover="this.style.background='rgba(0,176,202,0.22)';"
                                                    onmouseout="this.style.background='rgba(0,176,202,0.10)';"
                                                    title="Tomar asistencia {{ $course->code }}">
                                                    <span
                                                        class="material-symbols-outlined text-[20px] md:text-[15px]">qr_code_scanner</span>
                                                </a>

                                                @if ($session->mode === 'exit')
                                                    {{-- Ya está en modo salida: botón deshabilitado con indicador --}}
                                                    <div class="flex-1 md:flex-none flex items-center justify-center h-11 md:w-[30px] md:h-[30px] rounded-lg md:rounded-[9px]"
                                                        style="background: rgba(245,158,11,0.18); color: rgb(180,115,0);"
                                                        title="Modo salida activo">
                                                        <span class="material-symbols-outlined text-[20px] md:text-[15px]">logout</span>
                                                    </div>
                                                @else
                                                    <button
                                                        class="btn-start-exit flex-1 md:flex-none flex items-center justify-center h-11 md:w-[30px] md:h-[30px] rounded-lg md:rounded-[9px] transition-all active:scale-95"
                                                        style="background: rgba(245,158,11,0.10); color: rgb(180,115,0);"
                                                        onmouseover="this.style.background='rgba(245,158,11,0.22)';"
                                                        onmouseout="this.style.background='rgba(245,158,11,0.10)';"
                                                        data-course="{{ $course->codcourse }}"
                                                        data-name="{{ $course->name }}"
                                                        title="Activar modo salida {{ $course->code }}">
                                                        <span class="material-symbols-outlined text-[20px] md:text-[15px]">logout</span>
                                                    </button>
                                                @endif

                                                <button
                                                    class="btn-closing flex-1 md:flex-none flex items-center justify-center h-11 md:w-[30px] md:h-[30px] rounded-lg md:rounded-[9px] transition-all active:scale-95"
                                                    style="background: rgba(220,50,50,0.08); color: rgb(220,50,50);"
                                                    onmouseover="this.style.background='rgba(220,50,50,0.18)';"
                                                    onmouseout="this.style.background='rgba(220,50,50,0.08)';"
                                                    data-course="{{ $course->codcourse }}" data-name="{{ $course->code }}"
                                                    data-time="{{ \Carbon\Carbon::parse($session->time_opening)->format('h:i A') }}"
                                                    title="Cerrar sesión {{ $course->code }}">
                                                    <span class="material-symbols-outlined text-[20px] md:text-[15px]">lock</span>
                                                </button>

                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        {{-- Botón asistencia manual (solo superadmin) --}}
                        @if (Auth::user()->codprofile === 1)
                            <a href="{{ route('assistance.manual') }}"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 text-white text-sm font-normal rounded-lg transition-all duration-200 active:scale-95 w-full sm:w-auto"
                                style="background: rgb(99,102,241); box-shadow: 0 2px 8px rgba(99,102,241,0.3);"
                                onmouseover="this.style.background='rgb(79,70,229)';"
                                onmouseout="this.style.background='rgb(99,102,241)';">
                                <span class="material-symbols-outlined text-[18px]">edit_calendar</span>
                                Asistencia manual
                            </a>
                        @endif

                        {{-- Botón aperturar --}}
                        @if ($pendingCourses->isNotEmpty() && $activeSessions->isEmpty())
                            <button id="btn-open-opening-modal"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 text-white text-sm font-normal rounded-lg transition-all duration-200 active:scale-95 w-full sm:w-auto"
                                style="background: rgb(34,197,94); box-shadow: 0 2px 8px rgba(34,197,94,0.3);"
                                onmouseover="this.style.background='rgb(22,163,74)';"
                                onmouseout="this.style.background='rgb(34,197,94)';">
                                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                                Aperturar asistencia
                            </button>
                        @endif

                    </div>
                </div>
            </div>

            {{-- TOOLBAR --}}
            <div class="bg-white mb-0" style="border: 1px solid #e8edf2; border-bottom: none; border-radius: 8px 8px 0 0;">
                <div class="px-4 py-2.5 flex items-center gap-2 flex-wrap" style="border-bottom: 1px solid #f1f5f9;">

                    <div class="flex items-center gap-2 px-3 h-10 rounded-md flex-1 min-w-[160px] max-w-xs"
                        style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                        <span class="material-symbols-outlined text-[16px] flex-shrink-0 transition-colors" id="searchIcon"
                            style="color: #94a3b8;">search</span>
                        <input type="text" id="searchInput" placeholder="Buscar estudiante..."
                            class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                            onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)'; document.getElementById('searchIcon').style.color='rgb(0,176,202)';"
                            onblur="this.parentElement.style.borderColor='#e2e8f0'; document.getElementById('searchIcon').style.color='#94a3b8';">
                        <button id="btnClearSearch" class="hidden flex-shrink-0" style="color: #94a3b8;"
                            onmouseover="this.style.color='rgb(220,50,50)';" onmouseout="this.style.color='#94a3b8';">
                            <span class="material-symbols-outlined text-sm">close</span>
                        </button>
                    </div>

                    <div class="flex-shrink-0 w-full md:w-auto" style="min-width: 200px;">
                        <select id="courseFilter" class="tom-select">
                            <option value="">Todos los cursos</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->codcourse }}">
                                    {{ $course->code }} - {{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2 px-3 h-10 rounded-md flex-shrink-0"
                        style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                        <span class="material-symbols-outlined text-[14px]" style="color: #94a3b8;">calendar_month</span>
                        <input type="date" id="dateFilter"
                            class="text-sm text-slate-700 outline-none bg-transparent cursor-pointer"
                            value="{{ date('Y-m-d') }}"
                            onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)';"
                            onblur="this.parentElement.style.borderColor='#e2e8f0';">
                    </div>

                    <div class="flex-1 hidden sm:block"></div>

                    <p class="text-xs font-medium flex-shrink-0" style="color: #94a3b8;">
                        <span class="font-black text-slate-600" id="totalRecord">{{ $extend['totalRecord'] }}</span>
                        registros
                    </p>
                </div>
            </div>

            {{-- TABLA --}}
            <div id="tableContainer" class="bg-white overflow-hidden relative"
                style="border: 1px solid #e8edf2; border-radius: 0 0 8px 8px;">

                <div id="loadingSpinner"
                    class="hidden absolute inset-0 z-20 flex flex-col items-center justify-center gap-3"
                    style="background: rgba(255,255,255,0.95); backdrop-filter: blur(2px);">
                    <div class="relative w-8 h-8">
                        <div class="absolute inset-0 rounded-full border-2" style="border-color: rgba(0,176,202,0.1);">
                        </div>
                        <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(0,176,202);"></div>
                        <div class="absolute inset-1 rounded-full border-2 border-transparent animate-spin"
                            style="border-top-color: rgb(190,214,0); animation-direction: reverse; animation-duration: 0.6s;">
                        </div>
                    </div>
                    <p class="text-[10px] font-black uppercase tracking-[0.2em] animate-pulse"
                        style="color: rgba(0,176,202,0.6);">Sincronizando...</p>
                </div>

                <div class="overflow-x-auto custom-scrollbar">
                    <table id="recordContainer" class="hidden md:table w-full text-left min-w-[640px]">
                        <thead>
                            <tr style="border-bottom: 1px solid #e8edf2; background: #f8fafc;">
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Foto</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Hora ingreso</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Hora salida</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Documento</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Nombre completo</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Curso</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Estado</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Observación</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center w-20">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="bg-white divide-y"></tbody>
                    </table>
                </div>

                <div id="cardContainer" class="md:hidden divide-y bg-white"></div>

                <div id="noResults" class="hidden flex-col items-center justify-center py-16 px-6 text-center">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center mb-3 bg-slate-100">
                        <span class="material-symbols-outlined text-[20px] text-slate-400">person_search</span>
                    </div>
                    <p class="text-sm font-black text-slate-600 mb-0.5">Sin coincidencias</p>
                    <p class="text-xs text-slate-400">Intenta con otro término o filtro</p>
                </div>

                <div id="pagination" class="px-5 py-3 bg-slate-50/50" style="border-top: 1px solid #e8edf2;"></div>
            </div>

        </div>
    </div>

    {{-- MODAL PREVIEW FOTO --}}
    <div id="previewModal" class="fixed inset-0 z-[110] hidden overflow-hidden"
        style="background: rgba(15,25,50,0.9); backdrop-filter: blur(8px);">
        <span
            class="material-symbols-outlined absolute top-5 right-5 text-4xl text-white cursor-pointer z-[120] transition-colors"
            id="closePreviewModal" onmouseover="this.style.color='rgb(0,176,202)'"
            onmouseout="this.style.color='white'">close</span>
        <div class="flex justify-center items-center w-full h-full p-4">
            <div class="bg-white p-2 rounded-xl shadow-2xl overflow-hidden" style="max-width: 90%; max-height: 90%;">
                <img src="" alt="Foto" class="max-w-full max-h-[80vh] object-contain">
            </div>
        </div>
    </div>

    {{-- MODAL ELIMINAR --}}
    <div id="deleteModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center px-4 transition-all duration-300"
        style="background: rgba(0,20,40,0.4); backdrop-filter: blur(4px);">
        <div class="modal-content scale-95 opacity-0 w-full max-w-[340px] bg-white rounded-lg overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2; box-shadow: 0 20px 40px rgba(0,0,0,0.12);">
            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 bg-red-50">
                    <span class="material-symbols-outlined text-[17px] text-red-500">warning</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">¿Eliminar registro?</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Esta acción no se puede deshacer</p>
                </div>
            </div>
            <div class="px-5 py-4">
                <p class="text-sm text-slate-500 leading-relaxed">
                    ¿Estás seguro de que deseas eliminar este registro
                    <strong class="text-slate-700">permanentemente</strong>?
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

    {{-- MODAL APERTURAR (bottom-sheet mobile / centered desktop) --}}
    <div id="openingModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 mb-[81px] flex items-end sm:items-center justify-center transition-all duration-300"
        style="background: rgba(0,20,40,0.45); backdrop-filter: blur(4px);">
        <div class="modal-content translate-y-4 sm:translate-y-0 scale-95 opacity-0 w-full sm:max-w-sm bg-white sm:rounded-2xl rounded-t-2xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2;">

            {{-- Handle mobile --}}
            <div class="flex justify-center pt-3 pb-1 sm:hidden">
                <div class="w-10 h-1 rounded-full bg-slate-200"></div>
            </div>

            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                    style="background: rgba(34,197,94,0.1);">
                    <span class="material-symbols-outlined text-[18px] text-green-500">event_available</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">Aperturar asistencia</p>
                    <p class="text-xs text-slate-400 mt-0.5">Selecciona el curso a aperturar</p>
                </div>
                <button id="closeOpeningModal"
                    class="ml-auto flex items-center justify-center w-7 h-7 rounded-lg transition-all"
                    style="color: #94a3b8;" onmouseover="this.style.background='#f1f5f9';"
                    onmouseout="this.style.background='';">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="px-5 pt-4 hidden">
                <div class="flex items-center gap-2 px-3 py-2.5 rounded-lg"
                    style="background: #f8fafc; border: 1px solid #e8edf2;">
                    <span class="material-symbols-outlined text-[16px]" style="color: #94a3b8;">calendar_today</span>
                    <p id="openingDateLabel" class="text-xs font-semibold text-slate-600 uppercase"></p>
                </div>
            </div>

            <div class="px-5 py-4 space-y-2 max-h-64 overflow-y-auto">
                @forelse ($courses as $course)
                    @php $hasSession = (bool) $openSessions->firstWhere('codcourse', $course->codcourse); @endphp
                    <button
                        class="btn-opening-course w-full flex items-center gap-3 px-4 py-3 rounded-lg text-left transition-all active:scale-[0.98] {{ $hasSession ? 'opacity-40 pointer-events-none' : '' }}"
                        style="border: 1px solid #e8edf2;"
                        onmouseover="{{ $hasSession ? '' : "this.style.borderColor='rgba(34,197,94,0.4)'; this.style.background='rgba(34,197,94,0.04)';" }}"
                        onmouseout="{{ $hasSession ? '' : "this.style.borderColor='#e8edf2'; this.style.background='';" }}"
                        data-course="{{ $course->codcourse }}" data-name="{{ $course->code }}"
                        @if ($hasSession) disabled @endif>

                        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                            style="background: {{ $hasSession ? 'rgba(34,197,94,0.1)' : 'rgba(20,80,200,0.08)' }};">
                            <span class="material-symbols-outlined text-[16px]"
                                style="color: {{ $hasSession ? 'rgb(34,197,94)' : 'rgb(20,80,200)' }};">
                                {{ $hasSession ? 'check_circle' : 'menu_book' }}
                            </span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-700 truncate">{{ $course->code }} - {{ $course->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ $course->level->name_large }}</p>
                        </div>

                        @if ($hasSession)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0"
                                style="background: rgba(34,197,94,0.1); color: rgb(22,163,74);">
                                Activo
                            </span>
                        @else
                            <span class="material-symbols-outlined text-[16px] flex-shrink-0"
                                style="color: #cbd5e1;">chevron_right</span>
                        @endif
                    </button>
                @empty
                    <p class="text-sm text-slate-400 text-center py-4">Sin cursos asignados</p>
                @endforelse
            </div>

            <div class="px-5 pb-5">
                <button type="button" id="closeOpeningModal2"
                    class="w-full h-10 rounded-lg text-sm font-bold text-slate-600 transition-all active:scale-95 bg-slate-100 hover:bg-slate-200">
                    Cancelar
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL CERRAR SESIÓN --}}
    <div id="closingModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 mb-[81px] flex items-end sm:items-center justify-center transition-all duration-300"
        style="background: rgba(0,20,40,0.45); backdrop-filter: blur(4px);">
        <div class="modal-content translate-y-4 sm:translate-y-0 scale-95 opacity-0 w-full sm:max-w-sm bg-white sm:rounded-2xl rounded-t-2xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2;">

            <div class="flex justify-center pt-3 pb-1 sm:hidden">
                <div class="w-10 h-1 rounded-full bg-slate-200"></div>
            </div>

            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 bg-red-50">
                    <span class="material-symbols-outlined text-[17px] text-red-500">lock</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">¿Finalizar asistencia?</p>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Curso: <strong id="closingCourseName" class="text-slate-600"></strong>
                    </p>
                </div>
            </div>

            <div class="px-5 py-4">
                <div class="flex items-center gap-3 px-4 py-3 rounded-lg"
                    style="background: #f8fafc; border: 1px solid #e8edf2;">
                    <span class="material-symbols-outlined text-[17px]" style="color: #94a3b8;">schedule</span>
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest" style="color: #94a3b8;">Aperturada desde
                        </p>
                        <p id="closingOpenedAt" class="text-sm font-bold text-slate-700">—</p>
                    </div>
                </div>
            </div>

            <input type="hidden" id="closingCourseId">

            <div class="px-5 pb-8 md:pb-5 flex gap-2">
                <button id="closeClosingModal"
                    class="flex-1 h-10 rounded-lg text-xs font-bold text-slate-600 transition-all active:scale-95 bg-slate-100 hover:bg-slate-200">
                    Cancelar
                </button>
                <button id="btnConfirmClosing"
                    class="flex-1 h-10 rounded-lg text-white text-xs font-bold transition-all active:scale-95"
                    style="background: rgb(220,50,50);" onmouseover="this.style.background='rgb(200,30,30)';"
                    onmouseout="this.style.background='rgb(220,50,50)';">
                    Cerrar sesión
                </button>
            </div>
        </div>
    </div>

    <div id="justifyModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 mb-[81px] flex items-end sm:items-center justify-center transition-all duration-300"
        style="background: rgba(0,20,40,0.45); backdrop-filter: blur(4px);">
        <div class="modal-content translate-y-4 sm:translate-y-0 scale-95 opacity-0 w-full sm:max-w-sm bg-white sm:rounded-2xl rounded-t-2xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2;">

            <div class="flex justify-center pt-3 pb-1 sm:hidden">
                <div class="w-10 h-1 rounded-full bg-slate-200"></div>
            </div>

            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                    style="background: rgba(59,130,246,0.1);">
                    <span class="material-symbols-outlined text-[17px] text-blue-500">fact_check</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">Justificar ausencia</p>
                    <p class="text-xs text-slate-400 mt-0.5">Ingresa el motivo de la justificación</p>
                </div>
                <button id="closeJustifyModal"
                    class="ml-auto flex items-center justify-center w-7 h-7 rounded-lg transition-all"
                    style="color: #94a3b8;" onmouseover="this.style.background='#f1f5f9';"
                    onmouseout="this.style.background='';">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="px-5 py-4">
                <textarea id="justifyObservation" rows="3" placeholder="Ej: Presentó certificado médico..."
                    class="w-full text-sm text-slate-700 placeholder:text-slate-300 outline-none resize-none px-3 py-2.5 rounded-lg"
                    style="border: 1px solid #e8edf2; background: #f8fafc;" onfocus="this.style.borderColor='rgba(59,130,246,0.4)';"
                    onblur="this.style.borderColor='#e8edf2';"></textarea>
            </div>

            <input type="hidden" id="justifyId">

            <div class="px-5 pb-5 flex gap-2">
                <button id="closeJustifyModal2"
                    class="flex-1 h-10 rounded-lg text-xs font-bold text-slate-600 transition-all active:scale-95 bg-slate-100 hover:bg-slate-200">
                    Cancelar
                </button>
                <button id="btnConfirmJustify"
                    class="flex-1 h-10 rounded-lg text-white text-xs font-bold transition-all active:scale-95"
                    style="background: rgb(59,130,246);" onmouseover="this.style.background='rgb(37,99,235)';"
                    onmouseout="this.style.background='rgb(59,130,246)';">
                    Justificar
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL MODO SALIDA --}}
    <div id="exitModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 mb-[81px] flex items-end sm:items-center justify-center transition-all duration-300"
        style="background: rgba(0,20,40,0.45); backdrop-filter: blur(4px);">
        <div class="modal-content translate-y-4 sm:translate-y-0 scale-95 opacity-0 w-full sm:max-w-sm bg-white sm:rounded-2xl rounded-t-2xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2;">

            <div class="flex justify-center pt-3 pb-1 sm:hidden">
                <div class="w-10 h-1 rounded-full bg-slate-200"></div>
            </div>

            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                    style="background: rgba(245,158,11,0.1);">
                    <span class="material-symbols-outlined text-[17px]" style="color: rgb(180,115,0);">logout</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">¿Activar modo salida?</p>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Salida de estudiantes
                    </p>
                </div>
            </div>

            <div class="px-5 py-4">
                <div class="flex items-start gap-3 px-4 py-3 rounded-lg"
                    style="background: rgba(245,158,11,0.06); border: 1px solid rgba(245,158,11,0.2);">
                    <span class="material-symbols-outlined text-[17px] mt-0.5 flex-shrink-0"
                        style="color: rgb(180,115,0);">info</span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Al activar el modo salida, el escáner comenzará a registrar las <strong>horas de salida</strong> de
                        los estudiantes en lugar de entradas.
                    </p>
                </div>
            </div>

            <input type="hidden" id="exitCourseId">

            <div class="px-5 pb-8 md:pb-5 flex gap-2">
                <button id="closeExitModal"
                    class="flex-1 h-10 rounded-lg text-xs font-bold text-slate-600 transition-all active:scale-95 bg-slate-100 hover:bg-slate-200">
                    Cancelar
                </button>
                <button id="btnConfirmExit"
                    class="flex-1 h-10 rounded-lg text-white text-xs font-bold transition-all active:scale-95"
                    style="background: rgb(245,158,11);" onmouseover="this.style.background='rgb(217,119,6)';"
                    onmouseout="this.style.background='rgb(245,158,11)';">
                    Activar modo salida
                </button>
            </div>
        </div>
    </div>

    <script>
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords = {{ $extend['totalRecord'] }};
        var keyword = null;
        var openSessions = @json($openSessions->keyBy('codcourse'));
    </script>

@endsection
