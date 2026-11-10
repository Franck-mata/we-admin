@extends('layouts.auth')

@section('title', 'Connexion')

@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf

    <!-- Adresse e-mail -->
    <div class="gva-form-group">
        <label for="email" class="gva-form-label">Adresse e-mail</label>
        <div class="gva-input-wrapper">
            <i class="bi bi-envelope gva-input-icon"></i>
            <input type="email" 
                   class="gva-input @error('email') is-invalid @enderror" 
                   id="email" 
                   name="email" 
                   value="{{ old('email') }}" 
                   required 
                   autocomplete="email" 
                   autofocus 
                   placeholder="nom@exemple.com">
        </div>
        @error('email')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Mot de passe -->
    <div class="gva-form-group">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="password" class="gva-form-label mb-0">Mot de passe</label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="gva-link small">Mot de passe oublié ?</a>
            @endif
        </div>
        <div class="gva-input-wrapper">
            <i class="bi bi-lock gva-input-icon"></i>
            <input type="password" 
                   class="gva-input @error('password') is-invalid @enderror" 
                   id="password" 
                   name="password" 
                   required 
                   autocomplete="current-password" 
                   placeholder="••••••••">
        </div>
        @error('password')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Se souvenir de moi -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small text-secondary" for="remember">Se souvenir de moi</label>
        </div>
    </div>

    <!-- Bouton de connexion -->
    <div class="mb-4">
        <button type="submit" class="gva-btn-submit">
            <span>Se connecter</span>
            <i class="bi bi-arrow-right ms-2"></i>
        </button>
    </div>

    @if (Route::has('register'))
        <div class="text-center small pt-3 border-top border-light">
            <span class="text-muted">Pas encore de compte ?</span>
            <a href="{{ route('register') }}" class="gva-link ms-1 fw-semibold">S'inscrire</a>
        </div>
    @endif
</form>
@endsection
