@extends('layouts.app')

@section('title', 'Gestion des comptes CP / CPA')
@section('page-title', 'Comptes CP, CPA & Inscriptions')


@section('content')
<div class="row">
    <!-- Formulaire de création CP/CPA -->
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <i class="bi bi-person-plus-fill me-1 text-primary"></i> <b>Nouveau compte CP ou CPA</b>
            </div>
            <div class="card-body">
                <p class="text-muted small">
                    La création d'un compte CP ou CPA ajoute automatiquement l'étudiant sur la liste officielle du cours.
                </p>

                <form method="POST" action="{{ route('teacher.cp-accounts.store') }}">
                    @csrf

                    <!-- Rôle -->
                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold">Rôle attribué <span class="text-danger">*</span></label>
                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                            <option value="cp" {{ old('role') === 'cp' ? 'selected' : '' }}>Chef de Promotion (CP)</option>
                            <option value="cpa" {{ old('role') === 'cpa' ? 'selected' : '' }}>Chef de Promotion Adjoint (CPA)</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Auditoire (Point 5) -->
                    <div class="mb-3">
                        <label for="auditoire_id" class="form-label fw-semibold">Auditoire rattaché <span class="text-danger">*</span></label>
                        <select class="form-select @error('auditoire_id') is-invalid @enderror" id="auditoire_id" name="auditoire_id" required>
                            @foreach($auditoires as $aud)
                                <option value="{{ $aud->id }}" {{ old('auditoire_id', $aud->code === 'AP2A' ? $aud->id : '') == $aud->id ? 'selected' : '' }}>
                                    {{ $aud->code }} — {{ $aud->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cours principal associé (Point 5) -->
                    <div class="mb-3">
                        <label for="course_id" class="form-label fw-semibold">Cours principal existant</label>
                        <select class="form-select @error('course_id') is-invalid @enderror" id="course_id" name="course_id">
                            <option value="">-- Sélectionner un cours ou en créer un ci-dessous --</option>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}" {{ old('course_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->title }} ({{ $c->auditoire?->code ?? $c->promotion }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="main_course_title" class="form-label fw-semibold">Ou créer un nouveau cours principal (optionnel)</label>
                        <input type="text"
                               class="form-control @error('main_course_title') is-invalid @enderror"
                               id="main_course_title"
                               name="main_course_title"
                               value="{{ old('main_course_title') }}"
                               placeholder="Ex : Programmation Web P1A">
                        @error('main_course_title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Nom -->
                    <div class="mb-3">
                        <label for="last_name" class="form-label fw-semibold">Nom <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('last_name') is-invalid @enderror" 
                               id="last_name" 
                               name="last_name" 
                               value="{{ old('last_name') }}" 
                               required 
                               placeholder="Ex : KASEREKA">
                        @error('last_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Postnom -->
                    <div class="mb-3">
                        <label for="middle_name" class="form-label fw-semibold">Postnom</label>
                        <input type="text" 
                               class="form-control @error('middle_name') is-invalid @enderror" 
                               id="middle_name" 
                               name="middle_name" 
                               value="{{ old('middle_name') }}" 
                               placeholder="Ex : MUVUNGA">
                    </div>

                    <!-- Prénom -->
                    <div class="mb-3">
                        <label for="first_name" class="form-label fw-semibold">Prénom <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('first_name') is-invalid @enderror" 
                               id="first_name" 
                               name="first_name" 
                               value="{{ old('first_name') }}" 
                               required 
                               placeholder="Ex : Patrick">
                        @error('first_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Adresse e-mail -->
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Adresse e-mail <span class="text-danger">*</span></label>
                        <input type="email" 
                               class="form-control @error('email') is-invalid @enderror" 
                               id="email" 
                               name="email" 
                               value="{{ old('email') }}" 
                               required 
                               placeholder="cp@exemple.com">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Mot de passe provisoire -->
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Mot de passe provisoire <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('password') is-invalid @enderror" 
                               id="password" 
                               name="password" 
                               value="{{ old('password', 'ISIPA' . rand(1000, 9999)) }}" 
                               required>
                        <div class="form-text small">Ce mot de passe devra être changé lors de la 1ère connexion.</div>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-check-circle me-1"></i> Créer le compte et inscrire
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tableau des CP/CPA existants & Étudiants non vérifiés -->
    <div class="col-lg-7">
        <!-- Comptes CP/CPA -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><i class="bi bi-shield-lock-fill me-1 text-primary"></i> <b>Responsables désignés (CP & CPA)</b></span>
                <span class="badge bg-secondary">{{ $cpAccounts->count() }} compte(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rôle</th>
                                <th>Auditoire</th>
                                <th>Identité</th>
                                <th>E-mail</th>
                                <th>État</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cpAccounts as $account)
                                <tr>
                                    <td>
                                        <span class="badge {{ $account->role === 'cp' ? 'bg-primary' : 'bg-info' }}">
                                            {{ strtoupper($account->role) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ $account->auditoire->code ?? 'AP2A' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $account->full_name }}</div>
                                        <small class="text-muted">
                                            {{ $account->profile_confirmed_at ? 'Profil confirmé' : 'En attente de 1re connexion' }}
                                        </small>
                                    </td>
                                    <td>{{ $account->email }}</td>
                                    <td>
                                        @if ($account->is_active)
                                            <span class="badge bg-success">Actif</span>
                                        @else
                                            <span class="badge bg-danger">Désactivé</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editCpModal{{ $account->id }}" title="Modifier ce responsable">
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            <form method="POST" action="{{ route('teacher.cp-accounts.toggle', $account) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-secondary btn-sm" title="{{ $account->is_active ? 'Désactiver le compte' : 'Activer le compte' }}">
                                                    <i class="bi {{ $account->is_active ? 'bi-person-x' : 'bi-person-check' }}"></i>
                                                </button>
                                            </form>

                                            <!-- Bouton modal réinitialisation mdp -->
                                            <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#resetModal{{ $account->id }}" title="Nouveau mot de passe provisoire">
                                                <i class="bi bi-key"></i>
                                            </button>

                                            <form method="POST" action="{{ route('teacher.cp-accounts.destroy', $account) }}" class="d-inline" onsubmit="return confirm('Supprimer ou retirer les droits de ce compte CP/CPA ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Supprimer / Révoquer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <!-- Modal Édition CP/CPA -->
                                        <div class="modal fade text-start" id="editCpModal{{ $account->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <form method="POST" action="{{ route('teacher.cp-accounts.update', $account) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold">Modifier le compte {{ strtoupper($account->role) }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold">Rôle</label>
                                                                    <select name="role" class="form-select" required>
                                                                        <option value="cp" @selected($account->role === 'cp')>CP</option>
                                                                        <option value="cpa" @selected($account->role === 'cpa')>CPA</option>
                                                                    </select>
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold">Auditoire</label>
                                                                    <select name="auditoire_id" class="form-select" required>
                                                                        @foreach($auditoires as $aud)
                                                                            <option value="{{ $aud->id }}" @selected($account->auditoire_id === $aud->id)>{{ $aud->code }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-bold">Nom</label>
                                                                <input type="text" name="last_name" class="form-control" value="{{ $account->last_name }}" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-bold">Postnom</label>
                                                                <input type="text" name="middle_name" class="form-control" value="{{ $account->middle_name }}">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-bold">Prénom</label>
                                                                <input type="text" name="first_name" class="form-control" value="{{ $account->first_name }}" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-bold">E-mail</label>
                                                                <input type="email" name="email" class="form-control" value="{{ $account->email }}" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- Modal Réinitialisation -->
                                        <div class="modal fade text-start" id="resetModal{{ $account->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <form method="POST" action="{{ route('teacher.cp-accounts.reset-password', $account) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Nouveau mot de passe provisoire</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p class="small text-muted mb-3">
                                                                Pour <b>{{ $account->full_name }}</b> ({{ $account->email }}). L'utilisateur devra le changer à sa prochaine connexion.
                                                            </p>
                                                            <label class="form-label fw-semibold">Mot de passe provisoire</label>
                                                            <input type="text" name="password" class="form-control" value="ISIPA{{ rand(1000, 9999) }}" required>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Aucun compte CP ou CPA créé pour le moment.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Étudiants inscrits non encore vérifiés (RM-20) -->
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><i class="bi bi-envelope-exclamation-fill me-1 text-warning"></i> <b>Inscriptions en attente de vérification e-mail</b></span>
                <span class="badge bg-warning text-dark">{{ $unverifiedStudents->count() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Étudiant</th>
                                <th>E-mail</th>
                                <th>Inscrit le</th>
                                <th class="text-end">Validation manuelle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($unverifiedStudents as $studentUser)
                                <tr>
                                    <td><b>{{ $studentUser->full_name }}</b></td>
                                    <td>{{ $studentUser->email }}</td>
                                    <td>{{ $studentUser->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('teacher.students.verify-email', $studentUser) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-success btn-sm" title="Valider manuellement l'e-mail si l'envoi Brevo a échoué (RM-20)">
                                                <i class="bi bi-check-circle me-1"></i> Valider l'e-mail
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Aucun étudiant en attente de vérification d'e-mail.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

