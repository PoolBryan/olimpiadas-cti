@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - Asistencia Manual')

@section('content')
<div class="px-6 lg:px-10 py-6">

    <div id="alertContainer" class="fixed top-20 right-1 md:right-5 z-[100] w-full max-w-sm pointer-events-none"></div>

    {{-- ENCABEZADO --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-xl font-bold text-slate-800 leading-none">Asistencia Manual</h1>
            <p class="text-sm text-slate-400 font-normal">Registra manualmente una sesión de asistencia para una fecha específica.</p>
        </div>
        <a href="{{ route('assistance.list') }}"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-lg text-slate-600 transition-all active:scale-95 w-full sm:w-auto justify-center"
            style="background: #f1f5f9; border: 1px solid #e2e8f0;">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            Volver
        </a>
    </div>

    {{-- PASO 1: CONFIGURACIÓN --}}
    <div class="bg-white rounded-xl mb-5" style="border: 1px solid #e8edf2; box-shadow: 0 1px 6px rgba(0,0,0,0.05);">
        <div class="px-5 py-3.5 flex items-center gap-3" style="border-bottom: 1px solid #f0f4f8; background: linear-gradient(to right,#f8fafc,#f0f7fa);">
            <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                style="background: rgb(99,102,241);">1</div>
            <h2 class="text-[11px] font-bold uppercase tracking-widest" style="color: rgb(79,70,229);">Configuración de la sesión</h2>
        </div>
        <div class="p-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                {{-- Fecha PRIMERO --}}
                <div class="space-y-1.5">
                    <label for="date" class="text-xs font-medium text-slate-600">
                        Fecha de la sesión <span class="text-red-400">*</span>
                    </label>
                    <input type="date" id="date"
                        value="{{ date('Y-m-d') }}"
                        class="w-full h-10 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all cursor-pointer"
                        style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                        onfocus="this.style.borderColor='rgba(0,176,202,0.6)';"
                        onblur="this.style.borderColor='#e2e8f0';">
                </div>

                {{-- Curso — opciones cargadas por JS según fecha --}}
                <div class="space-y-1.5">
                    <label for="codcourse" class="text-xs font-medium text-slate-600">
                        Curso <span class="text-red-400">*</span>
                        <span id="courseHint" class="ml-1 text-[10px] font-normal text-slate-300">cargando...</span>
                    </label>
                    <select id="codcourse" disabled
                        class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                        style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <option value="">— elige una fecha primero —</option>
                    </select>
                </div>

                {{-- Hora de entrada --}}
                <div class="space-y-1.5">
                    <label for="time_entry" class="text-xs font-medium text-slate-600">
                        Hora de entrada <span class="text-red-400">*</span>
                        <span class="ml-1 text-[10px] font-normal text-slate-300">salida = +2 h automático</span>
                    </label>
                    <input type="time" id="time_entry"
                        value="{{ date('H:i') }}"
                        class="w-full h-10 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all cursor-pointer"
                        style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                        onfocus="this.style.borderColor='rgba(0,176,202,0.6)';"
                        onblur="this.style.borderColor='#e2e8f0';">
                </div>

            </div>

            <div class="mt-4">
                <button id="btnLoadStudents" type="button" disabled
                    class="inline-flex items-center gap-2 px-5 py-2 text-white text-sm font-semibold rounded-lg transition-all active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed"
                    style="background: rgb(0,176,202); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                    onmouseover="if(!this.disabled){this.style.background='rgb(0,144,176)';}"
                    onmouseout="this.style.background='rgb(0,176,202)';">
                    <span class="material-symbols-outlined text-[16px]">group</span>
                    Cargar estudiantes
                </button>
            </div>
        </div>
    </div>

    {{-- PASO 2: TABLA DE ESTUDIANTES --}}
    <div id="studentsPanel" class="hidden">
        <div class="bg-white rounded-xl overflow-hidden" style="border: 1px solid #e8edf2; box-shadow: 0 1px 6px rgba(0,0,0,0.05);">

            <div class="px-5 py-3.5 flex items-center justify-between gap-3 flex-wrap"
                style="border-bottom: 1px solid #f0f4f8; background: linear-gradient(to right,#f8fafc,#f0f7fa);">
                <div class="flex items-center gap-3">
                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                        style="background: rgb(99,102,241);">2</div>
                    <h2 class="text-[11px] font-bold uppercase tracking-widest" style="color: rgb(79,70,229);">Toma de asistencia</h2>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnMarkAll"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg transition-all active:scale-95 text-white"
                        style="background: rgb(34,120,0);">
                        <span class="material-symbols-outlined text-[14px]">done_all</span>
                        Todos presentes
                    </button>
                    <button type="button" id="btnMarkAllAbsent"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg transition-all active:scale-95 text-white"
                        style="background: rgb(185,30,30);">
                        <span class="material-symbols-outlined text-[14px]">remove_done</span>
                        Todos ausentes
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left" style="border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th class="px-3 py-3 text-xs font-bold text-center w-10"
                                style="background:#0f172a; color:#fff; border:1px solid #0f172a;">N°</th>
                            <th class="px-3 py-3 text-xs font-bold text-center w-28"
                                style="background:#0f172a; color:#fff; border:1px solid #0f172a;">DNI</th>
                            <th class="px-3 py-3 text-xs font-bold"
                                style="background:#0f172a; color:#fff; border:1px solid #0f172a;">Apellidos y Nombres</th>
                            <th class="px-3 py-3 text-xs font-bold text-center w-36"
                                style="background:#0f172a; color:#fff; border:1px solid #0f172a;">Asistencia</th>
                        </tr>
                    </thead>
                    <tbody id="studentsTableBody"></tbody>
                </table>
            </div>

            {{-- RESUMEN + GUARDAR --}}
            <div class="px-5 py-4 flex flex-col sm:flex-row items-center justify-between gap-3"
                style="border-top:1px solid #f0f4f8; background:#f8fafc;">
                <div class="flex items-center gap-5 text-sm">
                    <span class="flex items-center gap-1.5 font-semibold" style="color:rgb(34,120,0);">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        Presentes: <span id="countPresent" class="font-bold ml-0.5">0</span>
                    </span>
                    <span class="flex items-center gap-1.5 font-semibold" style="color:rgb(185,30,30);">
                        <span class="material-symbols-outlined text-[16px]">cancel</span>
                        Ausentes: <span id="countAbsent" class="font-bold ml-0.5">0</span>
                    </span>
                </div>
                <button id="btnSave" type="button"
                    class="inline-flex items-center gap-2 px-6 py-2.5 text-white text-sm font-semibold rounded-lg transition-all active:scale-95"
                    style="background:rgb(220,50,50); box-shadow:0 2px 8px rgba(220,50,50,0.3);"
                    onmouseover="this.style.background='rgb(185,28,28)';"
                    onmouseout="this.style.background='rgb(220,50,50)';">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    Guardar sesión
                </button>
            </div>

        </div>
    </div>

</div>
@endsection
