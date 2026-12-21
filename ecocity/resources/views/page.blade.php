@php
$description=isset($e)?Str::limit(strip_tags($e->description),159,'…',true):$title.' — волонтёрское движение EcoCity в Астане.';
@endphp
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{$title}} · EcoCity</title><meta name="description" content="{{$description}}">
<link rel="canonical" href="{{request('page')==1?request()->fullUrlWithoutQuery('page'):request()->fullUrl()}}">
<meta property="og:title" content="{{$title}}"><meta property="og:description" content="{{$description}}"><meta property="og:image" content="{{url(isset($e)&&$e->image?'/storage/'.$e->image.'.webp':($e->picture??'/images/hero.jpg'))}}"><meta property="og:url" content="{{url()->current()}}">
<link rel="stylesheet" href="/city.css"><link rel="icon" href="/logo/ecocity-emblem.svg"></head>
<body><a class="skip" href="#content">Перейти к содержимому</a>
<header><div class="wrap bar"><a href="/"><img class="logo" src="/logo/ecocity-logo.svg" alt="EcoCity"></a>
<details><summary>Меню ☰</summary></details>
<nav>
@foreach($nav as $url=>$label)
<a href="{{$url}}" @if(request()->is(trim($url,'/')?:'/')||($url!='/'&&request()->is(trim($url,'/').'/*')&&!($url=='/teams'&&isset($tid)&&request()->is("teams/$tid")))) aria-current="page" @endif @if($url=='/register') class="btn" @endif>{{$label}}</a>
@endforeach
@auth
<x-post path="/logout" text="Выход"/>
@endauth
</nav></div></header>
<main id="content" class="wrap">
@if(session('ok')||session('warning'))
<p class="pill">{{session('ok')}} {{session('warning')}}</p>
@endif
@if($errors->any())
<div role="alert">{{implode(' ', $errors->all())}} @guest <a href="/login">Войти</a> @endguest</div>
@endif
@if($page!='home')
<h1>{{$title}}</h1>
@endif
@includeWhen(in_array($page,['login','register','password','profile','users','notifications','applications']),'accounts')
@includeIf('public')
@includeIf('teams')
@includeIf('events')
@includeIf('teams')
@includeIf('reports')
@if(isset($list)&&$list instanceof Illuminate\Pagination\LengthAwarePaginator)
<nav class="pages">
@if($list->isEmpty()) Ничего не найдено @endif
@if($list->previousPageUrl()) <a href="{{$list->withQueryString()->previousPageUrl()}}">← Назад</a> @endif
{{$list->currentPage()}} / {{$list->lastPage()}}
@if($list->nextPageUrl()) <a href="{{$list->withQueryString()->nextPageUrl()}}">Далее →</a> @endif
</nav>
@endif
</main><footer><div class="wrap"><b>© {{now('Asia/Almaty')->year}} EcoCity</b> · Астана, ул. Кенесары, 40, офис 12 · +7 (7172) 55-12-34 · info@ecocity.kz
<nav><a href="/about">О компании</a><a href="/events">Мероприятия</a><a href="#">Instagram</a><a href="#">Telegram</a><a href="#">YouTube</a></nav></div></footer></body></html>
