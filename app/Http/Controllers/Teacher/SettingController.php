<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\UpdateSettingsRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $course = Course::where('type', 'main')->with('settings')->first() ?? Course::with('settings')->firstOrFail();
        $settings = $course->settings;

        return view('teacher.settings.index', [
            'course' => $course,
            'settings' => $settings,
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $course = Course::where('type', 'main')->with('settings')->first() ?? Course::with('settings')->firstOrFail();

        $course->settings->update($request->validated());

        return back()->with('success', 'Les réglages du cours ont été mis à jour avec succès.');
    }

    public function purgeCoordinates(): RedirectResponse
    {
        // RM-05 / Section 9 : Purge des coordonnées de localisation enregistrées
        if (DB::getSchemaBuilder()->hasTable('attendances')) {
            DB::table('attendances')->update([
                'lat' => null,
                'lng' => null,
                'distance_m' => null,
                'accuracy_m' => null,
            ]);
        }

        if (DB::getSchemaBuilder()->hasTable('geo_checks')) {
            DB::table('geo_checks')->update([
                'lat' => null,
                'lng' => null,
                'distance_m' => null,
                'accuracy_m' => null,
            ]);
        }

        return back()->with('success', 'Toutes les coordonnées géographiques enregistrées ont été purgées avec succès.');
    }
}
