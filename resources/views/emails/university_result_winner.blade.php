<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado Olimpiada Universitaria</title>
</head>

<body style="margin:0; padding:0; background-color:#eef1f5; font-family: Arial, sans-serif;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef1f5; padding:32px 12px;">
        <tr>
            <td align="center">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:560px; background-color:#ffffff; border:1px solid #e3e8f0; border-radius:14px; overflow:hidden;">

                    @include('emails.partials.header')

                    {{-- CUERPO --}}
                    <tr>
                        <td style="padding:32px 36px;">

                            <p style="margin:0 0 18px; font-size:14px; color:#0b1f3a; line-height:1.7;">
                                Estimado(a) <strong>{{ $fullname }}</strong>,
                            </p>

                            <p style="margin:0 0 16px; font-size:14px; color:#33415c; line-height:1.8; text-align:justify;">
                                Es grato dirigirnos a usted para comunicarle que, tras la evaluación
                                correspondiente, ha resultado ganador(a) en la <strong
                                    style="color:#0b1f3a;">{{ $olympicName }}</strong>, obteniendo la distinción
                                de <strong style="color:#0b1f3a;">{{ $scholarshipLabel }}</strong>.
                            </p>

                            <p style="margin:0 0 16px; font-size:14px; color:#33415c; line-height:1.8; text-align:justify;">
                                Este reconocimiento corresponde a su participación como estudiante de la
                                Escuela Profesional de <strong style="color:#0b1f3a;">{{ $careerName }}</strong>,
                                en el <strong style="color:#0b1f3a;">{{ $cycleName }}</strong>.
                            </p>

                            <p style="margin:0 0 24px; font-size:14px; color:#33415c; line-height:1.8; text-align:justify;">
                                Le invitamos a ponerse en contacto con nosotros para conocer los beneficios
                                que le corresponden y coordinar los siguientes pasos. Le extendemos nuestra
                                más sincera felicitación por este logro académico.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 28px;">
                                <tr>
                                    <td style="border:1.5px solid #0b1f3a; border-radius:999px;">
                                        <a href="{{ $programWebUrl }}"
                                            style="display:inline-block; padding:11px 24px; font-size:13px; font-weight:700; color:#0b1f3a; text-decoration:none; font-family: Arial, sans-serif;">
                                            Conocer más sobre el programa &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0; font-size:14px; color:#0b1f3a; line-height:1.7;">
                                Atentamente,<br>
                                <strong>Centro en Tecnologías de Información</strong><br>
                                <span style="font-size:12.5px; color:#5b6b85; font-weight:400;">Jr. Amorarca N.° 334, Morales</span>
                            </p>

                        </td>
                    </tr>

                    @include('emails.partials.footer', [
                        'whatsappMessage' => "Hola, soy {$fullname}, gané {$scholarshipLabel} en la {$olympicName} y quisiera más información.",
                    ])

                </table>

            </td>
        </tr>
    </table>

</body>

</html>
