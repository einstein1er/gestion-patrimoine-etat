@extends('layouts.application')
@section('titre', 'Notifications — Patrimoine Togo')
@section('section-active', 'notifications')

@section('contenu')
<h1>Notifications</h1>
<p>{{ $nonLues }} non lue(s) · {{ $pagination['total'] }} au total dans votre périmètre.</p>

@if(session('succes'))
    <p role="status">{{ session('succes') }}</p>
@endif

@forelse($pagination['data'] as $evenement)
    <article style="background:white;padding:20px;border:1px solid #dfe7e1;border-radius:10px;margin-bottom:14px">
        <h2 style="font-size:18px;margin-top:0">
            {{ $evenement['action'] }} — {{ $evenement['ressource'] }}
            {{ $evenement['objet_id'] ? '#'.$evenement['objet_id'] : '' }}
        </h2>
        <p>{{ $evenement['acteur_nom'] ?: 'Compte #'.$evenement['acteur_id'] }}</p>
        <p>{{ \Carbon\CarbonImmutable::parse($evenement['survenu_at'],'UTC')
            ->setTimezone('Africa/Lome')->format('d/m/Y H:i:s') }}</p>

        @if(!$evenement['lue'])
            <form method="POST" action="{{ route('notifications.lire',$evenement['id']) }}">
                @csrf
                @method('PATCH')
                <button type="submit">Marquer comme lue</button>
            </form>
        @else
            <small>Lue</small>
        @endif
    </article>
@empty
    <p>Aucune notification.</p>
@endforelse

<nav style="display:flex;gap:20px;align-items:center;flex-wrap:wrap" aria-label="Pagination des notifications">
    @if($pagination['current_page'] > 1)
        <a href="{{ route('notifications.index',['page'=>$pagination['current_page']-1]) }}">
            Précédent
        </a>
    @endif

    <span>Page {{ $pagination['current_page'] }} / {{ $pagination['last_page'] }}</span>

    @if($pagination['current_page'] < $pagination['last_page'])
        <a href="{{ route('notifications.index',['page'=>$pagination['current_page']+1]) }}">
            Voir plus de notifications →
        </a>
    @endif
</nav>
@endsection
