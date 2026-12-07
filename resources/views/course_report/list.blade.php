@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - ' . $extend['title'])

@section('content')
<div class="px-4 md:px-8 lg:px-10 py-6 max-w-[1280px] mx-auto">

    {{-- ── ENCABEZADO ──────────────────────────────────────────────────────── --}}
    <div class="mb-7 flex items-center gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-800 leading-tight">{{ $extend['title'] }}</h1>
            <p class="text-xs text-slate-400 mt-0.5">Completa los datos para generar el informe de notas en PDF.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-5 px-4 py-3 rounded-xl text-sm text-red-700 flex gap-3"
            style="background: rgba(220,50,50,0.06); border: 1px solid rgba(220,50,50,0.18);">
            <span class="material-symbols-outlined text-[18px] flex-shrink-0 mt-0.5" style="color: rgb(220,50,50);">error</span>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="mainForm" method="POST" action="{{ route('course_report.export.pdf') }}" enctype="multipart/form-data">
        @csrf

        {{-- ── GRID PRINCIPAL: 2 columnas en desktop ───────────────────────── --}}
        <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-5 items-start">

            {{-- ════════════════════════ COLUMNA IZQUIERDA ════════════════════ --}}
            <div class="space-y-4">

                {{-- ── PASO 1: DATOS DEL INFORME ───────────────────────────── --}}
                <div class="bg-white rounded-2xl overflow-hidden" style="border: 1px solid #e8edf2; box-shadow: 0 1px 6px rgba(0,0,0,0.05);">

                    <div class="px-5 py-3.5 flex items-center gap-3" style="border-bottom: 1px solid #f0f4f8; background: linear-gradient(to right, #f8fafc, #f0f7fa);">
                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                            style="background: rgb(0,176,202);">1</div>
                        <h2 class="text-[11px] font-bold uppercase tracking-widest flex-1" style="color: rgb(0,140,160);">Datos del Informe</h2>
                    </div>

                    <div class="p-5 space-y-4">

                        {{-- Número + Iniciales + Fecha en una fila de 3 --}}
                        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                            <div class="space-y-1.5">
                                <label for="informe_num" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    Número <span class="text-red-400">*</span>
                                    <span class="ml-1 text-[10px] font-normal text-slate-300 hidden sm:inline">ej: 002-2026</span>
                                </label>
                                <input type="text" id="informe_num" name="informe_num"
                                    value="{{ old('informe_num') }}" placeholder="002-2026"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                            </div>
                            <div class="space-y-1.5">
                                <label for="informe_ini" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    Iniciales <span class="text-red-400">*</span>
                                    <span class="ml-1 text-[10px] font-normal text-slate-300 hidden sm:inline">ej: LJHR</span>
                                </label>
                                <input type="text" id="informe_ini" name="informe_ini"
                                    value="{{ old('informe_ini') }}" placeholder="LJHR" maxlength="10"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                            </div>
                            <div class="col-span-2 lg:col-span-1 space-y-1.5">
                                <label for="fecha_informe" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    Fecha del informe <span class="text-red-400">*</span>
                                </label>
                                <input type="date" id="fecha_informe" name="fecha_informe"
                                    value="{{ old('fecha_informe', date('Y-m-d')) }}"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all cursor-pointer"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)';"
                                    onblur="this.style.borderColor='#e2e8f0';">
                            </div>
                        </div>

                        <input type="hidden" name="asunto" value="{{ old('asunto', 'INFORME DE NOTAS') }}">

                        {{-- Lema --}}
                        <div>
                            <div class="space-y-1.5">
                                <label for="anio_lema" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    Lema del año
                                    <span class="ml-1 text-[10px] font-normal text-slate-300">header del PDF</span>
                                </label>
                                <input type="text" id="anio_lema" name="anio_lema"
                                    value="{{ old('anio_lema', '"Año de la Esperanza y el Fortalecimiento de la Democracia"') }}"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                            </div>
                        </div>

                        {{-- Bloques AL + DE --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                            {{-- AL --}}
                            <div class="rounded-xl overflow-hidden" style="border: 1px solid #e2e8f0;">
                                <div class="px-4 py-2 flex items-center gap-2" style="background: rgba(0,176,202,0.06); border-bottom: 1px solid #e2e8f0;">
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded text-white" style="background: rgb(0,176,202);">AL</span>
                                    <span class="text-[11px] font-medium text-slate-500">Destinatario</span>
                                </div>
                                <div class="p-4 space-y-2.5 bg-white">
                                    <div class="space-y-1">
                                        <label for="al_nombre" class="text-xs font-medium text-slate-500">
                                            Nombre <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="al_nombre" name="al_nombre"
                                            value="{{ old('al_nombre', 'Ing. Dr. John Antony Ruiz Cueva') }}"
                                            placeholder="Nombre completo"
                                            class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                            style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    </div>
                                    <div class="space-y-1">
                                        <label for="al_cargo" class="text-xs font-medium text-slate-500">
                                            Cargo <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="al_cargo" name="al_cargo"
                                            value="{{ old('al_cargo', 'Coordinador del CTI') }}"
                                            placeholder="Cargo"
                                            class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                            style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    </div>
                                </div>
                            </div>

                            {{-- DE --}}
                            <div class="rounded-xl overflow-hidden" style="border: 1px solid #e2e8f0;">
                                <div class="px-4 py-2 flex items-center gap-2" style="background: rgba(100,116,139,0.06); border-bottom: 1px solid #e2e8f0;">
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded text-white" style="background: rgb(100,116,139);">DE</span>
                                    <span class="text-[11px] font-medium text-slate-500">Remitente</span>
                                </div>
                                <div class="p-4 space-y-2.5 bg-white">
                                    <div class="space-y-1">
                                        <label for="de_nombre" class="text-xs font-medium text-slate-500">
                                            Nombre <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="de_nombre" name="de_nombre"
                                            value="{{ old('de_nombre') }}" placeholder="Nombre completo"
                                            class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                            style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    </div>
                                    <div class="space-y-1">
                                        <label for="de_cargo" class="text-xs font-medium text-slate-500">
                                            Cargo <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="de_cargo" name="de_cargo"
                                            value="{{ old('de_cargo', 'Docente responsable') }}"
                                            placeholder="Cargo"
                                            class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                            style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                

            </div>{{-- fin columna izquierda --}}

            {{-- ════════════════════════ COLUMNA DERECHA (sticky) ════════════ --}}
            <div class="space-y-4 lg:sticky lg:top-20">

                {{-- ── PASO 2: DATOS DEL CURSO ──────────────────────────────── --}}
                <div class="bg-white rounded-2xl overflow-hidden" style="border: 1px solid #e8edf2; box-shadow: 0 1px 6px rgba(0,0,0,0.05);">

                    <div class="px-5 py-3.5 flex items-center gap-3" style="border-bottom: 1px solid #f0f4f8; background: linear-gradient(to right, #f8fafc, #f0f7fa);">
                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                            style="background: rgb(0,176,202);">2</div>
                        <h2 class="text-[11px] font-bold uppercase tracking-widest flex-1" style="color: rgb(0,140,160);">Datos del Curso</h2>
                    </div>

                    <div class="p-5 space-y-4">

                        {{-- Selector de curso --}}
                        <div class="space-y-1.5">
                            <label for="codcourse" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                Curso <span class="text-red-400">*</span>
                            </label>
                            <select id="codcourse" name="codcourse"
                                class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                <option value="">Seleccione un curso...</option>
                                @foreach ($courses as $course)
                                    <option value="{{ $course->codcourse }}"
                                        {{ old('codcourse') == $course->codcourse ? 'selected' : '' }}>
                                        {{ $course->code }} — {{ $course->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Fechas inicio / fin --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label for="fecha_inicio" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    <span class="material-symbols-outlined text-[13px] text-slate-400">calendar_today</span>
                                    Inicio <span class="text-red-400">*</span>
                                </label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio"
                                    value="{{ old('fecha_inicio') }}"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all cursor-pointer"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)';"
                                    onblur="this.style.borderColor='#e2e8f0';">
                            </div>
                            <div class="space-y-1.5">
                                <label for="fecha_fin" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    <span class="material-symbols-outlined text-[13px] text-slate-400">event</span>
                                    Fin <span class="text-red-400">*</span>
                                </label>
                                <input type="date" id="fecha_fin" name="fecha_fin"
                                    value="{{ old('fecha_fin') }}"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all cursor-pointer"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)';"
                                    onblur="this.style.borderColor='#e2e8f0';">
                            </div>
                        </div>

                        {{-- Horario + Aula --}}
                        <div class="space-y-3">
                            <div class="space-y-1.5">
                                <label for="horario" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    <span class="material-symbols-outlined text-[13px] text-slate-400">schedule</span>
                                    Horario
                                </label>
                                <input type="text" id="horario" name="horario"
                                    value="{{ old('horario') }}" placeholder="9H A 11H – MAR, JUE Y SAB"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                            </div>
                            <div class="space-y-1.5">
                                <label for="aula" class="flex items-center gap-1 text-xs font-medium text-slate-600">
                                    <span class="material-symbols-outlined text-[13px] text-slate-400">door_front</span>
                                    Aula <span class="text-red-400">*</span>
                                </label>
                                <input type="text" id="aula" name="aula"
                                    value="{{ old('aula', 'Laboratorio N° 02 del CTI') }}"
                                    placeholder="Ingrese el aula del curso"
                                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-lg outline-none transition-all"
                                    style="background: #f8fafc; border: 1.5px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.6)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.1)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                            </div>
                        </div>

                    </div>
                </div>

                {{-- ── PASO 3: EVIDENCIAS ────────────────────────────────────── --}}
                <div class="bg-white rounded-2xl overflow-hidden" style="border: 1px solid #e8edf2; box-shadow: 0 1px 6px rgba(0,0,0,0.05);">

                    <div class="px-5 py-3.5 flex items-center gap-3" style="border-bottom: 1px solid #f0f4f8; background: linear-gradient(to right, #f8fafc, #f0f7fa);">
                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                            style="background: rgb(0,176,202);">3</div>
                        <h2 class="text-[11px] font-bold uppercase tracking-widest flex-1" style="color: rgb(0,140,160);">Evidencias</h2>
                        <span class="text-[10px] text-slate-300 font-normal">1–6 fotos</span>
                    </div>

                    <div class="p-5">
                        <div class="grid grid-cols-3 gap-2.5">
                            @for ($i = 1; $i <= 6; $i++)
                            <div class="space-y-1">
                                <label class="block text-[11px] font-medium text-slate-400 text-center">Foto {{ $i }}</label>
                                <label id="evLabel{{ $i }}"
                                    class="relative flex flex-col items-center justify-center w-full rounded-xl cursor-pointer transition-all overflow-hidden"
                                    style="height: 80px; background: #f8fafc; border: 1.5px dashed #d1dce8;"
                                    onmouseover="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.background='#f0fafc';"
                                    onmouseout="if(!document.getElementById('evPreview{{ $i }}').src || document.getElementById('evPreview{{ $i }}').classList.contains('hidden')){ this.style.borderColor='#d1dce8'; this.style.background='#f8fafc'; }">
                                    <img id="evPreview{{ $i }}" class="absolute inset-0 w-full h-full object-cover rounded-xl hidden">
                                    <div id="evPlaceholder{{ $i }}" class="flex flex-col items-center gap-1 z-10 pointer-events-none">
                                        <span class="material-symbols-outlined text-[20px]" style="color: #cbd5e1;">add_photo_alternate</span>
                                        <span class="text-[10px] text-slate-300">Subir</span>
                                    </div>
                                    <div id="evOverlay{{ $i }}" class="hidden absolute inset-0 z-20 items-center justify-center rounded-xl"
                                        style="background: rgba(0,0,0,0.35); display: none;">
                                        <span class="material-symbols-outlined text-white text-[18px]">edit</span>
                                    </div>
                                    <input type="file" name="evidencias[]" accept="image/png,image/jpeg"
                                        class="hidden" onchange="previewEvidencia(this, {{ $i }})">
                                </label>
                            </div>
                            @endfor
                        </div>
                        <p class="mt-3 text-[10px] text-slate-300 text-center">Se incluyen como última página del PDF</p>
                    </div>
                </div>

                {{-- ── BOTÓN GENERAR PDF ─────────────────────────────────────── --}}
                <div class="rounded-2xl px-5 py-4" style="background: #f8fafc; border: 1px solid #e8edf2;">
                    <button type="submit" id="btnSubmit"
                        class="w-full h-11 flex items-center justify-center gap-2 text-white text-sm font-semibold rounded-xl transition-all duration-200 active:scale-95"
                        style="background: rgb(220,50,50); box-shadow: 0 3px 10px rgba(220,50,50,0.35);"
                        onmouseover="this.style.background='rgb(185,28,28)'; this.style.boxShadow='0 4px 14px rgba(220,50,50,0.45)';"
                        onmouseout="this.style.background='rgb(220,50,50)'; this.style.boxShadow='0 3px 10px rgba(220,50,50,0.35)';">
                        <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                        <span id="btnText">Generar PDF</span>
                    </button>
                    <p class="mt-2.5 text-[10px] text-slate-400 text-center">
                        Los campos con <span class="text-red-400">*</span> son obligatorios
                    </p>
                </div>

            </div>{{-- fin columna derecha --}}

        </div>{{-- fin grid --}}

        <div class="pb-8"></div>

    </form>
</div>

<script>
    var controller      = "{{ $extend['controller'] }}";
    var totalRecordsOld = 0;
    var totalRecords    = 0;
    var keyword         = null;

    function previewEvidencia(input, n) {
        const preview     = document.getElementById('evPreview'     + n);
        const placeholder = document.getElementById('evPlaceholder' + n);
        const overlay     = document.getElementById('evOverlay'     + n);
        const label       = document.getElementById('evLabel'       + n);

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
                label.style.borderStyle = 'solid';
                label.style.borderColor = 'rgba(0,176,202,0.5)';
                label.style.background  = '#fff';
                overlay.style.display   = 'flex';
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            preview.classList.add('hidden');
            placeholder.classList.remove('hidden');
            overlay.style.display   = 'none';
            label.style.borderStyle = 'dashed';
            label.style.borderColor = '#d1dce8';
            label.style.background  = '#f8fafc';
        }
    }
</script>

@endsection
