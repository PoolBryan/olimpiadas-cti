@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - Registro de Notas')

@section('content')

    <div class="px-6 lg:px-10 py-6">

        <div id="alertContainer" class="fixed top-16 right-1 md:right-5 z-[100] w-full max-w-sm pointer-events-none"></div>

        {{-- ENCABEZADO --}}
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-xl font-bold text-slate-800 leading-none">Registro de Notas</h1>
                <p class="text-sm text-gray-500 font-normal">Ingresa las notas por estudiante y módulo.</p>
            </div>
            @if ($course)
            <button id="btnSaveAll"
                class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold rounded-lg text-white transition-all active:scale-95"
                style="background:rgb(0,176,202);"
                onmouseover="this.style.background='rgb(0,144,176)';" onmouseout="this.style.background='rgb(0,176,202)';">
                <span class="material-symbols-outlined text-[16px]">save</span>
                Guardar todo
            </button>
            @endif
        </div>

        {{-- SELECTOR DE CURSO --}}
        <div class="bg-white rounded-xl p-4 mb-4 flex flex-wrap items-center gap-3 shadow-sm" style="border:1px solid #e8edf2;">
            <label class="text-xs font-semibold text-slate-500 uppercase tracking-wide whitespace-nowrap">Curso</label>
            <div class="flex-1 min-w-[220px]">
                <select id="courseSelect" class="tom-select">
                    <option value="">— Seleccionar curso —</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->codcourse }}" {{ $course?->codcourse == $c->codcourse ? 'selected' : '' }}>
                        {{ $c->code }} — {{ $c->name }}
                    </option>
                @endforeach
                </select>
            </div>
        </div>

        @if ($course && $modules->isEmpty())
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-700">
                Este curso no tiene módulos configurados.
                <a href="{{ route('course_module.form') }}?codcourse={{ $course->codcourse }}" class="underline font-semibold">Agregar módulos</a>
            </div>
        @elseif ($course)

            {{-- TABLA DE NOTAS --}}
            <div class="bg-white rounded-xl overflow-hidden shadow-sm" style="border:1px solid #e8edf2;">
                <div class="overflow-x-auto">
                    <table class="w-full text-left" style="border-collapse:collapse;">
                        <thead>
                            <tr>
                                <th class="px-3 py-3 text-xs font-bold text-center whitespace-nowrap"
                                    style="background:#0f172a; color:#fff; border:1px solid #0f172a; width:40px;">N°</th>
                                <th class="px-3 py-3 text-xs font-bold text-center whitespace-nowrap"
                                    style="background:#0f172a; color:#fff; border:1px solid #0f172a; width:100px;">DNI</th>
                                <th class="px-3 py-3 text-xs font-bold text-left"
                                    style="background:#0f172a; color:#fff; border:1px solid #0f172a; min-width:200px;">APELLIDOS Y NOMBRES</th>
                                @foreach ($modules as $mod)
                                    <th class="px-2 py-3 text-xs font-bold text-center whitespace-nowrap"
                                        style="background:#00b0ca; color:#fff; border:1px solid #009ab2; width:90px;">
                                        {{ mb_strtoupper($mod->name, 'UTF-8') }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                @php $bg = $loop->odd ? '#fff' : '#f8fafc'; @endphp
                                <tr style="background:{{ $bg }};">
                                    <td class="px-3 py-2 text-xs text-center font-bold text-slate-400"
                                        style="border:1px solid #e2e8f0;">{{ $row['n'] }}</td>
                                    <td class="px-3 py-2 text-xs text-center text-slate-500"
                                        style="border:1px solid #e2e8f0;">{{ $row['dni'] }}</td>
                                    <td class="px-3 py-2 text-xs font-semibold text-slate-800"
                                        style="border:1px solid #e2e8f0;">{{ $row['name'] }}</td>
                                    @foreach ($modules as $mod)
                                        @php
                                            $scoreInfo = $row['scores'][$mod->codcourse_module] ?? ['score' => null, 'codnote' => null];
                                            $val = $scoreInfo['score'];
                                        @endphp
                                        <td class="px-2 py-1.5 text-center" style="border:1px solid #e2e8f0;">
                                            <input
                                                type="number"
                                                min="0" max="20" step="0.5"
                                                value="{{ $val !== null ? $val : '' }}"
                                                placeholder="—"
                                                data-codenrollment="{{ $row['codenrollment'] }}"
                                                data-codmodule="{{ $mod->codcourse_module }}"
                                                class="note-input w-full text-center text-sm font-semibold rounded-md outline-none transition-all"
                                                style="background:transparent; border:1px solid #e2e8f0; padding:4px 6px; color:#0f172a;"
                                                onfocus="this.style.borderColor='rgb(0,176,202)'; this.style.background='#fff';"
                                                onblur="this.style.borderColor='#e2e8f0'; this.style.background='transparent'; colorNote(this);"
                                                oninput="colorNote(this);">
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + $modules->count() }}" class="px-5 py-10 text-center text-sm text-slate-400 italic">
                                        No hay estudiantes matriculados en este curso.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        @endif

    </div>

    <script>
        var currentCourseId = {{ $course?->codcourse ?? 'null' }};

        function colorNote(input) {
            const v = parseFloat(input.value);
            if (input.value === '' || isNaN(v)) {
                input.style.color = '#94a3b8';
            } else if (v >= 14) {
                input.style.color = '#227800';
            } else {
                input.style.color = '#b91e1e';
            }
        }

        // Colorear al cargar
        document.querySelectorAll('.note-input').forEach(colorNote);
    </script>

@endsection
