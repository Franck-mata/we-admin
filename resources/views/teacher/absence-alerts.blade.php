@extends('layouts.app')

@section('title', 'Alertes d’absence - WeAdmin')
@section('page-title', 'Alertes d’absence')

@section('sidebar-menu')
    <li class="nav-item">
        <a href="{{ route('teacher.dashboard') }}" class="nav-link">Tableau de bord</a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.today') }}" class="nav-link">Appel d’aujourd’hui</a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.absence-alerts.index') }}" class="nav-link active">Alertes d’absence</a>
    </li>
    <li class="nav-item">
        <a href="{{ route('teacher.students.index') }}" class="nav-link">Liste des étudiants</a>
    </li>
@endsection

@section('content')
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold">Demandes en attente ({{ $alerts->total() }})</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date de séance</th>
                            <th>Cours</th>
                            <th>Étudiant</th>
                            <th>Motif</th>
                            <th>Note facultative /10</th>
                            <th>Décision</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($alerts as $alert)
                            <tr>
                                <td>{{ $alert->classSession->starts_at->translatedFormat('d F Y') }}</td>
                                <td>{{ $alert->classSession->course->title }}</td>
                                <td class="fw-bold">{{ $alert->student->full_name }}</td>
                                <td>{{ $alert->reason }}</td>
                                <td>
                                    <input type="number" class="form-control form-control-sm absence-score-input"
                                        min="0" max="10" step="0.1" placeholder="Sans note"
                                        aria-label="Note facultative pour {{ $alert->student->full_name }}">
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="btn btn-success btn-sm review-alert-btn"
                                            data-url="{{ route('api.teacher.sessions.absence-alert.update', [$alert->classSession, $alert->student]) }}"
                                            data-decision="justified">
                                            Accepter
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm review-alert-btn"
                                            data-url="{{ route('api.teacher.sessions.absence-alert.update', [$alert->classSession, $alert->student]) }}"
                                            data-decision="rejected">
                                            Refuser
                                        </button>
                                    </div>
                                    <div class="small mt-1" role="status"></div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    Aucune alerte d’absence en attente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($alerts->hasPages())
            <div class="card-footer bg-white">{{ $alerts->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.review-alert-btn').forEach((button) => {
            button.addEventListener('click', async () => {
                const row = button.closest('tr');
                const score = row.querySelector('.absence-score-input').value;
                const status = row.querySelector('[role="status"]');

                row.querySelectorAll('.review-alert-btn').forEach((action) => {
                    action.disabled = true;
                });

                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            decision: button.dataset.decision,
                            score: button.dataset.decision === 'justified' && score !== '' ? score : null,
                        }),
                    });
                    const result = await response.json();

                    if (! response.ok) {
                        throw new Error(result.message || 'Impossible de traiter cette alerte.');
                    }

                    window.location.reload();
                } catch (error) {
                    status.textContent = error.message || 'Erreur réseau. Réessayez.';
                    row.querySelectorAll('.review-alert-btn').forEach((action) => {
                        action.disabled = false;
                    });
                }
            });
        });
    </script>
@endpush
