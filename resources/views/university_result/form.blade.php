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
            <span class="font-semibold text-slate-700">Cargar</span>
        </div>
    </div>
@endsection
@section('content')
    <div class="px-2 md:px-7 py-0">

        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>

        <div class="px-6 lg:px-10 py-6 w-full">

            {{-- Select oculto requerido por el plugin de búsqueda por documento (siempre DNI aquí) --}}
            <select id="_dummy_type_select" class="hidden">
                <option value="" data-td="DNI" selected>DNI</option>
            </select>

            @if ($olympics->isEmpty())
                <div class="flex items-start gap-2 px-4 py-3 rounded-md text-sm text-amber-700 mb-4"
                    style="background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.25);">
                    <span class="material-symbols-outlined text-[18px] mt-0.5 flex-shrink-0" style="color: rgb(180,115,0);">warning</span>
                    <span>No hay ninguna olimpiada <strong>universitaria</strong> en el período activo. Crea una desde
                        <a href="{{ route('olympic.form') }}" class="underline font-semibold">Olimpiadas</a> primero.</span>
                </div>
            @endif

            <div class="bg-white rounded-lg mb-4" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

                        <div class="space-y-1.5">
                            <label for="codolympic" class="flex items-center gap-1 text-xs text-slate-500">
                                Olimpiada <span class="text-red-400">*</span>
                            </label>
                            <select id="codolympic" class="tom-select w-full">
                                <option value="">Seleccione...</option>
                                @foreach ($olympics as $olympic)
                                    <option value="{{ $olympic->codolympic }}">{{ $olympic->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label for="codcareer" class="flex items-center gap-1 text-xs text-slate-500">
                                Carrera <span class="text-red-400">*</span>
                            </label>
                            <select id="codcareer" class="tom-select w-full">
                                <option value="">Seleccione...</option>
                                @foreach ($careers as $career)
                                    <option value="{{ $career->codcareer }}">{{ $career->name_large }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label for="codcycle" class="flex items-center gap-1 text-xs text-slate-500">
                                Ciclo <span class="text-red-400">*</span>
                            </label>
                            <select id="codcycle" class="tom-select w-full">
                                <option value="">Seleccione...</option>
                                @foreach ($cycles as $cycle)
                                    <option value="{{ $cycle->codcycle }}">{{ $cycle->name_large }}</option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <button type="button" id="btnLoadContext"
                        class="mt-4 h-9 px-4 flex items-center justify-center gap-1.5 text-xs font-semibold rounded-lg transition-all active:scale-95"
                        style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                        <span class="material-symbols-outlined text-[16px]">download</span>
                        Cargar resultados existentes de este contexto
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-lg" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="px-6 py-4 flex items-center justify-between" style="border-bottom: 1px solid #f1f5f9;">
                    <p class="text-sm font-bold text-slate-700">Participantes</p>
                    <button type="button" id="btnAddRow"
                        class="h-8 px-3 flex items-center justify-center gap-1.5 text-xs font-semibold rounded-lg transition-all active:scale-95"
                        style="background: rgba(22,163,74,0.10); color: rgb(21,128,61);">
                        <span class="material-symbols-outlined text-[15px]">add</span>
                        Agregar fila
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[1040px]">
                        <thead>
                            <tr style="border-bottom: 1px solid #e8edf2; background: #f8fafc;">
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-52">DNI</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-56">Nombre completo</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-36">Celular</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-48">Correo</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-28">Puntaje</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-36">Beca</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-16 text-center" title="Marcar si el participante también participó en la Olimpiada Escolar">OE</th>
                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="rowsBody"></tbody>
                    </table>
                </div>

                <div id="rowsEmpty" class="text-center py-8 text-sm text-slate-400">
                    Sin filas. Haz clic en "Agregar fila" para comenzar.
                </div>

                <div class="px-6 py-4 flex flex-col-reverse sm:flex-row items-center justify-between gap-3"
                    style="border-top: 1px solid #f1f5f9; background: #fafbfc;">
                    <p class="text-[11px] text-slate-400">
                        Solo se guardan filas con nombre y puntaje completos.
                    </p>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <a href="{{ route('university_result.list') }}"
                            class="flex-1 sm:flex-none h-9 px-5 flex items-center justify-center gap-1.5 text-xs font-normal text-slate-600 rounded-lg transition-all bg-slate-200 hover:bg-slate-300 active:scale-95">
                            <span class="material-symbols-outlined text-[15px]">chevron_left</span>
                            Cancelar
                        </a>
                        <button type="button" id="btnSubmit"
                            class="flex-1 sm:flex-none h-9 px-6 flex items-center justify-center gap-1.5 text-white text-xs font-normal rounded-lg transition-all duration-200 active:scale-95"
                            style="background: rgb(0,176,202); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                            onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; this.style.color='white';"
                            onmouseout="this.style.background='rgb(0,176,202)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; this.style.color='white';">
                            <span id="btnSubmitText">Guardar resultados</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
