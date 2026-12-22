<div>
    <h1>Demo control</h1><p class="mt-1 max-w-2xl text-muted">Moves time forward for everyone, so a whole week can be shown in minutes. This page exists only in demo mode.</p>
    <x-flash :$message :$failed :id="$messageId" /><div class="mt-5"></div>
    <section class="panel max-w-2xl">
        <p class="text-muted">Demo time{{ $moved ? '' : ', same as real time' }}</p><p class="big text-5xl">{{ $now->format('D j M, g:i a') }}</p>
        <div class="mt-6 border-t-2 border-ink/70 pt-4"><p class="text-muted">Next, {{ $next['at']->format('D j M, g:i a') }}</p><p class="head text-2xl">{{ $next['label'] }}</p></div>
        <div class="mt-5 flex flex-wrap gap-3"><button class="btn btn-primary btn-big" wire:click="advance"><x-icon name="fast-forward" fill /><span wire:loading.remove wire:target="advance">Go to next step</span><span wire:loading wire:target="advance">Working...</span></button>
            @unless (in_array($next['stage'], ['cutoff', 'settle'], true))<button class="btn btn-big" wire:click="moveClock">Move the clock only</button>@endunless</div>
        <p class="mt-4 text-sm text-muted">Go to next step does any open scans for you. Move the clock only leaves them, so you can do the step by hand as the farm or logistics.</p>
    </section>
    <section class="mt-12 max-w-2xl"><h2>Start again</h2><p class="mt-1 mb-3">Deletes everything, including accounts you registered, and loads the demo data. You will need to log in again.</p><x-confirm title="Delete all data?" text="Every order and every account you registered is deleted, and the demo data is loaded again." yes="Delete and reload" action="resetDemo"><x-icon name="clock-counter-clockwise" />Reset demo data</x-confirm></section>
</div>
