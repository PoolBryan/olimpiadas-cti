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
                    {{ isset($school) ? 'Editar' : 'Nuevo' }}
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
        <div class="px-6 lg:px-10 py-8 max-w-5xl mx-auto">
            <form id="mainForm" class="space-y-4" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" id="recordId" value="{{ $school->codschool ?? '' }}">
                <input type="hidden" name="redirect" value="{{ $redirect }}">
                <input type="hidden" id="codgender" name="codgender" value="{{ $school->codgender ?? '' }}">

                {{-- CARD: INFORMACIÓN DE IDENTIDAD --}}
                <div class="bg-white rounded-lg overflow-hidden"
                    style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                    <div class="px-6 py-3" style="border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em]" style="color: #94a3b8;">
                            Información de Identidad
                        </p>
                    </div>

                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-6">

                            {{-- Foto --}}
                            <div class="md:col-span-3 flex flex-col items-center gap-4 pb-6 md:pb-0 md:pr-6 border-b md:border-b-0 md:border-r"
                                style="border-color: #f1f5f9;">

                                <div id="photoPreview"
                                    class="w-36 h-36 overflow-hidden rounded-xl flex items-center justify-center"
                                    style="background: #f8fafc; border: 2px dashed #e2e8f0;">
                                    @if (isset($school) && $school->logo_url)
                                        <img src="{{ $school->logo_url }}" alt="Foto"
                                            class="w-full h-full object-cover">
                                    @else
                                        <div class="flex flex-col items-center justify-center p-4 text-center">
                                            <span class="material-symbols-outlined text-[40px] mb-1"
                                                style="color: #cbd5e1;">account_circle</span>
                                            <p class="text-[9px] font-bold uppercase tracking-tight"
                                                style="color: #94a3b8;">Sin Logo</p>
                                        </div>
                                    @endif
                                </div>

                                <label for="logo"
                                    class="w-full cursor-pointer h-9 px-4 flex items-center justify-center gap-1.5 text-white text-xs font-medium rounded-lg transition-all duration-200 active:scale-95"
                                    style="background: rgb(20,80,200); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                                    onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)';"
                                    onmouseout="this.style.background='rgb(20,80,200)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)';">
                                    <span class="material-symbols-outlined text-[15px]">photo_camera</span>
                                    <input type="file" id="logo" name="logo" accept="image/*" class="hidden">
                                </label>
                                <p class="text-[9px] font-medium uppercase tracking-wide" style="color: #94a3b8;">JPG, PNG ·
                                    Máx. 2MB</p>
                            </div>

                            {{-- Campos identidad --}}
                            <div class="md:col-span-9 space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-1 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="name" class="flex items-center gap-1 text-xs text-slate-500">
                                            Nombre de I.E <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="name" name="name"
                                            value="{{ $school->name ?? '' }}" placeholder="Luis Daniel"
                                            class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                            style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                        <span class="error-message hidden text-[11px] font-medium text-red-500"
                                            data-error-for="name"></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="director" class="flex items-center gap-1 text-xs text-slate-500">
                                            Director(a) <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="director" name="director"
                                            value="{{ $school->director ?? '' }}" placeholder="Linares"
                                            class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                            style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                        <span class="error-message hidden text-[11px] font-medium text-red-500"
                                            data-error-for="director"></span>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label for="sudirector" class="flex items-center gap-1 text-xs text-slate-500">
                                            Sudirector(a) <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="sudirector" name="sudirector"
                                            value="{{ $school->sudirector ?? '' }}" placeholder="Casternoque"
                                            class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                            style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                        <span class="error-message hidden text-[11px] font-medium text-red-500"
                                            data-error-for="sudirector"></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-1 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="web_api" class="flex items-center gap-1 text-xs text-slate-500">
                                           Web API <span class="text-red-400">*</span>
                                        </label>
                                        <input type="text" id="web_api" name="web_api"
                                            value="{{ $school->web_api ?? '' }}" placeholder="Luis Daniel"
                                            class="w-full h-10 px-3.5 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                            style="background: #f8fafc; border: 1px solid #e2e8f0;"
                                            onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(20,80,200,0.08)';"
                                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                                        <span class="error-message hidden text-[11px] font-medium text-red-500"
                                            data-error-for="web_api"></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-1 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="description" class="flex items-center gap-1 text-xs text-slate-500">
                                            Descripción <span class="text-red-400">*</span>
                                        </label>
                                        <textarea class="w-full p-3.5 border text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                                            name="description" id="description"></textarea>
                                        <span class="error-message hidden text-[11px] font-medium text-red-500"
                                            data-error-for="description"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CARD: DATOS DE CONTACTO --}}
                <div class="bg-white rounded-lg overflow-hidden"
                    style="border: 1px solid #e8edf2; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                    <div class="px-6 py-4 flex flex-col-reverse sm:flex-row items-center justify-between gap-3"
                        style="border-top: 1px solid #f1f5f9; background: #fafbfc;">

                        <p class="text-[11px] text-slate-400">
                            <span class="text-red-400">*</span> Campos obligatorios
                        </p>

                        <div class="flex items-center gap-2 w-full sm:w-auto">

                            {{-- Cancelar --}}
                            <a href="{{ request('redirect') ?? route($extend['controller'] . '.list') }}"
                                class="flex-1 sm:flex-none h-9 px-5 flex items-center justify-center gap-1.5 text-xs font-normal text-slate-600 rounded-lg transition-all bg-slate-200 hover:bg-slate-300 active:scale-95">
                                <span class="material-symbols-outlined text-[15px]">chevron_left</span>
                                Cancelar
                            </a>

                            {{-- Guardar --}}
                            <button type="submit" id="btnSubmit"
                                class="flex-1 sm:flex-none h-9 px-6 flex items-center justify-center gap-1.5 text-white text-xs font-normal rounded-lg transition-all duration-200 active:scale-95"
                                style="background: rgb(0,176,202); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
                                onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; this.style.color='white';"
                                onmouseout="this.style.background='rgb(0,176,202)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; this.style.color='white';">
                                <span id="btnSubmitText">{{ isset($school) ? 'Actualizar' : 'Guardar' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const controller = "{{ $extend['controller'] }}";
        const recordId = "{{ $school->codschool ?? '' }}";
        const totalRecordsOld = {{ $extend['totalRecord'] }};
        const totalRecords = {{ $extend['totalRecord'] }};
    </script>

@endsection
