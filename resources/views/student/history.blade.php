@extends('layouts.app')

@section('title', 'Historique de présence - WeAdmin')
@section('page-title', 'Mon historique de présence')


@section('content')
@php
    $teamsAccount = \App\Models\TeamsAccount::where('user_id', Auth::id())->first();
@endphp

@if($teamsAccount)
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="bi bi-microsoft text-primary fs-3 me-3"></i>
                <div>
                    <strong class="d-block text-dark">Mes identifiants Microsoft Teams</strong>
                    <span class="small text-muted font-monospace">{{ $teamsAccount->teams_email }}</span>
                </div>
            </div>
            <div class="mt-2 mt-sm-0">
                <span class="badge bg-secondary p-2 me-2">Mot de passe : <span class="font-monospace text-warning">{{ $teamsAccount->initial_password }}</span></span>
                <span class="badge bg-success">Actif</span>
            </div>
        </div>
    </div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold">Mes absences et présences</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Cours</th>
                        <th>Présence</th>
                        <th>Absence</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        @php
                            $attendance = $session->attendances->first();
                            $absenceAlert = $session->absenceJustifications->first();
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $session->starts_at->translatedFormat('d F Y') }}</td>
                            <td>{{ $session->course->title }}</td>
                            <td>
                                @if($session->closed_at === null)
                                    @if($attendance?->status === 'confirmed')
                                        <span class="badge bg-success">Présent confirmé · {{ $attendance->score }}/10</span>
                                    @elseif($attendance?->status === 'pending')
                                        <span class="badge bg-warning text-dark">Scan en attente de validation</span>
                                    @else
                                        <span class="text-muted">Appel en cours</span>
                                    @endif
                                @elseif($attendance?->status === 'confirmed')
                                    <span class="badge bg-success">Présent · {{ $attendance->score }}/10</span>
                                @elseif($attendance?->status === 'pending')
                                    <span class="badge bg-warning text-dark">Présence non validée</span>
                                @elseif($attendance?->status === 'cancelled')
                                    <span class="badge bg-secondary">Scan annulé</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($absenceAlert?->status === 'pending')
                                    <span class="badge bg-warning text-dark">Alerte en attente</span>
                                @elseif($absenceAlert?->status === 'justified')
                                    <span class="badge bg-info text-dark">
                                        Justifiée{{ $absenceAlert->score !== null ? ' · '.$absenceAlert->score.'/10' : '' }}
                                    </span>
                                @elseif($absenceAlert?->status === 'rejected')
                                    <span class="badge bg-danger">Alerte refusée</span>
                                @elseif($session->closed_at === null)
                                    <span class="text-muted">Absence non comptabilisée avant la clôture</span>
                                @else
                                    <span class="text-muted">Non signalée</span>
                                @endif
                            </td>
                            <td>
                                @if((! $attendance || $attendance->status === 'cancelled') && $absenceAlert?->status !== 'pending' && $absenceAlert?->status !== 'justified')
                                    <form class="absence-alert-form" action="{{ route('api.student.absence-alert.store', $session) }}" method="POST">
                                        @csrf
                                        <label class="visually-hidden" for="absence-reason-{{ $session->id }}">Motif de l'absence</label>
                                        <textarea id="absence-reason-{{ $session->id }}" name="reason" class="form-control form-control-sm mb-2" rows="2" minlength="5" maxlength="1000" placeholder="Expliquez votre absence" required></textarea>
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Signaler cette absence</button>
                                        <div class="small mt-1" role="status"></div>
                                    </form>
                                @elseif($absenceAlert?->status === 'pending' || $absenceAlert?->status === 'justified')
                                    <span class="small text-muted">Demande déjà transmise</span>
                                @elseif($attendance?->status === 'pending')
                                    <span class="small text-muted">Présence en attente de validation</span>
                                @else
                                    <span class="small text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                Aucune séance terminée depuis votre inscription.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($sessions instanceof \Illuminate\Pagination\LengthAwarePaginator && $sessions->hasPages())
        <div class="card-footer bg-white">
            {{ $sessions->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.absence-alert-form').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = form.querySelector('button[type="submit"]');
                const status = form.querySelector('[role="status"]');
                button.disabled = true;
                status.textContent = '';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                        },
                        body: new FormData(form),
                    });
                    const result = await response.json();

                    if (! response.ok) {
                        throw new Error(result.message || 'Impossible d’envoyer votre alerte.');
                    }

                    window.location.reload();
                } catch (error) {
                    status.textContent = error.message || 'Erreur réseau. Réessayez.';
                    button.disabled = false;
                }
            });
        });
    </script>
@endpush
