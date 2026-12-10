Fogalmak:
- modell: adatbázis rekordjait ls kapcsolatait  képviseli a php kódban.
- seeder: példa adatokat hoz létre.
- auth és sanctum: regisztráció, bejelentkezés és token hitelesítés.
- middleware: http kérést ellenőrzi, mieéött az eljöt a controllerhez.
- policy: modellhez tartozó jogosultsági szabályokat határoz meg.
- controller: feldogozza a kérést és választ ad.
- route: url és http methódust a controller művelethez rendeli. 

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

Seederek/seederek:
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