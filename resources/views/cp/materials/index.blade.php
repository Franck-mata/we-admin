@extends('layouts.app')

@section('title', 'Gestion des Supports de Cours - WeAdmin')
@section('page-title', 'Gestion des Supports de Cours')


@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <!-- Entête style onglets (façon Word / Office) -->
            <div class="card-header bg-light border-bottom p-0">
                <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="materialTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold {{ $activeTab === 'courses' ? 'active text-primary' : 'text-dark' }}" 
                                id="courses-tab" data-bs-toggle="tab" data-bs-target="#courses-content" type="button" role="tab">
                            <i class="bi bi-journal-plus me-1 text-primary"></i> Cours & Supports
                            <span class="badge bg-secondary ms-1">{{ $courses->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold {{ $activeTab === 'pending' ? 'active text-danger' : 'text-dark' }}" 
                                id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending-content" type="button" role="tab">
                            <i class="bi bi-hourglass-split me-1 text-warning"></i> Commandes en attente
                            @if($pendingOrders->count() > 0)
                                <span class="badge bg-danger ms-1">{{ $pendingOrders->count() }}</span>
                            @endif
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold {{ $activeTab === 'validated' ? 'active text-success' : 'text-dark' }}" 
                                id="validated-tab" data-bs-toggle="tab" data-bs-target="#validated-content" type="button" role="tab">
                            <i class="bi bi-check-circle-fill me-1 text-success"></i> Commandes validées
                            <span class="badge bg-success ms-1">{{ $validatedOrders->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-dark" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual-content" type="button" role="tab">
                            <i class="bi bi-person-plus-fill me-1 text-primary"></i> Achat Manuel Étudiant
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <div class="tab-content" id="materialTabsContent">

                    <!-- ========================================================================= -->
                    <!-- ONGLET 1 : COURS & AJOUT D'UN NOUVEAU SUPPORT (Prix par défaut: 10 $)     -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade {{ $activeTab === 'courses' ? 'show active' : '' }}" id="courses-content" role="tabpanel">
                        <div class="row g-4">
                            <!-- Formulaire d'ajout -->
                            <div class="col-lg-4">
                                <div class="p-3 bg-light rounded border">
                                    <h5 class="fw-bold text-dark mb-3">
                                        <i class="bi bi-plus-circle text-primary me-1"></i> Ajouter un nouveau support
                                    </h5>
                                    <form action="{{ route('cp.materials.courses.store') }}" method="POST">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Libellé du cours / support <span class="text-danger">*</span></label>
                                            <input type="text" name="title" class="form-control" required placeholder="Ex: Algorithmique & Programmation">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Code du cours (optionnel)</label>
                                            <input type="text" name="code" class="form-control" placeholder="Ex: INFO102">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Prix du support ($)</label>
                                            <div class="input-group">
                                                <input type="number" step="0.5" name="price" class="form-control" value="10.00" required>
                                                <span class="input-group-text">$</span>
                                            </div>
                                            <div class="form-text">Prix par défaut fixé à 10 $.</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Description / Remarques</label>
                                            <textarea name="description" rows="3" class="form-control" placeholder="Détails sur le syllabus, nombre de pages..."></textarea>
                                        </div>

                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-save me-1"></i> Enregistrer le support
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Liste des supports existants -->
                            <div class="col-lg-8">
                                <h5 class="fw-bold text-dark mb-3">
                                    <i class="bi bi-collection text-secondary me-1"></i> Catalogue des supports existants
                                </h5>

                                @if($courses->isEmpty())
                                    <div class="text-center py-5 bg-light rounded border">
                                        <i class="bi bi-folder-x fs-1 text-muted mb-2"></i>
                                        <p class="text-muted">Aucun support de cours n'a encore été ajouté.</p>
                                    </div>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle border">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Libellé du cours</th>
                                                    <th>Code</th>
                                                    <th>Prix</th>
                                                    <th>Supports vendus</th>
                                                    <th class="text-end">Rapports & Exports</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($courses as $course)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $course->title }}</strong>
                                                            @if($course->description)
                                                                <div class="small text-muted">{{ Str::limit($course->description, 50) }}</div>
                                                            @endif
                                                        </td>
                                                        <td><span class="badge bg-light text-dark border">{{ $course->code ?? 'N/A' }}</span></td>
                                                        <td><span class="badge bg-primary fs-6">{{ number_format($course->price, 2) }} $</span></td>
                                                        <td>
                                                            <span class="badge bg-success">{{ $course->validated_count }} validé(s)</span>
                                                        </td>
                                                        <td class="text-end">
                                                            <a href="{{ route('cp.materials.courses.report', $course) }}" class="btn btn-sm btn-outline-primary me-1" title="Voir la liste des étudiants">
                                                                <i class="bi bi-people-fill me-1"></i> Liste
                                                            </a>
                                                            <button type="button" class="btn btn-sm btn-outline-warning text-dark me-1" data-bs-toggle="modal" data-bs-target="#editMaterialModal{{ $course->id }}" title="Modifier ce support">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <a href="{{ route('cp.materials.courses.export-word', $course) }}" class="btn btn-sm btn-outline-secondary me-1" title="Télécharger en Word (.doc)">
                                                                <i class="bi bi-file-earmark-word-fill text-primary me-1"></i> Word
                                                            </a>
                                                            <form action="{{ route('cp.materials.courses.destroy', $course) }}" method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce cours ? Toutes les commandes associées seront supprimées.');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer ce cours">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>

                                                            <div class="modal fade text-start" id="editMaterialModal{{ $course->id }}" tabindex="-1" aria-hidden="true">
                                                                <div class="modal-dialog">
                                                                    <form action="{{ route('cp.materials.courses.update', $course) }}" method="POST">
                                                                        @csrf
                                                                        @method('PATCH')
                                                                        <div class="modal-content">
                                                                            <div class="modal-header">
                                                                                <h5 class="modal-title fw-bold">Modifier le support</h5>
                                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                                            </div>
                                                                            <div class="modal-body">
                                                                                <div class="mb-2">
                                                                                    <label class="form-label small fw-bold">Libellé du cours</label>
                                                                                    <input type="text" name="title" class="form-control" value="{{ $course->title }}" required>
                                                                                </div>
                                                                                <div class="row g-2 mb-2">
                                                                                    <div class="col-6">
                                                                                        <label class="form-label small fw-bold">Code</label>
                                                                                        <input type="text" name="code" class="form-control" value="{{ $course->code }}">
                                                                                    </div>
                                                                                    <div class="col-6">
                                                                                        <label class="form-label small fw-bold">Prix ($)</label>
                                                                                        <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ $course->price }}" required>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="mb-2">
                                                                                    <label class="form-label small fw-bold">Description</label>
                                                                                    <textarea name="description" class="form-control" rows="2">{{ $course->description }}</textarea>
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
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- ========================================================================= -->
                    <!-- ONGLET 2 : COMMANDES EN ATTENTE                                           -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade {{ $activeTab === 'pending' ? 'show active' : '' }}" id="pending-content" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-dark m-0">
                                <i class="bi bi-clock-history text-warning me-1"></i> Commandes en attente de paiement
                            </h5>
                            <span class="small text-muted">Délai initial : 72h • Après paiement partiel : 24h</span>
                        </div>

                        @if($pendingOrders->isEmpty())
                            <div class="text-center py-5 bg-light rounded border">
                                <i class="bi bi-check-all fs-1 text-success mb-2"></i>
                                <p class="text-muted">Aucune commande en attente pour le moment.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Réf.</th>
                                            <th>Étudiant</th>
                                            <th>Cours commandés</th>
                                            <th>Montant Total</th>
                                            <th>Délai restant</th>
                                            <th class="text-end" style="min-width: 200px;">Actions (Validation)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pendingOrders as $order)
                                            <tr>
                                                <td><code>{{ $order->order_number }}</code></td>
                                                <td>
                                                    <strong>{{ $order->student_display_name }}</strong>
                                                    <div class="small text-muted">
                                                        {{ $order->student_display_matricule ?? 'Sans matricule' }}
                                                        @if($order->is_manual_entry)
                                                            <span class="badge bg-secondary ms-1">Ajout manuel</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        @foreach($order->items as $item)
                                                            <div class="d-flex align-items-center justify-content-between p-1 rounded bg-light border">
                                                                <span class="small">{{ $item->material->title }}</span>
                                                                <span class="badge {{ $item->status === 'validated' ? 'bg-success' : 'bg-warning text-dark' }}">
                                                                    {{ number_format($item->unit_price, 2) }} $
                                                                    ({{ $item->status === 'validated' ? 'Payé' : 'En attente' }})
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-bold fs-6 text-primary">{{ number_format($order->total_amount, 2) }} $</div>
                                                    @if($order->paid_amount > 0)
                                                        <div class="small text-success">Déjà payé: {{ number_format($order->paid_amount, 2) }} $</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($order->expires_at)
                                                        @php
                                                            $diff = now()->diff($order->expires_at);
                                                            $isExpired = now()->greaterThan($order->expires_at);
                                                        @endphp
                                                        @if($isExpired)
                                                            <span class="badge bg-danger">Délai épuisé</span>
                                                        @else
                                                            <span class="badge bg-info text-dark">
                                                                <i class="bi bi-stopwatch me-1"></i>
                                                                {{ $diff->days > 0 ? $diff->days.'j ' : '' }}{{ $diff->h }}h {{ $diff->i }}m
                                                            </span>
                                                        @endif
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    <!-- Bouton d'ouverture modale pour valider cours par cours ou tout valider -->
                                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#validateModal{{ $order->id }}">
                                                        <i class="bi bi-cash-coin me-1"></i> Valider paiement
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Modal de validation cours par cours pour cette commande -->
                                            <div class="modal fade" id="validateModal{{ $order->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content text-start">
                                                        <form action="{{ route('cp.materials.orders.validate', $order) }}" method="POST">
                                                            @csrf
                                                            <div class="modal-header bg-success text-white">
                                                                <h5 class="modal-title">Validation Commande {{ $order->order_number }}</h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p class="small text-muted mb-3">
                                                                    Étudiant : <strong>{{ $order->student->user->last_name }} {{ $order->student->user->first_name }}</strong><br>
                                                                    Cochez les cours pour lesquels l'étudiant a effectivement versé l'argent.
                                                                </p>

                                                                <div class="list-group mb-3">
                                                                    @foreach($order->items as $item)
                                                                        <label class="list-group-item d-flex justify-content-between align-items-center">
                                                                            <div>
                                                                                <input class="form-check-input me-2" type="checkbox" name="item_ids[]" value="{{ $item->id }}" {{ $item->status === 'validated' ? 'checked' : '' }}>
                                                                                <span>{{ $item->material->title }}</span>
                                                                            </div>
                                                                            <span class="badge bg-primary">{{ number_format($item->unit_price, 2) }} $</span>
                                                                        </label>
                                                                    @endforeach
                                                                </div>

                                                                <div class="alert alert-warning small mb-0">
                                                                    <i class="bi bi-info-circle me-1"></i> Si un cours n'est pas coché, l'étudiant aura encore un délai de <strong>24 heures</strong> pour le payer avant son annulation automatique.
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                                                <button type="submit" class="btn btn-success btn-sm">
                                                                    <i class="bi bi-check-lg me-1"></i> Enregistrer le paiement
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <!-- ========================================================================= -->
                    <!-- ONGLET 3 : COMMANDES VALIDÉES                                             -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade {{ $activeTab === 'validated' ? 'show active' : '' }}" id="validated-content" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-dark m-0">
                                <i class="bi bi-patch-check-fill text-success me-1"></i> Commandes validées et payées
                            </h5>
                        </div>

                        @if($validatedOrders->isEmpty())
                            <div class="text-center py-5 bg-light rounded border">
                                <i class="bi bi-inbox fs-1 text-muted mb-2"></i>
                                <p class="text-muted">Aucune commande validée pour le moment.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Réf.</th>
                                            <th>Étudiant</th>
                                            <th>Cours</th>
                                            <th>Montant perçu</th>
                                            <th>Validé par</th>
                                            <th>Date validation</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($validatedOrders as $order)
                                            <tr>
                                                <td><code>{{ $order->order_number }}</code></td>
                                                <td>
                                                    <strong>{{ $order->student_display_name }}</strong>
                                                    <div class="small text-muted">
                                                        {{ $order->student_display_matricule ?? 'Sans matricule' }}
                                                        @if($order->is_manual_entry)
                                                            <span class="badge bg-secondary ms-1">Ajout manuel</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    @foreach($order->items->where('status', 'validated') as $item)
                                                        <span class="badge bg-light text-dark border me-1 mb-1">{{ $item->material->title }}</span>
                                                    @endforeach
                                                </td>
                                                <td><span class="badge bg-success fs-6">{{ number_format($order->paid_amount, 2) }} $</span></td>
                                                <td><span class="small">{{ $order->validator->last_name ?? 'CP' }}</span></td>
                                                <td><span class="small text-muted">{{ $order->validated_at?->format('d/m/Y H:i') }}</span></td>
                                                <td class="text-end">
                                                    <!-- Bouton d'annulation sécurisé -->
                                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal{{ $order->id }}">
                                                        <i class="bi bi-x-circle me-1"></i> Annuler
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Modal de confirmation d'annulation -->
                                            <div class="modal fade" id="cancelModal{{ $order->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content text-start">
                                                        <form action="{{ route('cp.materials.orders.cancel', $order) }}" method="POST">
                                                            @csrf
                                                            <div class="modal-header bg-danger text-white">
                                                                <h5 class="modal-title">Confirmer l'annulation</h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p class="text-danger fw-bold">
                                                                    Êtes-vous absolument certain de vouloir annuler la commande {{ $order->order_number }} ?
                                                                </p>
                                                                <p class="small text-muted">
                                                                    Cette action révoquera les supports payés par <strong>{{ $order->student->user->last_name }} {{ $order->student->user->first_name }}</strong>.
                                                                </p>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold small">Motif de l'annulation <span class="text-danger">*</span></label>
                                                                    <input type="text" name="cancellation_reason" class="form-control" required placeholder="Ex: Erreur de saisie, remboursement...">
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Retour</button>
                                                                <button type="submit" class="btn btn-danger btn-sm">
                                                                    <i class="bi bi-trash me-1"></i> Confirmer l'annulation
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <!-- ========================================================================= -->
                    <!-- ONGLET 4 : AJOUT MANUEL D'UN ACHAT ÉTUDIANT (Inscrit ou Externe)          -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade" id="manual-content" role="tabpanel">
                        <div class="row justify-content-center">
                            <div class="col-lg-8">
                                <div class="p-4 bg-light rounded border">
                                    <h5 class="fw-bold text-dark mb-3">
                                        <i class="bi bi-person-check-fill text-primary me-2"></i> Enregistrer un achat manuel de support
                                    </h5>
                                    <p class="small text-muted mb-4">
                                        Ce formulaire permet d'ajouter directement un étudiant qui achète un ou plusieurs supports auprès de vous sans passer par la commande en ligne.
                                    </p>

                                    <form action="{{ route('cp.materials.orders.manual') }}" method="POST">
                                        @csrf
                                        <!-- Choix du type d'étudiant -->
                                        <div class="mb-4 p-3 bg-white rounded border">
                                            <label class="form-label fw-bold small text-dark d-block mb-2">1. Sélection de l'étudiant :</label>
                                            
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Étudiant inscrit dans la base de données (Recommandé) :</label>
                                                <select name="student_id" id="student_id_select" class="form-select">
                                                    <option value="">-- Choisir un étudiant inscrit --</option>
                                                    @foreach($registeredStudents as $student)
                                                        <option value="{{ $student->id }}">
                                                            {{ $student->user->last_name }} {{ $student->user->first_name }} ({{ $student->matricule ?? 'Sans matricule' }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="text-center text-muted small my-2">ou si l'étudiant n'est pas encore sur le site :</div>

                                            <div class="row g-2">
                                                <div class="col-md-7">
                                                    <label class="form-label small fw-semibold">Nom complet de l'étudiant externe :</label>
                                                    <input type="text" name="external_student_name" id="external_name_input" class="form-control" placeholder="Ex: KABANGE MUKENDI Jean">
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label small fw-semibold">Matricule (optionnel) :</label>
                                                    <input type="text" name="external_student_matricule" class="form-control" placeholder="Ex: 21-INFO-042">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Choix des cours payés -->
                                        <div class="mb-4 p-3 bg-white rounded border">
                                            <label class="form-label fw-bold small text-dark d-block mb-2">2. Cours dont le support a été payé :</label>
                                            
                                            @if($courses->isEmpty())
                                                <div class="alert alert-warning small mb-0">
                                                    Aucun cours n'est encore enregistré dans le catalogue. Veuillez d'abord ajouter un cours dans le premier onglet.
                                                </div>
                                            @else
                                                <div class="list-group">
                                                    @foreach($courses as $course)
                                                        <label class="list-group-item d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <input class="form-check-input me-2" type="checkbox" name="course_ids[]" value="{{ $course->id }}">
                                                                <span class="fw-semibold">{{ $course->title }}</span>
                                                                @if($course->code)
                                                                    <span class="badge bg-light text-dark border ms-1">{{ $course->code }}</span>
                                                                @endif
                                                            </div>
                                                            <span class="badge bg-primary fs-6">{{ number_format($course->price, 2) }} $</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" {{ $courses->isEmpty() ? 'disabled' : '' }}>
                                            <i class="bi bi-check2-circle me-1"></i> Valider l'achat et enregistrer sur les listes
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

