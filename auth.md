**Laravel API – Authentication (Sanctum)**

Targetnya: bisa **register → login → pakai token Bearer** untuk akses CRUD `todos`, lalu **logout**. 

# 1) Pasang Sanctum

```bash
cd api-laravel
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider" 
php artisan migrate
```

# 2) Aktifkan token di Model User

`app/Models/User.php`

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;   // ← penting

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name','email','password'];
    protected $hidden = ['password','remember_token'];
}
```

# 3) Controller Auth (register, login, me, logout)

```bash
php artisan make:controller Api/AuthController
```

`app/Http/Controllers/Api/AuthController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => ['required','string','max:100'],
            'email' => ['required','email','max:150','unique:users,email'],
            'password' => ['required','confirmed', Password::min(6)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email'=> $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return response()->json(['message'=>'registered','data'=>$user], 201);
    }

    public function login(Request $r)
    {
        $cred = $r->validate([
            'email' => ['required','email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $cred['email'])->first();
        if (!$user || !Hash::check($cred['password'], $user->password)) {
            return response()->json(['message'=>'invalid credentials'], 401);
        }

        // Personal access token
        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'ok',
            'data' => [
                'token' => $token,
                'user'  => $user,
            ]
        ]);
    }

    public function me(Request $r)
    {
        return response()->json(['data' => $r->user()]);
    }

    public function logout(Request $r)
    {
        // hapus token yang dipakai saat ini
        $r->user()->currentAccessToken()->delete();
        return response()->json(['message'=>'logged out']);
    }
}
```

# 4) Rute Auth + Proteksi Todos

Pastikan **Laravel 11** sudah memuat `routes/api.php` di `bootstrap/app.php` (sudah ada di materi sebelumnya). Lalu:

`routes/api.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TodoController;
use App\Http\Controllers\Api\AuthController;

Route::get('/health', fn() => response()->json(['status'=>'ok']));

// AUTH (public)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// AUTH (butuh token)
Route::middleware('auth:sanctum')->prefix('auth')->group(function () {
    Route::get('/me',     [AuthController::class, 'me']);
    Route::post('/logout',[AuthController::class, 'logout']);
});

// TODOS (Wajib token)
Route::middleware('auth:sanctum')->apiResource('todos', TodoController::class);
```

Cek rute:

```bash
php artisan route:list
```

# 5) CORS (kalau nanti dipakai React)

Untuk Postman tidak butuh CORS. (Kalau pakai React, izinkan origin Vite di `config/cors.php` seperti materi sebelumnya, lalu `php artisan optimize:clear`.)

# 6) Uji di Postman/ Thunder Client (alur langkah)
base_url = `http://127.0.0.1:8000`


1. **Health (public)**

   * GET `{{base_url}}/api/health` → `{"status":"ok"}`
2. **Register**

   * POST `{{base_url}}/api/auth/register`
   * Body (JSON):

     ```json
     {
       "name": "Demo User",
       "email": "demo@example.test",
       "password": "password",
       "password_confirmation": "password"
     }
     ```
   * Respon `201 Created`.
3. **Login** → **ambil token**

   * POST `{{base_url}}/api/auth/login`
   * Body (JSON):

     ```json
     {"email":"demo@example.test","password":"password"}
     ```
   * Salin nilai `data.token` (Bearer).
4. **Me (cek siapa yang login)**

   * GET `{{base_url}}/api/auth/me`
   * Header: `Authorization: Bearer <token>`
5. **CRUD Todos (semua pakai token)**

   * GET `{{base_url}}/api/todos`
   * POST `{{base_url}}/api/todos` Body:

     ```json
     {"title":"Belajar Sanctum"}
     ```
   * PATCH `{{base_url}}/api/todos/1` Body:

     ```json
     {"completed": true}
     ```
   * DELETE `{{base_url}}/api/todos/1`
6. **Logout**

   * POST `{{base_url}}/api/auth/logout` (pakai header Bearer)



# 8) Bonus: Seed 1 user (opsional)

```bash
php artisan tinker
```

```php
use App\Models\User; use Illuminate\Support\Facades\Hash;
User::create([
  'name'=>'Admin Demo',
  'email'=>'admin@example.test',
  'password'=>Hash::make('password')
]);
```

# 9) Troubleshooting ringkas

* **401 Unauthorized** saat akses `/api/todos` → pastikan header **Authorization: Bearer <token>** ada dan token masih aktif.
* **Token lama** setelah login ulang → di Environment, cek variabel `token`. Jalankan **Login** lagi supaya `Tests` meng-update token.
* **route:list** tidak tampil rute API → di Laravel 11, pastikan `bootstrap/app.php` memuat `api: __DIR__.'/../routes/api.php'`, lalu:

  ```bash
  php artisan route:clear && php artisan optimize:clear
  ```
