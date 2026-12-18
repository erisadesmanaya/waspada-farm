<div class="grid stats">
    @foreach($stats as $label => $count)
        <div class="card"><small>{{ $label }}</small><h2>{{ $count }}</h2></div>
    @endforeach
</div>
