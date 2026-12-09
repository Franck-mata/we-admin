@extends('layouts.app')

@section('title', 'Commander des Supports de Cours - WeAdmin')
@section('page-title', 'Mes Supports de Cours')


@section('content')
<div class="row g-4 mb-4">
    <!-- Formulaire de commande de supports -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0 fw-bold">
                    <i class="bi bi-cart-plus me-1"></i> Commander un nouveau support
                </h5>
                <span class="badge bg-light text-primary">{{ auth()->user()->auditoire?->code ?? 'AP2A' }}</span>
            </div>
            <div class="card-body p-4">
                @if($availableCourses->isEmpty())
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-folder-x fs-1 mb-2"></i>
                        <p>Aucun support de cours n'est actuellement disponible pour votre auditoire.</p>
                    </div>
                @else
                    <form action="{{ route('student.materials.orders.store') }}" method="POST" id="order-form">
                        @csrf
                        <p class="small text-muted mb-3">
                            Supports de votre auditoire (<strong>{{ auth()->user()->auditoire?->code ?? 'AP2A' }}</strong>). Vous ne pouvez commander chaque support qu'une seule fois.
                        </p>

                        <div class="list-group mb-3">
                            @foreach($availableCourses as $course)
                                @php
                                    $alreadyDelivered = in_array($course->id, $deliveredMaterialIds ?? [], true);
                                    $alreadyPurchased = in_array($course->id, $purchasedMaterialIds ?? [], true);
                                    $alreadyPending = in_array($course->id, $pendingMaterialIds ?? [], true);
                                    $isPaused = ! $course->orders_open;
                                    $isBlocked = $alreadyDelivered || $alreadyPurchased || $alreadyPending || $isPaused;
                                @endphp
                                <label class="list-group-item d-flex justify-content-between align-items-center {{ $isBlocked ? 'bg-light text-muted' : 'cursor-pointer' }}">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input me-3 course-checkbox" type="checkbox" name="course_ids[]" value="{{ $course->id }}" data-price="{{ $course->price }}" {{ $isBlocked ? 'disabled' : '' }}>
                                        <div>
                                            <div class="fw-bold">
                                                {{ $course->title }}
                                                @if($alreadyDelivered)
                                                    <span class="badge bg-success ms-1 small"><i class="bi bi-check-circle-fill me-1"></i>Déjà obtenu</span>
                                                @elseif($alreadyPurchased)
                                                    <span class="badge bg-info text-dark ms-1 small"><i class="bi bi-cash-coin me-1"></i>Payé — À retirer</span>
                                                @elseif($alreadyPending)
                                                    <span class="badge bg-warning text-dark ms-1 small"><i class="bi bi-hourglass-split me-1"></i>Commande en attente</span>
                                                @elseif($isPaused)
                                                    <span class="badge bg-secondary ms-1 small"><i class="bi bi-pause-circle me-1"></i>Commandes interrompues</span>
                                                @endif
                                            </div>
                                            @if($course->code)
                                                <span class="badge bg-light text-dark border small">{{ $course->code }}</span>
                                            @endif
                                            @if($course->description)
                                                <div class="small text-muted">{{ Str::limit($course->description, 45) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="badge bg-primary fs-6">{{ number_format($course->price, 2) }} $</span>
                                </label>
                            @endforeach
                        </div>

                        <!-- Calculateur automatique du montant -->
                        <div class="p-3 bg-light rounded border mb-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="small text-muted d-block">Montant total estimé :</span>
                                <span class="fw-bold text-dark"><span id="selected-count">0</span> support(s) sélectionné(s)</span>
                            </div>
                            <div class="display-6 fw-bold text-primary" id="total-price">0.00 $</div>
                        </div>

                        <div class="alert alert-info small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Votre commande aura une validité de <strong>72 heures</strong>. Le paiement et le retrait s'effectuent auprès de votre CP ou CPA.
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" id="submit-order-btn" disabled>
                            <i class="bi bi-check-circle me-1"></i> Valider ma commande
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- Mes commandes & Rapports des supports achetés -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0 fw-bold text-dark">
                    <i class="bi bi-clock-history me-1 text-primary"></i> Mes commandes et supports
                </h5>
                <div class="d-flex gap-1">
                    <span class="badge bg-info text-dark">{{ count($purchasedMaterialIds ?? []) }} payé(s)</span>
                    <span class="badge bg-success">{{ count($deliveredMaterialIds ?? []) }} obtenu(s)</span>
                </div>
            </div>
            <div class="card-body p-4">
                <!-- Récapitulatif -->
                <div class="mb-4 p-3 bg-light rounded border">
                    <h6 class="fw-bold mb-2 small text-dark"><i class="bi bi-pie-chart-fill me-1 text-primary"></i> Récapitulatif de mes supports :</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($availableCourses as $c)
                            @if(in_array($c->id, $deliveredMaterialIds ?? [], true))
                                <span class="badge bg-success p-2">
                                    <i class="bi bi-check-circle-fill me-1"></i> {{ $c->title }} (Obtenu)
                                </span>
                            @elseif(in_array($c->id, $purchasedMaterialIds ?? [], true))
                                <span class="badge bg-info text-dark p-2">
                                    <i class="bi bi-cash-coin me-1"></i> {{ $c->title }} (Payé — À retirer)
                                </span>
                            @elseif(in_array($c->id, $pendingMaterialIds ?? [], true))
                                <span class="badge bg-warning text-dark p-2">
                                    <i class="bi bi-hourglass-split me-1"></i> {{ $c->title }} (En attente)
                                </span>
                            @else
                                <span class="badge bg-white text-secondary border p-2">
                                    <i class="bi bi-dash-circle me-1 text-muted"></i> {{ $c->title }} (Non commandé)
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>
                @if($myOrders->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-journal-x fs-1 mb-2"></i>
                        <p>Vous n'avez pas encore passé de commande de support.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th>Réf. Commande</th>
                                    <th>Supports & État</th>
                                    <th>Montant</th>
                                    <th>Délai / Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($myOrders as $order)
                                    <tr>
                                        <td>
                                            <code>{{ $order->order_number }}</code>
                                            <div class="small text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                @foreach($order->items as $item)
                                                    <div class="d-flex align-items-center justify-content-between p-1 bg-light rounded border">
                                                        <span class="small fw-semibold">{{ $item->material?->title ?? 'Support supprimé' }}</span>
                                                        @if($item->status === 'validated' && $item->is_delivered)
                                                            <span class="badge bg-success small"><i class="bi bi-check-all me-1"></i> Payé & Obtenu</span>
                                                        @elseif($item->status === 'validated')
                                                            <span class="badge bg-info text-dark small"><i class="bi bi-cash-coin me-1"></i> Payé (À retirer)</span>
                                                        @elseif($item->status === 'pending')
                                                            <span class="badge bg-warning text-dark small">En attente</span>
                                                        @elseif($item->status === 'expired')
                                                            <span class="badge bg-secondary small">Délai expiré</span>
                                                        @else
                                                            <span class="badge bg-danger small">Annulé</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <strong>{{ number_format($order->total_amount, 2) }} $</strong>
                                            @if($order->paid_amount > 0)
                                                <div class="small text-success">Payé: {{ number_format($order->paid_amount, 2) }} $</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($order->status === 'validated')
                                                <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Paiement complet</span>
                                            @elseif($order->status === 'partially_validated')
                                                <span class="badge bg-info text-dark">Partielle</span>
                                                @if($order->expires_at && now()->lessThan($order->expires_at))
                                                    <div class="small text-danger">Reste {{ now()->diff($order->expires_at)->h }}h pour le solde</div>
                                                @endif
                                            @elseif($order->status === 'expired')
                                                <span class="badge bg-secondary">Expirée</span>
                                            @elseif($order->status === 'cancelled')
                                                <span class="badge bg-danger">Annulée</span>
                                            @else
                                                <span class="badge bg-warning text-dark">En attente CP</span>
                                                @if($order->expires_at)
                                                    @php
                                                        $diff = now()->diff($order->expires_at);
                                                        $isExpired = now()->greaterThan($order->expires_at);
                                                    @endphp
                                                    <div class="small text-muted">
                                                        @if($isExpired)
                                                            <span class="text-danger">Délai dépassé</span>
                                                        @else
                                                            <i class="bi bi-clock me-1"></i>{{ $diff->days > 0 ? $diff->days.'j ' : '' }}{{ $diff->h }}h {{ $diff->i }}m
                                                        @endif
                                                    </div>
                                                @endif
                                            @endif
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
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const checkboxes = document.querySelectorAll('.course-checkbox');
    const selectedCount = document.getElementById('selected-count');
    const totalPrice = document.getElementById('total-price');
    const submitBtn = document.getElementById('submit-order-btn');

    function updateTotal() {
        let count = 0;
        let total = 0.0;

        checkboxes.forEach(cb => {
            if (cb.checked) {
                count++;
                total += parseFloat(cb.dataset.price || 10.00);
            }
        });

        if (selectedCount) selectedCount.textContent = count;
        if (totalPrice) totalPrice.textContent = total.toFixed(2) + ' $';
        if (submitBtn) submitBtn.disabled = (count === 0);
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateTotal);
    });
});
</script>
@endpush
