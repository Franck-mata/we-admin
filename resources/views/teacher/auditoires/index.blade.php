@extends('layouts.app')

@section('title', 'Gestion des Auditoires - WeAdmin')
@section('page-title', 'Gestion des Auditoires & Promotions')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-building-gear text-primary me-2"></i>Auditoires & Promotions</h4>
            <p class="text-muted small mb-0">Chaque auditoire fonctionne en indépendance (étudiants, présences, activités, délégués).</p>
        </div>
        <div>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newAuditoireModal">
                <i class="bi bi-plus-circle me-1"></i> Nouvel auditoire
            </button>
        </div>
    </div>
</div>

<div class="row g-4">
    @foreach($auditoires as $aud)
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm border-0 h-100 {{ $aud->code === 'AP2A' ? 'border-start border-4 border-primary' : '' }}">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge {{ $aud->code === 'AP2A' ? 'bg-primary' : 'bg-dark' }} fs-6">{{ $aud->code }}</span>
                        @if($aud->code === 'AP2A')
                            <span class="badge bg-light text-primary border ms-1">Principal</span>
                        @endif
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Actif</span>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold mb-2">{{ $aud->name }}</h6>
                    <p class="text-muted small mb-3">{{ $aud->description ?? 'Aucune description spécifique.' }}</p>

                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-2 bg-light rounded">
                                <div class="fw-bold fs-5 text-dark">{{ $aud->students_count }}</div>
                                <div class="small text-muted" style="font-size: 0.75rem;">Étudiants</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 bg-light rounded">
                                <div class="fw-bold fs-5 text-primary">{{ $aud->cp_count }}</div>
                                <div class="small text-muted" style="font-size: 0.75rem;">CP / CPA</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 bg-light rounded">
                                <div class="fw-bold fs-5 text-success">{{ $aud->sessions_count }}</div>
                                <div class="small text-muted" style="font-size: 0.75rem;">Séances</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white border-top-0 d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <a href="{{ route('teacher.students.index', ['auditoire_id' => $aud->id]) }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-people me-1"></i> Voir la liste
                    </a>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editAuditoireModal{{ $aud->id }}" title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </button>
                        @if($aud->code !== 'AP2A')
                            <form method="POST" action="{{ route('teacher.auditoires.destroy', $aud) }}" class="d-inline" onsubmit="return confirm('Supprimer cet auditoire vide ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Modifier Auditoire -->
        <div class="modal fade" id="editAuditoireModal{{ $aud->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('teacher.auditoires.update', $aud) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Modifier l'auditoire {{ $aud->code }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Code court</label>
                                <input type="text" name="code" class="form-control text-uppercase" value="{{ $aud->code }}" {{ $aud->code === 'AP2A' ? 'readonly' : '' }} required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nom complet</label>
                                <input type="text" name="name" class="form-control" value="{{ $aud->name }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Description</label>
                                <textarea name="description" class="form-control" rows="2">{{ $aud->description }}</textarea>
                            </div>
                            <div class="form-check">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="audActive{{ $aud->id }}" @checked($aud->is_active)>
                                <label class="form-check-label small" for="audActive{{ $aud->id }}">Auditoire actif</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
</div>

<!-- Modal Nouvel Auditoire -->
<div class="modal fade" id="newAuditoireModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-primary">
                    <i class="bi bi-building-add me-2"></i>Créer un nouvel auditoire
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form action="{{ route('teacher.auditoires.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Ce nouvel auditoire démarrera <strong>vide</strong> jusqu'à ce que des étudiants s'y inscrivent ou qu'un CP y soit affecté.
                    </div>

                    <div class="mb-3">
                        <label for="code" class="form-label small fw-bold">Code court de la promotion <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="code" class="form-control text-uppercase" placeholder="Ex: P1B, AP2C, L2..." required>
                        <div class="form-text small">Identifiant unique court pour les listes et les badges.</div>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-bold">Nom complet de la promotion <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="Ex: Préparatoire 1ère Année B" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label small fw-bold">Description / Campus</label>
                        <textarea name="description" id="description" class="form-control" rows="2" placeholder="Ex: Auditoire Shaumba - Vacation Jour..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Enregistrer l'auditoire
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
