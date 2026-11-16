@extends('layouts.app')

@section('title', 'Gestion des séances - WeAdmin')
@section('page-title', 'Séances de cours')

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
        <a href="{{ route('teacher.sessions.index') }}" class="nav-link active">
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
        <a href="{{ route('teacher.exports.index') }}" class="nav-link">
            <i class="bi bi-file-earmark-spreadsheet-fill"></i> Exports
        </a>
    </li>
@endsection

@section('content')
<div class="row mb-4">
    <div class="col-12">
        @if($activeSession)
            <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center shadow-sm">
                <div>
                    <h5 class="alert-heading mb-1"><i class="bi bi-broadcast"></i> Une séance est actuellement EN DIRECT</h5>
                    <p class="mb-0 small">
                        Début du cours : <strong>{{ $activeSession->starts_at->format('H:i') }}</strong> | 
                        Fin prévue : <strong>{{ $activeSession->ends_at->format('H:i') }}</strong> | 
                        Ouverture scans : <strong>{{ $activeSession->opens_at->format('H:i') }}</strong>
                    </p>
                </div>
                <div class="mt-2 mt-md-0 d-flex gap-2">
                    <a href="{{ route('teacher.today') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-eye"></i> Accéder à l'appel en direct
                    </a>
                    <form action="{{ route('teacher.sessions.close', $activeSession) }}" method="POST" onsubmit="return confirm('Voulez-vous vraiment clôturer cette séance maintenant ?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="bi bi-stop-circle"></i> Clôturer maintenant
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Ouvrir maintenant (RM-09) -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-lightning-charge-fill me-1"></i> <strong>Ouvrir une séance maintenant</strong>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Ouvre immédiatement la prise des présences. L'heure d'ouverture est fixée à l'instant présent.
                </p>
                <form action="{{ route('teacher.sessions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="open_now">
                    <input type="hidden" name="course_id" value="{{ $course->id }}">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Début officiel du cours (référence du barème) :</label>
                        <input type="datetime-local" name="starts_at" class="form-control" 
                               value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fin de la séance :</label>
                        <input type="datetime-local" name="ends_at" class="form-control" 
                               value="{{ now()->addHours(4)->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100" @disabled($activeSession !== null)>
                        <i class="bi bi-play-circle-fill me-1"></i> Ouvrir immédiatement
                    </button>
                    @if($activeSession)
                        <div class="form-text text-danger mt-1 small">
                            Une séance est déjà active. Clôturez-la avant d'en ouvrir une nouvelle (RM-11).
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Programmer une séance future (RM-09, RM-10) -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-secondary text-white">
                <i class="bi bi-calendar-plus me-1"></i> <strong>Programmer une séance future</strong>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    La séance s'ouvrira à l'heure prévue. Après l'appel nominal, clôturez-la pour comptabiliser les présences et absences.
                </p>
                <form action="{{ route('teacher.sessions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="schedule">
                    <input type="hidden" name="course_id" value="{{ $course->id }}">

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Ouverture des scans :</label>
                            <input type="datetime-local" name="opens_at" class="form-control" 
                                   value="{{ now()->addDay()->setTime(7, 30)->format('Y-m-d\TH:i') }}" required>
                            <div class="form-text small">Heure à laquelle les QR s'affichent.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Début officiel du cours :</label>
                            <input type="datetime-local" name="starts_at" class="form-control" 
                                   value="{{ now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i') }}" required>
                            <div class="form-text small">Référence pour le barème (10/10).</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fin de la séance :</label>
                        <input type="datetime-local" name="ends_at" class="form-control" 
                               value="{{ now()->addDay()->setTime(12, 0)->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-calendar2-check me-1"></i> Enregistrer la programmation
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Liste des séances -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Historique des séances</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Ouverture scans</th>
                        <th>Début cours</th>
                        <th>Fin prévue</th>
                        <th>Statut effectif</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        @php $status = $session->effective_status; @endphp
                        <tr>
                            <td class="fw-bold">{{ $session->starts_at->translatedFormat('d F Y') }}</td>
                            <td>{{ $session->opens_at->format('H:i') }}</td>
                            <td>{{ $session->starts_at->format('H:i') }}</td>
                            <td>{{ $session->ends_at->format('H:i') }}</td>
                            <td>
                                @if($status === 'open')
                                    <span class="badge bg-success"><i class="bi bi-play-circle me-1"></i>En direct (Ouverte)</span>
                                @elseif($status === 'awaiting_close')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Appel à clôturer</span>
                                @elseif($status === 'scheduled')
                                    <span class="badge bg-info text-dark"><i class="bi bi-clock me-1"></i>Programmée</span>
                                @elseif($status === 'cancelled')
                                    <span class="badge bg-secondary"><i class="bi bi-x-circle me-1"></i>Annulée</span>
                                @else
                                    <span class="badge bg-dark"><i class="bi bi-check-circle me-1"></i>Clôturée</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @if(in_array($status, ['open', 'awaiting_close'], true))
                                        <a href="{{ route('teacher.today') }}" class="btn btn-outline-success">
                                            <i class="bi bi-broadcast"></i> {{ $status === 'open' ? 'Appel en direct' : 'Terminer l’appel' }}
                                        </a>
                                        <form action="{{ route('teacher.sessions.close', $session) }}" method="POST" onsubmit="return confirm('Clôturer cette séance ?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-stop-circle"></i> Clôturer
                                            </button>
                                        </form>
                                    @elseif($status === 'scheduled')
                                        <form action="{{ route('teacher.sessions.cancel', $session) }}" method="POST" onsubmit="return confirm('Annuler cette séance programmée ?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-warning">
                                                <i class="bi bi-x-circle"></i> Annuler
                                            </button>
                                        </form>
                                        <form action="{{ route('teacher.sessions.destroy', $session) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette séance programmée ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    @else
                                        @if($status === 'closed')
                                            <a href="{{ route('teacher.archive.show', $session) }}" class="btn btn-outline-secondary">
                                                <i class="bi bi-archive"></i> Voir l'appel
                                            </a>
                                        @endif
                                        <form action="{{ route('teacher.sessions.destroy', $session) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette séance ? Toutes ses présences, absences, alertes et données associées seront supprimées.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Aucune séance enregistrée pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($sessions->hasPages())
        <div class="card-footer bg-white">
            {{ $sessions->links() }}
        </div>
    @endif
</div>
@endsection
