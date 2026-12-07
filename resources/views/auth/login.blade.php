@extends('layouts.auth')

@section('title', 'Iniciar sesión | Olimpiadas Escolares CTI')

@section('content')
    <div class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

        {{-- ALERT CONTAINER --}}
        <div id="alertContainer" class="fixed top-4 right-1 md:right-6 z-[100] w-full max-w-sm pointer-events-none"></div>

        {{-- Fondo dots dorados --}}
        <div class="fixed inset-0 pointer-events-none"
            style="background-image: radial-gradient(rgba(255,220,0,0.07) 1.5px, transparent 1.5px); background-size: 26px 26px;">
        </div>

        {{-- Blob azul --}}
        <div class="fixed -top-48 -left-48 w-[600px] h-[600px] rounded-full pointer-events-none"
            style="background: radial-gradient(circle, rgba(20,80,200,0.35) 0%, transparent 70%);"></div>

        {{-- Blob verde-amarillo --}}
        <div class="fixed -bottom-32 -right-32 w-[500px] h-[500px] rounded-full pointer-events-none"
            style="background: radial-gradient(circle, rgba(120,200,0,0.18) 0%, transparent 70%);"></div>

        {{-- Estrellas decorativas --}}
        <div class="fixed pointer-events-none" style="top:8%; left:10%; font-size:18px; animation: pulseStar 2.5s ease-in-out infinite; opacity:0.7;">⭐</div>
        <div class="fixed pointer-events-none" style="top:12%; right:15%; font-size:12px; animation: pulseStar 2.5s ease-in-out 0.8s infinite; opacity:0.5;">✦</div>
        <div class="fixed pointer-events-none" style="bottom:18%; left:8%; font-size:14px; animation: pulseStar 2.5s ease-in-out 1.4s infinite; opacity:0.6;">⭐</div>
        <div class="fixed pointer-events-none" style="bottom:12%; right:10%; font-size:10px; animation: pulseStar 2.5s ease-in-out 0.4s infinite; opacity:0.4;">✦</div>

        <style>
            @keyframes cardIn {
                from { opacity: 0; transform: translateY(28px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            @keyframes logoPop {
                from { opacity: 0; transform: scale(0.75); }
                to   { opacity: 1; transform: scale(1); }
            }
            @keyframes pulseStar {
                0%, 100% { opacity: 0.5; transform: scale(1); }
                50%       { opacity: 1;   transform: scale(1.15); }
            }
            @keyframes badgePulse {
                0%, 100% { opacity: 0.7; }
                50%       { opacity: 1; }
            }
        </style>

        {{-- CARD --}}
        <div class="relative z-10 w-full max-w-[400px]"
            style="animation: cardIn 0.6s cubic-bezier(0.34,1.56,0.64,1) both;">

            <div class="rounded-2xl overflow-hidden bg-white"
                style="box-shadow: 0 0 0 2px rgba(255, 221, 0, 0.055), 0 8px 40px rgba(0, 10, 60, 0.23), 0 0 60px rgba(20, 80, 200, 0.038);">

                {{-- BANNER TOP --}}
                <div class="relative flex flex-col items-center px-8 pt-8 pb-0 overflow-hidden"
                    style="background: linear-gradient(135deg, #071a5e 0%, #1040c0 55%, #1a58e0 100%);">

                    {{-- Círculos decorativos --}}
                    <div class="absolute -top-14 -right-10 w-48 h-48 rounded-full"
                        style="background: rgba(255,220,0,0.07);"></div>
                    <div class="absolute -bottom-8 -left-6 w-32 h-32 rounded-full"
                        style="background: rgba(120,210,0,0.13);"></div>

                    {{-- Logo --}}
                    <img src="{{ asset('img/logotipo.png') }}" alt="Olimpiadas Escolares CTI"
                        class="relative z-10 w-56 drop-shadow-lg"
                        style="animation: logoPop 0.7s cubic-bezier(0.34,1.56,0.64,1) 0.15s both;">

                    {{-- Badge --}}
                    {{-- <div class="relative z-10 flex items-center gap-2 mt-2 mb-4 px-4 py-1 rounded-full"
                        style="background: rgba(255,220,0,0.12); border: 1px solid rgba(255,220,0,0.3);">
                        <span class="inline-block w-2 h-2 rounded-full"
                            style="background: #ffe040; animation: badgePulse 1.5s ease-in-out infinite;"></span>
                        <p class="text-[10px] font-black tracking-[0.18em] uppercase"
                            style="color: rgba(255,235,100,0.85);">
                            Sistema de Control · CTI
                        </p>
                    </div> --}}

                    {{-- Wave --}}
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 28" preserveAspectRatio="none"
                        class="w-[calc(100%+64px)] -mx-8 block" style="margin-bottom: -1px;">
                        <path d="M0,14 C80,28 160,0 200,14 C240,28 320,0 400,14 L400,28 L0,28 Z" fill="white" />
                    </svg>
                </div>

                {{-- BODY --}}
                <div class="px-8 pt-5 pb-8">

                    <h2 class="text-lg font-black leading-none" style="color: #071a5e;">¡Bienvenido competidor!</h2>
                    <p class="text-xs font-normal mt-1 mb-6" style="color: #8aa0c0;">Ingresa tus credenciales para continuar</p>

                    {{-- Error Laravel --}}
                    @if ($errors->any() || session('error'))
                        <div class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold mb-4"
                            style="background: rgba(220,50,50,0.06); border: 1px solid rgba(220,50,50,0.18); color: rgb(185,28,28);">
                            <span class="material-symbols-outlined text-[16px] flex-shrink-0">error</span>
                            {{ $errors->first() ?? session('error') }}
                        </div>
                    @endif

                    <form class="space-y-4 form">
                        @csrf

                        {{-- Usuario --}}
                        <div class="mb-4">
                            <label for="username"
                                class="block text-[11px] font-black uppercase tracking-wider mb-1.5"
                                style="color: #3a5080;">
                                Usuario
                            </label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[17px] pointer-events-none transition-colors"
                                    id="iconUser" style="color: #94a3b8;">person</span>
                                <input type="text" name="username" id="username" value="{{ old('username') }}"
                                    placeholder="Ingresa tu usuario" autocomplete="username"
                                    class="w-full h-11 pl-10 pr-4 text-sm font-semibold rounded-xl outline-none transition-all duration-200 placeholder:text-slate-300"
                                    style="background: #f0f5ff; border: 2px solid #ccd8f0; color: #1a2a50;"
                                    onfocus="this.style.borderColor='rgba(20,80,200,0.55)'; this.style.background='white'; this.style.boxShadow='0 0 0 4px rgba(20,80,200,0.1)'; document.getElementById('iconUser').style.color='rgb(20,80,200)';"
                                    onblur="this.style.borderColor='#ccd8f0'; this.style.background='#f0f5ff'; this.style.boxShadow='none'; document.getElementById('iconUser').style.color='#94a3b8';">
                            </div>
                            @error('username')
                                <span class="text-[11px] font-semibold text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Contraseña --}}
                        <div class="mb-5">
                            <label for="password"
                                class="block text-[11px] font-black uppercase tracking-wider mb-1.5"
                                style="color: #3a5080;">
                                Contraseña
                            </label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[17px] pointer-events-none transition-colors"
                                    id="iconPass" style="color: #94a3b8;">lock</span>
                                <input type="password" name="password" id="password" placeholder="••••••••"
                                    autocomplete="current-password"
                                    class="w-full h-11 pl-10 pr-10 text-sm font-semibold rounded-xl outline-none transition-all duration-200 placeholder:text-slate-300"
                                    style="background: #f0f5ff; border: 2px solid #ccd8f0; color: #1a2a50;"
                                    onfocus="this.style.borderColor='rgba(20,80,200,0.55)'; this.style.background='white'; this.style.boxShadow='0 0 0 4px rgba(20,80,200,0.1)'; document.getElementById('iconPass').style.color='rgb(20,80,200)';"
                                    onblur="this.style.borderColor='#ccd8f0'; this.style.background='#f0f5ff'; this.style.boxShadow='none'; document.getElementById('iconPass').style.color='#94a3b8';">
                                <button type="button" id="togglePassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 transition-colors"
                                    style="color: #94a3b8;"
                                    onmouseover="this.style.color='rgb(20,80,200)'"
                                    onmouseout="this.style.color='#94a3b8'">
                                    <span class="material-symbols-outlined text-[18px]" id="eyeIcon">visibility</span>
                                </button>
                            </div>
                            @error('password')
                                <span class="text-[11px] font-semibold text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Submit --}}
                        <button type="button" id="btnSubmit"
                            class="w-full h-12 rounded-xl text-sm font-black uppercase tracking-widest transition-all duration-200 active:scale-[0.98] flex items-center justify-center gap-2"
                            style="background: linear-gradient(135deg, #ffe040 0%, #b8d000 100%); color: #071a5e; box-shadow: 0 4px 18px rgba(184,208,0,0.45);"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 28px rgba(184,208,0,0.55)';"
                            onmouseout="this.style.transform=''; this.style.boxShadow='0 4px 18px rgba(184,208,0,0.45)';">
                            <span class="material-symbols-outlined text-[17px]">login</span>
                            Ingresar
                        </button>
                    </form>
                </div>

                {{-- FOOTER CARD --}}
                <div class="px-8 py-3 text-center" style="border-top: 1px solid #eef2fa;">
                    <p class="text-[10.5px] font-normal" style="color: #aabbcc;">
                        <span style="color: #1a58e0;" class="font-bold">Centro en Tecnologías de Información</span>
                        · © {{ date('Y') }} · Copyright
                    </p>
                </div>

            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput  = document.getElementById('password');
        const eyeIcon        = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            eyeIcon.textContent  = isHidden ? 'visibility_off' : 'visibility';
        });
    </script>
@endsection