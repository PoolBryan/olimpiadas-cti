@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'Olimpiadas Escolares') . ' - ' . $extend['title'])

@section('navbar_breadcrumb')
    <div class="flex items-center justify-between gap-4 flex-1">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route($extend['controller'] . '.list') }}"
                class="font-medium text-slate-400 hover:text-slate-600 transition-colors">
                {{ $extend['title'] }}
            </a>
            <span class="material-symbols-outlined text-md text-slate-300">chevron_right</span>
            <span class="font-semibold text-slate-700">
                {{ isset($enrollment) ? 'Editar' : 'Nueva' }}
            </span>
        </div>
    </div>
@endsection

@section('content')
    <div class="px-2 md:px-7 py-0">

        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>

        <div class="px-6 lg:px-10 py-6 max-w-4xl mx-auto">

            @unless (isset($enrollment))
                {{-- TABS: Individual / Masivo por curso (solo al crear, no al editar) --}}
                <div class="flex gap-1.5 mb-4 p-1 rounded-lg w-full sm:w-auto sm:inline-flex"
                    style="background: #f1f5f9;">
                    <button type="button" id="tabIndividual"
                        class="enrollment-tab-btn flex-1 sm:flex-none px-4 py-2 rounded-md text-xs font-semibold transition-all"
                        data-tab="individual">
                        Inscripción individual
                    </button>
                    <button type="button" id="tabMassive"
                        class="enrollment-tab-btn flex-1 sm:flex-none px-4 py-2 rounded-md text-xs font-semibold transition-all"
                        data-tab="massive">
                        Inscripción masiva por curso
                    </button>
                </div>
            @endunless

            <div id="individualPanel">
            <form id="mainForm" class="space-y-4" novalidate>
                @csrf
                <input type="hidden" id="recordId" value="{{ $enrollment->codstudent ?? '' }}">
                <input type="hidden" name="redirect" value="{{ $redirect }}">

                <div class="bg-white rounded-lg" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            {{-- ESTUDIANTE --}}
                            <div class="space-y-1.5">
                                <label for="codstudent" class="flex items-center gap-1 text-xs text-slate-500">
                                    Estudiante <span class="text-red-400">*</span>
                                </label>
                                <select id="codstudent" name="codstudent"
                                    class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    <option value="">Seleccione un estudiante...</option>
                                    @foreach ($students as $student)
                                        <option value="{{ $student->codstudent }}"
                                            {{ isset($enrollment) && $enrollment->codstudent == $student->codstudent ? 'selected' : '' }}>
                                            {{ $student->person->firstname ?? '' }}
                                            {{ $student->person->lastname_father ?? '' }}
                                            {{ $student->person->lastname_mom ?? '' }}
                                            — DNI: {{ $student->person->identify_number ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error-message hidden text-[11px] font-medium text-red-500 mt-1"
                                    data-error-for="codstudent"></span>
                            </div>
                            {{-- PERIODO --}}
                            <div class="space-y-1.5">
                                <label for="codperiod" class="flex items-center gap-1 text-xs text-slate-500">
                                    Periodo <span class="text-red-400">*</span>
                                </label>
                                <select id="codperiod" name="codperiod"
                                    class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                    onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    <option value="">Seleccione un periodo...</option>
                                    @foreach ($periods as $period)
                                        <option value="{{ $period->codperiod }}"
                                            {{ isset($enrollment) && $enrollment->codperiod == $period->codperiod ? 'selected' : '' }}>
                                            {{ $period->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error-message hidden text-[11px] font-medium text-red-500 mt-1"
                                    data-error-for="codperiod"></span>
                            </div>

                            {{-- CURSOS (reemplaza el campo codcourse) --}}
                            <div class="space-y-2 md:col-span-2">
                                <label class="flex items-center gap-1 text-xs text-slate-500">
                                    Cursos <span class="text-red-400">*</span>
                                </label>

                                {{-- Buscador --}}
                                <div class="flex items-center gap-2 px-3 py-2 rounded-md"
                                    style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" style="color:#94a3b8" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <circle cx="11" cy="11" r="8" />
                                        <path d="m21 21-4.35-4.35" />
                                    </svg>
                                    <input type="text" id="courseSearch" placeholder="Buscar curso..."
                                        class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent"
                                        autocomplete="off">
                                </div>

                                {{-- Lista de cursos disponibles --}}
                                <div id="courseAvailableList" class="rounded-md overflow-hidden"
                                    style="border: 1px solid #e8edf2; max-height: 180px; overflow-y: auto;">
                                    @foreach ($courses as $course)
                                        <div class="course-available-item flex items-center justify-between px-3 py-2.5 cursor-pointer transition-colors"
                                            style="border-bottom: 1px solid #f1f5f9;" data-code="{{ $course->codcourse }}"
                                            data-label="{{ $course->code }} — {{ $course->name }}"
                                            data-name="{{ strtolower($course->code . ' ' . $course->name) }}"
                                            onmouseover="this.style.background='#f8fafc'"
                                            onmouseout="this.style.background=''">
                                            <div class="flex items-center gap-2">
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded"
                                                    style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                                                    {{ $course->code }}
                                                </span>
                                                <span class="text-xs text-slate-600">{{ $course->name }}</span>
                                            </div>
                                            <button type="button"
                                                class="btn-add-course w-6 h-6 rounded-full flex items-center justify-center text-sm font-bold transition-all"
                                                style="background: rgba(20,80,200,0.1); color: rgb(20,80,200);">+</button>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Chips seleccionados --}}
                                <div id="courseChips" class="flex flex-wrap gap-2 min-h-[40px] px-3 py-2 rounded-md"
                                    style="background: #f8fafc; border: 1px dashed #e2e8f0;">
                                    <span id="courseChipsEmpty" class="text-xs text-slate-300 self-center">
                                        Sin cursos seleccionados
                                    </span>
                                </div>

                                {{-- Inputs hidden (se generan dinámicamente por JS) --}}
                                <div id="courseHiddenInputs"></div>
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="codcourses"></span>
                            </div>




                        </div>
                    </div>

                    {{-- FOOTER --}}
                    <div class="px-6 py-4 flex flex-col-reverse sm:flex-row items-center justify-between gap-3"
                        style="border-top: 1px solid #f1f5f9; background: #fafbfc;">

                        <p class="text-[11px] text-slate-400">
                            <span class="text-red-400">*</span> Campos obligatorios
                        </p>

                        <div class="flex items-center gap-2 w-full sm:w-auto">

                            <a href="{{ request('redirect') ?? route($extend['controller'] . '.list') }}"
                                class="flex-1 sm:flex-none h-9 px-5 flex items-center justify-center gap-1.5 text-xs font-normal text-slate-600 rounded-lg transition-all bg-slate-200 hover:bg-slate-300 active:scale-95">
                                <span class="material-symbols-outlined text-[15px]">chevron_left</span>
                                Cancelar
                            </a>

                            <button type="submit" id="btnSubmit"
                                class="flex-1 sm:flex-none h-9 px-6 flex items-center justify-center gap-1.5 text-white text-xs font-normal rounded-lg transition-all duration-200 active:scale-95"
                                style="background: rgb(0,176,202); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                                onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; this.style.color='white';"
                                onmouseout="this.style.background='rgb(0,176,202)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; this.style.color='white';">
                                <span id="btnSubmitText">
                                    {{ isset($enrollment) ? 'Actualizar' : 'Guardar' }}
                                </span>
                            </button>
                        </div>
                    </div>

                </div>
            </form>
            </div>

            @unless (isset($enrollment))
                {{-- PANEL: INSCRIPCIÓN MASIVA POR CURSO --}}
                <div id="massivePanel" class="hidden">
                    <div class="bg-white rounded-lg" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                {{-- CURSO --}}
                                <div class="space-y-1.5">
                                    <label for="massiveCourse" class="flex items-center gap-1 text-xs text-slate-500">
                                        Curso <span class="text-red-400">*</span>
                                    </label>
                                    <select id="massiveCourse" name="codcourse"
                                        class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                        style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                        <option value="">Seleccione un curso...</option>
                                        @foreach ($courses as $course)
                                            <option value="{{ $course->codcourse }}">
                                                {{ $course->code }} — {{ $course->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="error-message hidden text-[11px] font-medium text-red-500 mt-1"
                                        data-error-for="massive-codcourse"></span>
                                </div>

                                {{-- PERIODO --}}
                                <div class="space-y-1.5">
                                    <label for="massivePeriod" class="flex items-center gap-1 text-xs text-slate-500">
                                        Periodo <span class="text-red-400">*</span>
                                    </label>
                                    <select id="massivePeriod" name="codperiod"
                                        class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 cursor-pointer"
                                        style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                        <option value="">Seleccione un periodo...</option>
                                        @foreach ($periods as $period)
                                            <option value="{{ $period->codperiod }}">{{ $period->name }}</option>
                                        @endforeach
                                    </select>
                                    <span class="error-message hidden text-[11px] font-medium text-red-500 mt-1"
                                        data-error-for="massive-codperiod"></span>
                                </div>

                                {{-- ESTUDIANTES --}}
                                <div class="space-y-2 md:col-span-2">
                                    <label class="flex items-center gap-1 text-xs text-slate-500">
                                        Estudiantes <span class="text-red-400">*</span>
                                    </label>

                                    {{-- Buscador --}}
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-md"
                                        style="background: #f4f6f8; border: 1px solid #e2e8f0;">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" style="color:#94a3b8" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="8" />
                                            <path d="m21 21-4.35-4.35" />
                                        </svg>
                                        <input type="text" id="massiveStudentSearch" placeholder="Buscar estudiante por nombre o DNI..."
                                            class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent"
                                            autocomplete="off">
                                    </div>

                                    {{-- Lista de estudiantes disponibles --}}
                                    <div id="massiveStudentAvailableList" class="rounded-md overflow-hidden"
                                        style="border: 1px solid #e8edf2; max-height: 240px; overflow-y: auto;">
                                        @foreach ($students as $student)
                                            @php
                                                $fullname = trim(
                                                    ($student->person->firstname ?? '') . ' ' .
                                                        ($student->person->lastname_father ?? '') . ' ' .
                                                        ($student->person->lastname_mom ?? ''),
                                                );
                                                $dni = $student->person->identify_number ?? '';
                                            @endphp
                                            <div class="massive-student-item flex items-center justify-between px-3 py-2.5 cursor-pointer transition-colors"
                                                style="border-bottom: 1px solid #f1f5f9;" data-code="{{ $student->codstudent }}"
                                                data-label="{{ $fullname }} — DNI: {{ $dni }}"
                                                data-name="{{ strtolower($fullname . ' ' . $dni) }}"
                                                onmouseover="this.style.background='#f8fafc'"
                                                onmouseout="this.style.background=''">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="text-xs text-slate-600 truncate">{{ $fullname }}</span>
                                                    <span class="text-[10px] text-slate-400 flex-shrink-0">DNI: {{ $dni }}</span>
                                                </div>
                                                <button type="button"
                                                    class="btn-add-massive-student w-6 h-6 rounded-full flex items-center justify-center text-sm font-bold transition-all flex-shrink-0"
                                                    style="background: rgba(20,80,200,0.1); color: rgb(20,80,200);">+</button>
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- Chips seleccionados --}}
                                    <div id="massiveStudentChips" class="flex flex-wrap gap-2 min-h-[40px] px-3 py-2 rounded-md"
                                        style="background: #f8fafc; border: 1px dashed #e2e8f0;">
                                        <span id="massiveStudentChipsEmpty" class="text-xs text-slate-300 self-center">
                                            Sin estudiantes seleccionados
                                        </span>
                                    </div>

                                    <span class="error-message hidden text-[11px] font-medium text-red-500"
                                        data-error-for="massive-codstudents"></span>
                                </div>

                            </div>
                        </div>

                        {{-- RESULTADO --}}
                        <div id="massiveResult" class="hidden px-6 pb-2">
                            <div class="rounded-lg p-3 text-xs" style="background: #f8fafc; border: 1px solid #e8edf2;">
                                <p id="massiveResultSummary" class="font-semibold text-slate-700"></p>
                                <div id="massiveResultFailedList" class="hidden mt-2 text-[11px] text-slate-500 max-h-32 overflow-y-auto"></div>
                            </div>
                        </div>

                        {{-- FOOTER --}}
                        <div class="px-6 py-4 flex flex-col-reverse sm:flex-row items-center justify-between gap-3"
                            style="border-top: 1px solid #f1f5f9; background: #fafbfc;">

                            <p class="text-[11px] text-slate-400">
                                <span class="text-red-400">*</span> Campos obligatorios
                            </p>

                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <a href="{{ request('redirect') ?? route($extend['controller'] . '.list') }}"
                                    class="flex-1 sm:flex-none h-9 px-5 flex items-center justify-center gap-1.5 text-xs font-normal text-slate-600 rounded-lg transition-all bg-slate-200 hover:bg-slate-300 active:scale-95">
                                    <span class="material-symbols-outlined text-[15px]">chevron_left</span>
                                    Cancelar
                                </a>

                                <button type="button" id="btnSubmitMassive"
                                    class="flex-1 sm:flex-none h-9 px-6 flex items-center justify-center gap-1.5 text-white text-xs font-normal rounded-lg transition-all duration-200 active:scale-95"
                                    style="background: rgb(0,176,202); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                                    onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; this.style.color='white';"
                                    onmouseout="this.style.background='rgb(0,176,202)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; this.style.color='white';">
                                    <span id="btnSubmitMassiveText">Inscribir a todos</span>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            @endunless

        </div>
    </div>

    <script>
        const controller = "{{ $extend['controller'] }}";
        const recordId = "{{ $enrollment->codstudent ?? '' }}";
        const totalRecordsOld = {{ $extend['totalRecord'] }};
        const totalRecords = {{ $extend['totalRecord'] }};

        var selectedCourses = @json($selectedCourses ?? []);
        var allCourses = @json($coursesJson);
    </script>
@endsection
