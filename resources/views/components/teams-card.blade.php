@php
    $teamsAccount = \App\Models\TeamsAccount::where('user_id', Auth::id())->first();
@endphp

@if($teamsAccount && !$teamsAccount->is_acknowledged)
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%); color: #ffffff; border-radius: 14px;" id="teams-alert-card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center">
                    <div class="me-3 p-3 rounded-circle bg-white bg-opacity-20 text-white shadow-sm">
                        <i class="bi bi-microsoft fs-2 text-white"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1 text-white">
                            Vos identifiants officiels Microsoft Teams (ISIPA Shaumba)
                        </h5>
                        <p class="small text-white-50 mb-0">
                            Votre compte étudiant pour suivre les cours en ligne et accéder aux ressources Teams est disponible.
                        </p>
                    </div>
                </div>
                <form action="{{ route('teams.acknowledge') }}" method="POST" class="mt-2 mt-md-0" onsubmit="acknowledgeTeams(event, this)">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm px-3 fw-semibold text-primary shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> J'ai noté mes identifiants
                    </button>
                </form>
            </div>

            <div class="row g-3">
                <!-- Adresse e-mail Teams -->
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-white border-opacity-20 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-uppercase fw-semibold text-white-50">Adresse E-mail Teams :</span>
                            <button type="button" class="btn btn-sm btn-link text-white text-decoration-none p-0 fw-semibold" onclick="copyToClipboard('{{ $teamsAccount->teams_email }}', 'Email copié !')">
                                <i class="bi bi-clipboard me-1"></i> Copier
                            </button>
                        </div>
                        <div class="fw-bold fs-6 font-monospace text-warning text-break">
                            {{ $teamsAccount->teams_email }}
                        </div>
                    </div>
                </div>

                <!-- Mot de passe initial -->
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-white border-opacity-20 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-uppercase fw-semibold text-white-50">Mot de passe initial :</span>
                            <div>
                                <button type="button" class="btn btn-sm btn-link text-white text-decoration-none p-0 me-3 fw-semibold" onclick="togglePasswordVisibility()">
                                    <i class="bi bi-eye" id="toggle-pw-icon"></i> <span id="toggle-pw-text">Afficher</span>
                                </button>
                                <button type="button" class="btn btn-sm btn-link text-white text-decoration-none p-0 fw-semibold" onclick="copyToClipboard('{{ $teamsAccount->initial_password }}', 'Mot de passe copié !')">
                                    <i class="bi bi-clipboard me-1"></i> Copier
                                </button>
                            </div>
                        </div>
                        <div class="fw-bold fs-6 font-monospace text-warning">
                            <span id="pw-masked">••••••••</span>
                            <span id="pw-plain" class="d-none">{{ $teamsAccount->initial_password }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3 p-2 rounded-3 bg-black bg-opacity-20 border border-white border-opacity-15 text-white small d-flex align-items-center">
                <i class="bi bi-shield-exclamation fs-5 me-2 text-warning"></i>
                <span class="text-white-50">
                    <strong class="text-white">Recommandation de sécurité :</strong> Connectez-vous sur l'application <strong>Microsoft Teams</strong> avec ces identifiants et modifiez impérativement votre mot de passe dès votre première session.
                </span>
            </div>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const masked = document.getElementById('pw-masked');
            const plain = document.getElementById('pw-plain');
            const icon = document.getElementById('toggle-pw-icon');
            const text = document.getElementById('toggle-pw-text');

            if (plain.classList.contains('d-none')) {
                plain.classList.remove('d-none');
                masked.classList.add('d-none');
                icon.className = 'bi bi-eye-slash';
                text.textContent = 'Masquer';
            } else {
                plain.classList.add('d-none');
                masked.classList.remove('d-none');
                icon.className = 'bi bi-eye';
                text.textContent = 'Afficher';
            }
        }

        function copyToClipboard(text, successMsg) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    alert(successMsg);
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                alert(successMsg);
            }
        }

        function acknowledgeTeams(event, form) {
            event.preventDefault();
            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).then(() => {
                const card = document.getElementById('teams-alert-card');
                if (card) {
                    card.style.transition = 'opacity 0.4s ease';
                    card.style.opacity = '0';
                    setTimeout(() => card.remove(), 400);
                }
            }).catch(() => {
                form.submit();
            });
        }
    </script>
@endif
