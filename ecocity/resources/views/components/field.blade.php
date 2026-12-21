@props(['name','label','type'=>'text','value'=>'','options'=>[],'optional'=>false])
<label>{{ $label }}{{ $optional?'':' *' }}
@if($type==='textarea')
<textarea name="{{$name}}" aria-describedby="err-{{$name}}" @required(!$optional)>{{old($name,$value)}}</textarea>
@elseif($options)
<select name="{{$name}}" aria-describedby="err-{{$name}}" @required(!$optional)>
<option value="">Выберите</option>
@foreach($options as $k=>$v)
<option value="{{$k}}" @selected(old($name,$value)==$k)>{{$v}}</option>
@endforeach
</select>
@else
<input name="{{$name}}" type="{{$type}}" aria-describedby="err-{{$name}}" value="{{$type=='password'?'':old($name,$value)}}" @required(!$optional)>
@endif
<small id="err-{{$name}}">{{ $errors->first($name) }}</small></label>
