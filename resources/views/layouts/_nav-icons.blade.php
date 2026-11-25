<a href="{{ route('chat.index') }}" class="icon-btn {{ request()->routeIs('chat.*') ? 'bg-g100 text-g800' : '' }}" aria-label="Chat" title="Chat">
    <i class="bi bi-chat-dots text-xl"></i>
    <span data-badge="messages" @if($navUnreadMessages < 1) hidden @endif
          class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-bad px-1 text-[11px] font-bold leading-none text-white">{{ $navUnreadMessages > 99 ? '99+' : $navUnreadMessages }}</span>
</a>
<a href="{{ route('notifications.index') }}" class="icon-btn {{ request()->routeIs('notifications.*') ? 'bg-g100 text-g800' : '' }}" aria-label="Notifikasi" title="Notifikasi">
    <i class="bi bi-bell text-xl"></i>
    <span data-badge="notifications" @if($navUnreadNotifications < 1) hidden @endif
          class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-bad px-1 text-[11px] font-bold leading-none text-white">{{ $navUnreadNotifications > 99 ? '99+' : $navUnreadNotifications }}</span>
</a>
