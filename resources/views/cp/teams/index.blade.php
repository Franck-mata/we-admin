@extends('layouts.app')

@section('title', 'Gestion des Comptes Teams - WeAdmin')
@section('page-title', 'Comptes Microsoft Teams')


@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="p-3 bg-primary bg-opacity-10 text-primary rounded me-3">
                    <i class="bi bi-microsoft fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Total Comptes Teams</span>
                    <span class="fs-4 fw-bold">{{ $stats['total'] }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="p-3 bg-success bg-opacity-10 text-success rounded me-3">
                    <i class="bi bi-link-45deg fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Attribués (Liés)</span>
                    <span class="fs-4 fw-bold text-success">{{ $stats['linked'] }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="p-3 bg-warning bg-opacity-10 text-warning rounded me-3">
                    <i class="bi bi-person-x fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">En attente d'inscription</span>
                    <span class="fs-4 fw-bold text-warning">{{ $stats['unlinked'] }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="p-3 bg-info bg-opacity-10 text-info rounded me-3">
                    <i class="bi bi-check2-all fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Consultés / Acquittés</span>
                    <span class="fs-4 fw-bold text-info">{{ $stats['acknowledged'] }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center">
        <h5 class="card-title m-0 fw-bold text-dark">
            <i class="bi bi-list-ul me-1 text-primary"></i> Répertoire des comptes Teams
        </h5>
        <div class="d-flex gap-2 mt-2 mt-sm-0">
            <!-- Bouton synchronisation auto -->
            <form action="{{ route('cp.teams.sync') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Synchroniser les noms
                </button>
            </form>

            <!-- Bouton modal Import CSV -->
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="bi bi-file-earmark-arrow-up me-1"></i> Importer un fichier CSV / Excel
            </button>
        </div>
    </div>

    <div class="card-body p-3 border-bottom bg-light">
        <form method="GET" action="{{ route('cp.teams.index') }}" class="row g-2">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Rechercher par nom ou adresse Teams..." value="{{ $search }}">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filtrer</button>
            </div>
            @if($search)
                <div class="col-md-2">
                    <a href="{{ route('cp.teams.index') }}" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                </div>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Nom complet (Fichier Teams)</th>
                        <th>Email Microsoft Teams</th>
                        <th>Mot de passe</th>
                        <th>Compte WeAdmin Lié</th>
                        <th class="text-center">Statut Étudiant</th>
                        <th class="text-end">Attribution Manuelle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($accounts as $index => $acc)
                        <tr>
                            <td>{{ $accounts->firstItem() + $index }}</td>
                            <td>
                                <strong>{{ $acc->full_name }}</strong>
                            </td>
                            <td>
                                <span class="font-monospace text-primary small">{{ $acc->teams_email }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $acc->initial_password }}</span>
                            </td>
                            <td>
                                @if($acc->user)
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>
                                        {{ $acc->user->last_name }} {{ $acc->user->first_name }}
                                        ({{ strtoupper($acc->user->role) }})
                                    </span>
                                @else
                                    <span class="badge bg-warning text-dark">Non lié</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($acc->is_acknowledged)
                                    <span class="badge bg-info text-dark" title="L'étudiant a consulté et masqué la carte">
                                        <i class="bi bi-eye-check me-1"></i> Reçu
                                    </span>
                                @else
                                    <span class="badge bg-secondary">Non consulté</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#linkModal{{ $acc->id }}">
                                    <i class="bi bi-person-gear"></i> Relier
                                </button>
                            </td>
                        </tr>

                        <!-- Modal d'attribution manuelle -->
                        <div class="modal fade" id="linkModal{{ $acc->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content text-start">
                                    <form action="{{ route('cp.teams.link', $acc) }}" method="POST">
                                        @csrf
                                        <div class="modal-header">
                                            <h5 class="modal-title">Associer ce compte Teams</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="small text-muted mb-3">
                                                Compte Teams : <strong>{{ $acc->full_name }}</strong> ({{ $acc->teams_email }})
                                            </p>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Sélectionner l'utilisateur WeAdmin correspondant :</label>
                                                <select name="user_id" class="form-select">
                                                    <option value="">-- Aucun utilisateur (délier) --</option>
                                                    @foreach($users as $u)
                                                        <option value="{{ $u->id }}" {{ $acc->user_id === $u->id ? 'selected' : '' }}>
                                                            {{ $u->last_name }} {{ $u->middle_name }} {{ $u->first_name }} ({{ $u->email }} - {{ strtoupper($u->role) }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer l'association</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                Aucun compte Teams trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($accounts->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $accounts->links() }}
        </div>
    @endif
</div>

<!-- Modal Import CSV -->
<div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content text-start">
            <form action="{{ route('cp.teams.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-file-earmark-arrow-up me-1"></i> Importer des comptes Teams</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Téléversez un fichier CSV comportant les colonnes suivantes :<br>
                        <code>Nom complet, Adresse email Teams, Mot de passe</code>
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fichier CSV (.csv) :</label>
                        <input type="file" name="file" class="form-control" accept=".csv,.txt" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary btn-sm">Lancer l'importation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
