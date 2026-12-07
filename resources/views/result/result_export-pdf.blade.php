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
            font-size: 9px;
            color: #1e293b;
            background: #fff;
        }

        @page {
            margin: 0;
            size: A4 portrait;
        }

        /* ── HEADER ── */
        .page-header {
            background: #fff;
            /* Mismo margen lateral que el documento de becas (~21mm); el superior
               se ajusta para que quepan hasta 40 filas (máximo de un aula) en 1 hoja */
            padding: 42px 80px 0;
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

        /* Título con fondo, igual estilo que el documento de becas */
        .section-heading {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            text-align: center;
            color: #fff;
            background: #4c4b99;
            padding: 6px 10px;
            margin: 22px 80px 14px;
            border-radius: 2px;
            border-left: 4px solid rgb(190, 160, 60);
        }

        /* ── META ── */
        .meta-section {
            /* Tarjeta acotada dentro de los márgenes, no una franja de ancho completo */
            margin: 8px 80px 10px;
            padding: 7px 14px;
            background: #f7f7fd;
            border: 1px solid #e2e2f5;
            border-radius: 6px;
        }

        .meta-table {
            display: table;
            width: 100%;
        }

        .meta-cell {
            display: table-cell;
            vertical-align: middle;
            padding-right: 16px;
            white-space: nowrap;
        }

        /* Absorbe todo el espacio libre para que Total + QR queden
           siempre fijados al borde derecho de la tarjeta */
        .meta-spacer {
            display: table-cell;
            width: 100%;
        }

        .meta-label {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 6.5px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 1px;
        }

        .meta-value {
            font-size: 9px;
            color: #1e293b;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
        }

        .meta-cell-right {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
            white-space: nowrap;
        }

        .participants-badge {
            display: inline-block;
            background: rgba(76, 75, 153, 0.1);
            border: 1px solid rgba(76, 75, 153, 0.25);
            border-radius: 5px;
            padding: 4px 12px;
            text-align: center;
        }

        .participants-num {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 17px;
            color: rgb(76, 75, 153);
            line-height: 1;
        }

        .participants-label {
            font-size: 6.5px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-top: 1px;
        }

        /* ── TABLA ── */
        .table-section {
            padding: 10px 80px 0;
            margin-bottom: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: rgb(76, 75, 153);
        }

        thead th {
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            padding: 4px 6px;
            text-align: left;
            font-size: 7px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #fff;
        }

        thead th.center {
            text-align: center;
        }

        tbody tr:nth-child(even) {
            background: #f8f8fc;
        }

        tbody tr {
            border-bottom: 1px solid #eef0f3;
        }

        tbody td {
            padding: 2.5px 6px;
            font-size: 8.5px;
            color: #334155;
            vertical-align: middle;
            line-height: 1.2;
        }

        tbody td.center {
            text-align: center;
        }

        tbody td.uppercase {
            text-transform: uppercase;
        }

        tbody td.capitalize {
            text-transform: capitalize;
        }

        .name-col {
            color: #0f172a;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
        }

        /* Posiciones top 3 */
        .pos-gold {
            color: #7b5200;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 12px;
        }

        .pos-silver {
            color: #5a6370;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 12px;
        }

        .pos-bronze {
            color: #7b3f00;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
            font-size: 12px;
        }

        .pos-normal {
            color: #64748b;
            font-size: 8.5px;
        }

        /* Badges puntaje */
        .badge {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 999px;
            font-size: 7px;
            font-family: 'Arial', sans-serif;
            font-weight: bold;
        }

        .score-high {
            background: rgba(34, 197, 94, 0.12);
            color: rgb(22, 163, 74);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .score-good {
            background: rgba(190, 214, 0, 0.12);
            color: rgb(100, 130, 0);
            border: 1px solid rgba(190, 214, 0, 0.3);
        }

        .score-mid {
            background: rgba(245, 158, 11, 0.12);
            color: rgb(180, 100, 0);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .score-low {
            background: rgba(239, 68, 68, 0.12);
            color: rgb(185, 30, 30);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* Badge beca */
        .badge-sb {
            background: rgba(148, 163, 184, 0.1);
            color: #64748b;
            border: 1px solid rgba(148, 163, 184, 0.3);
        }

        .badge-bm {
            background: rgba(245, 158, 11, 0.1);
            color: rgb(180, 100, 0);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .badge-bc {
            background: rgba(0, 176, 202, 0.1);
            color: rgb(0, 120, 145);
            border: 1px solid rgba(0, 176, 202, 0.3);
        }

        /* ── QR RESULTADOS EN LÍNEA (junto al total de participantes) ── */
        .meta-cell-qr {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            padding-left: 14px;
            white-space: nowrap;
        }

        .meta-qr-img {
            width: 40px;
            height: 40px;
            display: block;
            margin: 0 auto;
        }

        .meta-qr-label {
            font-size: 5.5px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: center;
            margin: 2px auto 0;
            width: 60px;
        }

        .empty-state {
            text-align: center;
            padding: 20px 0;
            color: #94a3b8;
            font-size: 10px;
        }
    </style>
</head>

<body>

    {{-- HEADER --}}
    <div class="page-header">
        <div class="header-inner">
            <div class="header-logo-school">
                @if ($logoSchoolBase64)
                    <img src="{{ $logoSchoolBase64 }}" alt="Logo">
                @endif
            </div>
            <div class="header-info">
                <div class="header-institution-1">Universidad Nacional de San Martín</div>
                <div class="header-institution-2">Centro en Tecnologías de Información</div>
                <div class="header-olympic">{{ $olympicInfo?->name ?? '—' }}</div>
            </div>
            <div class="header-logo-sys">
                @if ($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Olimpiadas Escolares">
                @endif
            </div>
        </div>
    </div>

    {{-- META INFO --}}
    <div class="section-heading">Resultados por Grado y Sección en Orden de Mérito</div>
    <div class="meta-section">
        <div class="meta-table">
            <div class="meta-cell">
                <div class="meta-label">Institución Educativa</div>
                <div class="meta-value">{{ $schoolInfo?->name ?? 'Todas las Instituciónes Educativas' }}</div>
            </div>
            <div class="meta-cell">
                <div class="meta-label">Grado</div>
                <div class="meta-value" style="text-transform: capitalize !important;">{{ $gradeInfo?->name_large ?? 'Todos los grados' }}</div>
            </div>
            <div class="meta-cell">
                <div class="meta-label">Sección</div>
                <div class="meta-value">{{ $sectionInfo?->name_large ?? 'Todas las secciones' }}</div>
            </div>
            <div class="meta-spacer"></div>
            <div class="meta-cell-right">
                <div class="participants-badge">
                    <div class="participants-num">{{ count($data) }}</div>
                    <div class="participants-label">participantes</div>
                </div>
            </div>
            @if (!empty($resultsQrDataUri))
                <div class="meta-cell-qr">
                    <img src="{{ $resultsQrDataUri }}" alt="Ver resultados en línea" class="meta-qr-img">
                    <div class="meta-qr-label">Ver en línea</div>
                </div>
            @endif
        </div>
    </div>

    {{-- TABLA RANKING --}}
    <div class="table-section">
        @if ($data->isEmpty())
            <div class="empty-state">No hay resultados para los filtros seleccionados</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th style="width:24px;" class="center">N°</th>
                        <th style="width:62px;">DNI</th>
                        <th>Nombre completo</th>
                        <th style="width:50px;" class="center">Grado</th>
                        <th style="width:46px;" class="center">Secc.</th>
                        <th style="width:50px;" class="center">Puntaje</th>
                        <th style="width:80px;" class="center">Beca</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $pos = 0;
                    @endphp
                    @foreach ($data as $row)
                        @php
                            $person = $row->student?->person;
                            $fullName = trim(
                                ($person?->firstname ?? '') .
                                    ' ' .
                                    ($person?->lastname_father ?? '') .
                                    ' ' .
                                    ($person?->lastname_mom ?? ''),
                            );
                            $pos = $pos + 1;
                            $score = (float) ($row->score ?? 0);
                            $scoreClass = match (true) {
                                $score >= 18 => 'score-high',
                                $score >= 14 => 'score-good',
                                $score >= 11 => 'score-mid',
                                default => 'score-low',
                            };
                            $scholarship = $row->type_scholarship ?? 'SB';
                            $scholarshipClass = match ($scholarship) {
                                'BC' => 'badge-bc',
                                'BM' => 'badge-bm',
                                default => 'badge-sb',
                            };
                            $scholarshipLabel = match ($scholarship) {
                                'BC' => 'Beca completa',
                                'BM' => 'Media beca',
                                default => '-',
                            };
                        @endphp
                        <tr>
                            <td class="center">{{ $pos }}</td>
                            <td class="name-col">{{ $person?->identify_number ?? '-' }}</td>
                            <td style="text-transform: capitalize !important;">{{ $fullName ?: '-' }}</td>
                            <td class="center capitalize">{{ $row->grade->name_large ?? '-' }}</td>
                            <td class="center uppercase">{{ $row->section->name_large ?? '-' }}</td>
                            <td class="center">
                                <span class="badge {{ $scoreClass }}">{{ $row->score ?? '-' }}</span>
                            </td>
                            <td class="center">
                                <span class="badge {{ $scholarshipClass }}">{{ $scholarshipLabel }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

</body>

</html>
