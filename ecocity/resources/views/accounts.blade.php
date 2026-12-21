@if(in_array($page,['register','login','password','profile']))
@if($page=='profile')
<p>С нами с {{cityTime($u->created_at)}} · {{$mine?->name??'Без команды'}} {{$captain?' · Капитан':''}} <a href="/profile/password">Сменить пароль</a></p>
@endif
<form class="box narrow" method="post">@csrf
@if(in_array($page,['register','profile']))
<x-contact :person="$page=='profile'?$u:null"/>
@elseif($page=='login')
<x-field name="email" label="Электронная почта" type="email"/>
@else
<x-field name="current_password" type="password" label="Текущий пароль"/>
@endif
@if($page!='profile')
<x-field name="password" type="password" label="Пароль"/>
@if($page=='login')
<label><input type="checkbox" name="remember"> Запомнить меня</label>
@else
<x-field name="password_confirmation" type="password" label="Повторите пароль"/>
@endif
@endif
<button>{{['profile'=>'Сохранить','login'=>'Войти','register'=>'Зарегистрироваться','password'=>'Сменить пароль'][$page]}}</button>
</form>
@if($page=='profile')
<h2>Мои мероприятия</h2>
@foreach($list as $v)
<p><a href="/events/{{$v->id}}">{{$v->name}}</a> · {{cityTime($v->starts)}} · {{$v->status=='done'?($v->present?'Присутствовал':'Отсутствовал'):'Предстоит'}}</p>
@endforeach
@endif
@elseif($page=='notifications')
<x-post path="/notifications" text="Прочитать все"/>
@foreach($list as $v)
<article><a href="{{$v->url}}">{{$v->message}}</a> · {{cityTime($v->created_at)}}
@if(!$v->seen)
<x-post path="/notifications/{{$v->id}}" text="Прочитано"/>
@endif
</article>
@endforeach
@elseif(in_array($page,['users','applications']))
<form class="filters"><label>Поиск<input name="q" value="{{request('q')}}"></label>
@if($page=='users')
<x-field name="blocked" label="Статус" :options="[1=>'Заблокирован',0=>'Активен']" :value="request('blocked')" optional/>
<x-field name="joined" label="Состав" :options="[1=>'В команде',0=>'Без команды']" :value="request('joined')" optional/>
<x-field name="sort" label="Сортировка" :options="['name'=>'Имя','date'=>'Дата']" :value="request('sort')" optional/>
<label><input type="checkbox" name="desc" @checked(request('desc'))> По убыванию</label>
<a href="{{url('/users/export.csv').'?'.http_build_query(request()->query())}}">Скачать CSV</a>
@else
<x-field name="status" label="Статус" :options="['pending'=>'На рассмотрении','approved'=>'Одобрена','rejected'=>'Отклонена']" :value="request('status','pending')"/>
@endif
<button>Найти</button></form>
<div class="scroll"><table><thead><tr><th>Имя</th><th>Контакты</th><th>Команда</th><th>Дата</th><th>Статус и действия</th></tr></thead><tbody>
@foreach($list as $v)
<tr><td>{{$v->name}}</td><td>{{phoneText($v->phone)}}<br>{{$v->email}}</td><td>{{$v->team??'—'}} {{($v->captain_id??null)==$v->id?'Капитан':''}}</td><td>{{cityTime($v->created_at)}}</td><td>
@if($page=='users')
{{$v->blocked??'Активен'}}
@if(!$v->admin)
@if($v->blocked)
<x-post path="/users/{{$v->id}}/unblock" text="Разблокировать"/>
@else
<details><summary>Блокировка</summary><x-post path="/users/{{$v->id}}/block" text="Заблокировать"><x-field name="reason" label="Причина"/></x-post></details>
@endif
@endif
@else
№{{$v->id}} · {{$areas[$v->area_id]}} · {{implode(', ',json_decode($v->times))}} {{$v->comment}} {{$v->reason}}
@if($v->status=='pending')
<x-post path="/applications/{{$v->id}}/approve" text="Одобрить"/>
<x-post path="/applications/{{$v->id}}/reject" text="Отклонить"><x-field name="reason" label="Причина"/></x-post>
@endif
@endif
</td></tr>
@endforeach
</tbody></table></div>
@endif
