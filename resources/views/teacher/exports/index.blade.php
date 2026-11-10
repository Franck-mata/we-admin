@extends('layouts.app')

@section('title', 'Centre des exports - WeAdmin')
@section('page-title', 'Exports PDF et Excel')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('teacher.dashboard') }}" class="nav-link">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.today') }}" class="nav-link">
            <i class="bi bi-calendar-check"></i> Appel d'aujourd'hui
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.sessions.index') }}" class="nav-link">
            <i class="bi bi-clock-history"></i> Séances
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.students.index') }}" class="nav-link">
            <i class="bi bi-mortarboard-fill"></i> Liste des étudiants
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.cp-accounts.index') }}" class="nav-link">
            <i class="bi bi-people-fill"></i> Comptes CP / CPA
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.settings.edit') }}" class="nav-link">
            <i class="bi bi-gear-fill"></i> Réglages du cours
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.exports.index') }}" class="nav-link active">
            <i class="bi bi-file-earmark-spreadsheet-fill"></i> Exports
        </a>
    </li>
@endsection

@section('content')
<!-- Avertissement si présences pending subsistent (Section 4.4) -->
@if($pendingCount > 0)
    <div class="alert alert-warning d-flex align-items-center shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
        <div>
            <h6 class="alert-heading mb-1 fw-bold">Attention : {{ $pendingCount }} présence(s) en attente</h6>
            <div class="small">
                Des scans sont actuellement en attente de confirmation. Selon la règle RM-15, les présences en attente ne figurent pas dans les cotes exportées. Il est recommandé de valider l'appel avant d'exporter.
            </div>
        </div>
    </div>
@endif

<div class="row g-4 mb-4">
    <!-- Export 1 : Bilan global du cours -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-collection text-primary me-2"></i>Bilan complet du cours</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Bilan officiel conforme à la section 4.4 avec calcul du taux de présence, moyenne /10 (absences non justifiées pesant 0) et matrice complète étudiants × séances.
                </p>
                <div class="alert alert-light border small text-muted mb-4">
                    <ul class="mb-0 ps-3">
                        <li><strong>Excel (.xls) :</strong> Contient 2 feuilles (Bilan global récapitulatif + Matrice détaillée de chaque séance).</li>
                        <li><strong>PDF imprimable :</strong> Document A4 avec en-tête institutionnel ISIPA Shaumba.</li>
                    </ul>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('teacher.exports.course.excel') }}" class="btn btn-success flex-fill">
                        <i class="bi bi-file-earmark-excel me-1"></i> Télécharger en Excel
                    </a>
                    <a href="{{ route('teacher.exports.course.pdf') }}" class="btn btn-danger flex-fill" target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Imprimer / PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Export 2 : Fiche d'une séance spécifique -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-calendar2-day text-primary me-2"></i>Fiche de présence d'une séance</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Export de la liste d'émargement d'une journée précise, incluant l'heure exacte d'arrivée, la cote obtenue et la liste des absents avec motif.
                </p>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Sélectionner la séance :</label>
                    <select id="session-selector" class="form-select">
                        @foreach($sessions as $s)
                            <option value="{{ $s->id }}">
                                Séance du {{ $s->starts_at->translatedFormat('d F Y') }} ({{ $s->starts_at->format('H:i') }} - {{ $s->ends_at->format('H:i') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="button" id="btn-session-excel" class="btn btn-outline-success flex-fill">
                        <i class="bi bi-file-earmark-excel me-1"></i> Excel de la séance
                    </button>
                    <button type="button" id="btn-session-pdf" class="btn btn-outline-danger flex-fill">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Fiche PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selector = document.getElementById('session-selector');
    const btnExcel = document.getElementById('btn-session-excel');
    const btnPdf = document.getElementById('btn-session-pdf');

    if (!selector || selector.options.length === 0) return;

    btnExcel.addEventListener('click', function () {
        const id = selector.value;
        window.location.href = `/teacher/exports/sessions/${id}/excel`;
    });

    btnPdf.addEventListener('click', function () {
        const id = selector.value;
        window.open(`/teacher/exports/sessions/${id}/pdf`, '_blank');
    });
});
</script>
@endpush

