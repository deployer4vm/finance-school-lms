<div>
    <div class="space-y-5 sm:space-y-6">
        <x-synapse-panel :title="$this->title()">
            <form
                class="syn-panel-body space-y-5 px-5 py-4 sm:px-6"
                wire:submit="save"
            >
                @foreach ($this->inputs() as $input)
                    @if ($input['field']->inputView)
                        @include($input['field']->inputView, [
                            'field' => $input['field'],
                            'key' => $input['key'],
                        ])
                    @elseif ($input['field']->type === 'text')
                        <x-synapse-field
                            :name="$input['key']"
                            :label="$input['field']->label"
                            :required="$input['field']->required"
                        />
                    @elseif ($input['field']->type === 'textarea')
                        <x-synapse-field
                            :name="$input['key']"
                            :label="$input['field']->label"
                            :required="$input['field']->required"
                            type="textarea"
                        />
                    @elseif ($input['field']->type === 'number')
                        <x-synapse-field
                            :name="$input['key']"
                            :label="$input['field']->label"
                            :required="$input['field']->required"
                            type="number"
                            step="any"
                            inputmode="decimal"
                        />
                    @elseif ($input['field']->type === 'date')
                        <x-synapse-field
                            :name="$input['key']"
                            :label="$input['field']->label"
                            :required="$input['field']->required"
                        >
                            <x-synapse-datepicker
                                :id="$input['id']"
                                wire:model.live="{{ $input['key'] }}"
                            />
                        </x-synapse-field>
                    @elseif ($input['field']->type === 'toggle')
                        <x-synapse-toggler
                            :id="$input['id']"
                            :label="$input['field']->label"
                            wire:model="{{ $input['key'] }}"
                        />
                    @else
                        <x-synapse-field
                            :name="$input['key']"
                            :label="$input['field']->label"
                            :required="$input['field']->required"
                        >
                            <x-synapse-adv-select
                                :wire-model="$input['key']"
                                :options="$this->optionsFor($input['field'])"
                                :multiple="$input['field']->type === 'tags'"
                            />
                        </x-synapse-field>
                    @endif
                @endforeach

                @if ($this->usesActionBar())
                    <x-synapse-form-action-bar
                        action="save"
                        :cancel-url="$this->indexUrl()"
                    />
                @else
                    <div class="flex items-center gap-3">
                        <x-synapse-save-button
                            action="save"
                            submit
                        />
                        @if ($this->indexUrl())
                            <a
                                class="btn"
                                href="{{ $this->indexUrl() }}"
                                wire:navigate
                            >{{ __('Cancel') }}</a>
                        @endif
                    </div>
                @endif
            </form>
        </x-synapse-panel>
    </div>
</div>
