<div>
    <x-synapse-modal
        name="activity-metadata-viewer"
        maxWidth="5xl"
    >
        <div class="syn-modal-header">
            <h3 class="syn-modal-title">{{ __('synauth::activity.metadata.heading') }}</h3>
            <button
                class="syn-modal-close"
                type="button"
                wire:click="$dispatch('close-modal-activity-metadata-viewer')"
            >
                <span class="ph ph-x"></span>
            </button>
        </div>

        <div class="syn-modal-body">
            @if ($before === null && $after === null)
                <p class="syn-diff-empty text-sm">{{ __('synauth::activity.metadata.empty') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="syn-diff-table">
                        <thead>
                            <tr>
                                <th class="syn-diff-key">{{ __('synauth::activity.metadata.field') }}</th>
                                <th>{{ __('synauth::activity.metadata.before') }}</th>
                                <th>{{ __('synauth::activity.metadata.after') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->diffRows() as $row)
                                <tr @class(['syn-diff-changed' => $row['changed']])>
                                    <td class="syn-diff-key">{{ $row['key'] }}</td>
                                    @foreach ([$row['before'], $row['after']] as $cell)
                                        <td>
                                            @if ($cell['block'])
                                                <pre class="syn-diff-pre">{{ $cell['text'] }}</pre>
                                            @else
                                                <span @class(['break-all', 'syn-diff-empty' => $cell['empty']])>{{ $cell['text'] }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="syn-modal-footer">
            <button
                type="button"
                class="btn"
                wire:click="$dispatch('close-modal-activity-metadata-viewer')"
            >
                {{ __('synauth::activity.metadata.close') }}
            </button>
        </div>
    </x-synapse-modal>
</div>
