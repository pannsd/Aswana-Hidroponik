@if (auth()->user()?->role === 'owner')
    <div class="account-menu" data-account-menu>
        <button type="button" class="icon-btn" aria-label="Akun" title="Akun"
            aria-haspopup="true" aria-expanded="false" data-account-toggle>
            <x-icon name="user" />
        </button>
        <div class="account-menu-sheet" data-account-sheet hidden>
            <a href="{{ route('users.index') }}" class="account-menu-item">
                <x-icon name="users" />
                <span>Manajemen User</span>
            </a>
        </div>
    </div>
@endif
