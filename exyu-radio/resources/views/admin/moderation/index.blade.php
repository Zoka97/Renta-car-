<x-admin.layout :title="$type === 'messages' ? __('Poruke slušalaca') : __('Muzičke želje')">
    <livewire:admin.moderation-queue :type="$type" />
</x-admin.layout>
