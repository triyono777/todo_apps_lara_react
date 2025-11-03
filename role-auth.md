**Laravel API – Role-Based Auth (Sanctum)**

Targetnya: lanjutkan materi `materi auth` dengan **role sederhana (`admin`, `user`)** supaya endpoint tertentu hanya bisa diakses role tertentu.

# 0) Prasyarat

* Sudah mengikuti langkah di `auth.md` (Sanctum aktif & CRUD `todos` sudah siap).
* Sudah jalankan migrasi dasar (`users`, `todos`, ...).

# 1) Tambah Kolom `role` di Tabel Users

```bash
cd api-laravel
php artisan make:migration add_role_to_users_table --table=users
```

`database/migrations/xxxx_xx_xx_xxxxxx_add_role_to_users_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
```

Lalu migrate:

```bash
php artisan migrate
```

# 2) Update Model User

`app/Models/User.php`

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'role',   // ← tambahkan
];
```

Sekarang model bisa mass-assignment kolom `role`.

# 3) Perbarui Register Controller (optional)

**Opsi A (paling aman)**: role selalu `user` saat register publik.

```php
$user = User::create([
    'name' => $data['name'],
    'email'=> $data['email'],
    'password' => Hash::make($data['password']),
    'role' => 'user', // default
]);
```

**Opsi B (admin input role)**: jika butuh endpoint khusus admin untuk membuat user dengan role tertentu, buat endpoint sendiri, jangan di `register` publik.

# 4) Seed Contoh Role

Supaya ada admin siap pakai:

```bash
php artisan tinker
```
masuk ke file /database/seeders/DatabaseSeeder.php
```php
use App\Models\User;
use Illuminate\Support\Facades\Hash;

User::updateOrCreate(
  ['email' => 'admin@example.test'],
  [
    'name' => 'Admin Demo',
    'password' => Hash::make('password'),
    'role' => 'admin',
  ]
);
```

# 5) Middleware Role

```bash
php artisan make:middleware RoleMiddleware
```

`app/Http/Middleware/RoleMiddleware.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
```

Daftarkan alias middleware di `bootstrap/app.php` (Laravel 11+):

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => \App\Http\Middleware\RoleMiddleware::class,
    ]);
})
```

# 6) Proteksi Rute Berdasarkan Role

Misal: hanya `admin` boleh CRUD todos, sedangkan user biasa hanya boleh baca daftar dan profil sendiri.

`routes/api.php`

```php
Route::middleware(['auth:sanctum', 'role:admin'])
    ->apiResource('todos', TodoController::class);

Route::middleware(['auth:sanctum', 'role:admin'])
    ->post('/auth/create-user', [AdminUserController::class, 'store']);

Route::middleware(['auth:sanctum', 'role:admin,user'])
    ->get('/auth/me', [AuthController::class, 'me']);
```

> `role:admin,user` artinya rute bisa diakses oleh keduanya.

Kalau punya resource berbeda (misal `reports` hanya admin, `profile` untuk semua role) tinggal kombinasikan middleware `role` sesuai kebutuhan.

# 7) Contoh Controller Tambahan (Opsional)

Kalau ingin admin membuat user baru dengan memilih role:

```bash
php artisan make:controller Api/AdminUserController
```

`app/Http/Controllers/Api/AdminUserController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','max:100'],
            'email' => ['required','email','unique:users,email'],
            'password' => ['required', Password::min(6)],
            'role' => ['required','in:admin,user'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email'=> $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        return response()->json(['message' => 'user created', 'data' => $user], 201);
    }
}
```

# 8) Uji di Postman / Thunder Client

1. Login sebagai admin (`admin@example.test` + password).
2. **Todos**: uji Endpoint CRUD dengan header `Authorization: Bearer <token>`.
3. Login user biasa, ulangi akses:
   * GET `/api/todos` → 403 (sesuai skenario hanya admin).
   * GET `/api/auth/me` → boleh (role admin & user).
4. Jika punya endpoint admin create-user, coba buat user baru dengan role `user`.
5. Logout (`/api/auth/logout`) → token revoked → akses role kembali akan 401.

# 9) Troubleshooting

* **403 Forbidden** → cek token valid (`auth:sanctum`) & pastikan role sesuai parameter middleware.
* **Role belum terisi** → pastikan migrasi sukses & kolom `role` ada di fillable.
* **Seeder/Tinker tidak jalan** → cek namespace `Hash` (`use Illuminate\Support\Facades\Hash;`).

# 10) Ide Pengembangan Lanjut

* Buat tabel `roles` + `role_user` (many-to-many) kalau butuh multi-role.
* Tambahkan policy / gate Laravel untuk kontrol lebih granular.
* Integrasi dengan frontend (React) untuk hide menu berdasarkan role.

Selesai! Sekarang API sudah punya autentikasi + authorisasi berbasis role sederhana.
