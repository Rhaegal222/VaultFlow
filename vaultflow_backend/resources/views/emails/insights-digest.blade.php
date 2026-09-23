<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1e293b; max-width: 600px; margin: 0 auto;">
    <h2 style="color: #0f172a;">Novità della settimana</h2>
    <p style="color: #64748b; font-size: 13px;">
        Raccolte automaticamente da fonti ufficiali e riassunte da un'AI — verifica sempre prima di agire.
    </p>

    @foreach ($insights as $insight)
        <div style="padding: 16px 0; border-bottom: 1px solid #e2e8f0;">
            <span style="font-size: 10px; font-weight: bold; text-transform: uppercase; color: #3b82f6;">
                {{ $insight->category }}
            </span>
            <h3 style="margin: 4px 0; font-size: 16px;">
                <a href="{{ $insight->source_url }}" style="color: #0f172a; text-decoration: none;">
                    {{ $insight->title }}
                </a>
            </h3>
            @if ($insight->summary)
                <p style="color: #475569; font-size: 14px; margin: 4px 0;">{{ $insight->summary }}</p>
            @endif
            <p style="color: #94a3b8; font-size: 12px; margin: 0;">{{ $insight->source_name }}</p>
        </div>
    @endforeach

    <p style="color: #94a3b8; font-size: 12px; margin-top: 24px;">
        Puoi disattivare questa email dalle impostazioni dell'account in VaultFlow.
    </p>
</body>
</html>
