<?php

namespace App\Http\Controllers\Cp;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Models\MaterialOrder;
use App\Models\MaterialOrderItem;
use App\Models\Student;
use App\Services\MaterialOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MaterialOrderController extends Controller
{
    public function __construct(
        protected MaterialOrderService $orderService
    ) {}

    /**
     * Tableau de bord principal à onglets : Cours, En attente, Validées, Rapports.
     */
    public function index(Request $request): View
    {
        $this->orderService->refreshExpirations();

        $activeTab = $request->query('tab', 'courses');

        $courses = CourseMaterial::withCount([
            'orderItems as validated_count' => function ($query) {
                $query->where('status', 'validated');
            },
        ])->latest()->get();

        $pendingOrders = MaterialOrder::with(['student.user', 'items.material'])
            ->whereIn('status', ['pending', 'partially_validated'])
            ->latest()
            ->get();

        $validatedOrders = MaterialOrder::with(['student.user', 'items.material', 'validator'])
            ->where('status', 'validated')
            ->latest('validated_at')
            ->get();

        // Liste des étudiants inscrits pour la sélection manuelle
        $registeredStudents = Student::with('user')
            ->whereHas('user', function ($q) {
                $q->where('is_active', true);
            })
            ->get()
            ->sortBy('user.last_name');

        return view('cp.materials.index', compact('courses', 'pendingOrders', 'validatedOrders', 'registeredStudents', 'activeTab'));
    }

    /**
     * Enregistre un nouveau support de cours (prix fixé par défaut à 10 $).
     */
    public function storeCourse(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->orderService->createMaterial($request->user(), $validated);

        return redirect()->route('cp.materials.index', ['tab' => 'courses'])
            ->with('success', 'Support de cours ajouté avec succès au catalogue.');
    }

    /**
     * Met à jour un support de cours existant.
     */
    public function updateCourse(Request $request, CourseMaterial $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $course->update([
            'title' => trim((string) $validated['title']),
            'code' => ! empty($validated['code']) ? trim((string) $validated['code']) : null,
            'price' => (float) $validated['price'],
            'description' => ! empty($validated['description']) ? trim((string) $validated['description']) : null,
        ]);

        return redirect()->route('cp.materials.index', ['tab' => 'courses'])
            ->with('success', 'Support de cours mis à jour avec succès.');
    }

    /**
     * Valide tout ou partie d'une commande selon le paiement de l'étudiant.
     */
    public function validateOrder(Request $request, MaterialOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array'],
            'item_ids.*' => ['integer'],
        ]);

        $this->orderService->validateOrder($order, $request->user(), $validated['item_ids']);

        return redirect()->route('cp.materials.index', ['tab' => 'pending'])
            ->with('success', 'La commande '.$order->order_number.' a été mise à jour avec succès.');
    }

    /**
     * Annule une commande (avec confirmation obligatoire).
     */
    public function cancelOrder(Request $request, MaterialOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:255'],
        ]);

        $this->orderService->cancelOrder($order, $request->user(), $validated['cancellation_reason']);

        return redirect()->route('cp.materials.index', ['tab' => 'validated'])
            ->with('success', 'La commande '.$order->order_number.' a été annulée avec succès.');
    }

    /**
     * Ajoute manuellement un achat de support par le CP / CPA.
     */
    public function storeManualSale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'external_student_name' => ['nullable', 'string', 'max:255'],
            'external_student_matricule' => ['nullable', 'string', 'max:50'],
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:course_materials,id'],
        ]);

        try {
            $order = $this->orderService->recordManualSale($request->user(), $validated);

            return redirect()->route('cp.materials.index', ['tab' => 'validated'])
                ->with('success', 'Achat manuel enregistré avec succès sous la référence '.$order->order_number.'.');
        } catch (\Exception $e) {
            return redirect()->route('cp.materials.index', ['tab' => 'courses'])
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Supprime un support de cours du catalogue.
     */
    public function destroyCourse(CourseMaterial $course): RedirectResponse
    {
        $this->orderService->deleteMaterial($course);

        return redirect()->route('cp.materials.index', ['tab' => 'courses'])
            ->with('success', 'Support de cours supprimé avec succès.');
    }

    /**
     * Retire un étudiant de la liste des acheteurs d'un cours.
     */
    public function removeStudent(CourseMaterial $course, MaterialOrderItem $item): RedirectResponse
    {
        $this->orderService->removeStudentFromCourse($item);

        return redirect()->route('cp.materials.courses.report', $course)
            ->with('success', 'L\'étudiant a été retiré de la liste des acheteurs de ce cours.');
    }

    /**
     * Rapport détaillé d'un cours spécifique avec liste des étudiants ayant commandé.
     */
    public function courseReport(CourseMaterial $course): View
    {
        $items = $course->orderItems()
            ->with(['order.student.user'])
            ->where('status', 'validated')
            ->latest('validated_at')
            ->get();

        return view('cp.materials.report', compact('course', 'items'));
    }

    /**
     * Export du rapport d'un cours au format Word (.doc compatible Word natif).
     */
    public function exportWord(CourseMaterial $course): Response
    {
        $items = $course->orderItems()
            ->with(['order.student.user', 'validator'])
            ->where('status', 'validated')
            ->latest('validated_at')
            ->get();

        $content = view('cp.materials.export_word', compact('course', 'items'))->render();

        $filename = 'Rapport_Support_'.str_replace(' ', '_', $course->title).'_'.date('Y-m-d').'.doc';

        return response($content, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
