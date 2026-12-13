<!doctype html>
<html lang="en">
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
 <title>@yield('title','Smart Logbook Tracker') · Smart Logbook Tracker</title>
 <script>
 (() => {
  const images = [
   @json(asset('images/logbook-bg-welcome.png')),
   @json(asset('images/logbook-bg-student.jpg')),
   @json(asset('images/logbook-bg-staff.jpg')),
   @json(asset('images/logbook-bg-admin.jpg'))
  ];
  const storageKey = 'logbook-background-order';
  let remaining = [];
  try {
   const saved = sessionStorage.getItem(storageKey);
   const parsed = saved ? JSON.parse(saved) : [];
   if (Array.isArray(parsed) && parsed.every(index => Number.isInteger(index) && index >= 0 && index < images.length)) {
    remaining = parsed;
   }
  } catch (error) {
   console.warn('Unable to restore the background image rotation.', error);
  }
  if (!remaining.length) {
   remaining = images.map((_, index) => index);
   for (let index = remaining.length - 1; index > 0; index--) {
    const swap = Math.floor(Math.random() * (index + 1));
    [remaining[index], remaining[swap]] = [remaining[swap], remaining[index]];
   }
  }
  const selected = images[remaining.shift()];
  try {
   sessionStorage.setItem(storageKey, JSON.stringify(remaining));
  } catch (error) {
   console.warn('Unable to save the background image rotation.', error);
  }
  document.documentElement.style.setProperty('--logbook-background-image', `url("${selected}")`);
 })();
 </script>
 <link rel="stylesheet" href="{{ asset('css/style.css') }}">
 <script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body class="{{ auth()->check() ? 'is-auth' : 'is-guest' }} logbook-background">
@guest
<header class="topbar">
 <a class="brand" href="{{ route('home') }}"><img class="brand-logo" src="{{ asset('images/pn-logo.png') }}" alt="Passerelles Numériques Philippines">@unless(request()->routeIs('home'))<span><b>Smart Logbook Tracker</b><small>Track. Monitor. Ensure.</small></span>@endunless</a>
</header>
@endguest
@auth
<div class="user-float">
 <span class="avatar">{{ strtoupper(mb_substr(auth()->user()->first_name ?? auth()->user()->name, 0, 1)) }}</span>
 <span class="user-meta"><b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }}</small></span>
</div>
@endauth
@yield('content')
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any() && !request()->routeIs('admin.logbook.index'))<div class="alert error"><b>Please check the following:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@guest<footer class="footer">Passerelles Numériques Philippines · Smart Logbook Tracker</footer>@endguest
</body></html>
