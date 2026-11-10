<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class ChangePasswordController extends Controller
{
    /**
     * Affiche l'écran de changement obligatoire de mot de passe.
     */
    public function show(): View
    {
        $course = Course::first();

        return view('auth.change-password', [
            'course' => $course,
        ]);
    }

    /**
     * Enregistre le nouveau mot de passe et initialise le cours si enseignant.
     */
    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $userData = [
            'password' => Hash::make((string) $request->input('password')),
            'must_change_password' => false,
        ];

        if ($user->isTeacher()) {
            if ($request->filled('last_name')) {
                $userData['last_name'] = $request->input('last_name');
            }
            if ($request->filled('middle_name')) {
                $userData['middle_name'] = $request->input('middle_name');
            }
            if ($request->filled('first_name')) {
                $userData['first_name'] = $request->input('first_name');
            }

            // Mise à jour ou création du cours et de la promotion assignée
            $course = Course::firstOrNew(['teacher_id' => $user->id]);
            if ($request->filled('course_title')) {
                $course->title = $request->input('course_title');
            }
            if ($request->filled('course_code')) {
                $course->code = $request->input('course_code');
            }
            if ($request->filled('course_promotion')) {
                $course->promotion = $request->input('course_promotion');
            }
            $course->save();

            // S'assurer que le cours possède ses réglages
            CourseSetting::firstOrCreate(
                ['course_id' => $course->id],
                [
                    'geo_lat' => -4.32500000,
                    'geo_lng' => 15.30500000,
                    'geo_radius_m' => 100,
                    'geo_max_accuracy_m' => 50,
                    'grading_tolerance_minutes' => 30,
                    'grading_step_minutes' => 30,
                    'grading_penalty_half_points' => 2,
                    'grading_max' => 10.0,
                    'qr_ttl_seconds' => 15,
                    'qr_grace_slots' => 1,
                ]
            );
        }

        $user->update($userData);

        if ($user->isTeacher()) {
            return redirect()->route('teacher.dashboard')->with('status', 'Votre mot de passe et les informations du cours ont été enregistrés avec succès.');
        }

        if ($user->isCpOrCpa()) {
            return redirect()->route('cp.dashboard')->with('status', 'Votre mot de passe a été mis à jour avec succès.');
        }

        return redirect()->route('student.dashboard')->with('status', 'Votre mot de passe a été mis à jour avec succès.');
    }
}
