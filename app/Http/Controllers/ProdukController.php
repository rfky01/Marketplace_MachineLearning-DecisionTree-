<?php

namespace App\Http\Controllers;

use App\Models\Produk; 
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;

class ProdukController extends Controller
{
    /**
     * @OA\Post(
     * path="/api/produk",
     * tags={"Produk"},
     * summary="Upload Produk Baru (Hanya Seller)",
     * security={{"bearerAuth":{}}}, 
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * required={"nama_barang", "harga_barang", "stok_barang", "kategori_cadangan", "deskripsi", "foto_barang[]"},
     * @OA\Property(property="nama_barang", type="string", example="Laptop Asus"),
     * @OA\Property(property="harga_barang", type="integer", example=5000000),
     * @OA\Property(property="stok_barang", type="integer", example=10),
     * @OA\Property(property="kategori_cadangan", type="string", example="kerajinan"),
     * @OA\Property(property="deskripsi", type="string", example="Produk akan diklasifikasikan otomatis oleh Decision Tree"),
     * @OA\Property(
     * property="foto_barang[]",
     * type="array",
     * @OA\Items(type="string", format="binary")
     * )
     * )
     * )
     * ),
     * @OA\Response(response=201, description="Produk Berhasil Dibuat"),
     * @OA\Response(response=403, description="Forbidden (Bukan Seller)"),
     * @OA\Response(response=422, description="Error Validasi")
     * )
     */
    
    // 1. MENAMPILKAN SEMUA PRODUK (Public)
    public function index(Request $request)
    {
        $query = Produk::query(); 

        // Filter Kategori
        if ($request->has('category') && $request->category != '') {
            $query->where('kategori', $request->category);
        }
        // Search Nama
        if ($request->has('search') && $request->search != '') {
            $query->where('nama_barang', 'like', '%' . $request->search . '%');
        }

        $products = $query->with(['user', 'ulasan'])
                          ->latest()
                          ->paginate(12); 

        return response()->json([
            'success' => true,
            'message' => 'Daftar Data Produk',
            'data'    => $products
        ]);
    }

    // 2. MENAMPILKAN DETAIL 1 PRODUK
    public function show($id)
    {
        // Cek apakah $id berisi angka (ID asli) atau teks (Slug)        
        $query = Produk::with(['user', 'ulasan']);

        if (is_numeric($id)) {
            // Jika angka, cari berdasarkan ID
            $produk = $query->find($id);
        } else {
            // Jika teks, cari berdasarkan SLUG
            $produk = $query->where('slug', $id)->first();
        }

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $produk
        ]);
    }

    private function normalizeCategory(?string $category): ?string
    {
        $category = strtolower(trim((string) $category));

        return $category !== '' ? $category : null;
    }

    private function resolveKategoriProduk(Request $request, ?string $defaultFallback = null): array
    {
        $kategoriValid = config('product_categories');
        $kategoriCadangan = $this->normalizeCategory($request->input('kategori_cadangan', $defaultFallback));

        if (!$kategoriCadangan || !in_array($kategoriCadangan, $kategoriValid, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'kategori_cadangan' => 'Kategori cadangan wajib dipilih.',
            ]);
        }

        $result = [
            'kategori' => $kategoriCadangan,
            'kategori_cadangan' => $kategoriCadangan,
            'kategori_prediksi' => null,
            'sumber' => 'kategori_cadangan',
            'used_fallback' => true,
            'fallback_reason' => 'Kategori cadangan dipakai sebagai pengaman.',
            'ml_response' => null,
            'ml_error' => null,
        ];

        try {
            $mlResponse = Http::timeout(15)->post(config('services.ml_api.url'), [
                'nama_produk' => $request->nama_barang,
                'deskripsi_produk' => $request->deskripsi,
            ]);

            if (!$mlResponse->successful()) {
                $result['fallback_reason'] = 'Python API Decision Tree belum memberi respons sukses.';
                $result['ml_error'] = $mlResponse->body();

                return $result;
            }

            $mlJson = $mlResponse->json();
            if (!is_array($mlJson)) {
                $result['fallback_reason'] = 'Respons Python API Decision Tree tidak valid.';
                $result['ml_error'] = $mlResponse->body();

                return $result;
            }

            $kategoriPrediksi = $this->normalizeCategory($mlJson['kategori'] ?? null);

            $result['ml_response'] = $mlJson;
            $result['kategori_prediksi'] = $kategoriPrediksi;

            if (!$kategoriPrediksi || !in_array($kategoriPrediksi, $kategoriValid, true)) {
                $result['fallback_reason'] = 'Kategori hasil prediksi tidak valid.';

                return $result;
            }

            $butuhKategoriCadangan = (bool) ($mlJson['butuh_kategori_cadangan'] ?? false);

            if ($butuhKategoriCadangan) {
                $result['sumber'] = 'kategori_cadangan_model_lemah';
                $result['fallback_reason'] = $mlJson['alasan_kategori_cadangan'] ?? 'Model kurang yakin terhadap kategori produk.';

                return $result;
            }

            $result['kategori'] = $kategoriPrediksi;
            $result['sumber'] = $mlJson['sumber_prediksi'] ?? 'decision_tree';
            $result['used_fallback'] = false;
            $result['fallback_reason'] = null;

            return $result;
        } catch (\Throwable $e) {
            $result['fallback_reason'] = 'Laravel gagal terhubung ke Python API Decision Tree.';
            $result['ml_error'] = $e->getMessage();

            return $result;
        }
    }

    // 3. UPLOAD BARANG BARU (Khusus Penjual)
    public function store(Request $request)
    {
        // Validasi input produk
        // Kategori cadangan dipilih user, lalu kategori final tetap diusahakan dari model Decision Tree.
        $validator = Validator::make($request->all(), [
            'nama_barang'   => 'required|string',
            'harga_barang'  => 'required|numeric',
            'stok_barang'   => 'required|integer',
            'kategori_cadangan' => 'required|string|in:' . implode(',', config('product_categories')),
            'deskripsi'     => 'required|string',
            'foto_barang'   => 'required',
            'foto_barang.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $categoryInfo = $this->resolveKategoriProduk($request);
        $kategoriPrediksi = $categoryInfo['kategori'];

        // Upload foto produk
        $fotoPaths = [];
        if ($request->hasFile('foto_barang')) {
            foreach ($request->file('foto_barang') as $file) {
                $fotoPaths[] = $file->store('produk_images', 'public');
            }
        }

        // Membuat slug produk
        $slugRaw = Str::slug($request->nama_barang);
        $slug = $slugRaw . '-' . Str::random(5);

        // Simpan produk ke database dengan kategori hasil prediksi otomatis
        $produk = Produk::create([
            'user_id'       => $request->user()->id,
            'nama_barang'   => $request->nama_barang,
            'harga_barang'  => $request->harga_barang,
            'stok_barang'   => $request->stok_barang,
            'kategori'      => $kategoriPrediksi,
            'deskripsi'     => $request->deskripsi,
            'foto_barang'   => $fotoPaths,
            'slug'          => $slug,
        ]);

        return response()->json([
            'success' => true,
            'message' => $categoryInfo['used_fallback']
                ? 'Barang berhasil diposting dengan kategori cadangan.'
                : 'Barang berhasil diposting dengan kategori otomatis!',
            'kategori_otomatis' => $kategoriPrediksi,
            'kategori_prediksi_model' => $categoryInfo['kategori_prediksi'],
            'kategori_cadangan' => $categoryInfo['kategori_cadangan'],
            'sumber_kategori' => $categoryInfo['sumber'],
            'menggunakan_kategori_cadangan' => $categoryInfo['used_fallback'],
            'alasan_kategori_cadangan' => $categoryInfo['fallback_reason'],
            'hasil_klasifikasi' => $categoryInfo['ml_response'],
            'data' => $produk
        ], 201);
    }

    // 4. AMBIL PRODUK MILIK USER SENDIRI
    public function userIndex(Request $request)
    {
        $user = $request->user();

        $products = Produk::where('user_id', $user->id)
                    ->with(['updater', 'overrideCreationLog.actor']) 
                    ->latest()
                    ->get();

        return response()->json([
            'success' => true,
            'data'    => $products
        ]);
    }

    // 5. UPDATE PRODUK (Edit)
    public function update(Request $request, $id)
    {
        $produk = Produk::find($id);

        if (!$produk) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        if ((int) $request->user()->id !== (int) $produk->user_id) {
            return response()->json(['message' => 'Anda dilarang mengedit barang orang lain'], 403);
        }

        // Validasi update produk
        // Kategori cadangan opsional saat edit; jika kosong, kategori lama dipakai sebagai fallback.
        $validator = Validator::make($request->all(), [
            'nama_barang'   => 'required|string',
            'harga_barang'  => 'required|numeric',
            'stok_barang'   => 'required|integer',
            'kategori_cadangan' => 'nullable|string|in:' . implode(',', config('product_categories')),
            'deskripsi'     => 'required|string',
            'foto_barang'   => 'nullable',
            'foto_barang.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $categoryInfo = $this->resolveKategoriProduk($request, $produk->kategori);
        $kategoriPrediksi = $categoryInfo['kategori'];

        // Data yang akan diupdate
        $dataToUpdate = [
            'nama_barang'  => $request->nama_barang,
            'harga_barang' => $request->harga_barang,
            'stok_barang'  => $request->stok_barang,
            'kategori'     => $kategoriPrediksi,
            'deskripsi'    => $request->deskripsi,
            'updated_by'   => $request->user()->id
        ];

        // Jika user upload foto baru, hapus foto lama lalu simpan foto baru
        if ($request->hasFile('foto_barang')) {
            if ($produk->foto_barang && is_array($produk->foto_barang)) {
                foreach ($produk->foto_barang as $oldPhoto) {
                    if (Storage::disk('public')->exists($oldPhoto)) {
                        Storage::disk('public')->delete($oldPhoto);
                    }
                }
            }

            $newFotoPaths = [];

            foreach ($request->file('foto_barang') as $file) {
                $newFotoPaths[] = $file->store('produk_images', 'public');
            }

            $dataToUpdate['foto_barang'] = $newFotoPaths;
        }

        $produk->update($dataToUpdate);

        return response()->json([
            'success' => true,
            'message' => $categoryInfo['used_fallback']
                ? 'Produk berhasil diperbarui dengan kategori cadangan.'
                : 'Produk berhasil diperbarui dengan kategori otomatis.',
            'kategori_otomatis' => $kategoriPrediksi,
            'kategori_prediksi_model' => $categoryInfo['kategori_prediksi'],
            'kategori_cadangan' => $categoryInfo['kategori_cadangan'],
            'sumber_kategori' => $categoryInfo['sumber'],
            'menggunakan_kategori_cadangan' => $categoryInfo['used_fallback'],
            'alasan_kategori_cadangan' => $categoryInfo['fallback_reason'],
            'hasil_klasifikasi' => $categoryInfo['ml_response'],
            'data' => $produk
        ]);
    }

    // 6. HAPUS BARANG
    public function destroy(Request $request, $id)
    {
        $produk = Produk::find($id);

        if (!$produk) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        if ((int) $request->user()->id !== (int) $produk->user_id) {
            return response()->json(['message' => 'Anda dilarang menghapus barang orang lain'], 403);
        }

        // Cek Pesanan Aktif
        $pesananAktif = \App\Models\DetailPesanan::where('produk_id', $produk->id)
            ->whereHas('pesanan', function($query) {
                $query->whereIn('status', ['pending', 'accepted', 'dikirim']);
            })
            ->exists();

        if ($pesananAktif) {
            return response()->json([
                'message' => 'Gagal: Produk sedang dalam proses transaksi.'
            ], 400);
        }

        $produk->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus'
        ]);
    }
}
