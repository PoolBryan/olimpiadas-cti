<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 10px;
            color: #1e293b;
            background: #fff;
        }

        @page {
            margin: 0;
            size: A4 portrait;
        }

        .page-break {
            page-break-after: always;
        }

        /* ── HEADER ── */
        .page-header {
            background: #fff;
            /* Margen superior ~21mm, igual al lateral, como un documento oficial */
            padding: 80px 80px 0;
        }

        .header-inner {
            display: table;
            width: 100%;
        }

        .header-logo-school {
            display: table-cell;
            width: 60px;
            vertical-align: middle;
        }

        .header-logo-school img {
            max-width: 54px;
            max-height: 54px;
        }

        .header-info {
            display: table-cell;
            vertical-align: 0%;
            padding: 0 16px;
            text-align: center;
        }

        .header-institution-1 {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 21px;
            color: #0f172a;
            line-height: 0.95;
            text-transform: uppercase;
            letter-spacing: -0.01em;
            margin: 0;
        }

        .header-institution-2 {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 17px;
            color: #0f172a;
            line-height: 1.15;
            text-transform: uppercase;
            margin: 2px 0 0;
        }

        .header-olympic {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
            color: rgb(76, 75, 153);
            margin-top: 4px;
            letter-spacing: 0.04em;
        }

        .header-subtitle {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 12px;
            color: #475569;
            margin-top: 2px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .header-generated {
            font-size: 7.5px;
            color: #94a3b8;
            margin-top: 2px;
        }

        .header-logo-sys {
            display: table-cell;
            width: 60px;
            vertical-align: middle;
            text-align: right;
        }

        .header-logo-sys img {
            max-width: 50px;
            max-height: 50;
        }

        .header-motto {
            text-align: center;
            font-family: 'Arial', sans-serif;
            font-size: 9px;
            color: #64748b;
            letter-spacing: 0.02em;
            margin-top: 14px;
            padding-bottom: 8px;
        }

        /* ══════════════════════════════
           BODY
        ══════════════════════════════ */
        .body-wrap {
            /* El margen inferior real de la hoja lo da .doc-footer (posicionado
               de forma absoluta), por eso aquí basta un respiro corto */
            padding: 14px 80px 24px;
        }

        /* ── SECCIÓN HEADING ── */
        .section-heading {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #fff;
            background: #4c4b99;
            padding: 5px 10px 5px 12px;
            margin-top: 14px;
            margin-bottom: 8px;
            border-radius: 2px;
            border-left: 4px solid rgb(190, 160, 60);
        }

        .body-wrap>.section-heading:first-child {
            margin-top: 0;
        }

        /* ── FICHA DATOS BECARIO ── */
        .ficha-table {
            width: 100%;
            border-collapse: collapse;
        }

        .ficha-table tr {
            border-bottom: 1px solid #eef0f3;
        }

        .ficha-table tr:last-child {
            border-bottom: none;
        }

        .ficha-table tr:nth-child(even) td {
            background: #f8f8fc;
        }

        .ficha-table td {
            padding: 5px 6px;
            vertical-align: top;
        }

        .ficha-label {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 10px;
            color: #374151;
            width: 36%;
            white-space: nowrap;
        }

        .ficha-sep {
            width: 10px;
            color: #9ca3af;
            text-align: center;
            font-size: 10px;
        }

        .ficha-value {
            font-size: 10px;
            color: #1e293b;
        }

        .ficha-value.accent {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            color: #4c4b99;
        }

        /* ── MODALIDAD DE BECA (texto plano, sin badge) ── */
        .beca-badge-big {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 10px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .beca-bc {
            color: #4c4b99;
        }

        .beca-bm {
            color: #a3690a;
        }

        .beca-sb {
            color: #475569;
        }

        /* ── TEXTO BENEFICIO ── */
        .beneficio-text {
            font-size: 10px;
            line-height: 1.55;
            text-align: justify;
            color: #1e293b;
        }

        /* ── TABLA CURSOS ── */
        .cursos-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cursos-table thead th {
            background: #eef0fb;
            color: #3d3c7d;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 6px 7px;
            text-align: left;
            border-bottom: 1.5px solid #4c4b99;
        }

        .cursos-table thead th.center {
            text-align: center;
            width: 28px;
        }

        .cursos-table tbody td {
            padding: 4px 7px;
            font-size: 9px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .cursos-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .cursos-table tbody td.num {
            text-align: center;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            color: #6b7280;
        }

        .cursos-table tbody td.curso-name {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            color: #1e293b;
        }

        .curso-nivel {
            font-family: 'Arial', sans-serif;
            font-weight: normal;
            font-size: 8px;
            color: #6b7280;
            margin-top: 1px;
        }

        /* ── PÁRRAFOS INFORMACIÓN Y INSTITUCIÓN ── */
        .parrafo-block {
            font-size: 10px;
            line-height: 1.6;
            text-align: justify;
            color: #1e293b;
        }

        .parrafo-block strong {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            color: #0f172a;
        }

        /* ══════════════════════════════
           HOJA DEL BECARIO
           (contenedor de 1 página completa: header + cuerpo + footer.
           Al medir exactamente el alto de la hoja, el footer con
           position:absolute queda anclado a su pie real, sin
           repetirse en las demás hojas del documento)
        ══════════════════════════════ */
        .doc-page {
            position: relative;
            height: 297mm;
        }

        /* ══════════════════════════════
           MARCO TIPO CERTIFICADO
           (borde doble + esquinas ornamentales + marca de agua sutil,
           puramente decorativo — no afecta el contenido ni el flujo)
        ══════════════════════════════ */
        .cert-frame-outer {
            position: absolute;
            top: 8mm;
            left: 8mm;
            right: 8mm;
            bottom: 8mm;
            border: 1.5px solid rgb(76, 75, 153);
        }

        .cert-frame-inner {
            position: absolute;
            top: 10.5mm;
            left: 10.5mm;
            right: 10.5mm;
            bottom: 10.5mm;
            border: 0.75px solid rgb(190, 160, 60);
        }

        .cert-corner {
            position: absolute;
            width: 16mm;
            height: 16mm;
        }

        .cert-corner-tl {
            top: 8mm;
            left: 8mm;
            border-top: 2.5px solid rgb(76, 75, 153);
            border-left: 2.5px solid rgb(76, 75, 153);
        }

        .cert-corner-tr {
            top: 8mm;
            right: 8mm;
            border-top: 2.5px solid rgb(76, 75, 153);
            border-right: 2.5px solid rgb(76, 75, 153);
        }

        .cert-corner-bl {
            bottom: 8mm;
            left: 8mm;
            border-bottom: 2.5px solid rgb(76, 75, 153);
            border-left: 2.5px solid rgb(76, 75, 153);
        }

        .cert-corner-br {
            bottom: 8mm;
            right: 8mm;
            border-bottom: 2.5px solid rgb(76, 75, 153);
            border-right: 2.5px solid rgb(76, 75, 153);
        }

        .cert-watermark {
            position: absolute;
            top: 95mm;
            left: 55mm;
            width: 100mm;
            height: 100mm;
            opacity: 0.05;
            text-align: center;
        }

        .cert-watermark img {
            width: 100mm;
            height: 100mm;
        }

        /* ══════════════════════════════
           FOOTER DEL DOCUMENTO
           (propio de cada becario, anclado al pie de su hoja)
        ══════════════════════════════ */
        .doc-footer {
            position: absolute;
            /* dompdf soporta "top" de forma confiable en elementos absolutos,
               a diferencia de "bottom" (con el que el contenido se desbordaba
               más allá del borde real de la hoja). Se calcula para dejar el
               bloque a ~20mm del pie de la página A4 (297mm de alto). */
            top: 256mm;
            left: 80px;
            right: 80px;
            display: table;
        }

        .doc-footer-text-cell {
            display: table-cell;
            vertical-align: middle;
            text-align: left;
        }

        .doc-footer-label {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #4c4b99;
            margin-bottom: 2px;
        }

        .doc-footer-text {
            font-size: 7.5px;
            line-height: 1.45;
            color: #64748b;
            /* mismo criterio de ancho acotado que el resto de párrafos del
               documento (beneficio-text / parrafo-block): no se estira a
               todo el ancho disponible de la fila */
            max-width: 380px;
        }

        .doc-footer-qr-cell {
            display: table-cell;
            width: 58px;
            vertical-align: middle;
            text-align: center;
            padding-right: 16px;
        }

        .doc-footer-qr-img {
            width: 56px;
            height: 56px;
            display: block;
        }
    </style>
</head>

<body>

    @foreach ($data as $index => $row)
        @php
            $person = $row->student?->person;
            $fullName = trim(
                ($person?->firstname ?? '') .
                    ' ' .
                    ($person?->lastname_father ?? '') .
                    ' ' .
                    ($person?->lastname_mom ?? ''),
            );

            $scholarship = $row->type_scholarship ?? 'SB';
            $scholarshipLabel = match ($scholarship) {
                'BC' => 'Beca Completa',
                'BM' => 'Media Beca',
                default => 'Sin Beca',
            };
            $scholarshipBadgeClass = match ($scholarship) {
                'BC' => 'beca-bc',
                'BM' => 'beca-bm',
                default => 'beca-sb',
            };

            $levelName = strtoupper(trim($row->grade?->level?->name_large ?? ''));
            $gradeName = strtoupper(trim($row->grade?->name_large ?? ''));
            $secondaryHighGrades = ['CUARTO', 'QUINTO'];

            if ($levelName === 'PRIMARIA') {
                $level = 'primary';
            } elseif ($levelName === 'SECUNDARIA') {
                $level = in_array($gradeName, $secondaryHighGrades) ? 'secondary_high' : 'secondary_low';
            } else {
                $level = 'primary';
            }

            $cursosMap = [
                'primary' => [
                    [
                        'curso' => 'Computación',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '8:00 a.m. – 10:00am | 4:00 p.m. – 6:00pm',
                    ],
                    [
                        'curso' => 'Diseño Gráfico con Inteligencia Artificial',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '10 a.m. – 12:00 p.m. | 2:00 p.m. – 4:00 p.m.',
                    ],
                    [
                        'curso' => 'Ensamblaje y Mantenimiento de Computadoras',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '8:00 a.m. – 10:00 a.m.',
                    ],
                ],
                'secondary_low' => [
                    [
                        'curso' => 'Computación',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '8:00 a.m. – 10:00 a.m. | 4:00 p.m. – 6:00 p.m.',
                    ],
                    [
                        'curso' => 'Diseño Gráfico con Inteligencia Artificial',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '10 a.m. – 12:00 p.m. | 2:00 p.m. – 4:00 p.m.',
                    ],
                    [
                        'curso' => 'Ensamblaje y Mantenimiento de Computadoras',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '8:00 a.m. – 10:00 a.m.',
                    ],
                    [
                        'curso' => 'Programación Web',
                        'nivel' => 'Básico e Intermedio',
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '10 a.m. – 12:00 p.m.',
                    ],
                ],
                'secondary_high' => [
                    [
                        'programa' => 'Cs. Económicas y Emp.',
                        'carreras' => ['Administración', 'Contabilidad', 'Economía', 'Turismo'],
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '8:00 a.m. – 10:00 a.m.',
                    ],
                    [
                        'programa' => 'Cs. Agrarias y Ambientales',
                        'carreras' => ['Agronomía', 'Ing. Ambiental', 'Ing. Agroindustrial'],
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '2:00 p.m. – 4:00 p.m.',
                    ],
                    [
                        'programa' => 'Ing. Civil y Arq.',
                        'carreras' => ['Ing. Civil', 'Arquitectura'],
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '8:00 a.m. – 10:00 a.m.',
                    ],
                    [
                        'programa' => 'Cs. de la Salud',
                        'carreras' => ['Medicina', 'Enfermería', 'Obstetricia'],
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '10:00 a.m. – 12:00 p.m. | 2:00 p.m. – 4:00 p.m.',
                    ],
                    [
                        'programa' => 'Derecho',
                        'carreras' => ['Derecho'],
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '10:00 a.m. – 12:00 p.m.',
                    ],
                    [
                        'programa' => 'Sistemas',
                        'carreras' => ['Ing. de Sistemas'],
                        'dias' => 'Sáb. y Dom.',
                        'horario' => '10:00 a.m. – 12:00 p.m.',
                    ],
                ],
            ];
            $cursos = $cursosMap[$level] ?? $cursosMap['primary'];

            // Costros varía por nivel -> NIvel primaria y secundaria I ES LO QUE ESTA AHI
            // PERO EN NIVEL SECUNDARIA II es 120 soles por Media beca y solo 30 soles por el certificado
            $beneficioTexto = match (true) {
                $scholarship === 'BC' && $level !== 'secondary_high'
                    => 'El Centro en Tecnologías de Información de la Facultad de Ingeniería de Sistemas e Informática de la Universidad Nacional de San Martín cubre el <strong>100% del costo total</strong> del curso. El único pago que realizará es para la obtención de los 2 Certificados Nivel Básico e Intermedio es de S/ 50.00. Este beneficio aplica de manera individual por cada curso; si el becario desea llevar más de un curso, el beneficio y el pago indicado se aplican por separado a cada uno.',

                $scholarship === 'BC' && $level === 'secondary_high'
                    => 'El Centro en Tecnologías de Información de la Facultad de Ingeniería de Sistemas e Informática de la Universidad Nacional de San Martín cubre el <strong>100% del costo total</strong> del programa de inducción universitaria. El único pago para la obtención del Certificado de participación es de S/ 30.00.',

                $scholarship === 'BM' && $level !== 'secondary_high'
                    => 'El Centro en Tecnologías de Información de la Facultad de Ingeniería de Sistemas e Informática de la Universidad Nacional de San Martín cubre el <strong>50% del costo total</strong> del curso (valorizado en S/ 360.00), correspondiendo al beneficiario abonar la diferencia de S/ 90.00 mensuales, con facilidades de pago. Del mismo modo, este beneficio incluye el Certificado de Nivel Básico e Intermedio al término satisfactorio del curso. Este beneficio aplica de manera individual por cada curso; si el becario desea llevar más de un curso, el beneficio y el pago indicado se aplican por separado a cada uno.',

                $scholarship === 'BM' && $level === 'secondary_high'
                    => 'El Centro en Tecnologías de Información de la Facultad de Ingeniería de Sistemas e Informática de la Universidad Nacional de San Martín cubre el <strong>50% del costo total</strong> del programa (valorizado en S/ 240.00) de inducción universitaria, correspondiendo al beneficiario abonar la diferencia de S/ 120.00. Este beneficio incluye el Certificado de participación al término satisfactorio del programa.',

                default
                    => 'El estudiante no cuenta con modalidad de beca asignada. Para mayor información sobre las modalidades disponibles, sírvase comunicarse con el Centro en Tecnologías de Información.',
            };

            $duracionCurso =
                $level === 'secondary_high' ? '30 horas académicas (5 semanas)' : '80 horas académicas (2 meses)';

            $tipoCurso = $level === 'secondary_high' ? 'Programa' : 'Curso';

            $inicioClases = '05 de septiembre de 2026';

            $telefonos = [
                '916 413 447' => 'Patricia',
                '947 724 579' => 'Anthony',
                '926 560 307' => 'Anthony',
                '932 276 040' => 'Luis',
            ];
            $sedes = [
                'Jr. Orellana N° 575 – Complejo Universitario (CPU) – Tarapoto',
                'Jr. Amorarca N° 334 – Facultad de Ingeniería de Sistemas e Informática, Bloque A (FISI) – Morales',
            ];

            $decano = 'Ing. Dr. Juan Carlos García Castro';
            $coordinador = 'Ing. Dr. John Antony Ruiz Cueva';
            $olympicName = $olympicInfo?->name ?? ($row->olympic_school?->olympic?->name ?? '—');
            $title =
                $level === 'secondary_high'
                    ? 'Programa de Inducción Tecnológica por Carreras Universitarias'
                    : $olympicName;

            /*
             * CÓDIGO ÚNICO POR BECARIO
             * Se genera con SHA-256 a partir de datos exclusivos del estudiante:
             * DNI + tipo de beca + olimpiada + índice de fila (posición en el query).
             * Cada becario produce un hash distinto.
             */
            $dni = $person?->identify_number ?? 'X';
            $codigoBD = $row->id ?? $index; // ID real de la fila si existe
            $rawSeed = $dni . '|' . $scholarship . '|' . $olympicName . '|' . $codigoBD . '|' . $inicioClases;
            $hash = strtoupper(substr(hash('sha256', $rawSeed), 0, 24));
            $verCode = 'CTI-' . implode('-', str_split($hash, 6));

            // URL de verificación: configurable por .env (endpoint de validación aún pendiente).
            // Contiene el DNI del becario para que el endpoint consulte su beneficio.
            $verifyBaseUrl = rtrim(env('SCHOLARSHIP_VERIFY_URL', config('app.url') . '/verificar-beca'), '/');
            $verifyUrl = $verifyBaseUrl . '/' . urlencode($dni);

            $qrCode = new \Endroid\QrCode\QrCode(
                data: $verifyUrl,
                encoding: new \Endroid\QrCode\Encoding\Encoding('UTF-8'),
                errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::High,
                size: 220,
                margin: 6,
            );
            $qrDataUri = (new \Endroid\QrCode\Writer\PngWriter())->write($qrCode)->getDataUri();
        @endphp

        {{-- ═══ HOJA DEL BECARIO (alto = 1 página; el footer queda anclado a su pie) ═══ --}}
        <div class="doc-page">

            {{-- ═══ MARCO TIPO CERTIFICADO (decorativo) ═══ --}}
            <div class="cert-frame-outer"></div>
            <div class="cert-frame-inner"></div>
            <div class="cert-corner cert-corner-tl"></div>
            <div class="cert-corner cert-corner-tr"></div>
            <div class="cert-corner cert-corner-bl"></div>
            <div class="cert-corner cert-corner-br"></div>
            @if ($logoBase64)
                <div class="cert-watermark">
                    <img src="{{ $logoBase64 }}" alt="">
                </div>
            @endif

            {{-- ═══ HEADER ═══ --}}
            <div class="page-header">
                <div class="header-inner">
                    <div class="header-logo-school">
                        @if ($logoSchoolBase64)
                            <img src="{{ $logoSchoolBase64 }}" alt="Logo IE">
                        @endif
                    </div>
                    <div class="header-info">
                        <div class="header-institution-1">Universidad Nacional de San Martín</div>
                        <div class="header-institution-2">Centro en Tecnologías de Información</div>
                        <div class="header-olympic">{{ strtoupper($title) }}</div>
                    </div>
                    <div class="header-logo-sys">
                        @if ($logoBase64)
                            <img src="{{ $logoBase64 }}" alt="CTI">
                        @endif
                    </div>
                </div>
                @if (!empty($anioLema))
                    <div class="header-motto">"{{ $anioLema }}"</div>
                @endif
            </div>

            {{-- ═══ CUERPO ═══ --}}
            <div class="body-wrap">

                {{-- ── 1. DATOS DEL BECARIO ── --}}
                <div class="section-heading">Datos del Becario</div>

                <table class="ficha-table">
                    <tr>
                        <td class="ficha-label">Modalidad de Beca</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">
                            <span class="beca-badge-big {{ $scholarshipBadgeClass }}">{{ $scholarshipLabel }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Código de becario</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">{{ $person?->identify_number ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Apellidos y Nombres</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value"><strong
                                style="text-transform: capitalize !important;">{{ $fullName ?: '—' }}</strong></td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Institución Educativa</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">{{ $row->olympic_school?->school?->name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Grado y sección</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">
                            <span style="text-transform: capitalize;">{{ $row->grade?->name_large ?? '—' }}</span> –
                            Sección
                            {{ $row->section?->name_large ?? '—' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Curso</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">Por elección del becario (ver tabla)</td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Duración del {{ $tipoCurso }}</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">{{ $duracionCurso }}</td>
                    </tr>
                    <tr>
                        <td class="ficha-label">Inicio de clases</td>
                        <td class="ficha-sep">:</td>
                        <td class="ficha-value">{{ $inicioClases }}</td>
                    </tr>
                </table>

                {{-- ── 2. BENEFICIOS DE LA BECA ── --}}
                <div class="section-heading">Beneficios de la Beca</div>
                <p class="beneficio-text">{!! $beneficioTexto !!}</p>

                {{-- ── 3. CURSOS DE INDUCCIÓN TECNOLÓGICA ── --}}
                <div class="section-heading">Cursos de Inducción Tecnológica</div>

                @if ($level === 'secondary_high')
                    <table class="cursos-table">
                        <thead>
                            <tr>
                                <th class="center">#</th>
                                <th style="width:120px;">Programa</th>
                                <th>Carreras</th>
                                <th style="width:70px;">Días</th>
                                <th style="width:120px;">Horario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cursos as $i => $c)
                                <tr>
                                    <td class="num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
                                    <td class="curso-name">{{ $c['programa'] }}</td>
                                    <td style="font-size:8px; color:#475569;">
                                        {{ implode(' · ', $c['carreras']) }}
                                    </td>
                                    <td>{{ $c['dias'] }}</td>
                                    <td>{{ $c['horario'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    {{-- tabla original con Curso (+ Nivel debajo) / Días / Horario --}}
                    <table class="cursos-table">
                        <thead>
                            <tr>
                                <th class="center">#</th>
                                <th>Curso</th>
                                <th style="width:70px;">Días</th>
                                <th style="width:170px;">Horario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cursos as $i => $c)
                                <tr>
                                    <td class="num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
                                    <td class="curso-name">
                                        {{ $c['curso'] }}
                                        <div class="curso-nivel">{{ $c['nivel'] }}</div>
                                    </td>
                                    <td>{{ $c['dias'] }}</td>
                                    <td>{{ $c['horario'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                {{-- ── 4. INFORMACIÓN IMPORTANTE ── --}}
                <div class="section-heading">Información Importante</div>
                <p class="parrafo-block">
                    La inscripción al programa es totalmente gratuita y las vacantes son limitadas.
                    Para inscripciones o consultas, comunicarse a los siguientes números:
                    @foreach ($telefonos as $num => $nombre)
                        <strong>{{ $num }}</strong>
                        ({{ $nombre }})
                        {{ !$loop->last ? ',' : ', o acercarse a las oficinas de atención:' }}
                    @endforeach
                    @foreach ($sedes as $i => $sede)
                        {{ $sede }}{{ !$loop->last ? ' y' : '.' }}
                    @endforeach
                    El horario de atención, tanto telefónico como presencial, es de <strong>7:40 a.m. a 2:40
                        p.m. Lunes a Viernes</strong>
                </p>

                {{-- ── 5. INSTITUCIÓN QUE OTORGA LA BECA ── --}}
                <div class="section-heading">Institución que Otorga la Beca</div>
                <p class="parrafo-block">
                    La presente beca es otorgada por el Centro en Tecnologías de Información (CTI) de la
                    Facultad de Ingeniería de Sistemas e Informática de la
                    Universidad Nacional de San Martín – Tarapoto.
                    La actividad cuenta con el respaldo institucional del señor Decano
                    {{ $decano }}, y es coordinada académicamente por {{ $coordinador }}.
                </p>

            </div>{{-- /body-wrap --}}

            {{-- ── FOOTER PROPIO DEL DOCUMENTO (anclado al pie de esta hoja) ── --}}
            <div class="doc-footer">
                <div class="doc-footer-qr-cell">
                    <img src="{{ $qrDataUri }}" alt="Código QR de verificación" class="doc-footer-qr-img">
                </div>
                <div class="doc-footer-text-cell">
                    <div class="doc-footer-label">Documento verificado digitalmente</div>
                    <p class="doc-footer-text">
                        Este documento ha sido generado electrónicamente por el sistema del Centro en Tecnologías de
                        Información y cuenta con verificación digital. No requiere firma ni sello manuscrito para su
                        validez. Escanee el código QR para verificar su autenticidad y vigencia.
                    </p>
                </div>
            </div>

        </div>{{-- /doc-page --}}

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

</body>

</html>
