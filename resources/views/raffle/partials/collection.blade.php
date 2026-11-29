{{-- Prize collection details from config/raffle.php (mail and « Vous avez gagné ! »). --}}
@foreach (array_filter(config('raffle.collection', [])) as $line)
{{ $line }}<br>
@endforeach
