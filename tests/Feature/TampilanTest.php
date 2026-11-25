<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Notifications\GaweanNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan setiap halaman pada tampilan baru dirender tanpa error untuk tiap peran,
 * dan alur baru (pilih peran, wizard freelancer, ganti password) berjalan.
 */
class TampilanTest extends TestCase
{
    use RefreshDatabase;

    private function freelancer(string $name = 'Frela Satu'): User
    {
        return User::factory()->create(['name' => $name, 'is_freelancer' => true, 'is_client' => false,
            'bio' => 'Bio freelancer', 'campus' => 'Informatika · UMRAH', 'skills' => ['Figma', 'Logo']]);
    }

    private function client(string $name = 'Klien Satu'): User
    {
        return User::factory()->create(['name' => $name, 'is_freelancer' => false, 'is_client' => true]);
    }

    private function service(User $owner, string $title = 'Desain Logo UMKM', int $price = 75000): Service
    {
        $cat = Category::firstOrCreate(['slug' => 'desain-grafis'], ['name' => 'Desain Grafis', 'icon' => 'bi-palette']);

        return Service::create(['user_id' => $owner->id, 'category_id' => $cat->id,
            'title' => $title, 'description' => "Baris satu\nBaris dua", 'price' => $price]);
    }

    private function order(Service $s, User $buyer, string $status, string $pay, array $extra = []): Order
    {
        return Order::create(array_merge(['service_id' => $s->id, 'buyer_id' => $buyer->id, 'price' => $s->price,
            'status' => $status, 'payment_status' => $pay, 'note' => 'Catatan kebutuhan'], $extra));
    }

    // ---------------------------------------------------------------- tamu

    public function test_halaman_tamu_tampil_dengan_desain_baru(): void
    {
        $f = $this->freelancer();
        $s = $this->service($f);
        $c = $this->client();
        $o = $this->order($s, $c, 'selesai', Order::PAY_DICAIRKAN);
        Review::create(['order_id' => $o->id, 'reviewer_id' => $c->id, 'freelancer_id' => $f->id, 'rating' => 5, 'comment' => 'Mantap sekali']);

        $home = $this->get(route('home'))->assertOk();
        $home->assertSee('css/gawean.css', false)->assertSee('Butuh bantuan? Cari mahasiswa yang jago')
            ->assertSee('Desain Logo UMKM')->assertSee('Masuk')->assertSee('Daftar')->assertSee('Cara kerja Gawean');
        // baris navigasi teks lama ("Tentang Kami", "Cari Jasa") tidak boleh ada
        $home->assertDontSee('Tentang Kami')->assertDontSee('Cari Jasa');

        $this->get(route('home', ['q' => 'logo']))->assertOk()->assertSee('1 hasil')->assertSee('Desain Logo UMKM');
        $this->get(route('home', ['q' => 'tidak-ada-xyz']))->assertOk()->assertSee('Belum ada jasa yang cocok');
        $this->get(route('home', ['category' => $s->category_id, 'sort' => 'termurah', 'max_price' => 100000]))->assertOk();
        $this->get(route('home', ['category' => $s->category_id, 'sort' => 'termahal']))->assertOk();

        $this->get(route('services.show', $s))->assertOk()->assertSee('Desain Logo UMKM')->assertSee('Mantap sekali')->assertSee('Masuk untuk memesan');
        $this->get(route('freelancers.show', $f))->assertOk()->assertSee('Frela Satu')->assertSee('Figma');
        $this->get(route('clients.show', $c))->assertOk()->assertSee('Klien Satu');
        $this->get(route('leaderboard'))->assertOk()->assertSee('Frela Satu');
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke Gawean');
        $this->get(route('register'))->assertOk()->assertSee('Buat akun Gawean');
        $this->get(route('seller.create'))->assertRedirect(route('register'));
        $this->get(route('admin.home'))->assertOk();
    }

    public function test_pagination_tampil_saat_jasa_lebih_dari_12(): void
    {
        $f = $this->freelancer();
        for ($i = 1; $i <= 14; $i++) {
            $this->service($f, 'Jasa nomor '.$i);
        }
        $this->get(route('home'))->assertOk()->assertSee('class="pager"', false)->assertSee('page=2', false);
        $this->get(route('home', ['page' => 2]))->assertOk();
    }

    // ---------------------------------------------------------------- pendaftaran & peran

    public function test_daftar_tanpa_peran_lalu_pilih_peran_dan_wizard_freelancer(): void
    {
        $this->post(route('register'), ['name' => 'Anak Baru', 'email' => 'baru@gawean.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('onboarding.role'));

        $user = User::where('email', 'baru@gawean.test')->firstOrFail();
        $this->assertFalse((bool) $user->is_client);
        $this->assertFalse((bool) $user->is_freelancer);

        $this->actingAs($user)->get(route('onboarding.role'))->assertOk()->assertSee('apa tujuanmu di Gawean');
        // banner "pilih peran" tampil untuk pengguna tanpa peran
        $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('Kamu belum memilih peran');

        // wajib memilih minimal satu
        $this->actingAs($user)->post(route('onboarding.storeRole'), [])->assertSessionHasErrors('roles');

        // pilih keduanya -> freelancer baru diarahkan ke wizard
        $this->actingAs($user)->post(route('onboarding.storeRole'), ['roles' => ['client', 'freelancer']])
            ->assertRedirect(route('seller.create'));
        $user->refresh();
        $this->assertTrue((bool) $user->is_client);
        $this->assertTrue((bool) $user->is_freelancer);

        $this->actingAs($user)->get(route('seller.create'))->assertOk()->assertSee('Buat profil freelancermu');
    }

    public function test_registrasi_dengan_peran_tetap_langsung_ke_beranda(): void
    {
        $this->post(route('register'), ['name' => 'Lama', 'email' => 'lama@gawean.test', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'roles' => ['client']])->assertRedirect(route('home'));
        $this->assertTrue((bool) User::where('email', 'lama@gawean.test')->first()->is_client);
    }

    public function test_pilih_peran_hanya_menambah_tidak_mencopot(): void
    {
        $f = $this->freelancer();
        $this->actingAs($f)->post(route('onboarding.storeRole'), ['roles' => ['client']])->assertRedirect(route('home'));
        $f->refresh();
        $this->assertTrue((bool) $f->is_freelancer, 'peran freelancer tidak boleh hilang');
        $this->assertTrue((bool) $f->is_client);
    }

    public function test_wizard_jadi_freelancer_menyimpan_profil_dan_validasi_keahlian(): void
    {
        $u = $this->client();

        $this->actingAs($u)->post(route('seller.store'), ['name' => 'Klien Satu', 'bio' => 'x',
            'skills' => implode(',', range(1, 9))])->assertSessionHasErrors('skills');
        $this->assertFalse((bool) $u->fresh()->is_freelancer);

        $this->actingAs($u)->post(route('seller.store'), ['name' => 'Klien Baru', 'bio' => 'Saya desainer',
            'jurusan' => 'DKV', 'kampus' => 'ITB', 'skills' => 'Figma, Logo'])->assertRedirect(route('services.create'));
        $u->refresh();
        $this->assertTrue((bool) $u->is_freelancer);
        $this->assertSame('Klien Baru', $u->name);
        $this->assertSame('DKV · ITB', $u->campus);
        $this->assertSame(['Figma', 'Logo'], $u->skills);
    }

    // ---------------------------------------------------------------- pengaturan akun

    public function test_pengaturan_akun_ganti_password(): void
    {
        $u = User::factory()->create(['password' => 'lama12345', 'is_client' => true]);

        $this->actingAs($u)->get(route('account.edit'))->assertOk()->assertSee('Pengaturan akun')->assertSee('Keamanan akun');

        $this->actingAs($u)->put(route('account.password'), ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put(route('account.password'), ['current_password' => 'lama12345', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $this->actingAs($u)->put(route('account.password'), ['current_password' => 'lama12345', 'password' => 'lama12345', 'password_confirmation' => 'lama12345'])
            ->assertSessionHasErrors('password');

        $this->actingAs($u)->put(route('account.password'), ['current_password' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertRedirect(route('account.edit'))->assertSessionHas('success');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('baru12345', $u->fresh()->password));
    }

    // ---------------------------------------------------------------- client

    public function test_halaman_client_semua_status_pesanan(): void
    {
        $f = $this->freelancer();
        $s = $this->service($f);
        $c = $this->client();
        $this->order($s, $c, 'menunggu', Order::PAY_BELUM_BAYAR);
        $this->order($s, $c, 'menunggu', Order::PAY_MENUNGGU_VERIFIKASI);
        $this->order($s, $c, 'menunggu', Order::PAY_DITOLAK_VERIFIKASI, ['verification_note' => 'Nominal tidak sesuai']);
        $this->order($s, $c, 'diterima', Order::PAY_HELD);
        $this->order($s, $c, 'selesai', Order::PAY_DICAIRKAN);
        $this->order($s, $c, 'ditolak', Order::PAY_REFUNDED);
        $paid = $this->order($s, $c, 'selesai', Order::PAY_DICAIRKAN);
        Review::create(['order_id' => $paid->id, 'reviewer_id' => $c->id, 'freelancer_id' => $f->id, 'rating' => 4, 'comment' => 'Bagus']);

        $this->actingAs($c)->get(route('home'))->assertOk()->assertSee('Selamat datang, Klien')->assertSee('Profil kamu')->assertSee('Jelajahi jasa');
        $this->actingAs($c)->get(route('orders.mine'))->assertOk()
            ->assertSee('Bayar sekarang')->assertSee('Upload ulang bukti')->assertSee('Nominal tidak sesuai')
            ->assertSee('Dana ditahan')->assertSee('Beri Ulasan')->assertSee('Ulasanmu');
        $this->actingAs($c)->get(route('services.show', $s))->assertOk()->assertSee('Pesan jasa')->assertSee('Chat freelancer');

        $pending = $this->order($s, $c, 'menunggu', Order::PAY_BELUM_BAYAR);
        $this->actingAs($c)->get(route('orders.pay', $pending))->assertOk()->assertSee('Selesaikan pembayaran')->assertSee('Unggah bukti transfer')
            ->assertSee('Tujuan pembayaran')->assertSee('1234567890')->assertSee('images/qris.png')->assertSee('081234567890');
        $waiting = $this->order($s, $c, 'menunggu', Order::PAY_MENUNGGU_VERIFIKASI);
        $this->actingAs($c)->get(route('orders.pay', $waiting))->assertOk()->assertSee('Menunggu verifikasi admin');
    }

    public function test_chat_dan_notifikasi_tampil(): void
    {
        $f = $this->freelancer();
        $c = $this->client();
        $conv = Conversation::between($c, $f);
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $f->id, 'body' => 'Halo, ada yang bisa dibantu?']);

        $this->actingAs($c)->get(route('chat.index'))->assertOk()->assertSee('Frela Satu')->assertSee('Halo, ada yang bisa dibantu?');
        $this->actingAs($c)->get(route('chat.show', $conv))->assertOk()->assertSee('id="chatBody"', false)->assertSee("'msg '", false);
        $this->actingAs($f)->get(route('chat.show', $conv))->assertOk();

        $this->actingAs($c)->get(route('notifications.index'))->assertOk()->assertSee('Belum ada notifikasi');
        $c->notify(new GaweanNotification('Pembayaran diverifikasi', 'Dana ditahan.', '/pesanan', 'bi-shield-check'));
        $this->actingAs($c)->get(route('notifications.index'))->assertOk()->assertSee('Pembayaran diverifikasi')->assertSee('Tandai semua dibaca')->assertSee('bi-shield-check', false);
        $this->actingAs($c)->getJson(route('badges'))->assertOk()->assertJsonStructure(['messages', 'notifications']);
    }

    public function test_profil_dan_ubah_profil(): void
    {
        $f = $this->freelancer();
        $this->actingAs($f)->get(route('profile.edit'))->assertOk()->assertSee('Ubah profil')->assertSee('Keahlian')->assertSee('Kelengkapan profil');
        $this->actingAs($f)->put(route('profile.update'), ['name' => 'Frela Dua', 'bio' => 'Baru', 'skills' => 'A, B'])->assertRedirect();
        $this->assertSame('Frela Dua', $f->fresh()->name);
    }

    // ---------------------------------------------------------------- freelancer

    public function test_halaman_freelancer(): void
    {
        $f = $this->freelancer();
        $s = $this->service($f);
        $c = $this->client();
        $this->order($s, $c, 'menunggu', Order::PAY_HELD);
        $this->order($s, $c, 'diterima', Order::PAY_HELD);
        $this->order($s, $c, 'menunggu', Order::PAY_BELUM_BAYAR);
        $this->order($s, $c, 'menunggu', Order::PAY_MENUNGGU_VERIFIKASI);
        $this->order($s, $c, 'menunggu', Order::PAY_DITOLAK_VERIFIKASI);

        $this->actingAs($f)->get(route('home'))->assertOk()->assertSee('Selamat datang, Frela')->assertSee('Tambah jasa');
        $this->actingAs($f)->get(route('services.mine'))->assertOk()->assertSee('Desain Logo UMKM');
        $this->actingAs($f)->get(route('services.create'))->assertOk()->assertSee('Tambah jasa');
        $this->actingAs($f)->get(route('services.edit', $s))->assertOk()->assertSee('Ubah jasa');
        $this->actingAs($f)->get(route('services.show', $s))->assertOk()->assertSee('Ubah jasa');
        $this->actingAs($f)->get(route('orders.incoming'))->assertOk()
            ->assertSee('Terima')->assertSee('Kirim hasil')->assertSee('Menunggu admin memverifikasi')
            ->assertSee('Menunggu pembeli menyelesaikan pembayaran');
        $this->actingAs($f)->get(route('freelancers.show', $f))->assertOk()->assertSee('Ubah profil');
    }

    public function test_jasa_dapat_dibuat_dan_diubah_lewat_form_baru(): void
    {
        $f = $this->freelancer();
        $cat = Category::create(['name' => 'Video', 'slug' => 'video', 'icon' => 'bi-camera-video']);

        $this->actingAs($f)->post(route('services.store'), ['title' => 'Edit video reels', 'category_id' => $cat->id,
            'price' => 90000, 'description' => 'Deskripsi lengkap'])->assertRedirect();
        $s = Service::where('title', 'Edit video reels')->firstOrFail();
        $this->get(route('services.show', $s))->assertOk()->assertSee('Edit video reels');
        $this->actingAs($f)->put(route('services.update', $s), ['title' => 'Edit video reels v2', 'category_id' => $cat->id,
            'price' => 95000, 'description' => 'Deskripsi lengkap'])->assertRedirect();
        $this->assertSame('Edit video reels v2', $s->fresh()->title);
    }

    // ---------------------------------------------------------------- admin

    public function test_panel_admin_semua_halaman(): void
    {
        $admin = Admin::create(['name' => 'A', 'email' => 'a@gawean.test', 'password' => 'rahasia123']);
        $f = $this->freelancer();
        $s = $this->service($f);
        $c = $this->client();
        $this->order($s, $c, 'menunggu', Order::PAY_MENUNGGU_VERIFIKASI, ['payment_method' => 'transfer_bca', 'payment_proof' => 'proofs/x.jpg']);
        $this->order($s, $c, 'menunggu', Order::PAY_BELUM_BAYAR);
        $this->order($s, $c, 'diterima', Order::PAY_HELD);
        $this->order($s, $c, 'selesai', Order::PAY_DICAIRKAN);
        $this->order($s, $c, 'ditolak', Order::PAY_REFUNDED);
        $cat = $s->category;

        $a = fn (string $route, array $params = []) => $this->actingAs($admin, 'admin')->get(route($route, $params))->assertOk();
        $a('admin.dashboard')->assertSee('Pesanan terbaru')->assertSee('Verifikasi pembayaran');
        $a('admin.payments')->assertSee('Verifikasi &amp; tahan dana', false)->assertSee('Rp 75.000');
        $a('admin.orders')->assertSee('Semua pesanan')->assertSee('Desain Logo UMKM');
        $a('admin.users')->assertSee('Frela Satu');
        $a('admin.services')->assertSee('Desain Logo UMKM');
        $a('admin.categories.index')->assertSee('Desain Grafis');
        $a('admin.categories.edit', [$cat])->assertSee('Ubah kategori');
    }
}
