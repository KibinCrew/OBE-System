<?php
use App\Http\Controllers\AttainmentController;
use App\Models\{Log, Mapping, Outcome, User};
use App\Http\Middleware\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Route};

Route::post('/login', function (Request $r) {
    $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
    $u = User::where('email', $d['email'])->where('active', true)->first();
    abort_unless($u && Hash::check($d['password'], $u->password), 401, 'Wrong email or password');
    return ['token' => $u->createToken('web', ['*'], now()->addHours(2))->plainTextToken,
        'role' => $u->role];
})->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    $only = fn (string $roles) => Role::class.':'.$roles;

    Route::post('/logout', fn (Request $r) => ['ok' => $r->user()->currentAccessToken()->delete()]);
    Route::post('/scores', [AttainmentController::class, 'store'])->middleware($only('faculty,lead'));
    Route::get('/attainment', [AttainmentController::class, 'attainment'])->middleware($only('chair,dean,facilitator'));
    Route::get('/co-report', [AttainmentController::class, 'courseReport'])->middleware($only('chair,dean'));

    // Users (admin). Accounts are deactivated, never deleted.
    Route::get('/users', fn () => User::all())->middleware($only('admin'));
    Route::post('/users', function (Request $r) {
        $d = $r->validate(['name' => 'required', 'email' => 'required|email|unique:mongodb.users',
            'password' => 'required|min:10', 'assignments' => 'array',
            'role' => 'required|in:admin,faculty,lead,facilitator,chair,dean']);
        $u = User::create($d + ['active' => true]);
        Log::record($r, 'created user', $u->email);
        return $u;
    })->middleware($only('admin'));
    Route::patch('/users/{id}/deactivate', function (Request $r, string $id) {
        $u = User::findOrFail($id);
        $u->update(['active' => false]);
        $u->tokens()->delete();
        Log::record($r, 'deactivated user', $u->email);
        return $u;
    })->middleware($only('admin'));
    Route::get('/logs', fn () => Log::latest()->limit(200)->get())->middleware($only('admin'));

    // Curriculum and outcomes: each type has its own encoder.
    Route::get('/outcomes', fn () => Outcome::orderBy('type')->get());
    Route::post('/outcomes', function (Request $r) {
        $d = $r->validate(['type' => 'required|in:curriculum,course,po,co',
            'code' => 'required|string', 'title' => 'required|string', 'parent' => 'nullable|string']);
        $owner = ['curriculum' => 'chair', 'course' => 'chair', 'po' => 'facilitator', 'co' => 'lead'];
        abort_unless($r->user()->role === $owner[$d['type']], 403, 'Not allowed for your role');
        Log::record($r, "added {$d['type']}", $d['code']);
        return Outcome::create($d);
    });

    // CO-PO mapping: draft -> reviewed -> endorsed -> approved (then locked).
    Route::get('/mappings', fn () => Mapping::all());
    Route::post('/mappings', function (Request $r) {
        $d = $r->validate(['course' => 'required', 'co' => 'required', 'po' => 'required']);
        abort_if(Mapping::where($d)->exists(), 422, 'Mapping already exists');
        Log::record($r, 'drafted mapping', implode(' ', $d));
        return Mapping::create($d + ['status' => 'draft']);
    })->middleware($only('lead'));
    Route::post('/mappings/{id}/advance', function (Request $r, string $id) {
        $m = Mapping::findOrFail($id);
        $steps = ['facilitator' => ['draft', 'reviewed'], 'chair' => ['reviewed', 'endorsed'],
            'dean' => ['endorsed', 'approved']];
        [$from, $to] = $steps[$r->user()->role] ?? [null, null];
        abort_unless($m->status === $from, 403, 'Not your step for this mapping');
        $m->update(['status' => $to]);
        Log::record($r, "mapping $to", $id);
        return $m;
    });
});
