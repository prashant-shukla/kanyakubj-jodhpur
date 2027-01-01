<div>
    {{-- A photo that is still uploading would be lost, so the submit button waits for it --}}
    <form wire:submit="submit" x-data="{ uploading: false }" x-on:form-processing-started="uploading = true" x-on:form-processing-finished="uploading = false">
        {{ $this->form }}
        <div class="actions" style="margin-top:24px">
            <button type="submit" class="btn" x-bind:disabled="uploading" wire:loading.attr="disabled" wire:target="submit">{{ __('बदलाव का अनुरोध भेजें') }}</button>
            <a class="btn ghost" href="{{ url('account') }}">{{ __('रद्द करें') }}</a>
        </div>
    </form>

    <x-filament-actions::modals />
</div>
