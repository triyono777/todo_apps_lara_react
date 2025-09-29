
# Roadmap Pemula (Revisi): Laravel API → Test di Postman → Tampilkan di React
**Tujuan:** Dalam 1–2 jam kamu akan:
1) Membuat **REST API sederhana** di Laravel (CRUD `todos`),  
2) **Menguji API** itu di Postman,  
3) **Menampilkan data** dari API di aplikasi React.

> Kita memakai **MySQL + phpMyAdmin** agar gampang mengelola database via GUI.  
> Cocok untuk **Windows / macOS / Linux**.  
> **Revisi penting:** penyesuaian untuk **Laravel 11** (pemuatan `routes/api.php` di `bootstrap/app.php`).

---

## 0. Gambaran Besar (supaya paham dulu)
```
Browser (React App)
      ↓ fetch (HTTP)
Laravel API  ←→  MySQL (phpMyAdmin untuk lihat tabel)
```
- **React** ada di browser, meminta data ke **Laravel API** lewat `fetch()`.
- **Laravel API** membaca/menulis ke **MySQL** (yang bisa kamu lihat di **phpMyAdmin**).
- Kita mulai dari bawah (DB), lalu API, baru React.

---

## 1. Siapkan Alat (sekali saja)
**Wajib (semua OS):**
- **Node.js LTS** (cek dengan `node -v` & `npm -v`)
- **Postman** (uji API)
- **Git** (opsional, mempermudah nanti)

### 1.1 Database + phpMyAdmin
**Paling mudah: pakai XAMPP (ada MySQL + phpMyAdmin).**  
- **Windows**: Install **XAMPP**, buka **XAMPP Control Panel** → **Start**: *Apache* & *MySQL*. Buka phpMyAdmin: `http://localhost/phpmyadmin`.
- **macOS**: Install **XAMPP for macOS**, jalankan layanan, buka `http://localhost/phpmyadmin`.
- **Linux**:
  - Opsi A: **XAMPP for Linux**, atau
  - Opsi B (paket terpisah):
    ```bash
    sudo apt update
    sudo apt install -y php php-mbstring php-xml php-curl php-mysql mysql-server composer
    sudo service mysql start
    sudo apt install -y phpmyadmin   # opsional GUI
    ```

### 1.2 Composer (untuk Laravel)
- **Windows**: gunakan **Composer-Setup.exe**
- **macOS/Linux**: `brew install composer` (mac) atau sudah ikut paket (linux)

> **Cek cepat:** phpMyAdmin bisa dibuka • `composer -V` tampil versi • `node -v` & `npm -v` tampil versi.

---

## 2. Buat Database (phpMyAdmin, GUI)
1. Buka `http://localhost/phpmyadmin`
2. Tab **Databases** → buat database: **`pw2_laravel`** → **Create**
3. Untuk pemula, pakai user **root** tanpa password (default XAMPP)  
   > *Catatan produksi: buat user & password khusus.*

---

## 3. Buat API Laravel
Buka terminal (PowerShell/CMD di Windows; Terminal di macOS/Linux).
```bash
composer create-project laravel/laravel api-laravel
cd api-laravel
```

### 3.0 (Khusus Laravel 11) Aktifkan `routes/api.php` di `bootstrap/app.php`
> Pada **Laravel 11**, file `routes/api.php` **tidak dimuat otomatis** kecuali kamu menyetelnya di `bootstrap/app.php`.

1. Buka **`bootstrap/app.php`**.  
2. Pastikan bagian `.withRouting(...)` seperti di bawah (perhatikan baris **`api:`**):
```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',   // ← BARIS PENTING
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```
3. Simpan file. Nanti setelah kita menulis rute API, jalankan `php artisan route:list` untuk melihat daftar rute API-nya.

> **Laravel 10 atau lebih lama**: langkah ini **tidak perlu** (rute API dimuat otomatis via `RouteServiceProvider`).

### 3.1 Hubungkan ke MySQL (.env)
Edit file **`.env`** (di folder `api-laravel`):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pw2_laravel
DB_USERNAME=root
DB_PASSWORD=
```
**Kenapa?** Agar Laravel tahu cara menyambung ke DB yang tadi kamu buat.

### 3.2 Migrasi awal Laravel
```bash
php artisan migrate
```
**Apa yang barusan terjadi?** Laravel membuat tabel awal (users, dll) di DB `pw2_laravel`—cek di phpMyAdmin.

### 3.3 Buat tabel `todos`
```bash
php artisan make:model Todo -m
```
Edit `database/migrations/xxxx_create_todos_table.php`:
```php
Schema::create('todos', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->boolean('completed')->default(false);
    $table->timestamps();
});
```
Lalu:
```bash
php artisan migrate
```
**Kenapa?** Supaya ada tabel `todos` (id, title, completed, timestamps).

### 3.4 Model `Todo` (fillable)
`app/Models/Todo.php`
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Todo extends Model
{
    protected $fillable = ['title', 'completed'];
}
```

### 3.5 Route + Controller (REST)
```bash
php artisan make:controller Api/TodoController --api
```
`routes/api.php`
```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TodoController;

Route::get('/health', fn() => response()->json(['status' => 'ok']));
Route::apiResource('todos', TodoController::class);
```
`app/Http/Controllers/Api/TodoController.php`
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\Request;

class TodoController extends Controller
{
    public function index()  { return Todo::orderByDesc('id')->get(); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:100',
            'completed' => 'boolean'
        ]);
        $todo = Todo::create($data);
        return response()->json($todo, 201);
    }

    public function show(Todo $todo) { return $todo; }

    public function update(Request $request, Todo $todo)
    {
        $data = $request->validate([
            'title' => 'sometimes|string|max:100',
            'completed' => 'sometimes|boolean'
        ]);
        $todo->update($data);
        return $todo;
    }

    public function destroy(Todo $todo)
    {
        $todo->delete();
        return response()->noContent(); // 204
    }
}
```

### 3.6 (Dev) Izinkan Frontend (CORS)
`config/cors.php` (versi ringkas—tanpa cookie):
```php
<?php

return [
    'paths' => ['api/*', 'health'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['http://localhost:5173','http://127.0.0.1:5173'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 3600,
    'supports_credentials' => false,
];
```
Lalu bersihkan cache config & route:
```bash
php artisan optimize:clear
php artisan route:clear
```

### 3.7 Verifikasi daftar rute
```bash
php artisan route:list
```
Kamu harus melihat baris seperti ini (garis besar):
```
GET|HEAD  api/health
GET|HEAD  api/todos
POST      api/todos
GET|HEAD  api/todos/{todo}
PUT|PATCH api/todos/{todo}
DELETE    api/todos/{todo}
```
Jika **tidak muncul**, ulangi langkah **3.0** (Laravel 11 routing).

### 3.8 Jalankan server Laravel
```bash
php artisan serve
# http://127.0.0.1:8000/api/health  →  {"status":"ok"}
# http://127.0.0.1:8000/api/todos   →  [] (awal)
```

---

## 4. Tes API di Postman
> CORS **tidak** berlaku di Postman (hanya di browser).
1) **GET** `http://127.0.0.1:8000/api/todos` → harus `[]` saat awal.  
2) **POST** `http://127.0.0.1:8000/api/todos` (Body JSON, header `Content-Type: application/json`):
```json
{ "title": "Belajar Laravel" }
```
3) **PATCH** `http://127.0.0.1:8000/api/todos/1` Body:
```json
{ "completed": true }
```
4) **DELETE** `http://127.0.0.1:8000/api/todos/1` → **204 No Content**.

> Cek perubahan di phpMyAdmin → DB `pw2_laravel` → tabel `todos`.

---

## 5. Buat Frontend React (sederhana)
### 5.1 Buat proyek
```bash
npm create vite@latest react-client -- --template react
cd react-client
npm install
```
### 5.2 `src/App.jsx`
```jsx
import { useEffect, useState } from "react";

const API = "http://127.0.0.1:8000/api";

export default function App() {
  const [todos, setTodos] = useState([]);
  const [title, setTitle] = useState("");
  const [loading, setLoading] = useState(false);
  const [err, setErr] = useState("");

  const load = async () => {
    setLoading(true); setErr("");
    try {
      const r = await fetch(`${API}/todos`);
      if (!r.ok) throw new Error("Gagal memuat");
      setTodos(await r.json());
    } catch (e) { setErr(e.message); }
    finally { setLoading(false); }
  };

  const create = async (e) => {
    e.preventDefault();
    if (!title.trim()) return;
    try {
      const r = await fetch(`${API}/todos`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ title })
      });
      if (!r.ok) throw new Error("Gagal menambah");
      setTitle("");
      await load();
    } catch (e) { setErr(e.message); }
  };

  useEffect(() => { load(); }, []);

  return (
    <main style={{ maxWidth: 720, margin: "2rem auto", padding: 16 }}>
      <h1>Todos</h1>

      <form onSubmit={create} style={{ display: "flex", gap: 8, marginBottom: 16 }}>
        <input value={title} onChange={e=>setTitle(e.target.value)} placeholder="Add todo..." />
        <button>Add</button>
      </form>

      {loading && <p>Loading…</p>}
      {err && <p style={{ color: "crimson" }}>{err}</p>}

      <ul>
        {todos.map(t => (
          <li key={t.id}>
            {t.title} {t.completed ? "✅" : "🕘"}
          </li>
        ))}
      </ul>
    </main>
  );
}
```
### 5.3 Jalankan
```bash
npm run dev
# buka http://localhost:5173
```

---

## 6. Troubleshooting Tambahan (spesifik Laravel 11)
| Gejala | Penyebab | Solusi |
|---|---|---|
| `route:list` hanya tampil `/`, `storage/*`, `/up` | `routes/api.php` tidak dimuat | Edit `bootstrap/app.php` → tambahkan argumen `api: __DIR__.'/../routes/api.php'` di `.withRouting(...)`, lalu `php artisan route:clear && php artisan optimize:clear` |
| 404 ke `/api/todos` | Sama seperti di atas | Pastikan rute API muncul di `route:list` |
| CORS error di browser | Origin belum diizinkan | Tambah origin Vite di `config/cors.php`, `php artisan optimize:clear` |
| 500/4xx saat POST | Validasi/DB | Cek `storage/logs/laravel.log` & pengaturan `.env` |

---

**Selesai!** Materi kini **selaras Laravel 11** dan tetap bekerja di Laravel 10 ke bawah.
