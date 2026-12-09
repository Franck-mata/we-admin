@extends('layouts.app')

@section('title', 'Gestion des Comptes Teams - WeAdmin')
@section('page-title', 'Comptes Microsoft Teams')


@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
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
    <div class="col-6 col-xl-3">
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
    <div class="col-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="p-3 bg-warning bg-opacity-10 text-warning rounded me-3">
                    <i class="bi bi-person-x fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">En attente</span>
                    <span class="fs-4 fw-bold text-warning">{{ $stats['unlinked'] }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="p-3 bg-info bg-opacity-10 text-info rounded me-3">
                    <i class="bi bi-check2-all fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Consultés</span>
                    <span class="fs-4 fw-bold text-info">{{ $stats['acknowledged'] }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="card-title m-0 fw-bold text-dark">
            <i class="bi bi-list-ul me-1 text-primary"></i> Répertoire des comptes Teams
        </h5>
        <div class="d-flex flex-wrap gap-2">
            <!-- Bouton synchronisation auto -->
            <form action="{{ route('cp.teams.sync') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Lier automatiquement les noms
                </button>
            </form>

            <!-- Bouton modal Import Excel / CSV -->
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="bi bi-file-earmark-arrow-up me-1"></i> Importer Excel / CSV
            </button>
        </div>
    </div>

    <div class="card-body p-3 border-bottom bg-light">
        <form method="GET" action="{{ route('cp.teams.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Rechercher par nom ou adresse Teams..." value="{{ $search }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="all" @selected(($statusFilter ?? 'all') === 'all')>Tous les comptes</option>
                    <option value="unlinked" @selected(($statusFilter ?? '') === 'unlinked')>Non liés uniquement</option>
                    <option value="linked" @selected(($statusFilter ?? '') === 'linked')>Déjà liés uniquement</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Rechercher</button>
            </div>
            @if($search || ($statusFilter ?? 'all') !== 'all')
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
                        <th class="text-end">Attribution Rapide</th>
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
                                        {{ $acc->user->full_name }}
                                        ({{ strtoupper($acc->user->role) }}{{ $acc->user->auditoire ? ' · '.$acc->user->auditoire->code : '' }})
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
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-open-teams-link"
                                        data-link-url="{{ route('cp.teams.link', $acc) }}"
                                        data-teams-name="{{ $acc->full_name }}"
                                        data-teams-email="{{ $acc->teams_email }}"
                                        data-current-user-id="{{ $acc->user_id ?? '' }}"
                                        data-current-user-name="{{ $acc->user?->full_name ?? '' }}">
                                    <i class="bi bi-search me-1"></i> Relier
                                </button>
                            </td>
                        </tr>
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

<!-- Modal réutilisable d'association avec recherche rapide (zéro liste déroulante géante) -->
<div class="modal fade" id="teamsLinkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content text-start">
            <form id="teams-link-form" method="POST" action="#">
                @csrf
                <input type="hidden" name="user_id" id="teams_link_user_id">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-link-45deg text-primary me-1"></i> Relier un compte Teams
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="p-2 bg-light rounded border small mb-3">
                        <div>Compte Teams : <strong id="teams_modal_name"></strong></div>
                        <div class="text-muted font-monospace" id="teams_modal_email"></div>
                    </div>

                    <label class="form-label small fw-bold">Recherche rapide par nom, postnom, prénom ou e-mail :</label>
                    <div class="position-relative mb-2">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" id="teams_user_search_input" class="form-control" placeholder="Tapez au moins 2 lettres..." autocomplete="off">
                            <button type="button" id="teams_user_unlink_btn" class="btn btn-outline-danger" title="Délier ce compte">
                                Délier
                            </button>
                        </div>
                        <div id="teams_user_search_results" class="list-group position-absolute w-100 shadow-lg d-none" style="z-index: 1060; max-height: 230px; overflow-y: auto;"></div>
                    </div>

                    <div id="teams_user_selected_pill" class="alert alert-success py-2 px-3 small d-none mb-0"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer l'association</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Excel / CSV -->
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
                        Importez un fichier <strong>Excel (.xlsx)</strong> ou <strong>CSV (.csv)</strong> contenant les colonnes :<br>
                        <code>Nom complet (ou Nom / Postnom / Prénom), Email Teams, Mot de passe</code>.<br>
                        La liaison automatique associera chaque étudiant à son compte WeAdmin.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Fichier Excel / CSV (.xlsx, .csv) :</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.csv,.txt" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary btn-sm">Importer & Lier automatiquement</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('teamsLinkModal');
    const modal = modalEl && window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    const form = document.getElementById('teams-link-form');
    const hiddenUserId = document.getElementById('teams_link_user_id');
    const modalName = document.getElementById('teams_modal_name');
    const modalEmail = document.getElementById('teams_modal_email');
    const searchInput = document.getElementById('teams_user_search_input');
    const resultsBox = document.getElementById('teams_user_search_results');
    const selectedPill = document.getElementById('teams_user_selected_pill');
    const unlinkBtn = document.getElementById('teams_user_unlink_btn');
    let debounceTimer = null;

    function updateSelectedPill(name, extra = '') {
        selectedPill.textContent = '';
        const icon = document.createElement('i');
        if (name) {
            icon.className = 'bi bi-check-circle-fill me-1';
            selectedPill.appendChild(icon);
            selectedPill.appendChild(document.createTextNode('Utilisateur sélectionné : '));
            const strongName = document.createElement('strong');
            strongName.textContent = name;
            selectedPill.appendChild(strongName);
            if (extra) {
                selectedPill.appendChild(document.createTextNode(' ' + extra));
            }
            selectedPill.className = 'alert alert-success py-2 px-3 small mb-0';
        } else {
            icon.className = 'bi bi-dash-circle me-1';
            selectedPill.appendChild(icon);
            selectedPill.appendChild(document.createTextNode('Aucun utilisateur lié (compte libre)'));
            selectedPill.className = 'alert alert-secondary py-2 px-3 small mb-0';
        }
    }

    document.querySelectorAll('.btn-open-teams-link').forEach(btn => {
        btn.addEventListener('click', () => {
            form.action = btn.dataset.linkUrl;
            modalName.textContent = btn.dataset.teamsName || '';
            modalEmail.textContent = btn.dataset.teamsEmail || '';
            hiddenUserId.value = btn.dataset.currentUserId || '';
            searchInput.value = '';
            resultsBox.classList.add('d-none');
            resultsBox.innerHTML = '';
            updateSelectedPill(btn.dataset.currentUserName || '');
            if (modal) modal.show();
            setTimeout(() => searchInput.focus(), 250);
        });
    });

    if (unlinkBtn) {
        unlinkBtn.addEventListener('click', () => {
            hiddenUserId.value = '';
            searchInput.value = '';
            resultsBox.classList.add('d-none');
            updateSelectedPill('');
        });
    }

    if (searchInput && resultsBox) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim();
            clearTimeout(debounceTimer);
            if (q.length < 2) {
                resultsBox.classList.add('d-none');
                resultsBox.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`{{ route('api.cp.users.search') }}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(users => {
                    resultsBox.innerHTML = '';
                    if (!Array.isArray(users) || users.length === 0) {
                        resultsBox.innerHTML = '<div class="list-group-item small text-muted">Aucun utilisateur trouvé pour cette recherche.</div>';
                    } else {
                        users.forEach(u => {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'list-group-item list-group-item-action py-2 text-start';

                            const titleRow = document.createElement('div');
                            titleRow.className = 'fw-bold small';
                            titleRow.textContent = (u.full_name || '') + ' ';
                            const roleBadge = document.createElement('span');
                            roleBadge.className = 'badge bg-secondary ms-1';
                            roleBadge.textContent = u.role || '';
                            titleRow.appendChild(roleBadge);
                            item.appendChild(titleRow);

                            const metaRow = document.createElement('div');
                            metaRow.className = 'text-muted';
                            metaRow.style.fontSize = '0.75rem';
                            metaRow.textContent = (u.auditoire_code || '') + (u.email ? ' • ' + u.email : '');
                            item.appendChild(metaRow);

                            item.addEventListener('click', () => {
                                hiddenUserId.value = u.id;
                                searchInput.value = u.full_name || '';
                                updateSelectedPill(u.full_name || '', `(${u.role || ''} · ${u.auditoire_code || ''})`);
                                resultsBox.classList.add('d-none');
                            });
                            resultsBox.appendChild(item);
                        });
                    }
                    resultsBox.classList.remove('d-none');
                })
                .catch(() => {});
            }, 220);
        });
    }
});
</script>
@endpush
