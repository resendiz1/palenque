@php($icon = $icon ?? 'info')
@switch($icon)
  @case('bet')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M8 21H3v-5"/><path d="M20 4 3 21"/>
    </svg>
    @break
  @case('money')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M21 12V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-1"/>
      <path d="M3 10h18"/>
      <circle cx="16.5" cy="15.5" r="1.5"/>
    </svg>
    @break
  @case('stream')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M2 8a14 14 0 0 1 20 0"/>
      <path d="M5 12a9 9 0 0 1 14 0"/>
      <path d="M8.5 16a4 4 0 0 1 7 0"/>
      <circle cx="12" cy="19" r="1" fill="currentColor" stroke="none"/>
    </svg>
    @break
  @case('user')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M20 21a8 8 0 0 0-16 0"/>
      <circle cx="12" cy="8" r="4"/>
    </svg>
    @break
  @case('comment')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
    @break
  @case('shield')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M12 3 20 6v6c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V6l8-3Z"/>
      <path d="m9 12 2 2 4-5"/>
    </svg>
    @break
  @case('settings')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="3"/>
      <path d="M19 12a7 7 0 0 0-.1-1l2.1-1.6-1.5-2.6-2.4 1a7 7 0 0 0-1.7-1l-.3-2.6h-3l-.3 2.6a7 7 0 0 0-1.7 1l-2.4-1-1.5 2.6L5.1 11a7 7 0 0 0 0 2l-2.1 1.6 1.5 2.6 2.4-1a7 7 0 0 0 1.7 1l.3 2.6h3l.3-2.6a7 7 0 0 0 1.7-1l2.4 1 1.5-2.6L18.9 13a7 7 0 0 0 .1-1Z"/>
    </svg>
    @break
  @case('success')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="9"/>
      <path d="m8 12 3 3 5-6"/>
    </svg>
    @break
  @case('warning')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M12 3 22 20H2L12 3Z"/>
      <path d="M12 9v4"/><path d="M12 16h.01"/>
    </svg>
    @break
  @case('danger')
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="9"/>
      <path d="m9 9 6 6M15 9l-6 6"/>
    </svg>
    @break
  @default
    <svg class="notification-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="9"/>
      <path d="M12 7v6l4 2"/>
    </svg>
@endswitch
