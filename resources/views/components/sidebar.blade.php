<aside class="sidebar">
 <a class="side-brand" href="{{ route('dashboard') }}">
  <img class="side-logo" src="{{ asset('images/pn-logo.png') }}" alt="Passerelles Numériques Philippines">
  <span class="side-title">SMART<br>LOGBOOK<br>TRACKER</span>
  <small class="side-tag">Track. Monitor. Ensure.</small>
 </a>
<nav>
 <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard*')?'active':'' }}">⌂ <span>Dashboard</span></a>
 @if(auth()->user()->role==='admin')
 <a href="{{ route('admin.logbook.index') }}" class="{{ request()->routeIs('admin.logbook.*')?'active':'' }}">◷ <span>Logbook</span></a>
 @endif
 @if(auth()->user()->role==='student')
 <a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.index')?'active':'' }}">◷ <span>Logbook History</span></a>
 <a href="{{ route('academic.edit') }}" class="{{ request()->routeIs('academic.*')?'active':'' }}">✎ <span>Academic Info</span></a>
 @else
 <a href="{{ route('students.index') }}" class="{{ request()->routeIs('students.*')?'active':'' }}">♙ <span>Students</span></a>
 <a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.index')?'active':'' }}">◷ <span>Logbook History</span></a>
 @if(auth()->user()->role==='staff')
 <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*')?'active':'' }}">▤ <span>Reports</span></a>
 @endif
 @endif
 @if(auth()->user()->role==='admin')
 <a href="{{ route('admin.students.manage') }}" class="{{ request()->routeIs('admin.students.manage','admin.students.deactivate')?'active':'' }}">♙ <span>Account Control</span></a>
 @endif
 @if(auth()->user()->role==='admin')
 <a href="{{ route('settings.academic') }}" class="{{ request()->routeIs('settings.*')?'active':'' }}">⚙ <span>Academic Control</span></a>
 @endif
</nav><div class="side-bottom"><form method="POST" action="{{ route('logout') }}">@csrf<button>⇥ <span>Logout</span></button></form></div></aside>
