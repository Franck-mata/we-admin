@extends('layouts.app')

@section('title', 'Rapport du Support : ' . $course->title . ' - WeAdmin')
@section('page-title', 'Rapport des souscriptions')


@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-1 text-primary">
                        <i class="bi bi-journal-check me-2"></i> {{ $course->title }}
                    </h5>
                    <span class="badge bg-light text-dark border">Code: {{ $course->code ?? 'N/A' }}</span>
                    <span class="badge bg-primary">Prix unitaire: {{ number_format($course->price, 2) }} $</span>
                    <span class="badge bg-info text-dark">{{ $items->count() }} payé(s)</span>
                    <span class="badge bg-success">{{ $items->where('is_delivered', true)->count() }} remis / obtenu(s)</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('cp.materials.courses.export-word', $course) }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-file-earmark-word-fill me-1"></i> Télécharger en Word (.doc)
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="bi bi-printer-fill me-1"></i> Imprimer / PDF
                    </button>
                    <a href="{{ route('cp.materials.index', ['tab' => 'courses']) }}" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Retour
                    </a>
                </div>
            </div>
            <div class="card-body p-4">
                @if($items->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-people display-4 mb-3"></i>
                        <p>Aucun étudiant n'a encore payé pour ce support de cours.</p>
                    </div>
                @else
                    <div class="mb-3">
                        <div class="input-group input-group-sm" style="max-width: 360px;">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" id="report-search-input" class="form-control" placeholder="Filtrer rapidement par nom, postnom, prénom...">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle" id="report-students-table">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 45px;">N°</th>
                                    <th>Nom</th>
                                    <th>Postnom</th>
                                    <th>Prénom</th>
                                    <th>Date paiement</th>
                                    <th>Montant</th>
                                    <th class="text-center">Remise support</th>
                                    <th class="text-end" style="width: 145px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $index => $item)
                                    @php
                                        $order = $item->order;
                                        $searchBlob = strtolower(trim($order->student_last_name.' '.$order->student_middle_name.' '.$order->student_first_name));
                                    @endphp
                                    <tr data-search="{{ $searchBlob }}">
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td class="fw-bold">
                                            {{ $order->student_last_name }}
                                            @if($order->is_manual_entry)
                                                <span class="badge bg-secondary ms-1 small">Manuel</span>
                                            @endif
                                        </td>
                                        <td>{{ $order->student_middle_name }}</td>
                                        <td>{{ $order->student_first_name }}</td>
                                        <td class="small">{{ $item->validated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td><span class="badge bg-primary">{{ number_format($item->unit_price, 2) }} $</span></td>
                                        <td class="text-center">
                                            @if($item->is_delivered)
                                                <span class="badge bg-success"><i class="bi bi-check-all me-1"></i> Obtenu</span>
                                                <div class="small text-muted">{{ $item->delivered_at?->format('d/m/Y H:i') }}</div>
                                            @else
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i> Payé — À remettre</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <form action="{{ route('cp.materials.items.deliver', $item) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="delivered" value="{{ $item->is_delivered ? '0' : '1' }}">
                                                    <button type="submit" class="btn {{ $item->is_delivered ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="{{ $item->is_delivered ? 'Annuler la remise' : 'Marquer support remis (Obtenu)' }}">
                                                        <i class="bi {{ $item->is_delivered ? 'bi-arrow-counterclockwise' : 'bi-box-seam-fill' }}"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('cp.materials.courses.remove-student', [$course, $item]) }}" method="POST" class="d-inline" onsubmit="return confirm('Retirer cet étudiant de la liste des acheteurs ?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger" title="Retirer de la liste">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="5" class="text-end">Total Perçu :</td>
                                    <td colspan="3" class="text-success fs-6">
                                        {{ number_format($items->sum('unit_price'), 2) }} $
                                    </td>
                                </tr>
                            </tfoot>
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
    const input = document.getElementById('report-search-input');
    const rows = document.querySelectorAll('#report-students-table tbody tr');
    if (input) {
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            rows.forEach(tr => {
                const hay = tr.dataset.search || '';
                tr.classList.toggle('d-none', q !== '' && !hay.includes(q));
            });
        });
    }
});
</script>
@endpush
