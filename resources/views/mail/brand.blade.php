<x-mail::layout>
<x-slot:header>
<x-mail::header :url="$brandUrl">
{{ $brandName }}
</x-mail::header>
</x-slot:header>

# @lang('Hello!')

@foreach ($introLines as $line)
{{ $line }}

@endforeach

<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

@lang('Regards,')<br>
{{ $brandName }}

<x-slot:subcopy>
<x-mail::subcopy>
@lang('If the button does not work, open this address:') <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-mail::subcopy>
</x-slot:subcopy>

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ $brandName }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
