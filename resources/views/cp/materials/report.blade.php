@extends('layouts.app')

@section('title', 'Rapport du Support : ' . $course->title . ' - WeAdmin')
@section('page-title', 'Rapport des souscriptions')


@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-1 text-primary">
                        <i class="bi bi-journal-check me-2"></i> {{ $course->title }}
                    </h5>
                    <span class="badge bg-light text-dark border">Code: {{ $course->code ?? 'N/A' }}</span>
                    <span class="badge bg-primary">Prix unitaire: {{ number_format($course->price, 2) }} $</span>
                    <span class="badge bg-success">{{ $items->count() }} souscripteur(s) payé(s)</span>
                </div>
                <div class="d-flex gap-2 mt-2 mt-sm-0">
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
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 50px;">N°</th>
                                    <th>Nom, Post-nom & Prénom</th>
                                    <th>Matricule</th>
                                    <th>Date de paiement</th>
                                    <th>Montant payé</th>
                                    <th class="text-center">Statut</th>
                                    <th class="text-end" style="width: 100px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $index => $item)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <strong>{{ $item->order->student_display_name }}</strong>
                                            @if($item->order->is_manual_entry)
                                                <span class="badge bg-secondary ms-1 small">Manuel</span>
                                            @endif
                                        </td>
                                        <td>{{ $item->order->student_display_matricule ?? '-' }}</td>
                                        <td>{{ $item->validated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td><span class="badge bg-success">{{ number_format($item->unit_price, 2) }} $</span></td>
                                        <td class="text-center">
                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Payé & Validé</span>
                                        </td>
                                        <td class="text-end">
                                            <form action="{{ route('cp.materials.courses.remove-student', [$course, $item]) }}" method="POST" onsubmit="return confirm('Retirer cet étudiant de la liste des acheteurs ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Retirer de la liste">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="4" class="text-end">Total Perçu :</td>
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

