@extends('layouts.app')
@section('title', 'Setup')
@section('content')
@include('partials.head', ['title' => 'School setup', 'sub' => 'Years, terms, classes, subjects, teachers, competency bands, learners and guardian links.'])
<div class="card"><h2>Competency bands</h2>
<div class="callout warn">{{ $scheme->is_example ? 'These bands are an EXAMPLE scheme. Verify against official KNEC/KICD documents before use; SchoolPulse does not ship an official grading table.' : 'School-defined scheme (not an official national scheme).' }} Version {{ $scheme->version }}.</div>
<form method="post" action="{{ route('setup.grading') }}">@csrf
 <div class="field"><label for="gn">Scheme name</label><input id="gn" name="name" type="text" value="{{ $scheme->name }}" maxlength="120"></div>
 <div class="tbl-wrap"><table><thead><tr><th>Label</th><th>From % (lower bound)</th><th>Weight</th><th>Description</th></tr></thead><tbody>
 @foreach($scheme->bands as $i => $b)<tr><td><input name="bands[{{ $i }}][label]" value="{{ $b['label'] }}" aria-label="Band {{ $i+1 }} label" type="text"></td><td><input name="bands[{{ $i }}][min]" value="{{ $b['min'] }}" aria-label="Band {{ $i+1 }} lower bound" type="text" inputmode="decimal"></td><td><input name="bands[{{ $i }}][weight]" value="{{ $b['weight'] }}" aria-label="Band {{ $i+1 }} weight" type="text" inputmode="decimal"></td><td><input name="bands[{{ $i }}][description]" value="{{ $b['description'] ?? '' }}" aria-label="Band {{ $i+1 }} description" type="text"></td></tr>@endforeach
 @php($n = count($scheme->bands))
 <tr><td><input name="bands[{{ $n }}][label]" aria-label="New band label" type="text" placeholder="Add a band"></td><td><input name="bands[{{ $n }}][min]" aria-label="New band lower bound" type="text" inputmode="decimal"></td><td><input name="bands[{{ $n }}][weight]" aria-label="New band weight" type="text" inputmode="decimal"></td><td><input name="bands[{{ $n }}][description]" aria-label="New band description" type="text"></td></tr>
 </tbody></table></div><button class="btn pri" type="submit">Save new version</button></form></div>

<div class="grid g2">
<div class="card"><h2>Academic years and terms</h2><ul class="rowlist">@foreach($years as $y)<li>{{ $y->name }} {!! $y->current ? '<span class="chip ok">current</span>' : '' !!}</li>@endforeach</ul>
<ul class="rowlist small">@foreach($terms as $t)<li>{{ $t->year->name }} · {{ $t->name }}: {{ $t->starts_on->format('j M') }} to {{ $t->ends_on->format('j M Y') }}</li>@endforeach</ul>
<form method="post" action="{{ route('setup.year') }}" class="inline-form">@csrf<label class="sr" for="yn">Year name</label><input id="yn" name="name" placeholder="2027" required style="max-width:140px"><label><input type="checkbox" name="current" value="1"> current</label><button class="btn sm" type="submit">Add year</button></form>
<form method="post" action="{{ route('setup.term') }}" class="grid g2" style="margin-top:12px">@csrf
 <div class="field"><label for="ty">Year</label><select id="ty" name="academic_year_id">@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
 <div class="field"><label for="tn">Term name</label><input id="tn" name="name" required></div>
 <div class="field"><label for="ts">Order (1 to 4)</label><input id="ts" name="seq" type="text" inputmode="numeric" required></div>
 <div class="field"><label for="tsd">Starts</label><input id="tsd" name="starts_on" type="date" required></div>
 <div class="field"><label for="ted">Ends</label><input id="ted" name="ends_on" type="date" required></div>
 <div><button class="btn sm" type="submit">Add term</button></div></form></div>
<div class="card"><h2>Classes and subjects</h2><ul class="rowlist">@foreach($classes as $c)<li>{{ $c->name }} @foreach($classTeachers[$c->id] ?? [] as $ct)<span class="chip">class teacher #{{ $ct->user_id }}</span>@endforeach</li>@endforeach</ul>
<form method="post" action="{{ route('setup.class') }}" class="inline-form">@csrf<select name="academic_year_id" aria-label="Year">@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select><input name="grade" type="text" inputmode="numeric" placeholder="Grade" style="max-width:90px" required aria-label="Grade"><input name="stream" placeholder="Stream (East)" style="max-width:150px" aria-label="Stream"><button class="btn sm" type="submit">Add class</button></form>
<p class="small muted" style="margin-top:12px">Subjects: {{ $subjects->pluck('name')->join(', ') }}</p>
<form method="post" action="{{ route('setup.subject') }}" class="inline-form">@csrf<input name="code" placeholder="Code" style="max-width:100px" required aria-label="Subject code"><input name="name" placeholder="Learning area" required aria-label="Subject name"><button class="btn sm" type="submit">Add subject</button></form></div>
</div>
<div class="card"><h2>Teachers</h2>
<form method="post" action="{{ route('setup.class_teacher') }}" class="inline-form">@csrf<select name="school_class_id" aria-label="Class">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select><select name="user_id" aria-label="Teacher">@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select><button class="btn sm" type="submit">Set as class teacher</button></form>
<form method="post" action="{{ route('setup.subject_assignment') }}" class="inline-form" style="margin-top:8px">@csrf<select name="school_class_id" aria-label="Class">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select><select name="subject_id" aria-label="Subject">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select><select name="user_id" aria-label="Teacher">@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select><button class="btn sm" type="submit">Assign subject teacher</button></form></div>
<div class="card"><h2>Add a learner</h2><p class="small muted">For many learners use <a href="{{ route('import.index') }}">CSV import</a>.</p>
<form method="post" action="{{ route('setup.student') }}" class="grid g3">@csrf
 <div class="field"><label for="an">Admission number</label><input id="an" name="admission_no" required></div><div class="field"><label for="fn">First name (fictional in demo)</label><input id="fn" name="first_name" required></div><div class="field"><label for="ln">Last name</label><input id="ln" name="last_name" required></div>
 <div class="field"><label for="cl">Class</label><select id="cl" name="class_id">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
 <div class="field"><label for="gn2">Guardian name (optional)</label><input id="gn2" name="guardian_name"></div><div class="field"><label for="ge">Guardian email (optional)</label><input id="ge" name="guardian_email" type="email"></div>
 <div class="field"><label for="gr">Relationship</label><input id="gr" name="relationship" placeholder="Mother, Father, Guardian"></div><div><button class="btn pri" type="submit">Add learner</button></div></form></div>
<div class="card"><h2>Guardian links to verify</h2><p class="small muted">A guardian sees nothing until the school has checked their identity and verified the link.</p>
@forelse($pending as $l)<div class="row sp" style="border-top:1px solid var(--rule);padding:8px 0"><span>{{ $l->relationship }} · {{ $l->guardian->email }} → learner {{ $l->student->admission_no }}</span><form method="post" action="{{ route('setup.verify', $l) }}">@csrf<button class="btn sm pri" type="submit">Mark identity checked and verify</button></form></div>@empty<p class="muted">Nothing waiting.</p>@endforelse</div>
@endsection
