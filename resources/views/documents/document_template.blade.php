<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $appConfig->app_name ?? 'Gestion d\'Archivage' }} | Document interne</title>

    <style>
        @page {
            margin: 100px 50px;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
        }

        header {
            position: fixed;
            top: -70px;
            left: 0;
            right: 0;
            height: 50px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0;
            right: 0;
            height: 30px;
            text-align: center;
            font-size: 10px;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }

        .content {
            margin-top: 20px;
        }

        .title {
            text-align: center;
            text-transform: uppercase;
            font-size: 18px;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        .meta {
            margin-bottom: 20px;
            font-style: italic;
        }

        /* 🔥 IMPORTANT : évite coupure signature */
        .signature-block {
            margin-top: 60px;
            page-break-inside: avoid;
            break-inside: avoid;
            text-align: right;
        }

        .signature-box {
            display: inline-block;
            text-align: center;
            width: 250px;
        }

        .signature-image {
            margin-top: 10px;
            max-width: 180px;
            height: auto;
        }

    </style>
</head>

<body>

<header>
    <div style="float:left;font-weight:bold;">GESTION D'ARCHIVAGE</div>
    <div style="float:right;font-weight:bold;">Réf: {{ $document->reference }}</div>
</header>

<footer>
    Page <span class="pagenum"></span> -
    Généré le {{ date('d/m/Y H:i') }} -
    {{ $document->department->name ?? 'N/A' }}
</footer>

<main class="content">

    <div class="meta">
        Fait à Libreville, le {{ \Carbon\Carbon::now()->format('d/m/Y') }}<br>
        Auteur : {{ $document->user->name }}
    </div>

    <div class="title">{{ $document->title }}</div>

    <div class="body-text">
        {!! $document->content !!}
    </div>

    @if($document->is_signed && $document->signed_at)

    <div class="signature-block">

        <div class="signature-box">

            <strong>Signé électroniquement par</strong><br>

            <span>
                {{ optional($document->signer)->name ?? $document->user->name }}
            </span><br>

            <small>
                Le {{ \Carbon\Carbon::parse($document->signed_at)->format('d/m/Y à H:i') }}
            </small>

            <div>

                @if($document->signature_path)

                    @php
                        $path = storage_path('app/public/' . $document->signature_path);
                    @endphp

                    @if(file_exists($path))

                        @php
                            $data = base64_encode(file_get_contents($path));
                        @endphp

                        <img
                            class="signature-image"
                            src="data:image/png;base64,{{ $data }}"
                        >

                    @else
                        <p style="color:red;font-size:10px;">
                            Signature introuvable
                        </p>
                    @endif

                @else
                    <p style="font-weight:bold;">
                        DOCUMENT VALIDÉ
                    </p>
                @endif

            </div>

        </div>

    </div>

    @endif

</main>

<script type="text/php">
if (isset($pdf)) {
    $text = "Page {PAGE_NUM} / {PAGE_COUNT}";
    $size = 10;
    $font = $fontMetrics->getFont("Verdana");
    $width = $fontMetrics->get_text_width($text, $font, $size) / 2;
    $x = ($pdf->get_width() - $width) / 2;
    $y = $pdf->get_height() - 35;
    $pdf->page_text($x, $y, $text, $font, $size);
}
</script>

</body>
</html>
