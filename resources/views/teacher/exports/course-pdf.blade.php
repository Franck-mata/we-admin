<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bilan officiel du cours - {{ $course->title }}</title>
    <style>
        body { font-family: "Helvetica Neue", Arial, sans-serif; font-size: 11px; color: #212529; margin: 20px; line-height: 1.4; }
        .header { border-bottom: 2px solid #003366; padding-bottom: 12px; margin-bottom: 16px; }
        .institution { font-size: 16px; font-weight: bold; color: #003366; text-transform: uppercase; }
        .title { font-size: 18px; font-weight: bold; margin-top: 4px; }
        .meta { font-size: 10px; color: #555; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 10px; }
        th, td { border: 1px solid #dee2e6; padding: 6px 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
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
            🖨️ Imprimer ce document / Enregistrer en PDF
        </button>
    </div>

    <div class="header">
        <div class="institution">{{ $course->institution_name }} (Campus Shaumba)</div>
        <div class="title">BILAN GÉNÉRAL DE PRÉSENCE ET PONCTUALITÉ</div>
        <div class="meta">
            <strong>Cours :</strong> {{ $course->title }} ({{ $course->code }}) | 
            <strong>Titulaire :</strong> {{ $course->teacher->full_name }} | 
            <strong>Année académique :</strong> {{ $course->academic_year }} | 
            <strong>Édité le :</strong> {{ $printedAt->format('d/m/Y à H:i') }}
        </div>
    </div>

    <!-- Tableau officiel conforme à la section 4.4 :
         N° | Nom | Postnom | Prénom | Séances comptabilisées | Présent à l'heure | Présent en retard | Absences justifiées | Absences non justifiées | Somme des cotes | Moyenne /10 | Taux de présence -->
    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">N°</th>
                <th>Nom</th>
                <th>Postnom</th>
                <th>Prénom</th>
                <th class="text-center">Séances comptab.</th>
                <th class="text-center">À l'heure</th>
                <th class="text-center">En retard</th>
                <th class="text-center">Abs. Just.</th>
                <th class="text-center">Abs. Non just.</th>
                <th class="text-center">Total cotes</th>
                <th class="text-center">Moyenne /10</th>
                <th class="text-center">Taux présence</th>
            </tr>
        </thead>
        <tbody>
            @forelse($leaderboard as $idx => $row)
                @php $st = $row['student']; $s = $row['stats']; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $st->last_name }}</td>
                    <td>{{ $st->middle_name ?? '-' }}</td>
                    <td>{{ $st->first_name }}</td>
                    <td class="text-center">{{ $s['counted_sessions'] }}</td>
                    <td class="text-center">{{ $s['on_time_count'] }}</td>
                    <td class="text-center">{{ $s['late_count'] }}</td>
                    <td class="text-center">{{ $s['justified_count'] }}</td>
                    <td class="text-center">{{ $s['unjustified_count'] }}</td>
                    <td class="text-center">{{ $s['total_score'] }}</td>
                    <td class="text-center fw-bold">{{ number_format($s['average_score'], 1) }}</td>
                    <td class="text-center fw-bold">{{ $s['attendance_rate'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center" style="padding: 20px;">Aucun étudiant inscrit.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; display: flex; justify-content: space-between;">
        <div style="font-size: 9px; color: #777;">
            * Les absences non justifiées sont comptabilisées comme une cote de 0/10 (Règle RM-13).<br>
            * Les absences justifiées sont exclues du calcul (Règle RM-19).
        </div>
        <div style="text-align: right; width: 200px; border-top: 1px solid #333; padding-top: 5px;">
            Signature du Titulaire
        </div>
    </div>
</body>
</html>

