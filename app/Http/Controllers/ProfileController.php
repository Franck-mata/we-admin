<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Course;
use App\Models\Student;
use App\Services\NameNormalizer;
use App\Services\TeamsMatchingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /**
     * Affiche le profil de l'utilisateur connecté.
     */
    public function show(): View
    {
        $user = auth()->user();
        $course = Course::with('settings')->first();

        return view('profile.show', [
            'user' => $user,
            'course' => $course,
        ]);
    }

    /**
     * Met à jour le profil de l'utilisateur.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $userData = [
            'last_name' => trim($request->input('last_name')),
            'middle_name' => $request->filled('middle_name') ? trim($request->input('middle_name')) : null,
            'first_name' => trim($request->input('first_name')),
        ];

        if ($user->isTeacher() && $request->filled('email')) {
            $userData['email'] = mb_strtolower(trim($request->input('email')), 'UTF-8');
        }

        // Upload sécurisé de la photo de profil (Section 9)
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = Str::random(32).'.'.$file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/avatars');

            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            // Supprimer l'ancien avatar s'il existe
            if ($user->avatar_path && file_exists(public_path($user->avatar_path))) {
                @unlink(public_path($user->avatar_path));
            }

            $file->move($destinationPath, $filename);
            $userData['avatar_path'] = 'uploads/avatars/'.$filename;
        }

        // Changement de mot de passe facultatif
        if ($request->filled('new_password')) {
            $userData['password'] = Hash::make((string) $request->input('new_password'));
        }

        $user->update($userData);

        // Si l'utilisateur est lié à une fiche Student (étudiant, CP, CPA), mettre à jour la fiche
        $student = Student::where('user_id', $user->id)->first();
        if ($student) {
            $student->update([
                'last_name' => $userData['last_name'],
                'middle_name' => $userData['middle_name'],
                'first_name' => $userData['first_name'],
                'name_key' => NameNormalizer::generateKey($userData['last_name'], $userData['middle_name'], $userData['first_name']),
            ]);
        }

        // Si le titulaire modifie les informations du cours ou de la promotion
        if ($user->isTeacher()) {
            $course = Course::first() ?? new Course;
            $course->teacher_id = $user->id;
            if ($request->filled('course_title')) {
                $course->title = trim($request->input('course_title'));
            }
            if ($request->filled('course_code')) {
                $course->code = trim($request->input('course_code'));
            }
            if ($request->filled('course_promotion')) {
                $course->promotion = trim($request->input('course_promotion'));
            }
            if ($request->filled('academic_year')) {
                $course->academic_year = trim($request->input('academic_year'));
            }
            $course->save();
        }

        app(TeamsMatchingService::class)->syncForUser($user->fresh());

        return redirect()->route('profile.show')->with('success', 'Votre profil a été mis à jour avec succès.');
    }
}
