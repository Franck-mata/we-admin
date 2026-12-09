<?php

namespace Tests\Feature;

use App\Models\Auditoire;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseSetting;
use App\Models\MaterialOrder;
use App\Models\MaterialOrderItem;
use App\Models\Student;
use App\Models\TeamsAccount;
use App\Models\User;
use App\Services\QrTokenService;
use App\Services\TeamsMatchingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UpgradesVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeConfirmedCp(array $overrides = []): User
    {
        return User::factory()->cp()->create(array_merge([
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ], $overrides));
    }

    public function test_teams_matching_handles_punctuation_prevents_duplicate_user_assignment_and_syncs_on_register(): void
    {
        $studentUser = User::factory()->create([
            'role' => 'student',
            'last_name' => 'LUKUSA-MPINDA',
            'middle_name' => 'NDALA',
            'first_name' => 'JEAN-PAUL',
        ]);
        Student::factory()->create([
            'user_id' => $studentUser->id,
            'last_name' => 'LUKUSA-MPINDA',
            'middle_name' => 'NDALA',
            'first_name' => 'JEAN-PAUL',
        ]);

        // Compte Teams qui sera importé avant l'inscription du second étudiant
        $futureAccount = TeamsAccount::create([
            'full_name' => 'KALONJI MBUYI Patrick',
            'normalized_name' => 'kalonji mbuyi patrick',
            'teams_email' => 'kalonji.patrick@students.isipa.ac.cd',
            'initial_password' => 'Isipa2026',
            'user_id' => null,
        ]);

        $cp = $this->makeConfirmedCp();
        $service = app(TeamsMatchingService::class);

        $csv = "\xEF\xBB\xBFNom complet;Email Teams;Mot de passe\r\n"
            ."Jean Paul Lukusa Mpinda;lukusa.jeanpaul1@students.isipa.ac.cd;Pass123\r\n"
            ."JEAN-PAUL LUKUSA MPINDA;lukusa.jeanpaul2@students.isipa.ac.cd;Pass456\r\n";

        $file = UploadedFile::fake()->createWithContent('teams.csv', $csv);

        $response = $this->actingAs($cp)->post(route('cp.teams.import'), [
            'file' => $file,
        ]);
        $response->assertRedirect(route('cp.teams.index'));

        $firstAccount = TeamsAccount::where('teams_email', 'lukusa.jeanpaul1@students.isipa.ac.cd')->firstOrFail();
        $secondAccount = TeamsAccount::where('teams_email', 'lukusa.jeanpaul2@students.isipa.ac.cd')->firstOrFail();

        $this->assertSame($studentUser->id, $firstAccount->user_id);
        $this->assertNull($secondAccount->user_id, 'Un même étudiant ne doit pas être lié à deux comptes Teams différents.');

        // Inscription d'un nouvel étudiant dont le compte Teams existe déjà en base
        auth()->logout();
        $ap2a = Auditoire::firstOrCreate(
            ['code' => 'AP2A'],
            ['name' => 'AP2A', 'is_active' => true]
        );

        $registerResponse = $this->post('/register', [
            'auditoire_id' => $ap2a->id,
            'last_name' => 'KALONJI',
            'middle_name' => 'MBUYI',
            'first_name' => 'Patrick',
            'email' => 'patrick.kalonji@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $registerResponse->assertRedirect(route('student.dashboard'));

        $newUser = User::where('email', 'patrick.kalonji@example.com')->firstOrFail();
        $this->assertSame($newUser->id, $futureAccount->fresh()->user_id);

        // Vérifier le service en direct également
        $this->assertNotNull($service->findMatchingUser('Jean Paul Lukusa Mpinda'));
    }

    public function test_cp_fast_search_endpoints_return_students_and_users_in_any_word_order(): void
    {
        $aud1 = Auditoire::firstOrCreate(['code' => 'AP2A'], ['name' => 'AP2A', 'is_active' => true]);
        $aud2 = Auditoire::firstOrCreate(['code' => 'P1A'], ['name' => 'P1A', 'is_active' => true]);

        $cp = $this->makeConfirmedCp(['auditoire_id' => $aud1->id]);

        $u1 = User::factory()->create([
            'role' => 'student',
            'auditoire_id' => $aud1->id,
            'last_name' => 'KABONGO',
            'middle_name' => 'TSHITENGE',
            'first_name' => 'Grace',
        ]);
        Student::factory()->create([
            'user_id' => $u1->id,
            'auditoire_id' => $aud1->id,
            'last_name' => 'KABONGO',
            'middle_name' => 'TSHITENGE',
            'first_name' => 'Grace',
        ]);

        $uOther = User::factory()->create([
            'role' => 'student',
            'auditoire_id' => $aud2->id,
            'last_name' => 'KABONGO',
            'middle_name' => 'MULEBA',
            'first_name' => 'Autre',
        ]);
        Student::factory()->create([
            'user_id' => $uOther->id,
            'auditoire_id' => $aud2->id,
            'last_name' => 'KABONGO',
            'middle_name' => 'MULEBA',
            'first_name' => 'Autre',
        ]);

        $studentsRes = $this->actingAs($cp)->getJson(route('api.cp.students.search', ['q' => 'Grace Kabongo']));
        $studentsRes->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'user_id' => $u1->id,
                'last_name' => 'KABONGO',
                'middle_name' => 'TSHITENGE',
                'first_name' => 'Grace',
            ]);

        $usersRes = $this->actingAs($cp)->getJson(route('api.cp.users.search', ['q' => 'Grace Tshitenge']));
        $usersRes->assertOk()
            ->assertJsonFragment(['id' => $u1->id]);
    }

    public function test_activity_qr_requires_gps_remains_independent_from_teacher_settings_and_rejects_closed_session(): void
    {
        $teacher = User::factory()->teacher()->create();
        $mainCourse = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'type' => 'main',
            'title' => 'Administration web',
        ]);
        $mainSettings = CourseSetting::factory()->create([
            'course_id' => $mainCourse->id,
            'geo_lat' => -4.32500000,
            'geo_lng' => 15.30500000,
            'geo_radius_m' => 100,
            'geo_max_accuracy_m' => 250,
            'qr_ttl_seconds' => 15,
        ]);

        $cp = $this->makeConfirmedCp();

        // Le CP crée une activité avec ses propres coordonnées GPS
        $this->actingAs($cp)->post(route('cp.activities.store'), [
            'activity_mode' => 'new',
            'new_title' => 'Atelier Pratique Linux',
            'starts_at' => Carbon::now()->subMinutes(10)->format('H:i'),
            'ends_at' => Carbon::now()->addHours(2)->format('H:i'),
            'lat' => -4.33100000,
            'lng' => 15.31200000,
            'radius_m' => 180,
            'max_accuracy_m' => 250,
        ])->assertRedirect(route('cp.activities.today'));

        $activityCourse = Course::where('type', 'activity')->where('title', 'Atelier Pratique Linux')->firstOrFail();
        $activitySession = ClassSession::where('course_id', $activityCourse->id)->where('session_type', 'activity')->firstOrFail();

        // Le titulaire modifie les réglages du cours principal : l'activité reste intacte
        $this->actingAs($teacher)->put(route('teacher.settings.update'), [
            'geo_lat' => -4.40000000,
            'geo_lng' => 15.40000000,
            'geo_radius_m' => 60,
            'geo_max_accuracy_m' => 120,
            'grading_tolerance_minutes' => 30,
            'grading_step_minutes' => 15,
            'grading_penalty_half_points' => 1,
            'grading_max' => 10,
            'absence_threshold_minutes' => 45,
            'qr_ttl_seconds' => 15,
            'qr_grace_slots' => 1,
        ])->assertRedirect();

        $activityCourse->load('settings');
        $this->assertEquals(-4.33100000, (float) $activityCourse->settings->geo_lat);
        $this->assertEquals(15.31200000, (float) $activityCourse->settings->geo_lng);
        $this->assertEquals(180, (int) $activityCourse->settings->geo_radius_m);

        $mainSettings->refresh();
        $this->assertEquals(-4.40000000, (float) $mainSettings->geo_lat);

        // Sans GPS, getQrToken doit échouer strictement avec GEO_MISSING
        $this->actingAs($cp)->getJson(route('api.cp.qr-token', ['session_id' => $activitySession->id]))
            ->assertStatus(422)
            ->assertJson(['code' => 'GEO_MISSING']);

        // Avec GPS valide de l'activité, getQrToken retourne 200
        $qrRes = $this->actingAs($cp)->getJson(route('api.cp.qr-token', [
            'session_id' => $activitySession->id,
            'lat' => -4.33100000,
            'lng' => 15.31200000,
            'accuracy' => 25,
        ]));
        $qrRes->assertOk()->assertJson(['success' => true]);

        // Un étudiant scanne le token de l'activité aux coordonnées de l'activité (même si une séance principale existe ailleurs)
        $mainSession = ClassSession::factory()->create([
            'course_id' => $mainCourse->id,
            'session_type' => 'main',
            'status' => 'open',
            'opens_at' => now()->subMinutes(10),
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHours(2),
            'lat' => -4.40000000,
            'lng' => 15.40000000,
            'radius_m' => 60,
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser)->postJson(route('api.student.scan'), [
            'token' => $qrRes->json('token'),
            'lat' => -4.33100000,
            'lng' => 15.31200000,
            'accuracy' => 25,
        ])->assertStatus(201)->assertJson([
            'success' => true,
            'attendance' => [
                'status' => 'pending',
            ],
        ]);

        $this->assertDatabaseHas('attendances', [
            'class_session_id' => $activitySession->id,
            'student_id' => $student->id,
        ]);

        // Vérifier que le CP peut projeter avec une précision intérieure (ex: 180m <= 250m)
        $this->actingAs($cp)->postJson(route('api.cp.qr-token'), [
            'session_id' => $activitySession->id,
            'lat' => -4.33100000,
            'lng' => 15.31200000,
            'accuracy' => 180,
        ])->assertOk()->assertJson(['success' => true]);

        // Si la séance d'activité est fermée, le QR ne doit PAS basculer sur la séance principale ouverte
        $closedToken = app(QrTokenService::class)->generateToken($activitySession)['token'];
        $activitySession->update(['status' => 'closed', 'closed_at' => now()]);

        // Le CP ne peut plus générer de jeton pour une session_id explicitement fermée
        $this->actingAs($cp)->postJson(route('api.cp.qr-token'), [
            'session_id' => $activitySession->id,
            'lat' => -4.33100000,
            'lng' => 15.31200000,
            'accuracy' => 25,
        ])->assertStatus(400)->assertJson(['code' => 'SESSION_CLOSED']);

        $this->assertNotNull($mainSession);
        $this->actingAs($studentUser)->postJson(route('api.student.scan'), [
            'token' => $closedToken,
            'lat' => -4.40000000,
            'lng' => 15.40000000,
            'accuracy' => 20,
        ])->assertStatus(422)->assertJson(['code' => 'SESSION_CLOSED']);
    }

    public function test_materials_auditoire_isolation_no_duplicates_two_stage_delivery_and_pause_controls(): void
    {
        $audAp2a = Auditoire::firstOrCreate(['code' => 'AP2A'], ['name' => 'AP2A', 'is_active' => true]);
        $audP1a = Auditoire::firstOrCreate(['code' => 'P1A'], ['name' => 'P1A', 'is_active' => true]);

        $cpP1a = $this->makeConfirmedCp(['auditoire_id' => $audP1a->id]);
        $studentP1aUser = User::factory()->create([
            'role' => 'student',
            'auditoire_id' => $audP1a->id,
            'last_name' => 'MUKENDI',
            'middle_name' => 'ILUNGA',
            'first_name' => 'Sarah',
        ]);
        $studentP1a = Student::factory()->create([
            'user_id' => $studentP1aUser->id,
            'auditoire_id' => $audP1a->id,
            'last_name' => 'MUKENDI',
            'middle_name' => 'ILUNGA',
            'first_name' => 'Sarah',
        ]);

        $matP1a = CourseMaterial::create([
            'auditoire_id' => $audP1a->id,
            'title' => 'Algèbre Linéaire P1A',
            'code' => 'ALG-P1',
            'price' => 10.00,
            'is_active' => true,
            'orders_open' => true,
        ]);

        $matP1aPaused = CourseMaterial::create([
            'auditoire_id' => $audP1a->id,
            'title' => 'Logique Formelle P1A',
            'code' => 'LOG-P1',
            'price' => 10.00,
            'is_active' => true,
            'orders_open' => true,
        ]);

        $matAp2a = CourseMaterial::create([
            'auditoire_id' => $audAp2a->id,
            'title' => 'Administration Web AP2A',
            'code' => 'WEB-AP2',
            'price' => 10.00,
            'is_active' => true,
            'orders_open' => true,
        ]);

        // L'étudiant P1A voit son cours mais pas celui d'AP2A
        $catalog = $this->actingAs($studentP1aUser)->get(route('student.materials.index'));
        $catalog->assertOk()
            ->assertSee('Algèbre Linéaire P1A')
            ->assertDontSee('Administration Web AP2A');

        // Interdiction de commander un support d'un autre auditoire
        $this->actingAs($studentP1aUser)->post(route('student.materials.orders.store'), [
            'course_ids' => [$matAp2a->id],
        ])->assertSessionHas('error');

        // Le CP interrompt les commandes pour Logique Formelle P1A
        $this->actingAs($cpP1a)->patch(route('cp.materials.courses.toggle-orders', $matP1aPaused))
            ->assertRedirect(route('cp.materials.index', ['tab' => 'courses']));
        $this->assertFalse($matP1aPaused->fresh()->orders_open);

        $this->actingAs($studentP1aUser)->post(route('student.materials.orders.store'), [
            'course_ids' => [$matP1aPaused->id],
        ])->assertSessionHas('error');

        // Commande réussie sur Algèbre Linéaire P1A
        $this->actingAs($studentP1aUser)->post(route('student.materials.orders.store'), [
            'course_ids' => [$matP1a->id],
        ])->assertRedirect(route('student.materials.index'));

        $order = MaterialOrder::where('student_id', $studentP1a->id)->firstOrFail();
        $item = MaterialOrderItem::where('material_order_id', $order->id)->firstOrFail();

        // Doublon interdit même tant que la commande est en attente
        $this->actingAs($studentP1aUser)->post(route('student.materials.orders.store'), [
            'course_ids' => [$matP1a->id],
        ])->assertSessionHas('error');

        // Le CP ne peut pas non plus créer une vente manuelle doublon
        $this->actingAs($cpP1a)->post(route('cp.materials.orders.manual'), [
            'student_id' => $studentP1a->id,
            'course_ids' => [$matP1a->id],
        ])->assertSessionHas('error');

        // Validation paiement SANS remise physique immédiate
        $this->actingAs($cpP1a)->post(route('cp.materials.orders.validate', $order), [
            'item_ids' => [$item->id],
            'mark_delivered' => 0,
        ])->assertRedirect(route('cp.materials.index', ['tab' => 'pending']));

        $item->refresh();
        $this->assertSame('validated', $item->status);
        $this->assertFalse($item->is_delivered);

        // Doublon toujours interdit une fois validé
        $this->actingAs($studentP1aUser)->post(route('student.materials.orders.store'), [
            'course_ids' => [$matP1a->id],
        ])->assertSessionHas('error');

        // Marquage ultérieur de la remise physique (support obtenu)
        $this->actingAs($cpP1a)->post(route('cp.materials.items.deliver', $item), [
            'delivered' => 1,
        ])->assertSessionHas('success');

        $item->refresh();
        $this->assertTrue($item->is_delivered);
        $this->assertSame($cpP1a->id, $item->delivered_by);

        // Export Word affiche Nom, Postnom, Prénom et statut Obtenu
        $exportRes = $this->actingAs($cpP1a)->get(route('cp.materials.courses.export-word', $matP1a));
        $exportRes->assertOk()
            ->assertSee('MUKENDI')
            ->assertSee('ILUNGA')
            ->assertSee('Sarah')
            ->assertSee('Obtenu');

        // Toggle global uniquement sur l'auditoire du CP
        $this->actingAs($cpP1a)->post(route('cp.materials.courses.toggle-all-orders'), [
            'orders_open' => 0,
        ])->assertRedirect();

        $this->assertFalse($matP1a->fresh()->orders_open);
        $this->assertTrue($matAp2a->fresh()->orders_open, 'Les cours d\'un autre auditoire ne doivent pas être affectés.');
    }

    public function test_cp_can_import_xlsx_teams_file_and_bulk_deliver_material_order(): void
    {
        $cp = $this->makeConfirmedCp();
        $studentUser = User::factory()->create([
            'role' => 'student',
            'last_name' => 'TSHIBANDA',
            'middle_name' => 'KATUMBA',
            'first_name' => 'Joel',
        ]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'last_name' => 'TSHIBANDA',
            'middle_name' => 'KATUMBA',
            'first_name' => 'Joel',
        ]);

        // Génération d'un vrai fichier .xlsx minimal avec sharedStrings + sheet1
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'teams_').'.xlsx';
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpXlsx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Teams" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            .'</Relationships>');

        $strings = ['Nom', 'Postnom', 'Prenom', 'Email Teams', 'Mot de passe', 'TSHIBANDA', 'KATUMBA', 'Joel', 'joel.tshibanda@students.isipa.ac.cd', 'Isipa2026'];
        $sstXml = '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($strings).'" uniqueCount="'.count($strings).'">';
        foreach ($strings as $s) {
            $sstXml .= '<si><t>'.$s.'</t></si>';
        }
        $sstXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sstXml);

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c><c r="E1" t="s"><v>4</v></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>5</v></c><c r="B2" t="s"><v>6</v></c><c r="C2" t="s"><v>7</v></c><c r="D2" t="s"><v>8</v></c><c r="E2" t="s"><v>9</v></c></row>'
            .'</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $uploaded = new UploadedFile($tmpXlsx, 'liste_teams.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($cp)->post(route('cp.teams.import'), ['file' => $uploaded])
            ->assertRedirect(route('cp.teams.index'))
            ->assertSessionHas('success');

        @unlink($tmpXlsx);

        $account = TeamsAccount::where('teams_email', 'joel.tshibanda@students.isipa.ac.cd')->firstOrFail();
        $this->assertSame($studentUser->id, $account->user_id);

        // Vérifier cp.materials.orders.deliver en masse sur une commande validée
        $mat1 = CourseMaterial::create(['title' => 'Support Bulk 1', 'price' => 10, 'is_active' => true, 'orders_open' => true]);
        $mat2 = CourseMaterial::create(['title' => 'Support Bulk 2', 'price' => 10, 'is_active' => true, 'orders_open' => true]);

        $order = MaterialOrder::create([
            'order_number' => 'CMD-BULK99',
            'student_id' => $student->id,
            'total_amount' => 20,
            'paid_amount' => 20,
            'status' => 'validated',
            'validated_by' => $cp->id,
            'validated_at' => now(),
        ]);

        MaterialOrderItem::create([
            'material_order_id' => $order->id,
            'course_material_id' => $mat1->id,
            'unit_price' => 10,
            'status' => 'validated',
            'is_delivered' => false,
        ]);
        MaterialOrderItem::create([
            'material_order_id' => $order->id,
            'course_material_id' => $mat2->id,
            'unit_price' => 10,
            'status' => 'validated',
            'is_delivered' => false,
        ]);

        $this->actingAs($cp)->post(route('cp.materials.orders.deliver', $order))
            ->assertSessionHas('success');

        $this->assertSame(2, MaterialOrderItem::where('material_order_id', $order->id)->where('is_delivered', true)->count());
    }
}
