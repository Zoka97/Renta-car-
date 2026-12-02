<x-admin.layout :title="$type === 'messages' ? 'Poruke slušalaca' : 'Muzičke želje'">
    <livewire:admin.moderation-queue :type="$type" />
</x-admin.layout>
