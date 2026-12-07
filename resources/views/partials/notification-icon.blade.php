@php
    $notificationCount = \App\Models\Notification::unreadCount(auth()->id());
@endphp
<li class="nav-item pit-navbar-notification-item">
    <a class="nav-link pit-navbar-notification-link {{ request()->is('notification/*') ? 'active' : '' }}"
       href="{{ url('/notification/index') }}"
       title="Notificaciones"
       aria-label="{{ $notificationCount > 0 ? 'Notificaciones, '.$notificationCount.' avisos sin leer' : 'Notificaciones' }}">
        <i class="bi bi-bell" aria-hidden="true"></i>
        @if($notificationCount > 0)<span class="pit-navbar-notification-dot" aria-hidden="true"></span>@endif
    </a>
</li>
