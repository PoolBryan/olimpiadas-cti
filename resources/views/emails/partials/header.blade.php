{{--
    Header reutilizable para correos institucionales del CTI.
    Uso: @include('emails.partials.header')
    Opcional: pasar $headerTitle / $headerSubtitle para personalizar el texto.
--}}
<tr>
    <td style="background-color:#0b1f3a; padding:28px 32px; text-align:center;">
        <img src="{{ rtrim(config('app.url'), '/') }}/img/logo_cti.png" alt="CTI"
            width="56" height="56"
            style="display:block; margin:0 auto 12px; border-radius:12px;">
        <p style="margin:0; color:#ffffff; font-size:16px; font-weight:700; letter-spacing:0.2px; font-family: Arial, sans-serif;">
            {{ $headerTitle ?? 'Centro en Tecnologías de Información' }}
        </p>
        <p style="margin:5px 0 0; color:#a9bcdd; font-size:11px; text-transform:uppercase; letter-spacing:1.2px; font-family: Arial, sans-serif;">
            {{ $headerSubtitle ?? 'Universidad Nacional de San Martín' }}
        </p>
    </td>
</tr>
