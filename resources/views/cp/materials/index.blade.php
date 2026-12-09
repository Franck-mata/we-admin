@extends('layouts.app')

@section('title', 'Gestion des Supports de Cours - WeAdmin')
@section('page-title', 'Gestion des Supports de Cours')


@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <!-- Entête style onglets -->
            <div class="card-header bg-light border-bottom p-0">
                <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2 flex-wrap" id="materialTabs" role="tablist">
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
                            <i class="bi bi-hourglass-split me-1 text-warning"></i> En attente
                            @if($pendingOrders->count() > 0)
                                <span class="badge bg-danger ms-1">{{ $pendingOrders->count() }}</span>
                            @endif
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold {{ $activeTab === 'validated' ? 'active text-success' : 'text-dark' }}" 
                                id="validated-tab" data-bs-toggle="tab" data-bs-target="#validated-content" type="button" role="tab">
                            <i class="bi bi-check-circle-fill me-1 text-success"></i> Validées & Remise
                            <span class="badge bg-success ms-1">{{ $validatedOrders->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold {{ $activeTab === 'manual' ? 'active text-primary' : 'text-dark' }}" 
                                id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual-content" type="button" role="tab">
                            <i class="bi bi-person-plus-fill me-1 text-primary"></i> Achat Manuel
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <div class="tab-content" id="materialTabsContent">

                    <!-- ========================================================================= -->
                    <!-- ONGLET 1 : COURS & CONTROLE DES COMMANDES (Activer / Interrompre)         -->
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
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <h5 class="fw-bold text-dark m-0">
                                        <i class="bi bi-collection text-secondary me-1"></i> Catalogue des supports ({{ auth()->user()->auditoire?->code ?? 'AP2A' }})
                                    </h5>
                                    @if($courses->isNotEmpty())
                                        <div class="d-flex gap-2">
                                            <form action="{{ route('cp.materials.courses.toggle-all-orders') }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="orders_open" value="0">
                                                <button type="submit" class="btn btn-outline-warning btn-sm text-dark" onclick="return confirm('Interrompre les nouvelles commandes pour TOUS les supports de votre auditoire ?');">
                                                    <i class="bi bi-pause-circle-fill me-1"></i> Tout interrompre
                                                </button>
                                            </form>
                                            <form action="{{ route('cp.materials.courses.toggle-all-orders') }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="orders_open" value="1">
                                                <button type="submit" class="btn btn-outline-success btn-sm">
                                                    <i class="bi bi-play-circle-fill me-1"></i> Tout activer
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>

                                @if($courses->isEmpty())
                                    <div class="text-center py-5 bg-light rounded border">
                                        <i class="bi bi-folder-x fs-1 text-muted mb-2"></i>
                                        <p class="text-muted">Aucun support de cours n'a encore été ajouté pour votre auditoire.</p>
                                    </div>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle border">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Cours / Support</th>
                                                    <th>Prix</th>
                                                    <th>Commandes</th>
                                                    <th>Payés / Remis</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($courses as $course)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $course->title }}</strong>
                                                            @if($course->code)
                                                                <span class="badge bg-light text-dark border ms-1">{{ $course->code }}</span>
                                                            @endif
                                                            @if($course->description)
                                                                <div class="small text-muted">{{ Str::limit($course->description, 45) }}</div>
                                                            @endif
                                                        </td>
                                                        <td><span class="badge bg-primary fs-6">{{ number_format($course->price, 2) }} $</span></td>
                                                        <td>
                                                            @if($course->orders_open)
                                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                                    <i class="bi bi-check-circle me-1"></i> Ouvertes
                                                                </span>
                                                            @else
                                                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                                                    <i class="bi bi-pause-circle me-1"></i> Interrompues
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info text-dark">{{ $course->validated_count }} payé(s)</span>
                                                            <span class="badge bg-success">{{ $course->delivered_count ?? 0 }} remis</span>
                                                        </td>
                                                        <td class="text-end">
                                                            <div class="btn-group btn-group-sm">
                                                                <form action="{{ route('cp.materials.courses.toggle-orders', $course) }}" method="POST" class="d-inline">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <button type="submit" class="btn {{ $course->orders_open ? 'btn-outline-warning text-dark' : 'btn-outline-success' }}" title="{{ $course->orders_open ? 'Interrompre les commandes' : 'Activer les commandes' }}">
                                                                        <i class="bi {{ $course->orders_open ? 'bi-pause-fill' : 'bi-play-fill' }}"></i>
                                                                    </button>
                                                                </form>
                                                                <a href="{{ route('cp.materials.courses.report', $course) }}" class="btn btn-outline-primary" title="Liste des étudiants">
                                                                    <i class="bi bi-people-fill"></i>
                                                                </a>
                                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editMaterialModal{{ $course->id }}" title="Modifier">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                                <a href="{{ route('cp.materials.courses.export-word', $course) }}" class="btn btn-outline-info" title="Word (.doc)">
                                                                    <i class="bi bi-file-earmark-word-fill"></i>
                                                                </a>
                                                                <form action="{{ route('cp.materials.courses.destroy', $course) }}" method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce cours ? Toutes les commandes associées seront supprimées.');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="btn btn-outline-danger" title="Supprimer">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>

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
                    <!-- ONGLET 2 : COMMANDES EN ATTENTE DE PAIEMENT                               -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade {{ $activeTab === 'pending' ? 'show active' : '' }}" id="pending-content" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h5 class="fw-bold text-dark m-0">
                                    <i class="bi bi-clock-history text-warning me-1"></i> Commandes en attente de paiement
                                </h5>
                                <span class="small text-muted">Délai initial : 72h • Après paiement partiel : 24h</span>
                            </div>
                            <div class="input-group input-group-sm" style="max-width: 300px;">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" id="pending-filter-input" class="form-control" placeholder="Recherche rapide (nom, réf)...">
                            </div>
                        </div>

                        @if($pendingOrders->isEmpty())
                            <div class="text-center py-5 bg-light rounded border">
                                <i class="bi bi-check-all fs-1 text-success mb-2"></i>
                                <p class="text-muted">Aucune commande en attente pour le moment.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border" id="pending-orders-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Réf.</th>
                                            <th>Nom</th>
                                            <th>Postnom</th>
                                            <th>Prénom</th>
                                            <th>Cours commandés</th>
                                            <th>Montant</th>
                                            <th>Délai</th>
                                            <th class="text-end" style="min-width: 170px;">Validation</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pendingOrders as $order)
                                            @php
                                                $pSearch = strtolower(trim($order->order_number.' '.$order->student_last_name.' '.$order->student_middle_name.' '.$order->student_first_name));
                                            @endphp
                                            <tr data-search="{{ $pSearch }}">
                                                <td><code>{{ $order->order_number }}</code></td>
                                                <td class="fw-bold">{{ $order->student_last_name }}</td>
                                                <td>{{ $order->student_middle_name }}</td>
                                                <td>{{ $order->student_first_name }}</td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        @foreach($order->items as $item)
                                                            <div class="d-flex align-items-center justify-content-between p-1 rounded bg-light border">
                                                                <span class="small">{{ $item->material?->title ?? 'Support supprimé' }}</span>
                                                                <span class="badge {{ $item->status === 'validated' ? 'bg-success' : 'bg-warning text-dark' }}">
                                                                    {{ number_format($item->unit_price, 2) }} $
                                                                    ({{ $item->status === 'validated' ? ($item->is_delivered ? 'Obtenu' : 'Payé') : 'Attente' }})
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-bold fs-6 text-primary">{{ number_format($order->total_amount, 2) }} $</div>
                                                    @if($order->paid_amount > 0)
                                                        <div class="small text-success">Payé: {{ number_format($order->paid_amount, 2) }} $</div>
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
                                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#validateModal{{ $order->id }}">
                                                        <i class="bi bi-cash-coin me-1"></i> Valider paiement
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Modal de validation paiement + option remise immédiate -->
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
                                                                    Étudiant : <strong>{{ $order->student_display_name }}</strong><br>
                                                                    Cochez les cours dont le montant a été effectivement payé.
                                                                </p>

                                                                <div class="list-group mb-3">
                                                                    @foreach($order->items as $item)
                                                                        <label class="list-group-item d-flex justify-content-between align-items-center">
                                                                            <div>
                                                                                <input class="form-check-input me-2" type="checkbox" name="item_ids[]" value="{{ $item->id }}" {{ $item->status === 'validated' ? 'checked' : '' }}>
                                                                                <span>{{ $item->material?->title ?? 'Support' }}</span>
                                                                            </div>
                                                                            <span class="badge bg-primary">{{ number_format($item->unit_price, 2) }} $</span>
                                                                        </label>
                                                                    @endforeach
                                                                </div>

                                                                <div class="form-check p-3 bg-light rounded border mb-3">
                                                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="mark_delivered" value="1" id="markDelivered{{ $order->id }}">
                                                                    <label class="form-check-label small fw-bold text-dark" for="markDelivered{{ $order->id }}">
                                                                        Le support est disponible et remis immédiatement (Obtenu)
                                                                    </label>
                                                                    <div class="form-text small">
                                                                        Laissez décoché si l'étudiant a payé mais retirera le support plus tard.
                                                                    </div>
                                                                </div>

                                                                <div class="alert alert-warning small mb-0">
                                                                    <i class="bi bi-info-circle me-1"></i> Si un cours reste non coché, l'étudiant dispose de <strong>24h</strong> pour compléter le paiement.
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                                                <button type="submit" class="btn btn-success btn-sm">
                                                                    <i class="bi bi-check-lg me-1"></i> Valider le paiement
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
                    <!-- ONGLET 3 : COMMANDES VALIDÉES & SUIVI DE REMISE DU SUPPORT               -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade {{ $activeTab === 'validated' ? 'show active' : '' }}" id="validated-content" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h5 class="fw-bold text-dark m-0">
                                <i class="bi bi-patch-check-fill text-success me-1"></i> Commandes payées & Suivi de remise (Obtenu)
                            </h5>
                            <div class="input-group input-group-sm" style="max-width: 300px;">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" id="validated-filter-input" class="form-control" placeholder="Recherche rapide (nom, réf)...">
                            </div>
                        </div>

                        @if($validatedOrders->isEmpty())
                            <div class="text-center py-5 bg-light rounded border">
                                <i class="bi bi-inbox fs-1 text-muted mb-2"></i>
                                <p class="text-muted">Aucune commande validée pour le moment.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border" id="validated-orders-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Réf.</th>
                                            <th>Nom</th>
                                            <th>Postnom</th>
                                            <th>Prénom</th>
                                            <th>Cours & Remise physique</th>
                                            <th>Perçu</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($validatedOrders as $order)
                                            @php
                                                $vSearch = strtolower(trim($order->order_number.' '.$order->student_last_name.' '.$order->student_middle_name.' '.$order->student_first_name));
                                                $paidItems = $order->items->where('status', 'validated');
                                                $hasUndelivered = $paidItems->where('is_delivered', false)->isNotEmpty();
                                            @endphp
                                            <tr data-search="{{ $vSearch }}">
                                                <td>
                                                    <code>{{ $order->order_number }}</code>
                                                    @if($order->is_manual_entry)
                                                        <div><span class="badge bg-secondary small">Manuel</span></div>
                                                    @endif
                                                </td>
                                                <td class="fw-bold">{{ $order->student_last_name }}</td>
                                                <td>{{ $order->student_middle_name }}</td>
                                                <td>{{ $order->student_first_name }}</td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        @foreach($paidItems as $item)
                                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 p-1 rounded bg-light border">
                                                                <span class="small fw-semibold">{{ $item->material?->title ?? 'Support' }}</span>
                                                                <div class="d-flex align-items-center gap-1">
                                                                    @if($item->is_delivered)
                                                                        <span class="badge bg-success small"><i class="bi bi-check-all me-1"></i> Obtenu</span>
                                                                    @else
                                                                        <span class="badge bg-warning text-dark small">À remettre</span>
                                                                        <form action="{{ route('cp.materials.items.deliver', $item) }}" method="POST" class="d-inline">
                                                                            @csrf
                                                                            <input type="hidden" name="delivered" value="1">
                                                                            <button type="submit" class="btn btn-outline-success btn-sm py-0 px-1" style="font-size: 0.72rem;" title="Marquer comme remis à l'étudiant">
                                                                                Remettre
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                                <td><span class="badge bg-success fs-6">{{ number_format($order->paid_amount, 2) }} $</span></td>
                                                <td class="text-end">
                                                    <div class="btn-group btn-group-sm">
                                                        @if($hasUndelivered)
                                                            <form action="{{ route('cp.materials.orders.deliver', $order) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-outline-success" title="Tout marquer obtenu">
                                                                    <i class="bi bi-box-seam-fill"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal{{ $order->id }}" title="Annuler">
                                                            <i class="bi bi-x-circle"></i>
                                                        </button>
                                                    </div>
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
                                                                    Annuler la commande {{ $order->order_number }} ?
                                                                </p>
                                                                <p class="small text-muted">
                                                                    Cette action révoquera les supports pour <strong>{{ $order->student_display_name }}</strong>.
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
                    <!-- ONGLET 4 : AJOUT MANUEL AVEC RECHERCHE RAPIDE                             -->
                    <!-- ========================================================================= -->
                    <div class="tab-pane fade {{ $activeTab === 'manual' ? 'show active' : '' }}" id="manual-content" role="tabpanel">
                        <div class="row justify-content-center">
                            <div class="col-lg-8">
                                <div class="p-4 bg-light rounded border">
                                    <h5 class="fw-bold text-dark mb-3">
                                        <i class="bi bi-person-check-fill text-primary me-2"></i> Enregistrer un achat manuel de support
                                    </h5>
                                    <p class="small text-muted mb-4">
                                        Recherchez rapidement l'étudiant par nom, postnom ou prénom. Un étudiant ajouté manuellement ne pourra plus commander le même support en ligne.
                                    </p>

                                    <form action="{{ route('cp.materials.orders.manual') }}" method="POST">
                                        @csrf
                                        <!-- Choix du type d'étudiant -->
                                        <div class="mb-4 p-3 bg-white rounded border">
                                            <label class="form-label fw-bold small text-dark d-block mb-2">1. Recherche rapide de l'étudiant inscrit :</label>

                                            <input type="hidden" name="student_id" id="manual_student_id">

                                            <div class="position-relative mb-2">
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                                                    <input type="text" id="manual_student_search" class="form-control" placeholder="Tapez le nom, postnom ou prénom (min. 2 lettres)..." autocomplete="off">
                                                    <button type="button" id="manual_student_clear" class="btn btn-outline-secondary d-none" title="Effacer">
                                                        <i class="bi bi-x"></i>
                                                    </button>
                                                </div>
                                                <div id="manual_student_results" class="list-group position-absolute w-100 shadow-lg d-none" style="z-index: 1050; max-height: 240px; overflow-y: auto;"></div>
                                            </div>

                                            <div id="manual_student_selected" class="alert alert-success py-2 px-3 small d-none mb-2"></div>

                                            <div class="text-center text-muted small my-2">— ou étudiant non inscrit sur le site —</div>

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
                                        <div class="mb-3 p-3 bg-white rounded border">
                                            <label class="form-label fw-bold small text-dark d-block mb-2">2. Cours dont le support a été payé :</label>

                                            @if($courses->isEmpty())
                                                <div class="alert alert-warning small mb-0">
                                                    Aucun cours n'est encore enregistré dans le catalogue.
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

                                        <div class="form-check p-3 bg-white rounded border mb-4">
                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="mark_delivered" value="1" id="manualMarkDelivered">
                                            <label class="form-check-label small fw-bold text-dark" for="manualMarkDelivered">
                                                Support(s) physiquement remis immédiatement (Obtenu)
                                            </label>
                                            <div class="form-text small">
                                                Si décoché, la commande sera marquée « Payé » et vous pourrez valider la remise plus tard.
                                            </div>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Filtre rapide instantané sur les tableaux En attente & Validées
    function bindTableFilter(inputId, tableId) {
        const input = document.getElementById(inputId);
        const rows = document.querySelectorAll(`#${tableId} tbody tr[data-search]`);
        if (!input) return;
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            rows.forEach(tr => {
                const hay = tr.dataset.search || '';
                tr.classList.toggle('d-none', q !== '' && !hay.includes(q));
            });
        });
    }
    bindTableFilter('pending-filter-input', 'pending-orders-table');
    bindTableFilter('validated-filter-input', 'validated-orders-table');

    // 2. Autocomplétion rapide étudiant sur Achat Manuel
    const searchInput = document.getElementById('manual_student_search');
    const resultsBox = document.getElementById('manual_student_results');
    const hiddenId = document.getElementById('manual_student_id');
    const selectedBadge = document.getElementById('manual_student_selected');
    const clearBtn = document.getElementById('manual_student_clear');
    let debounceTimer = null;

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
                fetch(`{{ route('api.cp.students.search') }}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(items => {
                    resultsBox.innerHTML = '';
                    if (!Array.isArray(items) || items.length === 0) {
                        resultsBox.innerHTML = '<div class="list-group-item small text-muted">Aucun étudiant trouvé. Saisissez-le en étudiant externe ci-dessous.</div>';
                    } else {
                        items.forEach(st => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'list-group-item list-group-item-action py-2 text-start';

                            const title = document.createElement('div');
                            title.className = 'fw-bold small';
                            title.textContent = st.full_name || '';
                            btn.appendChild(title);

                            const meta = document.createElement('div');
                            meta.className = 'text-muted';
                            meta.style.fontSize = '0.75rem';
                            meta.textContent = (st.auditoire_code || '') + (st.email ? ' • ' + st.email : '');
                            btn.appendChild(meta);

                            btn.addEventListener('click', () => {
                                hiddenId.value = st.id;
                                searchInput.value = st.full_name || '';
                                selectedBadge.textContent = '';
                                const icon = document.createElement('i');
                                icon.className = 'bi bi-check-circle-fill me-1';
                                selectedBadge.appendChild(icon);
                                selectedBadge.appendChild(document.createTextNode('Étudiant sélectionné : '));
                                const strongName = document.createElement('strong');
                                strongName.textContent = st.full_name || '';
                                selectedBadge.appendChild(strongName);
                                selectedBadge.appendChild(document.createTextNode(' (' + (st.auditoire_code || '') + ')'));
                                selectedBadge.classList.remove('d-none');
                                clearBtn.classList.remove('d-none');
                                resultsBox.classList.add('d-none');
                            });
                            resultsBox.appendChild(btn);
                        });
                    }
                    resultsBox.classList.remove('d-none');
                })
                .catch(() => {});
            }, 220);
        });

        document.addEventListener('click', (e) => {
            if (!resultsBox.contains(e.target) && e.target !== searchInput) {
                resultsBox.classList.add('d-none');
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                hiddenId.value = '';
                searchInput.value = '';
                selectedBadge.classList.add('d-none');
                clearBtn.classList.add('d-none');
            });
        }
    }
});
</script>
@endpush
