<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
Mudik Gratis
</x-mail::header>
</x-slot:header>

{{ $slot }}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{{ $subcopy }}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
Dinas Perhubungan Provinsi Kalimantan Tengah
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
