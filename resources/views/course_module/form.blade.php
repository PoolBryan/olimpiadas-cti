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
                {{ $course ? 'Editar módulos — ' . $course->name : 'Nuevo' }}
            </span>
        </div>
    </div>
@endsection

@section('content')
    <div class="px-2 md:px-7 py-0">

        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>

        <div class="px-4 lg:px-8 py-6 max-w-3xl mx-auto">

            <form id="mainForm" novalidate>
                @csrf
                <input type="hidden" id="recordId" value="{{ $course?->codcourse ?? '' }}">

                <div class="flex flex-col gap-4">

                    {{-- CARD: SELECTOR DE CURSO --}}
                    <div class="bg-white rounded-lg" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                        <div class="p-5">
                            <div class="space-y-1.5">
                                <label for="courseSelect" class="flex items-center gap-1 text-xs text-slate-500">
                                    Curso <span class="text-red-400">*</span>
                                </label>
                                <select id="courseSelect" name="codcourse"
                                    class="tom-select w-full h-10 px-0 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 appearance-none"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                    onfocus="this.style.background='white'; this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.08)';"
                                    onblur="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                    <option value="">Seleccione un curso...</option>
                                    @foreach ($courses as $c)
                                        <option value="{{ $c->codcourse }}"
                                            {{ $course?->codcourse == $c->codcourse ? 'selected' : '' }}>
                                            {{ $c->code }} — {{ $c->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error-message hidden text-[11px] font-medium text-red-500" data-error-for="codcourse"></span>
                            </div>
                        </div>
                    </div>

                    {{-- CARD: TABLA DE MÓDULOS --}}
                    <div id="modulesCard" class="bg-white rounded-lg" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                        {{-- Estado vacío (sin curso seleccionado) --}}
                        <div id="moduleEmptyState" class="{{ $course ? 'hidden' : 'flex' }} flex-col items-center justify-center py-14 px-6 text-center">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center mb-3"
                                style="background: rgba(0,176,202,0.08);">
                                <span class="material-symbols-outlined text-[20px]" style="color: rgb(0,176,202);">view_module</span>
                            </div>
                            <p class="text-sm font-semibold text-slate-500">Selecciona un curso</p>
                            <p class="text-xs text-slate-400 mt-1">Los módulos aparecerán aquí para que puedas editarlos</p>
                        </div>

                        {{-- Spinner de carga --}}
                        <div id="modulesLoading" class="hidden flex flex-col items-center justify-center py-10 gap-2">
                            <div class="relative w-7 h-7">
                                <div class="absolute inset-0 rounded-full border-2" style="border-color: rgba(0,176,202,0.1);"></div>
                                <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin"
                                    style="border-top-color: rgb(0,176,202);"></div>
                            </div>
                            <p class="text-[11px] font-medium text-slate-400">Cargando módulos...</p>
                        </div>

                        {{-- Tabla de módulos --}}
                        <div id="modulesTableWrap" class="{{ $course ? '' : 'hidden' }}">

                            {{-- Header de la tabla --}}
                            <div class="px-5 py-3 flex items-center justify-between"
                                style="border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
                                <p class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-400">Módulos del curso</p>
                                <span id="moduleCount" class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                    style="background: rgba(0,176,202,0.1); color: rgb(0,140,165);">
                                    {{ $modules->count() }} módulos
                                </span>
                            </div>

                            {{-- Tabla --}}
                            <div class="overflow-x-auto">
                                <table class="w-full text-left" style="min-width: 460px;">
                                    <thead>
                                        <tr style="background: #f8fafc; border-bottom: 1px solid #e8edf2;">
                                            <th class="px-4 py-2.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 w-8">#</th>
                                            <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Nombre del módulo</th>
                                            <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center w-20">Orden</th>
                                            <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center w-28">Estado</th>
                                            <th class="px-3 py-2.5 w-10"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="modulesBody">
                                        @foreach ($modules as $i => $mod)
                                            <tr class="module-row" data-index="{{ $i }}"
                                                style="border-bottom: 1px solid #f1f5f9;">
                                                <td class="px-4 py-2 text-xs text-slate-400 font-medium">{{ $i + 1 }}</td>
                                                <td class="px-3 py-2">
                                                    <input type="hidden"
                                                        name="modules[{{ $i }}][codcourse_module]"
                                                        value="{{ $mod->codcourse_module }}">
                                                    <input type="text"
                                                        name="modules[{{ $i }}][name]"
                                                        value="{{ $mod->name }}"
                                                        placeholder="Nombre del módulo"
                                                        maxlength="100"
                                                        class="w-full h-9 px-3 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                                        style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                                        onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.08)';"
                                                        onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                                    <span class="error-message hidden text-[11px] font-medium text-red-500"
                                                        data-error-for="modules.{{ $i }}.name"></span>
                                                </td>
                                                <td class="px-3 py-2">
                                                    <input type="number"
                                                        name="modules[{{ $i }}][order]"
                                                        value="{{ $mod->order }}"
                                                        min="1" max="99"
                                                        class="w-full h-9 px-2 text-sm text-center text-slate-700 rounded-md outline-none transition-all duration-200"
                                                        style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                                        onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.08)';"
                                                        onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                                </td>
                                                <td class="px-3 py-2">
                                                    <select name="modules[{{ $i }}][status]"
                                                        class="w-full h-9 px-2 text-xs text-slate-700 rounded-md outline-none cursor-pointer transition-all"
                                                        style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                                        onfocus="this.style.borderColor='rgba(0,176,202,0.5)';"
                                                        onblur="this.style.borderColor='#e2e8f0';">
                                                        <option value="A" {{ $mod->status === 'A' ? 'selected' : '' }}>Activo</option>
                                                        <option value="I" {{ $mod->status === 'I' ? 'selected' : '' }}>Inactivo</option>
                                                    </select>
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <button type="button"
                                                        class="btn-remove-row w-7 h-7 rounded-md flex items-center justify-center mx-auto transition-all"
                                                        style="color: #cbd5e1; border: 1px solid #e2e8f0;"
                                                        onmouseover="this.style.color='rgb(220,50,50)'; this.style.borderColor='rgba(220,50,50,0.3)'; this.style.background='rgba(220,50,50,0.04)';"
                                                        onmouseout="this.style.color='#cbd5e1'; this.style.borderColor='#e2e8f0'; this.style.background='';">
                                                        <span class="material-symbols-outlined text-[14px]">delete</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            {{-- Botón agregar fila --}}
                            <div class="px-4 py-3" style="border-top: 1px solid #f1f5f9;">
                                <button type="button" id="btnAddRow"
                                    class="flex items-center gap-1.5 text-xs font-medium transition-all px-3 py-1.5 rounded-md"
                                    style="color: rgb(0,140,165); border: 1px dashed rgba(0,176,202,0.4); background: rgba(0,176,202,0.04);"
                                    onmouseover="this.style.background='rgba(0,176,202,0.09)'; this.style.borderColor='rgba(0,176,202,0.6)';"
                                    onmouseout="this.style.background='rgba(0,176,202,0.04)'; this.style.borderColor='rgba(0,176,202,0.4)';">
                                    <span class="material-symbols-outlined text-[15px]">add</span>
                                    Agregar módulo
                                </button>
                            </div>

                        </div>

                        {{-- FOOTER --}}
                        <div class="px-5 py-4 flex flex-col-reverse sm:flex-row items-center justify-between gap-3"
                            style="border-top: 1px solid #f1f5f9; background: #fafbfc;">

                            <p class="text-[11px] text-slate-400">
                                <span class="text-red-400">*</span> Campos obligatorios
                            </p>

                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <a href="{{ route($extend['controller'] . '.list') }}"
                                    class="flex-1 sm:flex-none h-9 px-5 flex items-center justify-center gap-1.5 text-xs font-normal text-slate-600 rounded-lg transition-all bg-slate-200 hover:bg-slate-300 active:scale-95">
                                    <span class="material-symbols-outlined text-[15px]">chevron_left</span>
                                    Cancelar
                                </a>
                                <button type="submit" id="btnSubmit"
                                    class="flex-1 sm:flex-none h-9 px-6 flex items-center justify-center gap-1.5 text-white text-xs font-normal rounded-lg transition-all duration-200 active:scale-95"
                                    style="background: rgb(0,176,202); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                                    onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; this.style.color='white';"
                                    onmouseout="this.style.background='rgb(0,176,202)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; this.style.color='white';">
                                    <span id="btnSubmitText">Guardar módulos</span>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const controller      = "{{ $extend['controller'] }}";
        const recordId        = "{{ $course?->codcourse ?? '' }}";
        const totalRecordsOld = {{ $extend['totalRecord'] }};
        const totalRecords    = {{ $extend['totalRecord'] }};
    </script>
@endsection
