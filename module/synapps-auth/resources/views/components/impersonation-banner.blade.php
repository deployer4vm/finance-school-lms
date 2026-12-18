@impersonating
    <x-synapse-alert
        type="warning"
        :dismissible="false"
        icon="ph ph-user-switch"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span>{{ __('synauth::impersonation.banner', ['name' => auth()->user()?->name]) }}</span>
            <form
                method="POST"
                action="{{ route('auth.impersonate.stop') }}"
            >
                @csrf
                <button
                    class="btn secondary"
                    type="submit"
                >
                    {{ __('synauth::impersonation.stop') }}
                </button>
            </form>
        </div>
    </x-synapse-alert>
@endimpersonating
