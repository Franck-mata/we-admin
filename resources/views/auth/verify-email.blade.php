@extends('layouts.auth')

@section('title', 'Vérification de l\'adresse e-mail')

@section('content')
<div class="text-center">
    <div class="mb-3 text-primary">
        <i class="bi bi-envelope-check" style="font-size: 3rem; color: #194bfb;"></i>
    </div>

    <h2 class="h5 fw-bold mb-2 text-dark">Vérifiez votre adresse e-mail</h2>
    
    <p class="text-muted small mb-4">
        Merci pour votre inscription ! Veuillez confirmer votre adresse e-mail en cliquant sur le lien que nous venons de vous envoyer.
    </p>

    @if (session('status'))
        <div class="alert alert-success border-0 shadow-sm small mb-4" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger border-0 shadow-sm small mb-4" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
        @csrf
        <button type="submit" class="gva-btn-submit">
            <i class="bi bi-arrow-repeat me-2"></i>
            <span>Renvoyer l'e-mail de vérification</span>
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-link text-muted small text-decoration-none">
            <i class="bi bi-box-arrow-right me-1"></i> Se déconnecter
        </button>
    </form>
</div>
@endsection
