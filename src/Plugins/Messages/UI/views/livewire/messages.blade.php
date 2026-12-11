<div>
    @foreach ($messages as $message)
        @php
            $presentation = $message->presentationFor($this->placement);
            $content = $message->dynamic('content');
            $links = $message->links();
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
                    @if (is_string($content) && $content !== '')
                        {!! cleanupHTML($content) !!}
                    @endif

                    @if ($links)
                        <div class="flex flex-wrap gap-2">
                            @foreach ($links as $link)
                                <x-chief::link :href="$link['url']">{{ $link['label'] }}</x-chief::link>
                            @endforeach
                        </div>
                    @endif
                </x-chief::callout>
            @else
                {{ $message->title }}

                @if (is_string($content) && $content !== '')
                    <div class="prose-format prose-editor">{!! cleanupHTML($content) !!}</div>
                @endif

                @if ($links)
                    <div class="flex flex-wrap gap-2">
                        @foreach ($links as $link)
                            <x-chief::link :href="$link['url']">{{ $link['label'] }}</x-chief::link>
                        @endforeach
                    </div>
                @endif
            @endif

            @if ($message->dismissible)
                <button type="button" wire:click="dismiss({{ $message->id }}, {{ $message->revision }})">
                    Sluiten
                </button>
            @endif
        </div>
    @endforeach
</div>
