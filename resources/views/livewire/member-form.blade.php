<div>
    {{-- A photo that is still uploading would be lost, so the submit button waits for it --}}
    <form wire:submit="submit" x-data="{ uploading: false }" x-on:form-processing-started="uploading = true" x-on:form-processing-finished="uploading = false">
        {{ $this->form }}
    </form>

    <x-filament-actions::modals />
</div>
