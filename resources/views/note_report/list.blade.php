@extends('layouts.app')

@section('title', (env('APP_NAME') ?? 'SCA') . ' - ' . $extend['title'])

@section('content')

    <div class="px-6 lg:px-10 py-6">

        <div id="alertContainer" class="fixed top-16 right-1 md:right-5 z-[100] w-full max-w-sm pointer-events-none"></div>

        {{-- TÍTULO + EXPORTAR --}}
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <h1 class="text-xl font-bold text-slate-800 leading-none">{{ $extend['title'] }}</h1>
                <p class="text-sm text-gray-500 font-normal">Consulta y exporta reportes de notas por curso.</p>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                <a id="btn-export-pdf"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm rounded-lg transition-all active:scale-95 cursor-pointer"
                    style="background:rgba(220,50,50,0.12); color:rgb(220,50,50); border:1px solid rgba(220,50,50,0.25);"
                    onmouseover="this.style.background='rgb(220,50,50)'; this.style.color='white';"
                    onmouseout="this.style.background='rgba(220,50,50,0.12)'; this.style.color='rgb(220,50,50)';">
                    <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                    <span class="whitespace-nowrap">PDF</span>
                </a>
                <a id="btn-export-excel"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm rounded-lg transition-all active:scale-95 cursor-pointer"
                    style="background:rgba(34,197,94,0.12); color:rgb(22,163,74); border:1px solid rgba(34,197,94,0.25);"
                    onmouseover="this.style.background='rgb(22,163,74)'; this.style.color='white';"
                    onmouseout="this.style.background='rgba(34,197,94,0.12)'; this.style.color='rgb(22,163,74)';">
                    <span class="material-symbols-outlined text-[16px]">table_view</span>
                    <span class="whitespace-nowrap">Excel</span>
                </a>
            </div>
        </div>

        {{-- TOOLBAR --}}
        <div class="bg-white mb-0" style="border:1px solid #e8edf2; border-bottom:none; border-radius:8px 8px 0 0;">
            <div class="px-4 py-2.5 flex items-center gap-2 flex-wrap" style="border-bottom:1px solid #f1f5f9;">

                <div class="flex items-center gap-2 px-3 h-10 rounded-md flex-1 min-w-[160px] max-w-xs"
                    style="background:#f4f6f8; border:1px solid #e2e8f0;">
                    <span class="material-symbols-outlined text-[16px] flex-shrink-0" id="searchIcon" style="color:#94a3b8;">search</span>
                    <input type="text" id="searchInput" placeholder="Buscar por nombre o DNI..."
                        class="flex-1 text-sm text-slate-700 placeholder:text-slate-300 outline-none bg-transparent min-w-0"
                        onfocus="this.parentElement.style.borderColor='rgba(0,176,202,0.5)'; document.getElementById('searchIcon').style.color='rgb(20,80,200)';"
                        onblur="this.parentElement.style.borderColor='#e2e8f0'; document.getElementById('searchIcon').style.color='#94a3b8';">
                    <button id="btnClearSearch" class="hidden flex-shrink-0" style="color: #94a3b8;"
                        onmouseover="this.style.color='rgb(220,50,50)';" onmouseout="this.style.color='#94a3b8';">
                        <span class="material-symbols-outlined text-[15px]">close</span>
                    </button>
                </div>

                <div class="w-full sm:w-64 flex-shrink-0">
                    <select id="filterCourse" class="tom-select">
                        <option value="">Todos los cursos</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->codcourse }}">{{ $course->code }} — {{ $course->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex-1 hidden sm:block"></div>
                <p class="text-xs font-medium hidden sm:block flex-shrink-0" style="color:#94a3b8;">
                    <span class="font-black text-slate-600" id="totalRecord">{{ $extend['totalRecord'] }}</span> registros
                </p>
            </div>
        </div>

        {{-- TABLA --}}
        <div id="tableContainer" class="bg-white overflow-hidden relative"
            style="border:1px solid #e8edf2; border-radius:0 0 8px 8px;">

            <div id="loadingSpinner" class="hidden absolute inset-0 z-20 flex flex-col items-center justify-center gap-3"
                style="background:rgba(255,255,255,0.95);">
                <div class="relative w-8 h-8">
                    <div class="absolute inset-0 rounded-full border-2" style="border-color:rgba(0,176,202,0.1);"></div>
                    <div class="absolute inset-0 rounded-full border-2 border-transparent animate-spin" style="border-top-color:rgb(0,176,202);"></div>
                </div>
                <p class="text-[10px] font-black uppercase tracking-[0.2em] animate-pulse" style="color:rgba(0,176,202,0.6);">Sincronizando...</p>
            </div>

            <div class="overflow-x-auto">
                <table id="recordContainer" class="hidden md:table w-full text-left min-w-[700px]">
                    <thead>
                        <tr style="border-bottom:1px solid #e8edf2; background:#f8fafc;">
                            <th class="px-5 py-3 text-xs font-semibold text-gray-500">DNI</th>
                            <th class="px-5 py-3 text-xs font-semibold text-gray-500">Apellidos y Nombres</th>
                            <th class="px-5 py-3 text-xs font-semibold text-gray-500">Curso</th>
                            <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Módulo</th>
                            <th class="px-5 py-3 text-xs font-semibold text-gray-500 text-center">Nota</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody" class="bg-white divide-y"></tbody>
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

            <div id="pagination" class="px-5 py-3 bg-slate-50/50" style="border-top:1px solid #e8edf2;"></div>
        </div>

    </div>

    <script>
        var controller      = "{{ $extend['controller'] }}";
        var totalRecordsOld = {{ $extend['totalRecord'] }};
        var totalRecords    = {{ $extend['totalRecord'] }};
        var keyword         = null;
    </script>

@endsection
