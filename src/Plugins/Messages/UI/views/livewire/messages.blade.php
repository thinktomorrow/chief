<div>
    @foreach ($messages as $message)

        @php
            $presentation = $message->presentationFor($this->placement);
        @endphp

        <div
            wire:key="message-{{ $message->id }}-{{ $message->revision }}"
            x-data="messageVisibility({{ $message->id }}, {{ $message->revision }})"
            data-message-presentation="{{ $presentation['type'] }}"
        >
            @if (($presentation['type'] ?? null) === 'banner')
                @php
                    $variant = match ($message->severity) {
                        'success' => 'green',
                        'warning' => 'orange',
                        'critical' => 'red',
                        default => 'blue',
                    };
                @endphp

                <x-chief::callout :title="$message->title" :variant="$variant">
                    @if ($url = $message->linkUrl())
                        <x-chief::link :href="$url">
                            {{ $message->dynamic('link_label') ?: 'Meer informatie' }}
                        </x-chief::link>
                    @endif
                </x-chief::callout>
            @else
                {{ $message->title }}
            @endif

            @if ($message->dismissible)
                <button type="button" wire:click="dismiss({{ $message->id }}, {{ $message->revision }})">
                    Sluiten
                </button>
            @endif
        </div>
    @endforeach
</div>
