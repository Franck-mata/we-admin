@extends('layouts.auth')

@section('title', 'Nouveau mot de passe')

@section('content')
<div class="mb-4 text-center">
    <h2 class="h5 fw-bold text-dark mb-1">Nouveau mot de passe</h2>
    <p class="text-muted small mb-0">Définissez votre nouveau mot de passe pour sécuriser votre accès.</p>
</div>

<form method="POST" action="{{ route('password.store') }}">
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <!-- Adresse e-mail -->
    <div class="gva-form-group">
        <label for="email" class="gva-form-label">Adresse e-mail</label>
        <div class="gva-input-wrapper">
            <i class="bi bi-envelope gva-input-icon"></i>
            <input type="email" 
                   class="gva-input @error('email') is-invalid @enderror" 
                   id="email" 
                   name="email" 
                   value="{{ old('email', $email) }}" 
                   required 
                   autocomplete="email">
        </div>
        @error('email')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Nouveau mot de passe -->
    <div class="gva-form-group">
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
                   placeholder="Répétez le mot de passe">
        </div>
    </div>

    <!-- Bouton -->
    <div class="mb-4">
        <button type="submit" class="gva-btn-submit">
            <span>Mettre à jour le mot de passe</span>
            <i class="bi bi-check-lg ms-2"></i>
        </button>
    </div>
</form>
@endsection
