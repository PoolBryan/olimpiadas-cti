{{--
    Footer reutilizable para correos institucionales del CTI.
    Uso: @include('emails.partials.footer')
    Opcional: pasar $whatsappMessage para personalizar el texto pre-cargado del botón de WhatsApp.
--}}
<tr>
    <td style="background-color:#f5f7fa; padding:26px 32px; text-align:center; border-top:1px solid #e3e8f0;">
        <a href="https://wa.me/51916413447?text={{ urlencode($whatsappMessage ?? 'Hola, quisiera más información, por favor.') }}"
            style="display:inline-block; background-color:#0b1f3a; color:#ffffff; text-decoration:none; padding:12px 26px; border-radius:999px; font-size:13px; font-weight:700; font-family: Arial, sans-serif;">
            Escribir a Secretaría por WhatsApp
        </a>

        <p style="margin:16px 0 0; color:#5b6b85; font-size:12px; font-family: Arial, sans-serif;">
            ¿Tienes alguna consulta? Escríbenos al <strong style="color:#0b1f3a;">+51 916 413 447</strong>
        </p>

        <p style="margin:18px 0 0; color:#9aa6ba; font-size:10px; line-height:1.5; font-family: Arial, sans-serif;">
            Centro en Tecnologías de Información — Universidad Nacional de San Martín<br>
            Este es un mensaje automático, por favor no respondas directamente a este correo.
        </p>
    </td>
</tr>
