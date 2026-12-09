<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Models\MaterialOrder;
use App\Models\MaterialOrderItem;
use App\Services\MaterialOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialOrderController extends Controller
{
    public function __construct(
        protected MaterialOrderService $orderService
    ) {}

    /**
     * Interface de commande de support pour l'étudiant et suivi de son historique.
     */
    public function index(Request $request): View
    {
        $this->orderService->refreshExpirations();

        $user = $request->user();
        $student = $user->student;
        $auditoireId = $user->auditoire_id ?? $student?->auditoire_id;

        $availableCourses = CourseMaterial::where('is_active', true)
            ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->orderBy('title')
            ->get();

        $myOrders = MaterialOrder::with(['items.material', 'validator'])
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        // Récupération des IDs des cours payés (validés), physiquement obtenus, ou en attente
        $activeItems = MaterialOrderItem::whereHas('order', fn ($q) => $q->where('student_id', $student->id))
            ->whereIn('status', ['pending', 'validated'])
            ->get(['course_material_id', 'status', 'is_delivered']);

        $purchasedMaterialIds = $activeItems
            ->where('status', 'validated')
            ->pluck('course_material_id')
            ->unique()
            ->values()
            ->toArray();

        $deliveredMaterialIds = $activeItems
            ->where('status', 'validated')
            ->where('is_delivered', true)
            ->pluck('course_material_id')
            ->unique()
            ->values()
            ->toArray();

        $pendingMaterialIds = $activeItems
            ->where('status', 'pending')
            ->pluck('course_material_id')
            ->unique()
            ->values()
            ->toArray();

        return view('student.materials.index', compact(
            'availableCourses',
            'myOrders',
            'purchasedMaterialIds',
            'deliveredMaterialIds',
            'pendingMaterialIds'
        ));
    }

    /**
     * Enregistre une nouvelle commande de supports par l'étudiant (10 $ par défaut par cours).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:course_materials,id'],
        ]);

        $student = $request->user()->student;

        try {
            $order = $this->orderService->createOrder($student, $validated['course_ids']);

            return redirect()->route('student.materials.index')
                ->with('success', 'Votre commande '.$order->order_number.' a été enregistrée. Elle reste valable pendant 72h. Veuillez contacter le CP ou CPA pour le règlement.');
        } catch (\Exception $e) {
            return redirect()->route('student.materials.index')
                ->with('error', $e->getMessage());
        }
    }
}
