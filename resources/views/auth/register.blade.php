@extends('layouts.auth')

@section('title', 'Inscription étudiant')

@section('content')
<div class="mb-4 text-center">
    <h2 class="h5 fw-bold text-dark mb-1">Inscription étudiant</h2>
    <p class="text-muted small mb-0">Créez votre compte pour scanner votre présence aux cours</p>
</div>

<form method="POST" action="{{ route('register') }}">
    @csrf

    <!-- Auditoire / Promotion (Point 5) -->
    <div class="gva-form-group">
        <label for="auditoire_id" class="gva-form-label">Auditoire / Promotion <span class="text-danger">*</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-mortarboard gva-input-icon"></i>
            <select class="gva-input @error('auditoire_id') is-invalid @enderror" 
                    id="auditoire_id" 
                    name="auditoire_id" 
                    required>
                @foreach($auditoires ?? \App\Models\Auditoire::where('is_active', true)->orderBy('code')->get() as $aud)
                    <option value="{{ $aud->id }}" {{ old('auditoire_id', $aud->code === 'AP2A' ? $aud->id : '') == $aud->id ? 'selected' : '' }}>
                        {{ $aud->code }} — {{ $aud->name }}
                    </option>
                @endforeach
            </select>
        </div>
        @error('auditoire_id')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Nom -->
    <div class="gva-form-group">
        <label for="last_name" class="gva-form-label">Nom <span class="text-danger">*</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-person gva-input-icon"></i>
            <input type="text" 
                   class="gva-input @error('last_name') is-invalid @enderror" 
                   id="last_name" 
                   name="last_name" 
                   value="{{ old('last_name') }}" 
                   required 
                   placeholder="Ex : MUKENDI">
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
                   value="{{ old('middle_name') }}" 
                   placeholder="Ex : KABANGA">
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
                   value="{{ old('first_name') }}" 
                   required 
                   placeholder="Ex : Jean-Paul">
        </div>
        @error('first_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Adresse e-mail -->
    <div class="gva-form-group">
        <label for="email" class="gva-form-label">Adresse e-mail <span class="text-danger">*</span></label>
        <div class="gva-input-wrapper">
            <i class="bi bi-envelope gva-input-icon"></i>
            <input type="email" 
                   class="gva-input @error('email') is-invalid @enderror" 
                   id="email" 
                   name="email" 
                   value="{{ old('email') }}" 
                   required 
                   placeholder="etudiant@exemple.com">
        </div>
        @error('email')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Mot de passe -->
    <div class="gva-form-group">
        <label for="password" class="gva-form-label">Mot de passe <span class="text-danger">*</span></label>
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

    <!-- Confirmation du mot de passe -->
    <div class="gva-form-group mb-4">
        <label for="password_confirmation" class="gva-form-label">Confirmer le mot de passe <span class="text-danger">*</span></label>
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

    <!-- Bouton d'inscription -->
    <div class="mb-4">
        <button type="submit" class="gva-btn-submit">
            <span>Créer mon compte</span>
            <i class="bi bi-person-plus ms-2"></i>
        </button>
    </div>

    <div class="text-center small pt-3 border-top border-light">
        <span class="text-muted">Vous avez déjà un compte ?</span>
        <a href="{{ route('login') }}" class="gva-link ms-1 fw-semibold">Se connecter</a>
    </div>
</form>
@endsection
