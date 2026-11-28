@extends('layouts.app')
@section('title', 'Users and roles')
@section('content')
@include('partials.head', ['title' => 'Users and roles', 'sub' => 'Staff accounts for this school. Staff who can open learner records need two-step sign-in.'])
@if($temp)<div class="callout warn" role="status">One-time password for {{ $temp['email'] }}: <code>{{ $temp['password'] }}</code>. Shown once.</div>@endif
<div class="card"><div class="tbl-wrap"><table class="stack-m"><thead><tr><th>Name</th><th>Role</th><th>Two-step</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead><tbody>
@foreach($users as $u)<tr><td data-l="Name">{{ $u->name }}<br><span class="small muted">{{ $u->email }}</span></td><td data-l="Role">{{ $u->roleLabel() }}</td><td data-l="Two-step">{{ $u->hasMfa() ? 'on' : 'not set up' }}</td><td data-l="Status">{{ $u->active ? 'active' : 'deactivated' }}</td>
<td>@if($u->id !== auth()->id())<form method="post" action="{{ route('users.update', $u) }}" class="inline-form">@csrf @method('patch')<select name="action" aria-label="Action for {{ $u->name }}"><option value="{{ $u->active ? 'deactivate' : 'activate' }}">{{ $u->active ? 'Deactivate' : 'Activate' }}</option><option value="reset_mfa">Reset two-step</option></select><button class="btn sm" type="submit">Apply</button></form>@endif</td></tr>@endforeach</tbody></table></div></div>
<div class="card"><h2>Add staff</h2><form method="post" action="{{ route('users.store') }}" class="grid g3">@csrf<div class="field"><label for="un">Name</label><input id="un" name="name" required></div><div class="field"><label for="ue">Email</label><input id="ue" name="email" type="email" required></div><div class="field"><label for="ur">Role</label><select id="ur" name="role">@foreach($roles as $r)<option value="{{ $r }}">{{ (new \App\Models\User(['role'=>$r]))->forceFill(['role'=>$r])->roleLabel() }}</option>@endforeach</select></div><div><button class="btn pri" type="submit">Create</button></div></form></div>
@endsection
