<?php

namespace Tests\Feature;

use App\Models\CourseMaterial;
use App\Models\MaterialOrder;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_cp_can_add_course_material(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $response = $this->actingAs($cpUser)->post(route('cp.materials.courses.store'), [
            'title' => 'Algorithmique & Structures de données',
            'code' => 'ALGO101',
            'price' => 10.00,
            'description' => 'Syllabus complet pour L1',
        ]);

        $response->assertRedirect(route('cp.materials.index', ['tab' => 'courses']));
        $this->assertDatabaseHas('course_materials', [
            'title' => 'Algorithmique & Structures de données',
            'code' => 'ALGO101',
            'price' => 10.00,
        ]);
    }

    public function test_student_can_order_materials(): void
    {
        $studentUser = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
        ]);

        $course1 = CourseMaterial::create([
            'title' => 'Réseaux Informatiques',
            'price' => 10.00,
            'is_active' => true,
        ]);

        $course2 = CourseMaterial::create([
            'title' => 'Bases de Données',
            'price' => 10.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($studentUser)->post(route('student.materials.orders.store'), [
            'course_ids' => [$course1->id, $course2->id],
        ]);

        $response->assertRedirect(route('student.materials.index'));

        $this->assertDatabaseHas('material_orders', [
            'student_id' => $student->id,
            'total_amount' => 20.00,
            'status' => 'pending',
        ]);

        $this->assertDatabaseCount('material_order_items', 2);
    }

    public function test_cp_can_partially_validate_order(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);

        $course1 = CourseMaterial::create(['title' => 'Cours A', 'price' => 10.00]);
        $course2 = CourseMaterial::create(['title' => 'Cours B', 'price' => 10.00]);

        $order = MaterialOrder::create([
            'order_number' => 'CMD-TEST01',
            'student_id' => $student->id,
            'total_amount' => 20.00,
            'paid_amount' => 0.00,
            'status' => 'pending',
            'expires_at' => now()->addHours(72),
        ]);

        $item1 = $order->items()->create([
            'course_material_id' => $course1->id,
            'unit_price' => 10.00,
            'status' => 'pending',
            'expires_at' => now()->addHours(72),
        ]);

        $item2 = $order->items()->create([
            'course_material_id' => $course2->id,
            'unit_price' => 10.00,
            'status' => 'pending',
            'expires_at' => now()->addHours(72),
        ]);

        // L'étudiant ne paie que le premier cours (10 $)
        $response = $this->actingAs($cpUser)->post(route('cp.materials.orders.validate', $order), [
            'item_ids' => [$item1->id],
        ]);

        $response->assertRedirect(route('cp.materials.index', ['tab' => 'pending']));

        $order->refresh();
        $this->assertEquals('partially_validated', $order->status);
        $this->assertEquals(10.00, $order->paid_amount);

        $item1->refresh();
        $this->assertEquals('validated', $item1->status);

        $item2->refresh();
        $this->assertEquals('pending', $item2->status);
        // Le cours non payé expire dans 24h
        $this->assertTrue($item2->expires_at->diffInHours(now()) <= 24);
    }

    public function test_cp_can_cancel_order(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);

        $order = MaterialOrder::create([
            'order_number' => 'CMD-CANCEL',
            'student_id' => $student->id,
            'total_amount' => 10.00,
            'paid_amount' => 10.00,
            'status' => 'validated',
        ]);

        $response = $this->actingAs($cpUser)->post(route('cp.materials.orders.cancel', $order), [
            'cancellation_reason' => 'Remboursement demandé',
        ]);

        $response->assertRedirect(route('cp.materials.index', ['tab' => 'validated']));

        $order->refresh();
        $this->assertEquals('cancelled', $order->status);
        $this->assertEquals('Remboursement demandé', $order->cancellation_reason);
    }

    public function test_cp_can_manually_record_sale_for_registered_student(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $course = CourseMaterial::create(['title' => 'Programmation Web', 'price' => 10.00]);

        $response = $this->actingAs($cpUser)->post(route('cp.materials.orders.manual'), [
            'student_id' => $student->id,
            'course_ids' => [$course->id],
        ]);

        $response->assertRedirect(route('cp.materials.index', ['tab' => 'validated']));
        $this->assertDatabaseHas('material_orders', [
            'student_id' => $student->id,
            'is_manual_entry' => true,
            'status' => 'validated',
            'paid_amount' => 10.00,
        ]);
    }

    public function test_cp_can_manually_record_sale_for_external_student(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $course = CourseMaterial::create(['title' => 'Génie Logiciel', 'price' => 10.00]);

        $response = $this->actingAs($cpUser)->post(route('cp.materials.orders.manual'), [
            'external_student_name' => 'MULUMBA TSHIMANGA Patrick',
            'external_student_matricule' => '22-ISIPA-099',
            'course_ids' => [$course->id],
        ]);

        $response->assertRedirect(route('cp.materials.index', ['tab' => 'validated']));
        $this->assertDatabaseHas('material_orders', [
            'student_id' => null,
            'external_student_name' => 'MULUMBA TSHIMANGA Patrick',
            'external_student_matricule' => '22-ISIPA-099',
            'is_manual_entry' => true,
            'status' => 'validated',
            'paid_amount' => 10.00,
        ]);
    }

    public function test_cp_can_delete_course_material(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $course = CourseMaterial::create(['title' => 'Cours Obsolète', 'price' => 10.00]);

        $response = $this->actingAs($cpUser)->delete(route('cp.materials.courses.destroy', $course));

        $response->assertRedirect(route('cp.materials.index', ['tab' => 'courses']));
        $this->assertDatabaseMissing('course_materials', ['id' => $course->id]);
    }

    public function test_cp_can_remove_student_from_course_report(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $course = CourseMaterial::create(['title' => 'Sécurité Informatique', 'price' => 10.00]);

        $order = MaterialOrder::create([
            'order_number' => 'CMD-REM',
            'student_id' => $student->id,
            'total_amount' => 10.00,
            'paid_amount' => 10.00,
            'status' => 'validated',
        ]);

        $item = $order->items()->create([
            'course_material_id' => $course->id,
            'unit_price' => 10.00,
            'status' => 'validated',
        ]);

        $response = $this->actingAs($cpUser)->delete(route('cp.materials.courses.remove-student', [$course, $item]));

        $response->assertRedirect(route('cp.materials.courses.report', $course));
        $this->assertDatabaseMissing('material_order_items', ['id' => $item->id]);
    }
}
