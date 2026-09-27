<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>{{ $dossier['title'] }}</title>
    <style>
        @page { margin: 28px 32px; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1e293b;
        }

        .header {
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }

        .header h1 {
            font-size: 18px;
            color: #312e81;
            margin: 0 0 4px 0;
        }

        .header .meta {
            font-size: 10px;
            color: #64748b;
        }

        .brand {
            float: right;
            font-size: 10px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        section {
            margin-bottom: 20px;
        }

        section h2 {
            font-size: 13px;
            color: #4f46e5;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 0 0 8px 0;
        }

        section p.narrative {
            margin: 0 0 8px 0;
            line-height: 1.5;
            color: #334155;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            text-align: left;
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }

        table th {
            background-color: #eef2ff;
            color: #312e81;
            font-weight: bold;
        }

        table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .footer {
            margin-top: 24px;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">VaultFlow</div>
        <h1>{{ $dossier['title'] }}</h1>
        <div class="meta">
            Generato per {{ $dossier['user']['name'] }} ({{ $dossier['user']['email'] }})
            &middot; {{ \Illuminate\Support\Carbon::parse($dossier['generated_at'])->translatedFormat('d/m/Y H:i') }}
        </div>
    </div>

    @foreach ($dossier['sections'] as $section)
        <section>
            <h2>{{ $section['title'] }}</h2>

            @if (!empty($section['narrative']))
                <p class="narrative">{{ $section['narrative'] }}</p>
            @endif

            @if (!empty($section['table']['rows']))
                <table>
                    <thead>
                        <tr>
                            @foreach ($section['table']['headers'] as $header)
                                <th>{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($section['table']['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endforeach

    <div class="footer">
        Documento generato automaticamente da VaultFlow &mdash; ad uso informativo, da verificare con il proprio consulente.
    </div>
</body>
</html>
