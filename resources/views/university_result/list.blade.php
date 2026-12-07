@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - ' . $extend['title'])

@section('content')

    <div class="">
        <div class="px-6 lg:px-10 py-6">

            {{-- ALERT CONTAINER --}}
            <div id="alertContainer" class="fixed top-16 right-1 md:right-5 z-[100] w-full max-w-sm pointer-events-none">
            </div>

            {{-- TÍTULO + ACCIONES --}}
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">

                    <div class="space-y-1.5">
                        <h1 class="text-xl font-bold text-slate-800 leading-none">
                            {{ $extend['title'] }}
                        </h1>
                        <p class="text-sm text-gray-500 mt-0.5 font-normal">
                            Resultados de olimpiadas universitarias por carrera y ciclo.
                        </p>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        <div class="relative">
                            <button type="button" id="btnToggleExport"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-white text-sm rounded-lg transition-all duration-200 active:scale-95"
                                style="background: rgb(71,85,105); box-shadow: 0 2px 8px rgba(71,85,105,0.3);"
                                onmouseover="this.style.background='rgb(51,65,85)';"
                                onmouseout="this.style.background='rgb(71,85,105)';">
                                <span class="material-symbols-outlined text-[16px]">summarize</span>
                                <span class="whitespace-nowrap">Exportar</span>
                                <span class="material-symbols-outlined text-[16px] action-dropdown-chevron transition-transform">expand_more</span>
                            </button>
                            <div id="menuExport"
                                class="action-dropdown-menu hidden absolute right-0 mt-2 w-40 bg-white rounded-lg overflow-hidden z-30"
                                style="border: 1px solid #e8edf2; box-shadow: 0 8px 24px rgba(0,0,0,0.12);">
                                <a id="btn-export-pdf"
                                    class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 cursor-pointer transition-colors"
                                    onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';">
                                    <span class="material-symbols-outlined text-[16px]" style="color: rgb(220,50,50);">picture_as_pdf</span>
                                    PDF
                                </a>
                                <a id="btn-export-excel"
                                    class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 cursor-pointer transition-colors"
                                    onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';">
                                    <span class="material-symbols-outlined text-[16px]" style="color: rgb(22,163,74);">table_view</span>
                                    Excel
                                </a>
                                <a id="btn-export-scholarships-excel"
                                    class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 cursor-pointer transition-colors"
                                    onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';"
                                    title="Solo celular, nombre y beneficio de ganadores de beca">
                                    <span class="material-symbols-outlined text-[16px]" style="color: rgb(20,80,200);">school</span>
                                    Excel (solo becas)
                                </a>
                            </div>
                        </div>

                        <x-btn-add href="{{ route($extend['controller'] . '.form') }}" label="Cargar Resultados" />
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
                        <input type="text" id="searchInput" placeholder="Buscar por nombre o DNI..."
                            class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                            onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)'; document.getElementById('searchIcon').style.color='rgb(0,176,202)';"
                            onblur="this.parentElement.style.borderColor='#e2e8f0'; document.getElementById('searchIcon').style.color='#94a3b8';">
                        <button id="btnClearSearch" class="hidden flex-shrink-0" style="color: #94a3b8;"
                            onmouseover="this.style.color='rgb(220,50,50)';" onmouseout="this.style.color='#94a3b8';">
                            <span class="material-symbols-outlined text-sm">close</span>
                        </button>
                    </div>

                    <div class="w-full sm:w-56 flex-shrink-0">
                        <select id="filterOlympic" data-placeholder="Todas las olimpiadas" class="tom-select">
                            <option value="">Todas las olimpiadas</option>
                            @foreach ($olympics as $olympic)
                                <option value="{{ $olympic->codolympic }}">{{ $olympic->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-56 flex-shrink-0">
                        <select id="filterCareer" data-placeholder="Todas las carreras" class="tom-select">
                            <option value="">Todas las carreras</option>
                            @foreach ($careers as $career)
                                <option value="{{ $career->codcareer }}">{{ $career->name_large }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-48 flex-shrink-0">
                        <select id="filterCycle" data-placeholder="Todos los ciclos" class="tom-select">
                            <option value="">Todos los ciclos</option>
                            @foreach ($cycles as $cycle)
                                <option value="{{ $cycle->codcycle }}">{{ $cycle->name_large }}</option>
                            @endforeach
                        </select>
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
                    <table id="recordContainer" class="hidden md:table w-full text-left min-w-[760px]">
                        <thead>
                            <tr style="border-bottom: 1px solid #e8edf2; background: #f8fafc;">
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center w-16">Pos.</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Documento</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Nombre completo</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Carrera</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500">Ciclo</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Puntaje</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Beca</th>
                                <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center w-20">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="bg-white divide-y" style="divide-color: #f1f5f9;"></tbody>
                    </table>
                </div>

                <div id="cardContainer" class="md:hidden divide-y bg-white"></div>

                <div id="noResults" class="hidden flex-col items-center justify-center py-16 px-6 text-center">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center mb-3 bg-slate-100">
                        <span class="material-symbols-outlined text-[20px] text-slate-400">search_off</span>
                    </div>
                    <p class="text-sm font-black text-slate-600 mb-0.5">Sin coincidencias</p>
                    <p class="text-xs text-slate-400">Intenta con otro término o filtro</p>
                </div>

                <div id="pagination" class="px-5 py-3 bg-slate-50/50" style="border-top: 1px solid #e8edf2;"></div>
            </div>

        </div>
    </div>

    {{-- MODAL ELIMINAR --}}
    <div id="deleteModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center px-4 transition-all duration-300"
        style="background: rgba(0,20,40,0.4); backdrop-filter: blur(4px);">
        <div class="modal-content scale-95 opacity-0 w-full max-w-[340px] bg-white rounded-xl overflow-hidden transition-all duration-300"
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
                    ¿Estás seguro de que deseas eliminar este resultado <strong
                        class="text-slate-700">permanentemente</strong>?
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

    {{-- MODAL ENVIAR CORREO DE GANADOR --}}
    <div id="sendEmailModal"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center px-4 transition-all duration-300"
        style="background: rgba(0,20,40,0.4); backdrop-filter: blur(4px);">
        <div class="modal-content scale-95 opacity-0 w-full max-w-[380px] bg-white rounded-xl overflow-hidden transition-all duration-300"
            style="border: 1px solid #e8edf2; box-shadow: 0 20px 40px rgba(0,0,0,0.12);">

            <div class="px-5 py-4 flex items-center gap-3" style="border-bottom: 1px solid #f1f5f9;">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                    style="background: rgba(20,80,200,0.08);">
                    <span class="material-symbols-outlined text-[17px]" style="color: rgb(20,80,200);">mail</span>
                </div>
                <div>
                    <p class="text-sm font-black text-slate-800 leading-none">¿Enviar correo de ganador?</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Se enviará una plantilla indicando que ganó</p>
                </div>
            </div>

            <div class="px-5 py-4">
                <p class="text-sm text-slate-500 leading-relaxed mb-3">
                    <span id="sendEmailStudentName" class="font-semibold text-slate-700"></span>
                    con <span id="sendEmailScholarship" class="font-semibold"></span> recibirá un correo a:
                </p>
                <div id="sendEmailAddressBox" class="px-3 py-2.5 rounded-lg text-sm font-semibold text-center"
                    style="background: #f4f6f8; border: 1px solid #e2e8f0; color: rgb(20,80,200);">
                </div>
                <p id="sendEmailNoAddressWarning" class="hidden text-[11px] text-red-500 mt-2">
                    Este estudiante no tiene un correo registrado, no se puede enviar.
                </p>
            </div>

            <div class="px-5 pb-4 flex gap-2">
                <button id="btnCancelSendEmail"
                    class="flex-1 h-9 rounded-lg text-xs font-bold text-slate-600 transition-all active:scale-95 bg-slate-100 hover:bg-slate-200">
                    Cancelar
                </button>
                <button id="btnConfirmSendEmail"
                    class="flex-1 h-9 rounded-lg text-white text-xs font-bold transition-all active:scale-95"
                    style="background: rgb(20,80,200);" onmouseover="this.style.background='rgb(0,60,170)';"
                    onmouseout="this.style.background='rgb(20,80,200)';">
                    <span id="btnConfirmSendEmailText">Enviar correo</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords = {{ $extend['totalRecord'] }};
        var countRecords = 0;
        var keyword = null;
    </script>

@endsection
