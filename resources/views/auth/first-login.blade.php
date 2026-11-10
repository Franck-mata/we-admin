@extends('layouts.auth')

@section('title', 'Première connexion - Chef de promotion')

@section('content')
<div class="mb-4 text-center">
    <div class="mb-2">
        <span class="badge px-3 py-2 text-white" style="background-color: #194bfb;">
            {{ $user->role === 'cp' ? 'Chef de Promotion (CP)' : 'Chef de Promotion Adjoint (CPA)' }}
        </span>
    </div>
    <h2 class="h5 fw-bold text-dark mb-1">Bienvenue sur votre espace</h2>
    <p class="text-muted small mb-0">
        Vérifiez l'orthographe de votre identité puis choisissez votre mot de passe personnel.
    </p>
</div>

<form method="POST" action="{{ route('first-login.update') }}">
    @csrf

    <!-- Nom -->
    <div class="gva-form-group">
        <label for="last_name" class="gva-form-label">Nom <span class="text-danger">*</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-person gva-input-icon"></i>
            <input type="text" 
                   class="gva-input @error('last_name') is-invalid @enderror" 
                   id="last_name" 
                   name="last_name" 
                   value="{{ old('last_name', $user->last_name) }}" 
                   required>
        </div>
        @error('last_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Postnom -->
    <div class="gva-form-group">
        <label for="middle_name" class="gva-form-label">Postnom <span class="text-muted small fw-normal">(facultatif)</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-person gva-input-icon"></i>
            <input type="text" 
                   class="gva-input @error('middle_name') is-invalid @enderror" 
                   id="middle_name" 
                   name="middle_name" 
                   value="{{ old('middle_name', $user->middle_name) }}">
        </div>
        @error('middle_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Prénom -->
    <div class="gva-form-group">
        <label for="first_name" class="gva-form-label">Prénom <span class="text-danger">*</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-person gva-input-icon"></i>
            <input type="text" 
                   class="gva-input @error('first_name') is-invalid @enderror" 
                   id="first_name" 
                   name="first_name" 
                   value="{{ old('first_name', $user->first_name) }}" 
                   required>
        </div>
        @error('first_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Nouveau mot de passe -->
    <div class="gva-form-group">
        <label for="password" class="gva-form-label">Nouveau mot de passe personnel <span class="text-danger">*</span></label>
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

    <!-- Confirmation mot de passe -->
    <div class="gva-form-group mb-4">
        <label for="password_confirmation" class="gva-form-label">Confirmer le nouveau mot de passe <span class="text-danger">*</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-lock-fill gva-input-icon"></i>
            <input type="password" 
                   class="gva-input" 
                   id="password_confirmation" 
                   name="password_confirmation" 
                   required 
                   placeholder="Répétez le mot de passe">
        </div>
    </div>

    <div class="mb-4">
        <button type="submit" class="gva-btn-submit">
            <span>Confirmer & activer mon espace</span>
            <i class="bi bi-shield-check ms-2"></i>
        </button>
    </div>
</form>
@endsection
