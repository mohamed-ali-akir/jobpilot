{{-- Les attributs passés au composant (ex. class="hidden lg:block") vont sur le menu lui-même --}}
<flux:dropdown position="bottom" align="start" {{ $attributes }}>
    <flux:sidebar.profile
        :name="auth()->user()->name"
        :initials="auth()->user()->initials()"
        icon:trailing="chevrons-up-down"
        data-test="sidebar-menu-button"
    />

    <x-user-menu-items />
</flux:dropdown>
