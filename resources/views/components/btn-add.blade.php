@props([
    'href'  => '#',
    'icon'  => 'add',
    'label' => 'Nuevo Registro',
])
<a href="{{ $href }}" {{ $attributes }}
    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-white text-sm rounded-lg transition-all duration-200 active:scale-95"
    style="background: rgb(20,80,200); box-shadow: 0 2px 8px rgba(0,176,202,0.3);"
    onmouseover="this.style.background='rgb(190,214,0)'; this.style.boxShadow='0 2px 8px rgba(190,214,0,0.3)'; this.style.color='white';"
    onmouseout="this.style.background='rgb(20,80,200)'; this.style.boxShadow='0 2px 8px rgba(0,176,202,0.3)'; this.style.color='white';">
    <span class="material-symbols-outlined text-[16px]">{{ $icon }}</span>
    {{ $label }}
</a>
