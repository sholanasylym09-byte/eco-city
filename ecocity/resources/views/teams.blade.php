@if($page==='teams')
<p class="box">Команда помогает участвовать в мероприятиях вместе. Минимальный состав для регистрации — {{config('ecocity.min_team_size')}} человека.</p>
<div class="grid">@foreach($list as $team)<article><span class="pill">{{$team->members_count}} участников</span><h2>{{$team->name}}</h2><p>Капитан: {{$team->captain??'—'}}</p><p>{{$team->description}}</p><a class="btn" href="/teams/{{$team->id}}">Открыть команду</a></article>@endforeach</div>
@elseif(isset($team))
<article class="box"><h2>{{$team->name}}</h2><p>{{$team->description}}</p><h3>Участники</h3><ul>@foreach($members as $member)<li>{{$member->name}} @if($team->captain_id===$member->id)<span class="pill">Капитан</span>@endif</li>@endforeach</ul></article>
@endif
