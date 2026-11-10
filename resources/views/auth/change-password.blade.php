@extends('layouts.auth')

@section('title', 'Première configuration et Mot de passe')

@section('content')
<div class="mb-4 text-center">
    @if(Auth::user()->isTeacher())
        <h2 class="h5 fw-bold text-dark mb-1">Bienvenue Professeur, initialisation de votre compte</h2>
        <p class="text-muted small mb-0">
            Renseignez les informations de votre cours, votre promotion et définissez votre mot de passe personnel.
        </p>
    @else
        <h2 class="h5 fw-bold text-dark mb-1">Changement de mot de passe obligatoire</h2>
        <p class="text-muted small mb-0">
            Pour des raisons de sécurité, vous devez définir un nouveau mot de passe pour continuer.
        </p>
    @endif
</div>

<form method="POST" action="{{ route('password.change.update') }}">
    @csrf

    @if(Auth::user()->isTeacher())
        <div class="p-3 bg-light rounded border mb-3">
            <h6 class="fw-bold text-primary mb-3 small text-uppercase">
                <i class="bi bi-mortarboard-fill me-1"></i> Informations du Cours & Promotion
            </h6>

            <!-- Titre du cours -->
            <div class="gva-form-group">
                <label for="course_title" class="gva-form-label">Intitulé du cours</label>
                <div class="gva-input-wrapper">
                    <i class="bi bi-book gva-input-icon"></i>
                    <input type="text" 
                           class="gva-input @error('course_title') is-invalid @enderror" 
                           id="course_title" 
                           name="course_title" 
                           value="{{ old('course_title', $course?->title ?? 'Programmation Web & Bases de Données') }}" 
                           required 
                           placeholder="Ex: Programmation Web & Bases de Données">
                </div>
                @error('course_title')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-2">
                <!-- Code du cours -->
                <div class="col-md-5">
                    <div class="gva-form-group">
                        <label for="course_code" class="gva-form-label">Code du cours</label>
                        <div class="gva-input-wrapper">
                            <i class="bi bi-tag gva-input-icon"></i>
                            <input type="text" 
                                   class="gva-input @error('course_code') is-invalid @enderror" 
                                   id="course_code" 
                                   name="course_code" 
                                   value="{{ old('course_code', $course?->code ?? 'DEV-301') }}" 
                                   required 
                                   placeholder="Ex: DEV-301">
                        </div>
                    </div>
                </div>

                <!-- Promotion assignée -->
                <div class="col-md-7">
                    <div class="gva-form-group">
                        <label for="course_promotion" class="gva-form-label">Promotion assignée</label>
                        <div class="gva-input-wrapper">
                            <i class="bi bi-people gva-input-icon"></i>
                            <input type="text" 
                                   class="gva-input @error('course_promotion') is-invalid @enderror" 
                                   id="course_promotion" 
                                   name="course_promotion" 
                                   value="{{ old('course_promotion', $course?->promotion ?? 'L2 LMD Informatique') }}" 
                                   required 
                                   placeholder="Ex: L2 LMD Génie Logiciel">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="p-3 bg-white rounded border mb-3">
        <h6 class="fw-bold text-dark mb-3 small text-uppercase">
            <i class="bi bi-shield-lock me-1"></i> Sécurité du mot de passe
        </h6>

        <!-- Mot de passe actuel -->
        <div class="gva-form-group">
            <label for="current_password" class="gva-form-label">Mot de passe actuel / provisoire</label>
            <div class="gva-input-wrapper">
                <i class="bi bi-shield-lock gva-input-icon"></i>
                <input type="password" 
                       class="gva-input @error('current_password') is-invalid @enderror" 
                       id="current_password" 
                       name="current_password" 
                       required>
            </div>
            @error('current_password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- Nouveau mot de passe -->
        <div class="gva-form-group">
            <label for="password" class="gva-form-label">Nouveau mot de passe personnel</label>
            <div class="gva-input-wrapper">
                <i class="bi bi-lock gva-input-icon"></i>
                <input type="password" 
                       class="gva-input @error('password') is-invalid @enderror" 
                       id="password" 
                       name="password" 
                       required 
                       placeholder="Minimum 8 caractères">
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- Confirmation -->
        <div class="gva-form-group mb-0">
            <label for="password_confirmation" class="gva-form-label">Confirmer le nouveau mot de passe</label>
            <div class="gva-input-wrapper">
                <i class="bi bi-lock-fill gva-input-icon"></i>
                <input type="password" 
                       class="gva-input" 
                       id="password_confirmation" 
                       name="password_confirmation" 
                       required 
                       placeholder="Répétez le nouveau mot de passe">
            </div>
        </div>
    </div>

    <!-- Bouton de validation -->
    <div>
        <button type="submit" class="gva-btn-submit">
            <span>Enregistrer et accéder au tableau de bord</span>
            <i class="bi bi-arrow-right ms-2"></i>
        </button>
    </div>
</form>
@endsection
