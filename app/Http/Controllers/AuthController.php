<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
class AuthController extends Controller {
    public function roles(string $mode) { return view('auth.roles', compact('mode')); }
    public function showLogin(?string $role = null) { return view('auth.login', compact('role')); }
    public function showRegister(?string $role = null) {
        if (!$role) return redirect()->route('roles', ['mode'=>'signup']);
        return response()->view('auth.register', compact('role'))
            ->header('Cache-Control', 'no-store, private, max-age=0');
    }
    public function login(Request $request) {
        $data = $request->validate(['identity'=>'required|string','password'=>'required|string','role'=>'nullable|in:student,staff,admin']);
        $field = filter_var($data['identity'], FILTER_VALIDATE_EMAIL) ? 'email' : 'pn_id';
        $credentials = [$field => $data['identity'], 'password'=>$data['password']];
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['identity'=>'The supplied credentials do not match our records.'])->onlyInput('identity');
        }
        $request->session()->regenerate();
        if (!empty($data['role']) && Auth::user()->role !== $data['role']) {
            Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
            return back()->withErrors(['identity'=>'This account does not belong to the selected role.']);
        }
        $user = Auth::user();
        AuditLog::create([
            'user_id'=>$user->id,
            'action'=>'user_logged_in',
            'target_type'=>'user',
            'target_id'=>$user->id,
            'ip_address'=>$request->ip()
        ]);
        return redirect()->intended(route('dashboard'));
    }
    public function register(Request $request) {
        $request->merge([
            'email'=>strtolower(trim((string)$request->input('email'))),
        ]);
        $emailDomain = config('smartlog.registration_email_domain');
        $emailLocalPartMaxLength = config('smartlog.registration_email_local_part_max_length');
        $emailStructurePattern = '/^[a-z0-9._%+-]{1,'.$emailLocalPartMaxLength.'}@'.preg_quote($emailDomain, '/').'$/';
        $passwordRules = $request->input('role') === 'student'
            ? ['required','string','size:4','confirmed']
            : ['required','confirmed',Password::min(8)->letters()->numbers()];
        $rules = [
            'role'=>'required|in:student,staff,admin',
            'name'=>'required|string|min:3|max:120',
            'email'=>[
                'required',
                'email:rfc,dns',
                'max:190',
                'regex:'.$emailStructurePattern,
                'unique:users,email',
            ],
            'password'=>$passwordRules
        ];
        if ($request->input('role') === 'student') {
            $rules += [
                'batch_year'=>'required|digits:4',
                'block_section'=>'required|string|max:40',
                'school_year'=>'required|string|max:30',
                'semester'=>'required|string|max:30'
            ];
        }
        $data = $request->validate($rules, [
            'password.size'=>'Student passwords must be exactly 4 characters.',
            'email.regex'=>'Use your organization email with no more than '.$emailLocalPartMaxLength.' characters before @'.$emailDomain.'.',
            'email.dns'=>'This email domain does not appear to accept email. Use an address ending in @'.$emailDomain.'.',
        ]);
        if ($data['role'] === 'student') {
            $user = DB::transaction(function () use ($data) {
                $last = User::withTrashed()->where('batch_year', $data['batch_year'])->lockForUpdate()->max('pn_id');
                $sequence = $last ? ((int)substr($last, -2) + 1) : 1;
                if ($sequence > 99) throw \Illuminate\Validation\ValidationException::withMessages(['batch_year'=>'The PN ID sequence for this batch is full. Contact an administrator.']);
                return User::create([
                    'name'=>$data['name'], 'email'=>$data['email'], 'password'=>$data['password'],
                    'role'=>'student', 'batch_year'=>$data['batch_year'],
                    'pn_id'=>$data['batch_year'].str_pad((string)$sequence, 2, '0', STR_PAD_LEFT),
                    'block_section'=>$data['block_section'], 'school_year'=>$data['school_year'], 'semester'=>$data['semester']
                ]);
            });
        } else {
            $user = User::create([
                'name'=>$data['name'], 'email'=>$data['email'], 'password'=>$data['password'],
                'role'=>$data['role']
            ]);
        }
        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::create([
            'user_id'=>$user->id,
            'action'=>$data['role'].'_registered',
            'target_type'=>'user',
            'target_id'=>$user->id,
            'details'=>$data['role'] === 'student' ? ['pn_id'=>$user->pn_id] : null,
            'ip_address'=>$request->ip()
        ]);
        $message = $data['role'] === 'student'
            ? 'Account created. Your PN ID is '.$user->pn_id.'.'
            : ucfirst($data['role']).' account created.';
        return redirect()->route('dashboard')->with('success',$message);
    }
    public function logout(Request $request) {
        $user = Auth::user();
        if ($user) {
            AuditLog::create([
                'user_id'=>$user->id,
                'action'=>'user_logged_out',
                'target_type'=>'user',
                'target_id'=>$user->id,
                'ip_address'=>$request->ip()
            ]);
        }
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
