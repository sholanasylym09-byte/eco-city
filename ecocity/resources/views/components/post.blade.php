@props(['path','text'])
<form method="post" action="{{$path}}" class="action">@csrf
{{$slot}}
<button>{{$text}}</button></form>
