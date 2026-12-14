{{-- Akun yang sedang dipakai halaman ini, supaya tab lain bisa memberi tahu bila akun di browser berganti. --}}
<meta name="auth-user" content="{{ auth()->id() ?? 'guest' }}" data-name="{{ auth()->user()?->name }}">
