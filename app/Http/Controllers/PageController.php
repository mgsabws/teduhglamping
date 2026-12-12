<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\Image;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\Visitor;
use App\Models\Voucher;
use App\Services\AulaPackageService;
use App\Services\GlampingPackageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Halaman produk publik — tujuan QR label produk UMKM/suvenir
     * (dipindai kamera HP): foto, harga, ketersediaan, dan CTA beli via
     * WhatsApp. Data disiapkan di sini; view tidak query sendiri.
     */
    public function product(Product $product): View
    {
        $product->loadMissing('images');

        $labels = [
            'tiket_masuk' => 'Tiket Masuk',
            'makanan' => 'Makanan',
            'minuman' => 'Minuman',
            'souvenir' => 'Suvenir',
            'baju_merchandise' => 'Baju / Merchandise',
            'produk_umkm' => 'Produk UMKM',
        ];

        return view('public.product', [
            'product' => $product,
            'categoryLabel' => $labels[$product->category] ?? 'Produk',
        ]);
    }

    /**
     * Homepage publik — semua data agregat disiapkan di sini,
     * view tidak boleh melakukan query sendiri.
     */
    public function home(): View
    {
        // with('images') — kartu menu homepage menampilkan foto produk;
        // eager load agar 45+ produk tidak N+1 query gambar.
        $menuCategories = [
            'makanan' => Product::query()->where('category', 'makanan')->orderBy('name')->with('images')->get(),
            'minuman' => Product::query()->where('category', 'minuman')->orderBy('name')->with('images')->get(),
            'souvenir' => Product::query()->where('category', 'souvenir')->orderBy('name')->with('images')->get(),
            'produk_umkm' => Product::query()->where('category', 'produk_umkm')->orderBy('name')->with('images')->get(),
        ];

        $galleryImages = Image::query()
            ->where('imageable_type', 'App\Models\Unit')
            ->with('imageable')
            ->take(6)
            ->get();

        // Testimoni publik: ulasan tamu berteks yang tidak disembunyikan admin.
        $featuredReviews = Review::query()
            ->where('is_public', true)
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->with('reservation.visitor')
            ->latest('created_at')
            ->take(6)
            ->get();

        // Foto hero: foto brand owner (public/images/hero-teduh.jpeg —
        // cottage A-frame di hutan Teduh); fallback galeri unit glamping
        // (self-hosted — tanpa hotlink eksternal); null → gradient emerald.
        $heroImage = Unit::query()
            ->where('type', 'glamping')
            ->with('images')
            ->whereHas('images')
            ->first()?->images->first();

        $brandHero = 'images/hero-teduh.jpeg';
        $hasBrandHero = is_file(public_path($brandHero));

        // Teaser CMS: artikel terbaru di BERANDA PALING ATAS — maksimal 5
        // (1 featured + 4 grid); sisanya ("artikel lain") di bawah sebagai
        // daftar ringkas. Hanya yang tayang (jadwal depan belum tampil).
        $latestArticles = Article::query()
            ->live()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $olderArticles = Article::query()
            ->live()
            ->whereNotIn('id', $latestArticles->pluck('id'))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $socialEmbeds = Setting::socialEmbeds();

        $promoVoucher = $this->activePromoVoucher();

        return view('home', [
            'unitCount' => Unit::query()->count(),
            'packageCount' => count(GlampingPackageService::all()) + count(AulaPackageService::all()),
            'reservationCount' => Reservation::query()->count(),
            'visitorCount' => Visitor::query()->count(),
            'productCount' => Product::query()->count(),
            'menuCategories' => $menuCategories,
            'galleryImages' => $galleryImages,
            'featuredReviews' => $featuredReviews,
            'heroImageUrl' => $hasBrandHero ? asset($brandHero) : $heroImage?->url(),
            'heroImageSmUrl' => $hasBrandHero ? asset('images/hero-teduh-sm.jpeg') : null,
            'socialLinks' => Setting::socialLinks(),
            'socialEmbeds' => $socialEmbeds,
            'socialTiktokEmbedId' => Setting::tiktokEmbedId($socialEmbeds['tiktok']),
            'promoVoucher' => $promoVoucher,
            'openingHours' => Setting::openingHours(),
            'latestArticles' => $latestArticles,
            'olderArticles' => $olderArticles,
            'galleryStrip' => GalleryItem::query()
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->limit(6)
                ->get(),
        ]);
    }

    public function checkout(Request $request): View
    {
        return view('public.checkout', [
            'orderCode' => $request->input('order_code'),
            'promoVoucher' => $this->activePromoVoucher(),
        ]);
    }

    /**
     * Satu aturan voucher yang layak dipromosikan: aktif, berlaku hari ini
     * (WIB), dan kuota masih ada. Dipakai beranda & checkout agar konsisten.
     */
    private function activePromoVoucher(): ?Voucher
    {
        $todayJakarta = now('Asia/Jakarta');

        return Voucher::query()
            ->where('is_active', true)
            ->orderBy('ends_at')
            ->get()
            ->first(fn (Voucher $voucher): bool => $voucher->isValidForDate($todayJakarta) && $voucher->hasQuota());
    }

    public function payment(string $orderCode): RedirectResponse
    {
        return redirect('/checkout?order_code='.urlencode($orderCode));
    }

    public function posFood(): View
    {
        return view('pos.index', ['foodOnly' => true]);
    }
}
