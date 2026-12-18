<div>
    <x-synapse-confirm-dialog />

    <div class="card">
        <div class="card-header flex items-center justify-between gap-3">
            <h3 class="card-title">{{ __('synauth::passkeys.admin.heading') }}</h3>
            @if ($this->passkeys->isNotEmpty())
                <x-synapse-confirm-button
                    method="removeAll"
                    :label="__('synauth::passkeys.admin.remove_all')"
                    :title="__('synauth::passkeys.admin.remove_all_title')"
                    :message="__('synauth::passkeys.admin.remove_all_message')"
                    :component="$this->getId()"
                    :labelled="true"
                />
            @endif
        </div>
        <div class="card-body">
            <p class="mb-4 text-sm text-gray-600">{{ __('synauth::passkeys.admin.description') }}</p>

            <div class="space-y-3">
                @forelse ($this->passkeys as $passkey)
                    <div
                        class="syn-status-row flex-wrap gap-3"
                        wire:key="user-passkey-{{ $passkey->id }}"
                    >
                        <div>
                            <p class="font-medium text-gray-900">{{ $passkey->name }}</p>
                            <p class="text-sm text-gray-600">
                                {{ __('synauth::passkeys.added_on', ['date' => $passkey->created_at->toFormattedDateString()]) }}
                                ·
                                {{ $passkey->last_used_at
                                    ? __('synauth::passkeys.last_used', ['date' => $passkey->last_used_at->diffForHumans()])
                                    : __('synauth::passkeys.never_used') }}
                            </p>
                        </div>
                        <x-synapse-confirm-button
                            method="remove"
                            :token="$passkey->delete_token"
                            :label="__('synauth::passkeys.admin.remove')"
                            :title="__('synauth::passkeys.admin.remove_title')"
                            :message="__('synauth::passkeys.admin.remove_message', ['name' => $passkey->name])"
                            :component="$this->getId()"
                            :labelled="true"
                        />
                    </div>
                @empty
                    <x-synapse-empty-state
                        icon="ph ph-fingerprint"
                        :title="__('synauth::passkeys.admin.empty')"
                    />
                @endforelse
            </div>
        </div>
    </div>
</div>
