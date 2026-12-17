# Modellek, seederek és hitelesítés

Fogalmak:
- modell: adatbázis rekordjait ls kapcsolatait  képviseli a php kódban.
- seeder: példa adatokat hoz létre.
- auth és sanctum: regisztráció, bejelentkezés és token hitelesítés.
- middleware: http kérést ellenőrzi, mieéött az eljöt a controllerhez.
- policy: modellhez tartozó jogosultsági szabályokat határoz meg.
- controller: feldogozza a kérést és választ ad.
- route: url és http methódust a controller művelethez rendeli. 

## 1. Modellek
A modell felépítése:
- use-ok.
- fillable: azok a mezők amiket adat felvétel során mi akarunk módosítani.
- hidden: a rest API általan nem akarunk vissza adni (pl: jelszavak).
- cast-olások: adott mezőkhöz forduláskor mindig végre hajtandó tipus módosítások.
- kapcsolatok: egy a többhöz HasMany és belongTo.

<user user & todo modell helye>
```
<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }

    public function isAdmin(): bool
    {
        return $this->role == 'admin';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Todo extends Model
{
    protected $fillable = [
        'title',
        'description',
        'completed',
        'user_id',
    ];

    protected $casts = [
        'completed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

## 2. Seederek/seederek:
- Én állítom elő a mező értékeket, nem pedig magától.
- Factory: nem én állítom elő, hanem valami gyár és ez megy bele majd az adatbázisba.
- seederelés: 2 opcíó amikor en töltöm fel, és amikor meghívtom a factoryt.
`php artisan make:seeder UserSeeder`
`php artisan make:seeder TodoSeeder`

UserSeeder elkészítése:
`User::create([]);`
- Az asszociatív tömben a feltöntednő mezőket mint kulcsokat és az értékeiket adjuk meg '=>'-al elvalasztva
```
    User::create([
        'name' => 'Admin Attila',
        'email' => 'admin@example.com',
        'password' => 'Adminpw',
        'role' => 'admin',
    ]);

    User::create([
        'name' => 'User Ubul',
        'email' => 'user@example.com',
        'password' => 'Userpw',
    ]);
```

TodoSeeder létrehozása:
```
    DB::transaction(function () {
        
        $admin = User::where('email','admin@example.com')->firstOrFail();
        $user = User::where('email','user@example.com')->firstOrFail();

        Todo::firstOrCreate([
            'user_id' => $admin->id,
            'title' => 'Admin Task 1',
        ]);

        Todo::firstOrCreate([
            'user_id' => $user->id,
            'title' => 'User Task 1',
        ]);
    });
```
- DB::transaction ezt jelenti hogy vagy az egész lefut vagy semmi,de nélküle is lefut az egész.
- fortOrFail megkeresi az első illeszkedő rekordot vagy hibát ad.
- firtOrCreate először megkeri a kapcsolt rekordot és  csak utánna hozza létre az elemet.

DatabaseSeeder beállítása:
```
    $this->call([
        UserSeeder::class,
        TodoSeeder::class
    ]);
```

Seeder megívása:
`php artisan db:seed`

Seedelés ellenőrzése:
- localhost:8081 és az adminerben
    
!!!Migráció és seedelés újrafuttatása!!!:
`php artisan migrate:fresh --seed`

Migráció ellenőrzés:
`php artisan migrate:status`

## 3. Middleware és policy
Middleware: Útvonal védi az auth:sanctum-mal hitelesít. hogy az adott felhazsnáló elérheti-e an végpontot.

Policy: Az adott modellen végzett műveletek ellenőrzi, hogy például törölhet-e feladatot.

Példák:
- token nélkül valaki feladatot törölne: middleware
- normál user más feladatát törölné: policy
- az admin más feladatát törölné: policy
- normál user az admin listát kéri: middleware

Middleware létrehozása:
`php artisan make:middleware EnsureAdmin`

Middleware tartalma:
```
if (!$request->user() || !$request->user()->is_admin()) {
    return response()->json(['message' => 'Ehhez a művelethez admin jogosultság szükséges.'], 403);
}
return $next($request);
```

Policy létrehozása:
`php artisan make:policy TodoPolicy --model=Todo`

Policy tartalma:
```
class TodoPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        return null;
    }
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Todo $todo): bool
    {
        return $user->id === $todo->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Todo $todo): bool
    {
        return $user->id === $todo->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Todo $todo): bool
    {
        return $user->id === $todo->user_id;
    }
}
```

Middleware allias és JSON hibák a backend/bootstrap/app.php -ban:
```
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => App\Http\Middleware\EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $expectation) => 
                $request->is('api/*') || 
                $request->exceptsJson());
    })->create();

```

## 4.Controller létrehozása:
`php artisan make:controller Api/UserController --api`
`php artisan make:controller Api/TodoController --api`
`php artisan make:controller Api/AuthController`

Auth Controller elkészítése:
```
public function register(Request $request){
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password'])
        ]);

        return response()->json([
            'user' => $user,
            'token' => $user->createToken("api")->plainTextToken,
        ], 201);
}
```

Ehez a függvénxhez tartozó végpont létrehozása az api.php-ben:
`use App\Http\Controllers\Api\AuthController;`
`Route::post('/register', [AuthController::class, 'register']);`

Javítások:
- User modelben:
`use Laravel\Sanctum\HasApiTokens;`
`use HasFactory, Notifible, HasApiTokens;`

- AuthController-ben:
`use Laravel\Sanctum\PersonalAccesToken;`
`use Illuminate\Support\Facades\Hash;`

Végpont tesztelés a Postman-nel:
- POST registration:
- routes: `Route::post('/register', [AuthController::class, 'register']);`
```
    public function login(Request $request){
        $data = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken("api")->plainTextToken,
        ], 200);
    }
```
- POST login:
- routes: `Route::post('/login', [AuthController::class, 'login']);`
```
//felhasználó bejelentkezése
public function login(Request $request){
    $data = $request->validate([
        'email' => 'required|string|email',
        'password' => 'required|string',
    ]);

    $user = User::where('email', $data['email'])->first();

    if (!$user || !Hash::check($data['password'], $user->password)) {
        return response()->json([
            'message' => 'Invalid credentials'
        ], 401);
    }

    return response()->json([
        'user' => $user,
        'token' => $user->createToken("api")->plainTextToken,
    ], 200);
}
```
- GET me:
- routes: `Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');`
```
//felhasználó adatainak lekérése
public function me(Request $request){
    return response()->json($request->user());
}
```
- POST logout:
- routes: `Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum')->middleware('throttle:10,1');`
```
//felhasználó kijelentkezése
public function logout(Request $request){
    $request->user()->currentAccessToken()->delete();

    return response()->json([
        'message' => "{$request->user()->name} Logged out"
    ], 200);
}
```