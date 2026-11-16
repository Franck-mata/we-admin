<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche de présence - Séance du {{ $session->starts_at->format('d/m/Y') }}</title>
    <style>
        body { font-family: "Helvetica Neue", Arial, sans-serif; font-size: 11px; color: #212529; margin: 20px; line-height: 1.4; }
        .header { border-bottom: 2px solid #003366; padding-bottom: 12px; margin-bottom: 16px; }
        .institution { font-size: 16px; font-weight: bold; color: #003366; text-transform: uppercase; }
        .title { font-size: 17px; font-weight: bold; margin-top: 4px; }
        .meta { font-size: 10px; color: #555; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 10px; }
        th, td { border: 1px solid #dee2e6; padding: 6px 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .section-title { font-size: 13px; font-weight: bold; margin-top: 20px; color: #003366; }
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
            🖨️ Imprimer la fiche / Enregistrer en PDF
        </button>
    </div>

    <div class="header">
        <div class="institution">{{ $session->course->institution_name }} (Campus Shaumba)</div>
        <div class="title">FICHE D'ÉMARGEMENT DE SÉANCE</div>
        <div class="meta">
            <strong>Cours :</strong> {{ $session->course->title }} ({{ $session->course->code }}) | 
            <strong>Date :</strong> {{ $session->starts_at->translatedFormat('l d F Y') }} | 
            <strong>Horaires :</strong> {{ $session->starts_at->format('H:i') }} à {{ $session->ends_at->format('H:i') }} | 
            <strong>Édité le :</strong> {{ $printedAt->format('d/m/Y à H:i') }}
        </div>
    </div>

    <div class="section-title">Étudiants présents confirmés ({{ $attendances->count() }})</div>
    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">N°</th>
                <th>Nom complet</th>
                <th class="text-center" style="width: 80px;">Cote /10</th>
                <th style="width: 120px;">Heure d'arrivée</th>
                <th style="width: 120px;">Mode de scan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $idx => $att)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $att->student->full_name }}</td>
                    <td class="text-center fw-bold">{{ $att->score }}</td>
                    <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                    <td>{{ strtoupper($att->source) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 15px;">Aucune présence confirmée pour cette séance.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title" style="color: #dc3545;">Absents répertoriés ({{ $absents->count() }})</div>
    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">N°</th>
                <th>Nom complet</th>
                <th style="width: 160px;">Statut</th>
                <th>Motif de justification</th>
            </tr>
        </thead>
        <tbody>
            @forelse($absents as $idx => $ab)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $ab->full_name }}</td>
                    <td>
                        @if($ab->is_justified)
                            Absence justifiée{{ $ab->absence_score !== null ? ' ('.$ab->absence_score.'/10)' : '' }}
                        @elseif($ab->absence_status === 'pending')
                            Alerte en attente
                        @elseif($ab->absence_status === 'rejected')
                            Alerte refusée (cote 0)
                        @else
                            Non justifiée (cote 0)
                        @endif
                    </td>
                    <td>{{ $ab->justification_reason ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 15px;">Aucun absent répertorié.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; display: flex; justify-content: space-between;">
        <div style="font-size: 9px; color: #777;">
            WeAdmin - Système officiel de présence par QR Code dynamique
        </div>
        <div style="text-align: right; width: 200px; border-top: 1px solid #333; padding-top: 5px;">
            Visa du Titulaire
        </div>
    </div>
</body>
</html>
