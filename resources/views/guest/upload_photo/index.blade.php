@extends('layouts.guest')

@section('title', (env('APP_NAME') ?? 'Olimpiadas Escolares') . ' - ' . $extend['title'])

@section('content')

    @php $serviceAvailable = (bool) config('app.guest_photo_upload'); @endphp

    @if(!$serviceAvailable)
        <div class="min-h-screen flex flex-col items-center justify-center px-4"
            style="background: linear-gradient(135deg, #f0f9ff 0%, #e8f5e9 100%);">
            <div class="w-full max-w-sm text-center">
                <div class="flex flex-col items-center mb-6">
                    <div class="w-20 h-20 rounded-3xl flex items-center justify-center mb-4">
                        <img src="/img/logo_cti.png" class="w-full" alt="">
                    </div>
                </div>
                <div class="rounded-3xl overflow-hidden"
                    style="background: white; border: 1px solid #e2e8f0; box-shadow: 0 8px 40px rgba(0,0,0,0.10);">
                    <div class="px-6 py-8">
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4"
                            style="background: #fff7ed; border: 1.5px solid #fed7aa;">
                            <span class="material-symbols-outlined text-orange-400 text-[28px]">construction</span>
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 mb-2">Servicio no disponible</h2>
                        <p class="text-sm text-slate-500 leading-relaxed">
                            El servicio de actualización de fotos no se encuentra disponible en este momento.<br>
                            Por favor, intenta más tarde o contacta al administrador.
                        </p>
                    </div>
                    <div class="px-6 py-3 flex items-center justify-center gap-1.5"
                        style="background: #f8fafc; border-top: 1px solid #f1f5f9;">
                        <span class="material-symbols-outlined text-slate-300 text-[14px]">info</span>
                        <p class="text-[10px] text-slate-400">Olimpiadas CTI — Soporte técnico</p>
                    </div>
                </div>
            </div>
        </div>
    @else
    <div class="min-h-screen px-4 py-6 relative" style="background: linear-gradient(135deg, #f0f9ff 0%, #e8f5e9 100%);">

        {{-- ALERT CONTAINER --}}
        <div id="alertContainer" class="fixed top-4 right-3 z-[100] w-full pointer-events-none"
            style="max-width: min(340px, calc(100vw - 24px));"></div>

        {{-- ══════════════════════════════════════════════════════ --}}
        {{-- PANEL DE BÚSQUEDA — centrado vertical y horizontalmente --}}
        {{-- ══════════════════════════════════════════════════════ --}}
        <div id="searchPanel"
            class="fixed inset-0 flex flex-col items-center justify-center px-4 transition-all duration-500 z-10"
            style="pointer-events: auto;">

            <div class="w-full max-w-sm">

                {{-- Logo / ícono --}}
                <div class="flex flex-col items-center mb-8">
                    <div class="w-20 h-20 rounded-3xl flex items-center justify-center mb-4">
                        <img src="/img/logo_cti.png" class="w-full" alt="">
                    </div>
                    <h1 class="text-2xl font-bold text-slate-800 text-center">Actualizar foto</h1>
                    <p class="text-sm text-slate-500 text-center mt-1 leading-relaxed w-full">
                        Ingresa el DNI del estudiante para continuar
                    </p>
                </div>

                {{-- Card de búsqueda --}}
                <div class="rounded-3xl overflow-hidden"
                    style="background: white; border: 1px solid #e2e8f0; box-shadow: 0 8px 40px rgba(0,0,0,0.10);">

                    <div class="px-6 pt-6 pb-5">
                        <label for="identify_number"
                            class="text-[11px] font-semibold text-slate-400 uppercase tracking-widest block mb-2 text-center">
                            N° de Documento
                        </label>

                        <div class="relative mb-4">
                            <input type="number" inputmode="numeric" id="identify_number" name="identify_number"
                                maxlength="12" placeholder="75123456" autocomplete="off"
                                class="w-full text-center h-13 pl-4 pr-4 rounded-2xl text-base text-slate-800 outline-none transition-all duration-200"
                                style="height:52px; background: #f8fafc; border: 1.5px solid #e2e8f0; font-size: 16px;"
                                onfocus="this.style.background='white'; this.style.borderColor='rgb(0,176,202)'; this.style.boxShadow='0 0 0 4px rgba(0,176,202,0.10)';"
                                onblur="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                        </div>

                        <span class="error-message hidden text-[11px] font-medium text-red-500 block mb-3"
                            data-error-for="identify_number"></span>

                        <button type="button" id="btnSearch"
                            class="w-full h-12 flex items-center justify-center gap-2 text-white text-sm font-semibold rounded-2xl transition-all duration-200 active:scale-95"
                            style="background: linear-gradient(135deg, rgb(0,176,202), rgb(0,155,180)); box-shadow: 0 4px 16px rgba(0,176,202,0.4);"
                            onmouseover="this.style.background='linear-gradient(135deg, rgb(190,214,0), rgb(160,190,0))'; this.style.boxShadow='0 4px 16px rgba(190,214,0,0.4)';"
                            onmouseout="this.style.background='linear-gradient(135deg, rgb(0,176,202), rgb(0,155,180))'; this.style.boxShadow='0 4px 16px rgba(0,176,202,0.4)';">
                            <span class="material-symbols-outlined text-[20px]">search</span>
                            <span id="btnSearchText">Buscar estudiante</span>
                        </button>
                    </div>

                    {{-- Footer de la card --}}
                    <div class="px-6 py-3 flex items-center justify-center gap-1.5"
                        style="background: #f8fafc; border-top: 1px solid #f1f5f9;">
                        <span class="material-symbols-outlined text-slate-300 text-[14px]">lock</span>
                        <p class="text-[10px] text-slate-400">Solo para padres y apoderados autorizados</p>
                    </div>
                </div>

            </div>
        </div>

        {{-- ══════════════════════════════════════════ --}}
        {{-- RESULTADO DEL estudiante (oculto al inicio)    --}}
        {{-- ══════════════════════════════════════════ --}}
        <div id="studentPanel" class="hidden max-w-lg mx-auto pt-4">

            {{-- Botón volver / cancelar --}}
            <button type="button" id="btnBack"
                class="mb-4 flex items-center gap-1.5 text-xs font-medium text-slate-500 transition-all active:scale-95 hover:text-slate-800">
                <span class="material-symbols-outlined text-[18px]">arrow_back_ios</span>
                Buscar otro estudiante
            </button>

            <div class="rounded-2xl overflow-hidden"
                style="background: white; border: 1px solid #e2e8f0; box-shadow: 0 4px 24px rgba(0,0,0,0.07);">

                {{-- Header oscuro --}}
                <div class="px-5 py-4 flex items-center gap-3"
                    style="background: linear-gradient(90deg, #1e293b 0%, #334155 100%);">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                        style="background: rgba(255,255,255,0.15);">
                        <span class="material-symbols-outlined text-white text-[18px]">person</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-sm font-semibold leading-tight">Datos del estudiante</p>
                        <p class="text-[11px] leading-tight" style="color: rgba(255,255,255,0.6);">
                            Verifica que sea el estudiante correcto
                        </p>
                    </div>
                </div>

                <div class="p-5">

                    {{-- Perfil --}}
                    <div class="flex items-center gap-4 pb-4" style="border-bottom: 1px solid #f1f5f9;">
                        <div class="relative flex-shrink-0">
                            <img id="currentPhoto" src="" alt="Foto del estudiante"
                                class="w-20 h-20 rounded-2xl object-cover"
                                style="border: 3px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                            <span id="badgeHasPhoto"
                                class="hidden absolute -bottom-1.5 -right-1.5 text-[10px] font-bold text-white px-1.5 py-0.5 rounded-full shadow"
                                style="background: #22c55e;">✓</span>
                            <span id="badgeNoPhoto"
                                class="hidden absolute -bottom-1.5 -right-1.5 text-[10px] font-bold text-white px-1.5 py-0.5 rounded-full shadow"
                                style="background: #f59e0b;">!</span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p id="studentFullname" class="text-base font-bold text-slate-800 leading-tight truncate">—</p>
                            <p id="studentDocument" class="text-xs text-slate-400 mt-0.5">—</p>
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                <span id="studentCourse" class="text-[11px] font-medium px-2 py-0.5 rounded-full"
                                    style="background: rgba(0,176,202,0.1); color: rgb(0,140,165);">—</span>
                                <span id="studentPeriod" class="text-[11px] font-medium px-2 py-0.5 rounded-full"
                                    style="background: rgba(100,116,139,0.1); color: #475569;">—</span>
                            </div>
                        </div>
                    </div>

                    {{-- ─── CASO A: SIN FOTO ─── --}}
                    <div id="uploadSection" class="hidden pt-4">

                        <div class="flex items-start gap-2 px-3 py-2.5 rounded-xl mb-4"
                            style="background: #fffbeb; border: 1px solid #fde68a;">
                            <span
                                class="material-symbols-outlined text-amber-500 text-[16px] mt-0.5 flex-shrink-0">info</span>
                            <p class="text-[11px] text-amber-800 leading-relaxed">
                                La foto debe ser <strong>tipo fotocheck o pasaporte</strong>: fondo claro, rostro centrado y
                                visible. Una vez enviada no podrás modificarla.
                            </p>
                        </div>

                        <form id="uploadForm" enctype="multipart/form-data" novalidate>
                            @csrf
                            <input type="hidden" id="codperson" name="codperson" value="">
                            <input type="hidden" id="identify_number_confirm" name="identify_number" value="">

                            {{-- Layout: preview cuadrado a la izq + guía a la der --}}
                            <div class="flex gap-4 mb-3">

                                {{-- Preview cuadrado tipo pasaporte --}}
                                <div class="flex-shrink-0 flex flex-col items-center gap-2">
                                    <div id="previewContainer"
                                        class="relative overflow-hidden cursor-pointer transition-all duration-300 flex items-center justify-center"
                                        style="
                        width: 140px;
                        height: 168px; /* ratio 3.5:4.2 — proporción carnet/pasaporte */
                        border-radius: 10px;
                        border: 2px dashed #cbd5e1;
                        background: #f1f5f9;
                    "
                                        onclick="document.getElementById('photoInput').click()">
                                        {{-- Marco guía de rostro --}}
                                        <div id="previewPlaceholder"
                                            class="flex flex-col items-center gap-2 px-2 select-none">
                                            {{-- Silueta de cara estilizada --}}
                                            <svg viewBox="0 0 60 72" class="w-14 opacity-25" fill="none"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <ellipse cx="30" cy="24" rx="16" ry="18"
                                                    stroke="#0891b2" stroke-width="2" />
                                                <path d="M8 72c0-12.15 9.85-22 22-22s22 9.85 22 22" stroke="#0891b2"
                                                    stroke-width="2" stroke-linecap="round" />
                                            </svg>
                                            <p class="text-[10px] text-center text-slate-400 leading-tight">Toca
                                                para<br>agregar foto</p>
                                        </div>

                                        {{-- Imagen preview --}}
                                        <img id="previewImg" src="" alt=""
                                            class="hidden absolute inset-0 w-full h-full object-cover object-top">

                                        {{-- Overlay cambiar --}}
                                        <div id="previewOverlay"
                                            class="hidden absolute bottom-0 left-0 right-0 py-1.5 text-center"
                                            style="background: linear-gradient(0deg, rgba(0,0,0,0.6) 0%, transparent 100%);">
                                            <p class="text-white text-[10px]">Toca para cambiar</p>
                                        </div>

                                        {{-- Esquinas decorativas tipo visor de cámara --}}
                                        <div class="absolute top-1.5 left-1.5 w-4 h-4 pointer-events-none"
                                            style="border-top: 2px solid rgb(0,176,202); border-left: 2px solid rgb(0,176,202); border-radius: 2px 0 0 0;">
                                        </div>
                                        <div class="absolute top-1.5 right-1.5 w-4 h-4 pointer-events-none"
                                            style="border-top: 2px solid rgb(0,176,202); border-right: 2px solid rgb(0,176,202); border-radius: 0 2px 0 0;">
                                        </div>
                                        <div class="absolute bottom-1.5 left-1.5 w-4 h-4 pointer-events-none"
                                            style="border-bottom: 2px solid rgb(0,176,202); border-left: 2px solid rgb(0,176,202); border-radius: 0 0 0 2px;">
                                        </div>
                                        <div class="absolute bottom-1.5 right-1.5 w-4 h-4 pointer-events-none"
                                            style="border-bottom: 2px solid rgb(0,176,202); border-right: 2px solid rgb(0,176,202); border-radius: 0 0 2px 0;">
                                        </div>
                                    </div>

                                    {{-- <p class="text-[9px] text-slate-400 text-center" style="max-width: 140px;">
                                        JPEG · PNG · WEBP · Máx. 4MB
                                    </p> --}}
                                </div>

                                {{-- Guía de requisitos --}}
                                <div class="flex-1 flex flex-col justify-center gap-2">
                                    <p class="text-[11px] font-semibold text-slate-600 mb-1">Requisitos de la foto:</p>

                                    @foreach ([['face', 'Rostro centrado y visible'], ['wb_sunny', 'Buena iluminación'], ['do_not_disturb_on', 'Sin lentes ni accesorios'], ['crop_free', 'Fondo liso o claro'], ['front_hand', 'Expresión neutral']] as [$icon, $text])
                                        <div class="flex items-center gap-2">
                                            <span class="material-symbols-outlined text-[14px] flex-shrink-0"
                                                style="color: rgb(0,176,202);">{{ $icon }}</span>
                                            <p class="text-[11px] text-slate-500">{{ $text }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <input type="file" id="photoInput" name="photo"
                                accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">

                            <span class="error-message hidden text-[11px] font-medium text-red-500 mb-2 block text-center"
                                data-error-for="photo"></span>

                            {{-- Botones --}}
                            <div class="grid grid-cols-2 gap-2 mb-2">
                                <button type="button"
                                    class="h-11 flex items-center justify-center gap-2 rounded-xl text-xs font-medium transition-all active:scale-95"
                                    style="border: 1.5px solid #e2e8f0; background: #f8fafc; color: #475569;"
                                    onclick="triggerFileInput(false)">
                                    <span class="material-symbols-outlined text-[18px]">photo_library</span>
                                    Galería
                                </button>
                                <button type="button"
                                    class="h-11 flex items-center justify-center gap-2 rounded-xl text-xs font-medium text-white transition-all active:scale-95"
                                    style="background: #334155; box-shadow: 0 2px 8px rgba(0,0,0,0.2);"
                                    onclick="triggerFileInput(true)">
                                    <span class="material-symbols-outlined text-[18px]">photo_camera</span>
                                    Cámara
                                </button>
                            </div>

                            {{-- ─── Autorización / checkbox ─── --}}
                            <div id="authorizationBox"
                                class="flex items-start gap-3 px-3 py-3 rounded-xl mb-3 cursor-pointer select-none transition-all duration-200"
                                style="background: #f8fafc; border: 1.5px solid #e2e8f0;" onclick="toggleAuthorization()">

                                {{-- Checkbox visual --}}
                                <div id="checkboxVisual"
                                    class="flex-shrink-0 w-5 h-5 rounded-md mt-0.5 flex items-center justify-center transition-all duration-200"
                                    style="border: 2px solid #cbd5e1; background: white;">
                                    <span class="material-symbols-outlined text-white text-[14px] hidden"
                                        id="checkIcon">check</span>
                                </div>

                                {{-- Input real (oculto) --}}
                                <input type="checkbox" id="acceptPhotoPolicy" name="photo_authorization" class="hidden"
                                    required>

                                {{-- Texto --}}
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Declaro que <strong class="text-slate-700">autorizo el uso de la fotografía</strong>
                                    de mi menor hijo(a) únicamente para fines académicos y administrativos
                                    relacionados con la generación del fotocheck institucional.
                                </p>
                            </div>

                            <button type="submit" id="btnUpload" disabled
                                class="w-full h-12 flex items-center justify-center gap-2 text-white text-sm font-semibold rounded-xl transition-all duration-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed"
                                style="background: linear-gradient(135deg, rgb(0,176,202), rgb(0,155,180)); box-shadow: 0 4px 16px rgba(0,176,202,0.4);"
                                onmouseover="if(!this.disabled){this.style.background='linear-gradient(135deg, rgb(190,214,0), rgb(160,190,0))'; this.style.boxShadow='0 4px 16px rgba(190,214,0,0.4)';}"
                                onmouseout="this.style.background='linear-gradient(135deg, rgb(0,176,202), rgb(0,155,180))'; this.style.boxShadow='0 4px 16px rgba(0,176,202,0.4)';">
                                <span class="material-symbols-outlined text-[20px]">cloud_upload</span>
                                <span id="btnUploadText">Subir foto oficial</span>
                            </button>
                        </form>
                    </div>

                    {{-- ─── CASO B: CON FOTO ─── --}}
                    <div id="hasPhotoSection" class="hidden pt-4">
                        <div class="rounded-2xl p-4"
                            style="background: linear-gradient(135deg, #f0fdf4, #dcfce7); border: 1px solid #bbf7d0;">
                            <div class="flex items-start gap-3 mb-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                                    style="background: #22c55e;">
                                    <span class="material-symbols-outlined text-white text-[18px]">check_circle</span>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-green-800">Foto ya registrada</p>
                                    <p class="text-[11px] text-green-700 mt-0.5 leading-relaxed">
                                        Para cambiarla contacta al administrador por WhatsApp.
                                    </p>
                                </div>
                            </div>
                            <a id="btnWhatsapp" href="#" target="_blank"
                                class="w-full h-11 flex items-center justify-center gap-2 text-white text-sm font-semibold rounded-xl transition-all active:scale-95"
                                style="background: #25d366; box-shadow: 0 4px 12px rgba(37,211,102,0.4);"
                                onmouseover="this.style.background='#1ebe5d';"
                                onmouseout="this.style.background='#25d366';">
                                <svg class="w-4 h-4 fill-white flex-shrink-0" viewBox="0 0 24 24">
                                    <path
                                        d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                                </svg>
                                Contactar por WhatsApp
                            </a>
                        </div>
                    </div>

                </div>{{-- /p-5 --}}
            </div>
        </div>{{-- /#studentPanel --}}

    </div>
    @endif

    <script>
        function triggerFileInput(useCamera) {
            const input = document.getElementById('photoInput');
            useCamera
                ?
                input.setAttribute('capture', 'environment') :
                input.removeAttribute('capture');
            input.click();
        }

        function toggleAuthorization() {
            const checkbox = document.getElementById('acceptPhotoPolicy');
            const visual = document.getElementById('checkboxVisual');
            const checkIcon = document.getElementById('checkIcon');
            const box = document.getElementById('authorizationBox');

            checkbox.checked = !checkbox.checked;

            if (checkbox.checked) {
                visual.style.background = 'rgb(0,176,202)';
                visual.style.borderColor = 'rgb(0,176,202)';
                box.style.borderColor = 'rgb(0,176,202)';
                box.style.background = 'rgba(0,176,202,0.05)';
                checkIcon.classList.remove('hidden');
            } else {
                visual.style.background = 'white';
                visual.style.borderColor = '#cbd5e1';
                box.style.borderColor = '#e2e8f0';
                box.style.background = '#f8fafc';
                checkIcon.classList.add('hidden');
            }

            const hasPhoto = !document.getElementById('previewImg').classList.contains('hidden');
            btnUpload.disabled = !(hasPhoto && checkbox.checked);
        }
    </script>

@endsection
