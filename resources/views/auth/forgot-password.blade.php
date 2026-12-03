@extends('layouts.auth')

@section('title', 'Réinitialisation du mot de passe')

@section('content')
<div class="mb-4 text-center">
    <h2 class="h5 fw-bold text-dark mb-1">Réinitialiser mon mot de passe</h2>
    <p class="text-muted small mb-0">Renseignez votre adresse e-mail puis saisissez immédiatement votre nouveau mot de passe.</p>
</div>

<form method="POST" action="{{ route('password.direct_reset') }}">
    @csrf

    <!-- Adresse e-mail -->
    <div class="gva-form-group mb-3">
        <label for="email" class="gva-form-label">Adresse e-mail de votre compte</label>
        <div class="gva-input-wrapper">
            <i class="bi bi-envelope gva-input-icon"></i>
            <input type="email" 
                   class="gva-input @error('email') is-invalid @enderror" 
                   id="email" 
                   name="email" 
                   value="{{ old('email') }}" 
                   required 
                   autofocus 
                   placeholder="nom@exemple.com">
        </div>
        @error('email')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Nouveau mot de passe -->
    <div class="gva-form-group mb-3">
        <label for="password" class="gva-form-label">Nouveau mot de passe</label>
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
        <label for="password_confirmation" class="gva-form-label">Confirmer le nouveau mot de passe</label>
        <div class="gva-input-wrapper">
            <i class="bi bi-lock-fill gva-input-icon"></i>
            <input type="password" 
                   class="gva-input" 
                   id="password_confirmation" 
                   name="password_confirmation" 
                   required 
                   placeholder="Retapez votre nouveau mot de passe">
        </div>
    </div>

    <!-- Bouton de validation -->
    <div class="mb-4">
        <button type="submit" class="gva-btn-submit">
            <span>Enregistrer le nouveau mot de passe</span>
            <i class="bi bi-check-circle ms-2"></i>
        </button>
    </div>

    <div class="text-center small pt-3 border-top border-light">
        <a href="{{ route('login') }}" class="gva-link">
            <i class="bi bi-arrow-left me-1"></i> Retour à la connexion
        </a>
    </div>
</form>
@endsection
