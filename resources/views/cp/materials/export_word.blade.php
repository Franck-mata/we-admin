<html xmlns:o="urn:schemas-microsoft-com:office:office" 
      xmlns:w="urn:schemas-microsoft-com:office:word" 
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Rapport des souscriptions - {{ $course->title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            color: #333333;
            margin: 20px;
        }
        h1 {
            font-size: 16pt;
            color: #0d6efd;
            text-align: center;
            margin-bottom: 5px;
        }
        h2 {
            font-size: 12pt;
            text-align: center;
            color: #6c757d;
            margin-top: 0;
            margin-bottom: 25px;
        }
        .header-box {
            border: 1px solid #dee2e6;
            background-color: #f8f9fa;
            padding: 12px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #000000;
            padding: 8px;
            text-align: left;
            font-size: 10pt;
        }
        th {
            background-color: #0d6efd;
            color: #ffffff;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .total-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h1>ISIPA SHAUMBA - KINSHASA</h1>
    <h2>LISTE OFFICIELLE DES SOUSCRIPTEURS AU SUPPORT DE COURS</h2>

    <div class="header-box">
        <strong>Intitulé du Cours :</strong> {{ $course->title }}<br>
        <strong>Code du Cours :</strong> {{ $course->code ?? 'N/A' }}<br>
        <strong>Prix unitaire :</strong> {{ number_format($course->price, 2) }} $<br>
        <strong>Nombre d'étudiants ayant payé :</strong> {{ $items->count() }}<br>
        <strong>Date d'édition :</strong> {{ date('d/m/Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 35px;">N°</th>
                <th>Nom</th>
                <th>Postnom</th>
                <th>Prénom</th>
                <th>Date Paiement</th>
                <th class="text-center">Montant Versé</th>
                <th class="text-center">Statut Remise</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $index => $item)
                @php $order = $item->order; @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $order->student_last_name }}</strong></td>
                    <td>{{ $order->student_middle_name }}</td>
                    <td>{{ $order->student_first_name }}</td>
                    <td>{{ $item->validated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="text-center">{{ number_format($item->unit_price, 2) }} $</td>
                    <td class="text-center">{{ $item->is_delivered ? 'Payé & Obtenu' : 'Payé (À remettre)' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Aucun souscripteur enregistré pour le moment.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="5" style="text-align: right;">TOTAL GÉNÉRAL PERÇU :</td>
                <td class="text-center">{{ number_format($items->sum('unit_price'), 2) }} $</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <br><br>
    <table style="border: none;">
        <tr style="border: none;">
            <td style="border: none; width: 50%;"></td>
            <td style="border: none; width: 50%; text-align: center;">
                Fait à Kinshasa, le {{ date('d/m/Y') }}<br>
                <strong>Le Chef de Promotion (CP / CPA)</strong>
            </td>
        </tr>
    </table>
</body>
</html>

