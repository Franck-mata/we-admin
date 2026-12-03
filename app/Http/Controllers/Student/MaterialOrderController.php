<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Models\MaterialOrder;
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

        $student = $request->user()->student;

        $availableCourses = CourseMaterial::where('is_active', true)->get();

        $myOrders = MaterialOrder::with(['items.material', 'validator'])
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        // Récupération des IDs des cours déjà achetés / validés par cet étudiant
        $purchasedMaterialIds = MaterialOrder::where('student_id', $student->id)
            ->whereIn('status', ['validated', 'partially_validated'])
            ->with(['items' => function ($q) {
                $q->where('status', 'validated');
            }])
            ->get()
            ->pluck('items')
            ->flatten()
            ->where('status', 'validated')
            ->pluck('course_material_id')
            ->unique()
            ->toArray();

        return view('student.materials.index', compact('availableCourses', 'myOrders', 'purchasedMaterialIds'));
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
