@php
    $user = Auth::user();
    $items = [];

    if ($user) {
        if ($user->isTeacher()) {
            $pendingAlertsCount = \App\Models\AbsenceJustification::where('status', 'pending')
                ->whereHas('classSession', function ($q) use ($user) {
                    $q->where('session_type', 'main')
                      ->where(function ($sub) use ($user) {
                          $sub->where('owner_id', $user->id)
                              ->orWhere('created_by', $user->id)
                              ->orWhereHas('course', fn ($c) => $c->where('teacher_id', $user->id));
                      });
                })->count();

            $items = [
                [
                    'route' => 'teacher.dashboard',
                    'active' => request()->routeIs('teacher.dashboard'),
                    'icon' => 'bi-speedometer2',
                    'label' => 'Tableau de bord',
                ],
                [
                    'route' => 'teacher.today',
                    'active' => request()->routeIs('teacher.today'),
                    'icon' => 'bi-calendar-check',
                    'label' => 'Appel d\'aujourd\'hui',
                ],
                [
                    'route' => 'teacher.absence-alerts.index',
                    'active' => request()->routeIs('teacher.absence-alerts.*'),
                    'icon' => 'bi-exclamation-triangle',
                    'label' => 'Alertes d\'absence',
                    'badge' => $pendingAlertsCount > 0 ? $pendingAlertsCount : null,
                    'badge_class' => 'bg-warning text-dark',
                ],
                [
                    'route' => 'teacher.sessions.index',
                    'active' => request()->routeIs('teacher.sessions.*') || request()->routeIs('teacher.archive.*'),
                    'icon' => 'bi-clock-history',
                    'label' => 'Séances',
                ],
                [
                    'route' => 'teacher.students.index',
                    'active' => request()->routeIs('teacher.students.*'),
                    'icon' => 'bi-mortarboard-fill',
                    'label' => 'Liste des étudiants',
                ],
                [
                    'route' => 'teacher.cp-accounts.index',
                    'active' => request()->routeIs('teacher.cp-accounts.*'),
                    'icon' => 'bi-people-fill',
                    'label' => 'Comptes CP / CPA',
                ],
                [
                    'route' => 'teacher.auditoires.index',
                    'active' => request()->routeIs('teacher.auditoires.*'),
                    'icon' => 'bi-building-gear',
                    'label' => 'Auditoires & Promotions',
                ],
                [
                    'route' => 'teacher.settings.edit',
                    'active' => request()->routeIs('teacher.settings.*'),
                    'icon' => 'bi-gear-fill',
                    'label' => 'Réglages du cours',
                ],
                [
                    'route' => 'teacher.exports.index',
                    'active' => request()->routeIs('teacher.exports.*'),
                    'icon' => 'bi-file-earmark-spreadsheet-fill',
                    'label' => 'Exports',
                ],
            ];
        } elseif ($user->isCpOrCpa()) {
            $items = [
                [
                    'route' => 'cp.dashboard',
                    'active' => request()->routeIs('cp.dashboard'),
                    'icon' => 'bi-speedometer2',
                    'label' => 'Tableau de bord',
                ],
                [
                    'route' => 'cp.qr',
                    'active' => request()->routeIs('cp.qr'),
                    'icon' => 'bi-qr-code',
                    'label' => 'Projection QR Code',
                ],
                [
                    'route' => 'cp.today',
                    'active' => request()->routeIs('cp.today'),
                    'icon' => 'bi-list-check',
                    'label' => 'Scans d\'aujourd\'hui',
                ],
                [
                    'route' => 'cp.archive',
                    'active' => request()->routeIs('cp.archive'),
                    'icon' => 'bi-archive',
                    'label' => 'Historique des séances',
                ],
                [
                    'route' => 'cp.activities.index',
                    'active' => request()->routeIs('cp.activities.*'),
                    'icon' => 'bi-calendar-event-fill text-info',
                    'label' => 'Activités & Autres cours',
                ],
                [
                    'route' => 'cp.materials.index',
                    'active' => request()->routeIs('cp.materials.*'),
                    'icon' => 'bi-journal-bookmark-fill text-warning',
                    'label' => 'Supports & Commandes',
                ],
                [
                    'route' => 'cp.teams.index',
                    'active' => request()->routeIs('cp.teams.*'),
                    'icon' => 'bi-microsoft text-info',
                    'label' => 'Comptes Teams',
                ],
            ];
        } else {
            // Student
            $items = [
                [
                    'route' => 'student.dashboard',
                    'active' => request()->routeIs('student.dashboard'),
                    'icon' => 'bi-speedometer2',
                    'label' => 'Mon tableau de bord',
                ],
                [
                    'route' => 'student.scan',
                    'active' => request()->routeIs('student.scan'),
                    'icon' => 'bi-qr-code-scan',
                    'label' => 'Scanner le QR Code',
                ],
                [
                    'route' => 'student.history',
                    'active' => request()->routeIs('student.history'),
                    'icon' => 'bi-clock-history',
                    'label' => 'Historique de présence',
                ],
                [
                    'route' => 'student.materials.index',
                    'active' => request()->routeIs('student.materials.*'),
                    'icon' => 'bi-journal-bookmark-fill text-warning',
                    'label' => 'Commander Supports',
                ],
            ];
        }
    }
@endphp

<ul class="sidebar-nav">
    @foreach($items as $item)
        <li class="nav-item">
            <a href="{{ route($item['route']) }}" class="nav-link {{ $item['active'] ? 'active' : '' }}">
                <i class="bi {{ $item['icon'] }}"></i>
                <span>{{ $item['label'] }}</span>
                @if(!empty($item['badge']))
                    <span class="badge {{ $item['badge_class'] ?? 'bg-primary' }} ms-auto">{{ $item['badge'] }}</span>
                @endif
            </a>
        </li>
    @endforeach
</ul>
