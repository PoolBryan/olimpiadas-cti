<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <style>
        @font-face {
            font-family: 'MonaSans';
            src: url('data:font/truetype;base64,{{ $fontRegularB64 }}') format('truetype');
        }

        @font-face {
            font-family: 'MonaSansBold';
            src: url('data:font/truetype;base64,{{ $fontBoldB64 }}') format('truetype');
        }

        @font-face {
            font-family: 'MonaSansExtraBold';
            src: url('data:font/truetype;base64,{{ $fontExtraBoldB64 }}') format('truetype');
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'MonaSans', sans-serif;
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
            padding: 7px 36px 0;
            border-bottom: 2px solid #1450c8;
        }

        .header-inner {
            display: table;
            width: 100%;
        }

        .header-logo {
            display: table-cell;
            width: 32px;
            vertical-align: middle;
        }

        .header-logo img {
            max-width: 28px;
            max-height: 28px;
            object-fit: contain;
        }

        .header-info {
            display: table-cell;
            vertical-align: middle;
            padding: 0 10px;
            text-align: center;
        }

        .header-center {
            font-family: 'MonaSansBold', sans-serif;
            font-size: 10px;
            color: #1450c8;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            line-height: 1;
        }

        .header-logo-right {
            display: table-cell;
            width: 32px;
            vertical-align: middle;
            text-align: right;
        }

        .header-logo-right img {
            max-width: 26px;
            max-height: 26px;
            object-fit: contain;
        }

        .header-stripe {
            height: 2px;
            margin-top: 7px;
            background: linear-gradient(90deg, #1450c8 0%, rgba(0, 176, 202, 0.6) 100%);
        }

        /* ── META ROW ── */
        .meta-row {
            display: table;
            width: 100%;
            margin: 0 0 10px;
            border-radius: 4px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .meta-item {
            display: table-cell;
            font-family: 'MonaSans', sans-serif;
            font-size: 8px;
            color: #64748b;
            vertical-align: middle;
            padding: 5px 12px;
            background: #f8fafc;
            border-right: 1px solid #e2e8f0;
        }

        .meta-item:last-child {
            border-right: none;
        }

        .meta-label {
            font-family: 'MonaSansBold', sans-serif;
            font-size: 7px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #94a3b8;
            display: block;
            margin-bottom: 1px;
        }

        .meta-value {
            font-family: 'MonaSansBold', sans-serif;
            font-size: 9px;
            color: #0f172a;
        }

        .meta-item.total .meta-value {
            font-family: 'MonaSansExtraBold', sans-serif;
            font-size: 11px;
            color: #1450c8;
        }

        /* ── TABLA ── */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: #1450c8;
        }

        thead th {
            padding: 6px 8px;
            font-family: 'MonaSansBold', sans-serif;
            font-size: 7.5px;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            text-align: left;
        }

        thead th.center {
            text-align: center;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody tr:nth-child(odd) {
            background: #ffffff;
        }

        tbody td {
            padding: 4px 8px;
            font-family: 'MonaSans', sans-serif;
            font-size: 8.5px;
            color: #334155;
            border-bottom: 1px solid #eef2f7;
            vertical-align: middle;
        }

        tbody td.center {
            text-align: center;
        }

        .num {
            font-family: 'MonaSansBold', sans-serif;
            font-size: 8px;
            color: #cbd5e1;
        }

        .student-name {
            font-family: 'MonaSans', sans-serif;
            font-size: 9px;
            color: #0f172a;
        }

        .photo-wrap {
            width: 26px;
            height: 32px;
            border-radius: 3px;
            overflow: hidden;
            margin: 0 auto;
            background: #f1f5f9;
            display: block;
            text-align: center;
            line-height: 32px;
        }

        .photo-wrap img {
            width: 26px;
            height: 32px;
            object-fit: cover;
            display: block;
        }

        .photo-placeholder {
            font-family: 'MonaSansBold', sans-serif;
            font-size: 6.5px;
            color: #cbd5e1;
            line-height: 32px;
        }

        /* ── FOOTER ── */
        .page-footer {
            margin-top: 12px;
            border-top: 1px solid #e2e8f0;
            padding: 6px 36px;
            display: table;
            width: 100%;
        }

        .footer-left,
        .footer-right {
            display: table-cell;
            vertical-align: middle;
            font-family: 'MonaSans', sans-serif;
            font-size: 8px;
            color: #94a3b8;
        }

        .footer-right {
            text-align: right;
        }

        .footer-left strong {
            font-family: 'MonaSansBold', sans-serif;
            color: #1450c8;
        }

        /* ── PAGE WRAP ── */
        .page {
            padding: 0 0 20px;
        }
    </style>
</head>

<body>

    @php $chunks = $students->chunk(25); @endphp

    @foreach ($chunks as $chunkIndex => $chunk)
        <div class="page">

            {{-- HEADER --}}
            {{-- <div class="page-header">
                <div class="header-inner">
                    <div class="header-logo">
                        @if ($logoUniversityBase64)
                            <img src="{{ $logoUniversityBase64 }}" alt="UNSM">
                        @endif
                    </div>

                    <div class="header-info">
                        <div class="header-center">Centro en Tecnologías de Información</div>
                    </div>

                    <div class="header-logo-right">
                        @if ($logoCTiBase64)
                            <img src="{{ $logoCTiBase64 }}" alt="CTI">
                        @endif
                    </div>
                </div>
                <div class="header-stripe"></div>
            </div> --}}

            {{-- META: solo en primera página --}}
            @if ($chunkIndex === 0)
                <div style="padding: 0 36px; margin-bottom: 10px; margin-top: 10px;">
                    <div class="meta-row">
                        @if ($courseInfo)
                            <div class="meta-item">
                                <span class="meta-label">Curso</span>
                                <span class="meta-value">{{ $courseInfo->name }}</span>
                            </div>
                        @endif
                        @if ($periodInfo)
                            <div class="meta-item">
                                <span class="meta-label">Periodo</span>
                                <span class="meta-value">{{ $periodInfo->name }}</span>
                            </div>
                        @endif
                        <div class="meta-item total">
                            <span class="meta-label">Total estudiantes</span>
                            <span class="meta-value">{{ $students->count() }}</span>
                        </div>
                    </div>
                </div>
            @endif

            {{-- TABLA --}}
            <div style="padding: 0 36px;">
                <table>
                    <thead>
                        <tr>
                            <th class="center" style="width:24px;">#</th>
                            <th class="center" style="width:36px;">Foto</th>
                            <th>Estudiante</th>
                            <th class="center" style="width:70px;">DNI</th>
                            <th class="center" style="width:75px;">Contacto</th>
                            <th class="center" style="width:80px;">Periodo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($chunk as $student)
                            @php
                                $person = $student->person;
                                $fullName = trim(
                                    ($person->lastname_father ?? '') . ' ' . ($person->lastname_mom ?? ''),
                                );
                                $enrollment = $student->enrollments->first();
                                $photoB64 = $person->photo_b64 ?? null;
                            @endphp
                            <tr>
                                <td class="center">
                                    <span class="num">{{ $students->search($student) + 1 }}</span>
                                </td>

                                <td class="center">
                                    <div class="photo-wrap">
                                        @if ($photoB64)
                                            <img src="{{ $photoB64 }}" alt="Foto">
                                        @else
                                            <span class="photo-placeholder">S/F</span>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    <span class="student-name">
                                        {{ $person->lastname_father ?? '' }}
                                        {{ $person->lastname_mom ?? '' }},
                                        {{ $person->firstname ?? '—' }}
                                    </span>
                                </td>

                                <td class="center">{{ $person->identify_number ?? '—' }}</td>
                                <td class="center">{{ $person->phone ?? '—' }}</td>
                                <td class="center">{{ $enrollment?->period?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- FOOTER --}}
            <div class="page-footer">
                <div class="footer-left">
                    <strong>{{ config('app.name') }}</strong> — Lista de Matriculados
                </div>
                <div class="footer-right">
                    {{ now()->format('d/m/Y H:i:s') }}
                </div>
            </div>

        </div>

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

</body>

</html>
