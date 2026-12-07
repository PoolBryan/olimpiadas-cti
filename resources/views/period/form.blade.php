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
                    {{ isset($period) ? 'Editar' : 'Nuevo' }}
                </span>
            </div>
        </div>
    </div>
@endsection
@section('content')
    <div class="px-2 md:px-7 py-0">

        {{-- ALERT CONTAINER --}}
        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>
        {{-- CONTENIDO --}}
        <div class="px-6 lg:px-10 py-6 max-w-3xl mx-auto">

            <form id="mainForm" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" id="recordId" value="{{ $period->codperiod ?? '' }}">

                {{-- INFO --}}
                <div class="flex items-start gap-2 px-3 py-2 rounded-md text-[11px] text-blue-700 mb-2"
                    style="background: rgba(20,80,200,0.06); border: 1px solid rgba(20,80,200,0.15);">
                    <span class="material-symbols-outlined text-[14px] mt-0.5 flex-shrink-0"
                        style="color: rgb(20,80,200);">info</span>
                    <span>Solo puede existir <strong>un período activo</strong> a la vez. Al activar este,
                        los demás se desactivarán automáticamente.</span>
                </div>

                <div class="bg-white rounded-lg" style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                    {{-- CAMPOS --}}
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <!-- Nombre -->
                            <div class="space-y-1.5">
                                <label for="name" class="flex items-center gap-1 text-xs text-slate-500">
                                    Nombre <span class="text-red-400">*</span>
                                </label>
                                <input type="text" id="name" name="name" value="{{ $period->name ?? '' }}"
                                    placeholder="Período 2025-I"
                                    class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200 placeholder:text-slate-300"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                    onfocus="this.style.background='white'; this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                    onblur="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="name"></span>
                            </div>


                            <!-- Estado (switch) -->
                            <div class="space-y-1.5">
                                <label class="flex items-center gap-1 text-xs text-slate-500">
                                    Estado <span class="text-red-400">*</span>
                                </label>

                                <div class="flex items-center gap-3 h-10">
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="relative inline-flex items-center cursor-pointer select-none">
                                        <input type="checkbox" id="is_active" name="is_active" value="1"
                                            class="sr-only peer"
                                            {{ isset($period) && $period->is_active ? 'checked' : '' }}>
                                        <div
                                            class="w-11 h-6 rounded-full transition-all duration-200 peer-checked:bg-blue-600 bg-slate-200
                        after:content-[''] after:absolute after:top-0.5 after:left-0.5
                        after:bg-white after:rounded-full after:h-5 after:w-5
                        after:transition-all after:duration-200
                        peer-checked:after:translate-x-5">
                                        </div>
                                    </label>
                                    <span id="is_active_label" class="text-sm font-medium text-slate-600">
                                        {{ isset($period) && $period->is_active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </div>
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="is_active"></span>
                            </div>

                            <!-- Fecha inicio -->
                            <div class="space-y-1.5">
                                <label for="start_date" class="flex items-center gap-1 text-xs text-slate-500">
                                    Fecha inicio <span class="text-red-400">*</span>
                                </label>
                                <input type="date" id="start_date" name="start_date"
                                    value="{{ $period->start_date ?? '' }}"
                                    class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                    onfocus="this.style.background='white'; this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                    onblur="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="start_date"></span>
                            </div>

                            <!-- Fecha fin -->
                            <div class="space-y-1.5">
                                <label for="end_date" class="flex items-center gap-1 text-xs text-slate-500">
                                    Fecha fin <span class="text-red-400">*</span>
                                </label>
                                <input type="date" id="end_date" name="end_date" value="{{ $period->end_date ?? '' }}"
                                    class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                    onfocus="this.style.background='white'; this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                    onblur="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                <span class="error-message hidden text-[11px] font-medium text-red-500"
                                    data-error-for="end_date"></span>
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
                                    {{ isset($period) ? 'Actualizar' : 'Guardar' }}
                                </span>
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <script>
        const controller = "{{ $extend['controller'] }}";
        const recordId = "{{ $period->codperiod ?? '' }}";
        const totalRecordsOld = {{ $extend['totalRecord'] }};
        const totalRecords = {{ $extend['totalRecord'] }};

        // Etiqueta dinámica del switch
        document.getElementById('is_active').addEventListener('change', function() {
            document.getElementById('is_active_label').textContent = this.checked ? 'Activo' : 'Inactivo';
        });
    </script>
@endsection
