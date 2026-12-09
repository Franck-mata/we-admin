<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste Activité - {{ $session->course->title }} ({{ $session->starts_at->format('d/m/Y') }})</title>
    <style>
        body { font-family: "Helvetica Neue", Arial, sans-serif; font-size: 11px; color: #212529; margin: 20px; line-height: 1.4; }
        .header { border-bottom: 2px solid #003366; padding-bottom: 12px; margin-bottom: 16px; }
        .institution { font-size: 16px; font-weight: bold; color: #003366; text-transform: uppercase; }
        .title { font-size: 17px; font-weight: bold; margin-top: 4px; }
        .meta { font-size: 10px; color: #555; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 10px; }
        th, td { border: 1px solid #dee2e6; padding: 6px 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .print-btn { background: #007bff; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-size: 13px; margin-bottom: 15px; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: right;">
        <button class="print-btn" onclick="window.print()">
            Imprimer la liste / Enregistrer en PDF
        </button>
    </div>

    <div class="header">
        <div class="institution">{{ $session->course->institution_name ?? 'ISIPA Shaumba' }} — Activité CP / CPA</div>
        <div class="title">LISTE DES PRÉSENCES : {{ $session->course->title }}</div>
        <div class="meta">
            <strong>Auditoire :</strong> {{ $session->auditoire?->code ?? 'AP2A' }} |
            <strong>Date :</strong> {{ $session->starts_at->translatedFormat('l d F Y') }} |
            <strong>Horaires :</strong> {{ $session->starts_at->format('H:i') }} à {{ $session->ends_at->format('H:i') }} |
            <strong>Édité le :</strong> {{ $printedAt->format('d/m/Y à H:i') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">N°</th>
                <th>Nom</th>
                <th>Postnom</th>
                <th>Prénom</th>
                <th class="text-center" style="width: 80px;">Cote /10</th>
                <th style="width: 110px;">Heure d'arrivée</th>
                <th style="width: 110px;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $idx => $att)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $att->student->last_name }}</td>
                    <td>{{ $att->student->middle_name ?? '-' }}</td>
                    <td>{{ $att->student->first_name }}</td>
                    <td class="text-center fw-bold">{{ $att->score }}</td>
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
