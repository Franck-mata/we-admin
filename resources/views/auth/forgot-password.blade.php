@extends('layouts.auth')

@section('title', 'Mot de passe oublié')

@section('content')
<div class="mb-4 text-center">
    <h2 class="h5 fw-bold text-dark mb-1">Mot de passe oublié</h2>
    <p class="text-muted small mb-0">Indiquez votre adresse e-mail pour recevoir un lien de réinitialisation sécurisé.</p>
</div>

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <!-- Adresse e-mail -->
    <div class="gva-form-group mb-4">
        <label for="email" class="gva-form-label">Adresse e-mail</label>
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

    <!-- Bouton d'envoi -->
    <div class="mb-4">
        <button type="submit" class="gva-btn-submit">
            <span>Envoyer le lien</span>
            <i class="bi bi-send ms-2"></i>
        </button>
    </div>

    <div class="text-center small pt-3 border-top border-light">
        <a href="{{ route('login') }}" class="gva-link">
            <i class="bi bi-arrow-left me-1"></i> Retour à la connexion
        </a>
    </div>
</form>
@endsection
