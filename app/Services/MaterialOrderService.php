<?php

namespace App\Services;

use App\Models\CourseMaterial;
use App\Models\MaterialOrder;
use App\Models\MaterialOrderItem;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MaterialOrderService
{
    /**
     * Crée un nouveau support de cours (géré par CP / CPA).
     */
    public function createMaterial(User $user, array $data): CourseMaterial
    {
        return CourseMaterial::create([
            'title' => trim($data['title']),
            'code' => ! empty($data['code']) ? trim($data['code']) : null,
            'auditoire_id' => $data['auditoire_id'] ?? $user->auditoire_id,
            'description' => ! empty($data['description']) ? trim($data['description']) : null,
            'price' => isset($data['price']) ? (float) $data['price'] : 10.00,
            'created_by' => $user->id,
            'is_active' => true,
        ]);
    }

    /**
     * Crée une commande de support pour un étudiant (Délai initial de 72h).
     */
    public function createOrder(Student $student, array $materialIds): MaterialOrder
    {
        if (empty($materialIds)) {
            throw new InvalidArgumentException('Veuillez sélectionner au moins un cours.');
        }

        $materials = CourseMaterial::whereIn('id', $materialIds)
            ->where('is_active', true)
            ->get();

        if ($materials->isEmpty()) {
            throw new InvalidArgumentException('Aucun cours valide sélectionné.');
        }

        $studentAuditoireId = $student->auditoire_id ?? $student->user?->auditoire_id;
        if ($studentAuditoireId) {
            $foreign = $materials->first(fn (CourseMaterial $m) => $m->auditoire_id && (int) $m->auditoire_id !== (int) $studentAuditoireId);
            if ($foreign) {
                throw new InvalidArgumentException("Le support « {$foreign->title} » n'appartient pas à votre auditoire.");
            }
        }

        // Vérification anti-doublon stricte : un étudiant ne peut commander/obtenir qu'une seule fois le même support
        $existingItem = MaterialOrderItem::with('material')
            ->whereIn('course_material_id', $materials->pluck('id'))
            ->whereIn('status', ['pending', 'validated'])
            ->whereHas('order', fn ($q) => $q->where('student_id', $student->id))
            ->first();

        if ($existingItem) {
            $title = $existingItem->material?->title ?? 'ce support';
            $msg = $existingItem->status === 'validated'
                ? "Vous avez déjà obtenu le support « {$title} ». Une seule commande par support est autorisée."
                : "Vous avez déjà une commande en attente pour le support « {$title} ».";
            throw new InvalidArgumentException($msg);
        }

        return DB::transaction(function () use ($student, $materials) {
            $totalAmount = $materials->sum('price');
            $expiresAt = Carbon::now()->addHours(72);

            $order = MaterialOrder::create([
                'order_number' => 'CMD-'.strtoupper(Str::random(8)),
                'student_id' => $student->id,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'status' => 'pending',
                'expires_at' => $expiresAt,
            ]);

            foreach ($materials as $material) {
                MaterialOrderItem::create([
                    'material_order_id' => $order->id,
                    'course_material_id' => $material->id,
                    'unit_price' => $material->price,
                    'status' => 'pending',
                    'expires_at' => $expiresAt,
                ]);
            }

            return $order->load('items.material');
        });
    }

    /**
     * Valide tout ou partie d'une commande par le CP / CPA.
     * Si validation partielle : les cours non validés reçoivent un délai de 24h avant expiration.
     */
    public function validateOrder(MaterialOrder $order, User $validator, array $validatedItemIds): MaterialOrder
    {
        return DB::transaction(function () use ($order, $validator, $validatedItemIds) {
            $items = $order->items;
            $allValidated = true;
            $hasAnyValidated = false;
            $now = Carbon::now();

            foreach ($items as $item) {
                if (in_array($item->id, $validatedItemIds, false)) {
                    $item->update([
                        'status' => 'validated',
                        'validated_by' => $validator->id,
                        'validated_at' => $now,
                    ]);
                    $hasAnyValidated = true;
                } else {
                    $allValidated = false;
                    // L'autre cours non payé ne reste que 24h avant expiration
                    $item->update([
                        'expires_at' => $now->copy()->addHours(24),
                    ]);
                }
            }

            $paidAmount = $order->items()->where('status', 'validated')->sum('unit_price');
            $newStatus = $allValidated ? 'validated' : ($hasAnyValidated ? 'partially_validated' : 'pending');

            $order->update([
                'paid_amount' => $paidAmount,
                'status' => $newStatus,
                'validated_by' => $validator->id,
                'validated_at' => $now,
                // Si commande partielle, la date d'expiration globale de ce qui reste est à 24h
                'expires_at' => (! $allValidated && $hasAnyValidated) ? $now->copy()->addHours(24) : $order->expires_at,
            ]);

            return $order->fresh(['items.material', 'student']);
        });
    }

    /**
     * Ajoute manuellement un achat de support par le CP/CPA pour un étudiant (inscrit ou externe).
     * La commande est immédiatement validée.
     */
    public function recordManualSale(User $validator, array $data): MaterialOrder
    {
        $materialIds = $data['course_ids'] ?? [];
        if (empty($materialIds)) {
            throw new InvalidArgumentException('Veuillez sélectionner au moins un cours.');
        }

        $materials = CourseMaterial::whereIn('id', $materialIds)->get();
        if ($materials->isEmpty()) {
            throw new InvalidArgumentException('Aucun cours valide sélectionné.');
        }

        $studentId = ! empty($data['student_id']) ? (int) $data['student_id'] : null;
        $externalName = ! empty($data['external_student_name']) ? trim($data['external_student_name']) : null;
        $externalMatricule = ! empty($data['external_student_matricule']) ? trim($data['external_student_matricule']) : null;

        if (! $studentId && empty($externalName)) {
            throw new InvalidArgumentException('Veuillez sélectionner un étudiant inscrit ou saisir le nom complet d\'un étudiant externe.');
        }

        if ($validator->auditoire_id) {
            $foreign = $materials->first(fn (CourseMaterial $m) => $m->auditoire_id && (int) $m->auditoire_id !== (int) $validator->auditoire_id);
            if ($foreign) {
                throw new InvalidArgumentException("Le support « {$foreign->title} » appartient à un autre auditoire.");
            }
        }

        if ($studentId) {
            $existingItem = MaterialOrderItem::with('material')
                ->whereIn('course_material_id', $materials->pluck('id'))
                ->whereIn('status', ['pending', 'validated'])
                ->whereHas('order', fn ($q) => $q->where('student_id', $studentId))
                ->first();

            if ($existingItem) {
                $title = $existingItem->material?->title ?? 'ce support';
                $msg = $existingItem->status === 'validated'
                    ? "Cet étudiant a déjà obtenu le support « {$title} ». Impossible de le valider deux fois."
                    : "Cet étudiant a déjà une commande en attente pour « {$title} ». Validez sa commande depuis l'onglet En attente.";
                throw new InvalidArgumentException($msg);
            }
        }

        return DB::transaction(function () use ($validator, $materials, $studentId, $externalName, $externalMatricule) {
            $now = Carbon::now();
            $totalAmount = $materials->sum('price');

            $order = MaterialOrder::create([
                'order_number' => 'MAN-'.strtoupper(Str::random(8)),
                'student_id' => $studentId,
                'external_student_name' => $externalName,
                'external_student_matricule' => $externalMatricule,
                'is_manual_entry' => true,
                'total_amount' => $totalAmount,
                'paid_amount' => $totalAmount,
                'status' => 'validated',
                'validated_by' => $validator->id,
                'validated_at' => $now,
            ]);

            foreach ($materials as $material) {
                MaterialOrderItem::create([
                    'material_order_id' => $order->id,
                    'course_material_id' => $material->id,
                    'unit_price' => $material->price,
                    'status' => 'validated',
                    'validated_by' => $validator->id,
                    'validated_at' => $now,
                ]);
            }

            return $order->load(['items.material', 'student.user']);
        });
    }

    /**
     * Supprime un cours / support du catalogue.
     */
    public function deleteMaterial(CourseMaterial $material): void
    {
        $material->delete();
    }

    /**
     * Supprime un étudiant de la liste d'un cours (retire l'item de souscription).
     */
    public function removeStudentFromCourse(MaterialOrderItem $item): void
    {
        DB::transaction(function () use ($item) {
            $order = $item->order;
            $item->delete();

            // Recalculer le total et paid amount de la commande
            $remainingItems = $order->items;
            if ($remainingItems->isEmpty()) {
                $order->delete();
            } else {
                $paid = $remainingItems->where('status', 'validated')->sum('unit_price');
                $total = $remainingItems->sum('unit_price');
                $order->update([
                    'total_amount' => $total,
                    'paid_amount' => $paid,
                    'status' => $paid >= $total ? 'validated' : ($paid > 0 ? 'partially_validated' : 'pending'),
                ]);
            }
        });
    }

    /**
     * Annule une commande validée ou en attente avec confirmation.
     */
    public function cancelOrder(MaterialOrder $order, User $canceller, string $reason): MaterialOrder
    {
        return DB::transaction(function () use ($order, $canceller, $reason) {
            $now = Carbon::now();

            $order->update([
                'status' => 'cancelled',
                'cancelled_by' => $canceller->id,
                'cancelled_at' => $now,
                'cancellation_reason' => $reason,
            ]);

            $order->items()->update([
                'status' => 'cancelled',
            ]);

            return $order->fresh(['items.material', 'student']);
        });
    }

    /**
     * Nettoie et met à jour les commandes dont le délai de 72h (ou 24h) est dépassé.
     */
    public function refreshExpirations(): void
    {
        $now = Carbon::now();

        // Expire les items individuels dépassés
        MaterialOrderItem::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->update(['status' => 'expired']);

        // Expire les commandes globales
        $pendingOrders = MaterialOrder::whereIn('status', ['pending', 'partially_validated'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->get();

        foreach ($pendingOrders as $order) {
            $hasValidated = $order->items()->where('status', 'validated')->exists();
            $order->update([
                'status' => $hasValidated ? 'partially_validated' : 'expired',
            ]);
        }
    }
}
