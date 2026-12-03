<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Fiche de présence - {{ $session->starts_at->format('d/m/Y') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10.5pt; color: #222; margin: 20px; }
        h1 { font-size: 15pt; color: #003366; text-align: center; margin-bottom: 4px; }
        h2 { font-size: 11.5pt; color: #555; text-align: center; margin-top: 0; margin-bottom: 18px; }
        .meta { border: 1px solid #ccc; background: #f8f9fa; padding: 10px; margin-bottom: 16px; font-size: 9.5pt; }
        .section-title { font-size: 12pt; font-weight: bold; color: #003366; margin-top: 16px; margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; font-size: 9.5pt; }
        th { background-color: #003366; color: #fff; font-weight: bold; }
        th.absent { background-color: #b02a37; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h1>{{ $session->course->institution_name ?? 'ISIPA SHAUMBA' }}</h1>
    <h2>FICHE D'ÉMARGEMENT DU JOUR ({{ $session->auditoire?->code ?? $session->course->promotion ?? 'AP2A' }})</h2>

    <div class="meta">
        <strong>Cours :</strong> {{ $session->course->title }} ({{ $session->course->code }})<br>
        <strong>Date :</strong> {{ $session->starts_at->translatedFormat('l d F Y') }} |
        <strong>Horaires :</strong> {{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}<br>
        <strong>Édité le :</strong> {{ $printedAt->format('d/m/Y à H:i') }}
    </div>

    <div class="section-title">Étudiants présents confirmés ({{ $attendances->count() }})</div>
    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">N°</th>
                <th>Nom complet</th>
                <th style="width: 75px;" class="text-center">Cote /10</th>
                <th style="width: 100px;">Heure d'arrivée</th>
                <th style="width: 110px;">Origine</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $idx => $att)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $att->student->full_name }}</strong></td>
                    <td class="text-center">{{ $att->score }}</td>
                    <td>{{ $att->arrived_at->format('H:i:s') }}</td>
                    <td>{{ $att->source }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Aucune présence confirmée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title" style="color: #b02a37;">Absents répertoriés ({{ $absents->count() }})</div>
    <table>
        <thead>
            <tr>
                <th class="absent text-center" style="width: 35px;">N°</th>
                <th class="absent">Nom complet</th>
                <th class="absent" style="width: 140px;">Statut</th>
                <th class="absent">Motif de justification</th>
            </tr>
        </thead>
        <tbody>
            @forelse($absents as $idx => $ab)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $ab->full_name }}</td>
                    <td>
                        @if($ab->absence_status === 'justified')
                            Justifiée{{ $ab->absence_score !== null ? ' ('.$ab->absence_score.'/10)' : '' }}
                        @elseif($ab->absence_status === 'pending')
                            Alerte en attente
                        @elseif($ab->absence_status === 'rejected')
                            Alerte refusée
                        @else
                            Non justifiée (0/10)
                        @endif
                    </td>
                    <td>{{ $ab->justification_reason ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Aucun absent répertorié.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
