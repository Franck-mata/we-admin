<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Liste Activité - {{ $session->course->title }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10.5pt; color: #222; margin: 20px; }
        h1 { font-size: 15pt; color: #003366; text-align: center; margin-bottom: 4px; }
        h2 { font-size: 11.5pt; color: #555; text-align: center; margin-top: 0; margin-bottom: 18px; }
        .meta { border: 1px solid #ccc; background: #f8f9fa; padding: 10px; margin-bottom: 16px; font-size: 9.5pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; font-size: 9.5pt; }
        th { background-color: #003366; color: #fff; font-weight: bold; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h1>{{ $session->course->institution_name ?? 'ISIPA SHAUMBA' }} — ACTIVITÉ CP / CPA</h1>
    <h2>LISTE DES PRÉSENCES : {{ $session->course->title }}</h2>

    <div class="meta">
        <strong>Auditoire :</strong> {{ $session->auditoire?->code ?? 'AP2A' }} |
        <strong>Date :</strong> {{ $session->starts_at->translatedFormat('l d F Y') }} |
        <strong>Horaires :</strong> {{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}<br>
        <strong>Responsable :</strong> {{ $session->owner?->full_name ?? '-' }} |
        <strong>Édité le :</strong> {{ $printedAt->format('d/m/Y à H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">N°</th>
                <th>Nom</th>
                <th>Postnom</th>
                <th>Prénom</th>
                <th style="width: 80px;" class="text-center">Cote /10</th>
                <th style="width: 110px;">Heure d'arrivée</th>
                <th style="width: 110px;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $idx => $att)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $att->student->last_name }}</strong></td>
                    <td>{{ $att->student->middle_name ?? '-' }}</td>
                    <td>{{ $att->student->first_name }}</td>
                    <td class="text-center">{{ $att->score }}</td>
                    <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                    <td>
                        @if($att->status === 'confirmed') Confirmé
                        @elseif($att->status === 'pending') En attente
                        @else Annulé
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Aucun participant enregistré pour cette activité.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
