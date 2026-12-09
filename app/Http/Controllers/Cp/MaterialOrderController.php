<?php

namespace App\Http\Controllers\Cp;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Models\MaterialOrder;
use App\Models\MaterialOrderItem;
use App\Models\User;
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
     * Tableau de bord principal à onglets : Cours, En attente, Validées, Achat Manuel.
     */
    public function index(Request $request): View
    {
        $this->orderService->refreshExpirations();

        $activeTab = $request->query('tab', 'courses');
        $auditoireId = $request->user()->auditoire_id;

        $courses = CourseMaterial::withCount([
            'orderItems as validated_count' => function ($query): void {
                $query->where('status', 'validated');
            },
            'orderItems as delivered_count' => function ($query): void {
                $query->where('status', 'validated')->where('is_delivered', true);
            },
        ])
            ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->latest()
            ->get();

        $pendingOrders = MaterialOrder::with(['student.user', 'items.material'])
            ->whereIn('status', ['pending', 'partially_validated'])
            ->when($auditoireId, function ($q) use ($auditoireId): void {
                $q->where(function ($sub) use ($auditoireId): void {
                    $sub->whereHas('student', fn ($sq) => $sq->where('auditoire_id', $auditoireId))
                        ->orWhereHas('items.material', fn ($mq) => $mq->where('auditoire_id', $auditoireId));
                });
            })
            ->latest()
            ->get();

        $validatedOrders = MaterialOrder::with(['student.user', 'items.material', 'validator'])
            ->whereIn('status', ['validated', 'partially_validated'])
            ->whereHas('items', fn ($q) => $q->where('status', 'validated'))
            ->when($auditoireId, function ($q) use ($auditoireId): void {
                $q->where(function ($sub) use ($auditoireId): void {
                    $sub->whereHas('student', fn ($sq) => $sq->where('auditoire_id', $auditoireId))
                        ->orWhereHas('items.material', fn ($mq) => $mq->where('auditoire_id', $auditoireId));
                });
            })
            ->latest('validated_at')
            ->get();

        $allOrdersOpen = $courses->isNotEmpty() && $courses->every(fn (CourseMaterial $c) => $c->orders_open);

        return view('cp.materials.index', compact(
            'courses',
            'pendingOrders',
            'validatedOrders',
            'activeTab',
            'allOrdersOpen'
        ));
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
        $this->ensureSameAuditoire($request->user(), $course->auditoire_id);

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
     * Interrompt ou réactive les commandes pour un support de cours spécifique.
     */
    public function toggleCourseOrders(Request $request, CourseMaterial $course): RedirectResponse
    {
        $this->ensureSameAuditoire($request->user(), $course->auditoire_id);

        $newState = ! $course->orders_open;
        $course->update(['orders_open' => $newState]);

        $msg = $newState
            ? "Les commandes pour « {$course->title} » ont été activées."
            : "Les commandes pour « {$course->title} » ont été interrompues.";

        return redirect()->route('cp.materials.index', ['tab' => 'courses'])
            ->with('success', $msg);
    }

    /**
     * Interrompt ou réactive les commandes pour tous les supports de l'auditoire du CP/CPA.
     */
    public function toggleAllCoursesOrders(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'orders_open' => ['required', 'boolean'],
        ]);

        $open = (bool) $validated['orders_open'];
        $auditoireId = $request->user()->auditoire_id;

        CourseMaterial::when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->update(['orders_open' => $open]);

        $msg = $open
            ? 'Toutes les commandes de supports de cours ont été activées.'
            : 'Toutes les commandes de supports de cours ont été interrompues.';

        return redirect()->route('cp.materials.index', ['tab' => 'courses'])
            ->with('success', $msg);
    }

    /**
     * Valide le paiement (et optionnellement la remise physique immédiate) d'une commande.
     */
    public function validateOrder(Request $request, MaterialOrder $order): RedirectResponse
    {
        $this->ensureOrderBelongsToCpAuditoire($request->user(), $order);

        $validated = $request->validate([
            'item_ids' => ['required', 'array'],
            'item_ids.*' => ['integer'],
            'mark_delivered' => ['nullable', 'boolean'],
        ]);

        $markDelivered = $request->boolean('mark_delivered');

        $this->orderService->validateOrder($order, $request->user(), $validated['item_ids'], $markDelivered);

        $msg = $markDelivered
            ? "Paiement validé et support(s) marqué(s) comme obtenus pour {$order->order_number}."
            : "Paiement validé pour {$order->order_number}. Vous pourrez marquer les supports comme remis dès leur distribution.";

        return redirect()->route('cp.materials.index', ['tab' => 'pending'])
            ->with('success', $msg);
    }

    /**
     * Marque un support payé comme physiquement remis (Obtenu) par l'étudiant.
     */
    public function deliverItem(Request $request, MaterialOrderItem $item): RedirectResponse
    {
        $this->ensureOrderBelongsToCpAuditoire($request->user(), $item->order);

        $delivered = $request->boolean('delivered', true);

        try {
            $this->orderService->markItemDelivered($item, $request->user(), $delivered);

            $msg = $delivered
                ? 'Le support a été marqué comme physiquement remis (Obtenu).'
                : 'Le statut de remise a été réinitialisé (Payé — À remettre).';

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Marque tous les supports payés d'une commande comme remis (Obtenus).
     */
    public function deliverOrder(Request $request, MaterialOrder $order): RedirectResponse
    {
        $this->ensureOrderBelongsToCpAuditoire($request->user(), $order);

        $count = $this->orderService->markOrderDelivered($order, $request->user());

        return back()->with('success', "{$count} support(s) marqué(s) comme remis pour la commande {$order->order_number}.");
    }

    /**
     * Annule une commande (avec confirmation obligatoire).
     */
    public function cancelOrder(Request $request, MaterialOrder $order): RedirectResponse
    {
        $this->ensureOrderBelongsToCpAuditoire($request->user(), $order);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:255'],
        ]);

        $this->orderService->cancelOrder($order, $request->user(), $validated['cancellation_reason']);

        return redirect()->route('cp.materials.index', ['tab' => 'validated'])
            ->with('success', 'La commande '.$order->order_number.' a été annulée.');
    }

    /**
     * Enregistre un achat manuel saisi par le CP / CPA.
     */
    public function storeManualSale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'external_student_name' => ['nullable', 'string', 'max:255'],
            'external_student_matricule' => ['nullable', 'string', 'max:50'],
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:course_materials,id'],
            'mark_delivered' => ['nullable', 'boolean'],
        ]);

        try {
            $validated['mark_delivered'] = $request->boolean('mark_delivered');
            $order = $this->orderService->recordManualSale($request->user(), $validated);

            return redirect()->route('cp.materials.index', ['tab' => 'validated'])
                ->with('success', 'Achat manuel enregistré avec succès sous la référence '.$order->order_number.'.');
        } catch (\Exception $e) {
            return redirect()->route('cp.materials.index', ['tab' => 'manual'])
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Supprime un support de cours du catalogue.
     */
    public function destroyCourse(Request $request, CourseMaterial $course): RedirectResponse
    {
        $this->ensureSameAuditoire($request->user(), $course->auditoire_id);

        $this->orderService->deleteMaterial($course);

        return redirect()->route('cp.materials.index', ['tab' => 'courses'])
            ->with('success', 'Support de cours supprimé avec succès.');
    }

    /**
     * Retire un étudiant de la liste des acheteurs d'un cours.
     */
    public function removeStudent(Request $request, CourseMaterial $course, MaterialOrderItem $item): RedirectResponse
    {
        $this->ensureSameAuditoire($request->user(), $course->auditoire_id);

        $this->orderService->removeStudentFromCourse($item);

        return redirect()->route('cp.materials.courses.report', $course)
            ->with('success', 'L\'étudiant a été retiré de la liste des acheteurs de ce cours.');
    }

    /**
     * Rapport détaillé d'un cours spécifique avec liste des étudiants ayant commandé.
     */
    public function courseReport(Request $request, CourseMaterial $course): View
    {
        $this->ensureSameAuditoire($request->user(), $course->auditoire_id);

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
    public function exportWord(Request $request, CourseMaterial $course): Response
    {
        $this->ensureSameAuditoire($request->user(), $course->auditoire_id);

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

    private function ensureSameAuditoire(User $cpUser, ?int $resourceAuditoireId): void
    {
        if ($cpUser->auditoire_id && $resourceAuditoireId && (int) $cpUser->auditoire_id !== (int) $resourceAuditoireId) {
            abort(403, 'Ce support appartient à un autre auditoire.');
        }
    }

    private function ensureOrderBelongsToCpAuditoire(User $cpUser, MaterialOrder $order): void
    {
        if (! $cpUser->auditoire_id) {
            return;
        }

        $order->loadMissing(['student', 'items.material']);
        $studentAud = $order->student?->auditoire_id;
        $firstMatAud = $order->items->first()?->material?->auditoire_id;
        $targetAud = $studentAud ?? $firstMatAud;

        if ($targetAud && (int) $cpUser->auditoire_id !== (int) $targetAud) {
            abort(403, 'Cette commande appartient à un autre auditoire.');
        }
    }
}
