@extends('layouts.auth')

@section('title', 'Connexion')

@section('content')
<div class="card shadow-sm">
    <div class="card-body p-4">
        <h2 class="h5 text-center fw-bold mb-3 text-secondary">Accéder à votre espace</h2>
        <p class="text-muted text-center small mb-4">Connectez-vous avec votre adresse e-mail institutionnelle ou personnelle</p>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <!-- Adresse e-mail -->
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Adresse e-mail</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" 
                           class="form-control @error('email') is-invalid @enderror" 
                           id="email" 
                           name="email" 
                           value="{{ old('email') }}" 
                           required 
                           autocomplete="email" 
                           autofocus 
                           placeholder="nom@exemple.com">
                </div>
                @error('email')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <!-- Mot de passe -->
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label fw-semibold mb-0">Mot de passe</label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="small text-decoration-none">Mot de passe oublié ?</a>
                    @endif
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" 
                           class="form-control @error('password') is-invalid @enderror" 
                           id="password" 
                           name="password" 
                           required 
                           autocomplete="current-password" 
                           placeholder="••••••••">
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <!-- Se souvenir de moi -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label small" for="remember">Se souvenir de moi</label>
            </div>

            <!-- Bouton de connexion -->
            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary py-2 fw-semibold touch-target-lg">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Se connecter
                </button>
            </div>

            @if (Route::has('register'))
                <div class="text-center small mt-3 pt-3 border-top">
                    Pas encore de compte ? 
                    <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">S'inscrire comme étudiant</a>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
