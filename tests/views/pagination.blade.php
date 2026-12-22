@foreach ($elements as $element)@if ($element['active'])<span>{{ $element['page'] }}</span>@else<a href="{{ $element['url'] }}">{{ $element['page'] }}</a>@endif @endforeach
