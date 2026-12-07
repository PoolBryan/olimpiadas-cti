<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 25px 30px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #1a1a2e;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
        }

        .subtitle {
            font-size: 11px;
            color: #475569;
            margin-bottom: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f1f5f9;
            text-align: left;
            padding: 6px 8px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 6px 8px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 10px;
        }

        .center {
            text-align: center;
        }
    </style>
</head>

<body>

    <h1>Resultados Universitarios{{ $olympic ? ' — ' . $olympic->name : '' }}</h1>
    <p class="subtitle">
        {{ $career ? 'Carrera: ' . $career->name_large : 'Todas las carreras' }}
        &nbsp;·&nbsp;
        {{ $cycle ? 'Ciclo: ' . $cycle->name_large : 'Todos los ciclos' }}
        &nbsp;·&nbsp;
        {{ $results->count() }} participante(s)
    </p>

    <table>
        <thead>
            <tr>
                <th class="center">Pos.</th>
                <th>DNI</th>
                <th>Nombre completo</th>
                <th>Carrera</th>
                <th>Ciclo</th>
                <th class="center">Puntaje</th>
                <th class="center">Beca</th>
            </tr>
        </thead>
        <tbody>
            @php
                $scholarshipLabels = ['SB' => 'Sin beca', 'BC' => 'Beca completa', 'BM' => 'Media beca'];
            @endphp
            @foreach ($results as $result)
                <tr>
                    <td class="center">{{ $result->position ?? '-' }}</td>
                    <td>{{ $result->person->identify_number ?? '-' }}</td>
                    <td>
                        {{ $result->person->firstname ?? '' }}
                        {{ $result->person->lastname_father ?? '' }}
                        {{ $result->person->lastname_mom ?? '' }}
                    </td>
                    <td>{{ $result->career->name_large ?? '-' }}</td>
                    <td>{{ $result->cycle->name_large ?? '-' }}</td>
                    <td class="center">{{ $result->score }}</td>
                    <td class="center">{{ $scholarshipLabels[$result->type_scholarship] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>

</html>
