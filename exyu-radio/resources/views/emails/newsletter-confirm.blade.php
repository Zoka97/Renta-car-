<x-mail::message>
# {{ setting('site.name', 'EXYU RADIO') }}

{{ $en ? 'Please confirm your newsletter subscription by clicking the button below.' : 'Molimo potvrdite prijavu na newsletter klikom na dugme ispod.' }}

<x-mail::button :url="$url">
{{ $en ? 'Confirm subscription' : 'Potvrdi prijavu' }}
</x-mail::button>

{{ $en ? 'If you did not request this, simply ignore this email.' : 'Ako niste vi zatražili prijavu, slobodno ignorišite ovu poruku.' }}
</x-mail::message>
