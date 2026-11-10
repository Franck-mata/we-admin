@extends('layouts.app')

@section('title', 'Mon Profil - WeAdmin')
@section('page-title', 'Mon Profil Utilisateur')

@section('sidebar-menu')
    @if(Auth::user()->isTeacher())
        <li class="nav-item">
            <a href="{{ route('teacher.dashboard') }}" class="nav-link">
                <i class="bi bi-speedometer2"></i> <span>Tableau de bord</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teacher.today') }}" class="nav-link">
                <i class="bi bi-calendar-check"></i> <span>Appel d'aujourd'hui</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teacher.sessions.index') }}" class="nav-link">
                <i class="bi bi-clock-history"></i> <span>Séances</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teacher.students.index') }}" class="nav-link">
                <i class="bi bi-mortarboard-fill"></i> <span>Liste des étudiants</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teacher.cp-accounts.index') }}" class="nav-link">
                <i class="bi bi-people-fill"></i> <span>Comptes CP / CPA</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teacher.settings.edit') }}" class="nav-link">
                <i class="bi bi-gear-fill"></i> <span>Réglages du cours</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('teacher.exports.index') }}" class="nav-link">
                <i class="bi bi-file-earmark-spreadsheet-fill"></i> <span>Exports</span>
            </a>
        </li>
    @elseif(Auth::user()->isCpOrCpa())
        <li class="nav-item">
            <a href="{{ route('cp.dashboard') }}" class="nav-link">
                <i class="bi bi-speedometer2"></i> <span>Tableau de bord</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('cp.qr') }}" class="nav-link">
                <i class="bi bi-qr-code"></i> <span>Projection QR Code</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('cp.today') }}" class="nav-link">
                <i class="bi bi-list-check"></i> <span>Scans d'aujourd'hui</span>
            </a>
        </li>
    @else
        <li class="nav-item">
            <a href="{{ route('student.dashboard') }}" class="nav-link">
                <i class="bi bi-speedometer2"></i> <span>Mon tableau de bord</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('student.scan') }}" class="nav-link">
                <i class="bi bi-qr-code-scan"></i> <span>Scanner le QR Code</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('student.history') }}" class="nav-link">
                <i class="bi bi-clock-history"></i> <span>Historique de présence</span>
            </a>
        </li>
    @endif
@endsection

@section('content')
<div class="row g-4">
    <!-- Colonne gauche : Carte Avatar & Statut -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 text-center p-4 mb-4">
            <div class="d-flex justify-content-center mb-3">
                @if($user->avatar_path && file_exists(public_path($user->avatar_path)))
                    <img src="{{ asset($user->avatar_path) }}" alt="{{ $user->full_name }}" 
                         class="rounded-circle shadow-sm border" style="width: 110px; height: 110px; object-fit: cover;">
                @else
                    <!-- Silhouette SVG originale et sobre (Section 4.3) -->
                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center border" style="width: 110px; height: 110px;">
                        <svg width="60" height="60" viewBox="0 0 24 24" fill="#94a3b8">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                    </div>
                @endif
            </div>

            <h5 class="fw-bold mb-1">{{ $user->full_name }}</h5>
            <p class="text-muted small mb-2">{{ $user->email }}</p>

            <div class="mb-3">
                @if($user->isTeacher())
                    <span class="badge bg-primary px-3 py-2"><i class="bi bi-person-badge me-1"></i> Professeur Titulaire</span>
                @elseif($user->role === 'cp')
                    <span class="badge bg-dark px-3 py-2"><i class="bi bi-award me-1"></i> Chef de Promotion (CP)</span>
                @elseif($user->role === 'cpa')
                    <span class="badge bg-secondary px-3 py-2"><i class="bi bi-award me-1"></i> CP Adjoint (CPA)</span>
                @else
                    <span class="badge bg-success px-3 py-2"><i class="bi bi-mortarboard me-1"></i> Étudiant</span>
                @endif
            </div>

            <div class="text-muted small border-top pt-3">
                Membre depuis : <strong>{{ $user->created_at?->translatedFormat('d F Y') }}</strong>
            </div>
        </div>

        <!-- Carte d'information du cours & promotion assignée -->
        <div class="card shadow-sm border-0 p-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-book-half text-primary me-2"></i>Cours & Promotion</h6>
            <ul class="list-unstyled small mb-0">
                <li class="mb-2">
                    <span class="text-muted d-block">Intitulé du cours :</span>
                    <strong class="text-primary fs-6">{{ $course?->title ?? 'Non défini' }}</strong>
                </li>
                <li class="mb-2">
                    <span class="text-muted d-block">Code du cours :</span>
                    <strong>{{ $course?->code ?? 'N/A' }}</strong>
                </li>
                <li class="mb-2">
                    <span class="text-muted d-block">Promotion assignée :</span>
                    <span class="badge bg-light text-dark border fs-6">{{ $course?->promotion ?? 'Non assignée' }}</span>
                </li>
                <li>
                    <span class="text-muted d-block">Institut & Année :</span>
                    <strong>{{ $course?->institution_name ?? 'ISIPA Shaumba' }} &bull; {{ $course?->academic_year ?? '2025-2026' }}</strong>
                </li>
            </ul>
        </div>
    </div>

    <!-- Colonne droite : Formulaire de mise à jour -->
    <div class="col-lg-8">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- Section 1 : Informations personnelles -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-person-lines-fill text-primary me-2"></i>Informations personnelles</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Nom :</label>
                            <input type="text" name="last_name" class="form-control" 
                                   value="{{ old('last_name', $user->last_name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Postnom :</label>
                            <input type="text" name="middle_name" class="form-control" 
                                   value="{{ old('middle_name', $user->middle_name) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Prénom :</label>
                            <input type="text" name="first_name" class="form-control" 
                                   value="{{ old('first_name', $user->first_name) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Adresse e-mail :</label>
                            <input type="email" name="email" class="form-control" 
                                   value="{{ old('email', $user->email) }}" 
                                   @readonly(!$user->isTeacher()) required>
                            @if(!$user->isTeacher())
                                <div class="form-text small">L'adresse e-mail étudiante ne peut être modifiée que par l'administration.</div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Photo de profil (Avatar) :</label>
                            <input type="file" name="avatar" class="form-control" accept="image/png,image/jpeg,image/webp">
                            <div class="form-text small">Formats acceptés : PNG, JPG, WebP. 2 Mo max.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2 : Configuration du cours et promotion (Titulaire uniquement) -->
            @if($user->isTeacher())
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-mortarboard-fill text-success me-2"></i>Gestion du Cours & Promotion</h6>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">
                            Ces informations sont affichées à l'ensemble des étudiants et des chefs de promotion de votre auditoire.
                        </p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Intitulé du cours :</label>
                                <input type="text" name="course_title" class="form-control" 
                                       value="{{ old('course_title', $course?->title) }}" required 
                                       placeholder="Ex: Programmation Web & Bases de Données">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Code du cours :</label>
                                <input type="text" name="course_code" class="form-control" 
                                       value="{{ old('course_code', $course?->code) }}" required 
                                       placeholder="Ex: DEV-301">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Promotion assignée :</label>
                                <input type="text" name="course_promotion" class="form-control" 
                                       value="{{ old('course_promotion', $course?->promotion) }}" required 
                                       placeholder="Ex: L2 LMD Génie Logiciel">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Année académique :</label>
                                <input type="text" name="academic_year" class="form-control" 
                                       value="{{ old('academic_year', $course?->academic_year ?? '2025-2026') }}" required>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Section 3 : Sécurité & Changement de mot de passe facultatif -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-shield-lock text-warning me-2"></i>Changer de mot de passe (optionnel)</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Mot de passe actuel :</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Obligatoire si changement">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Nouveau mot de passe :</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min. 8 caractères">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Confirmer :</label>
                            <input type="password" name="new_password_confirmation" class="form-control" placeholder="Répétez le mot de passe">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check2-circle me-1"></i> Enregistrer les modifications
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

