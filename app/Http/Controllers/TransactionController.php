<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\User;
use App\Models\Restock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['user', 'supplier']);

        // 1. FILTER 
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function($subQ) use ($search) {
                      $subQ->where('name', 'like', "%{$search}%");
                  })
                  ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        // 2. SORTING
        $sort = $request->get('sort', 'created_at');
        $direction = $request->get('direction', 'desc');

        $allowedSorts = ['date', 'reference_number', 'created_at'];
        $allowedDirections = ['asc', 'desc'];

        if (in_array($sort, $allowedSorts) && in_array($direction, $allowedDirections)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->latest();
        }

        $transactions = $query->paginate(10)->appends($request->all());

        return view('transactions.index', compact('transactions'));
    }

    /**
     * Menampilkan form buat transaksi baru.
     */
    public function create(Request $request)
    {
        $products = Product::all();
        $suppliers = User::where('role', 'supplier')->get();

        $restock = null;
        if ($request->filled('restock_id')) {
            $restock = Restock::with('products')
                ->where('status', 'received')
                ->doesntHave('transaction')
                ->find($request->restock_id);
        }

        return view('transactions.create', compact('products', 'suppliers', 'restock'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:incoming,outgoing',
            'date' => 'required|date',
            'supplier_id' => 'required_if:type,incoming|nullable|exists:users,id',
            'customer_name' => 'required_if:type,outgoing|nullable|string|max:255',
            'notes' => 'nullable|string',
            'restock_id' => 'nullable|exists:restocks,id',
            
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            if (!empty($validated['restock_id'])) {
                if ($validated['type'] !== 'incoming') {
                    throw new \Exception('Transaksi dari Restock Order harus bertipe Barang Masuk (incoming).');
                }

                $restock = Restock::where('id', $validated['restock_id'])->lockForUpdate()->first();
                if (!$restock || $restock->status !== 'received') {
                    throw new \Exception('Restock Order belum berstatus diterima (received).');
                }
                if ($restock->transaction()->exists()) {
                    throw new \Exception('Restock Order ini sudah diproses menjadi transaksi.');
                }
            }

            $today = date('Ymd');
            $prefix = 'TRX-' . $today . '-';
            $lastTransaction = Transaction::where('reference_number', 'like', $prefix . '%')
                ->orderByDesc('reference_number')
                ->lockForUpdate()
                ->first();

            $nextSeq = $lastTransaction
                ? ((int) substr($lastTransaction->reference_number, strlen($prefix))) + 1
                : 1;
            $refNumber = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

            $transaction = Transaction::create([
                'reference_number' => $refNumber,
                'type' => $validated['type'],
                'date' => $validated['date'],
                'user_id' => Auth::id(),
                'supplier_id' => $validated['type'] == 'incoming' ? $validated['supplier_id'] : null,
                'customer_name' => $validated['type'] == 'outgoing' ? $validated['customer_name'] : null,
                'restock_id' => $validated['restock_id'] ?? null,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            $attachData = [];
            foreach ($validated['products'] as $item) {
                if (isset($attachData[$item['id']])) {
                    $attachData[$item['id']]['quantity'] += $item['quantity'];
                } else {
                    $attachData[$item['id']] = ['quantity' => $item['quantity']];
                }
            }

            $transaction->products()->attach($attachData);

            DB::commit();

            return redirect()->route('transactions.index')
                ->with('success', 'Transaksi berhasil dibuat! Menunggu persetujuan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['products', 'user', 'supplier']);
        return view('transactions.show', compact('transaction'));
    }

    /**
     * Menampilkan form edit transaksi (Hanya jika status Pending).
     */
    public function edit(Transaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->route('transactions.index')
                ->with('error', 'Transaksi yang sudah diproses tidak dapat diedit.');
        }

        $user = Auth::user();
        if ($user->role == 'staff' && $transaction->user_id !== $user->id) {
            return redirect()->route('transactions.index')
                ->with('error', 'Anda tidak memiliki izin mengedit transaksi orang lain.');
        }

        $products = Product::all();
        
        $transaction->load('products');

        return view('transactions.edit', compact('transaction', 'products'));
    }

    /**
     * Memproses update transaksi.
     */
    public function update(Request $request, Transaction $transaction)
    {
        if ($request->has('status')) {
            if (!in_array(Auth::user()->role, ['admin', 'manager'])) {
                abort(403, 'Akses Ditolak! Hanya Admin atau Manager yang dapat memproses persetujuan transaksi.');
            }
            return $this->processApproval($request, $transaction);
        }

        // --- LOGIKA EDIT DATA (Staff / Admin / Manager) ---
        $user = Auth::user();
        if ($user->role == 'staff' && $transaction->user_id !== $user->id) {
            abort(403, 'Akses Ditolak! Anda tidak memiliki izin mengedit transaksi orang lain.');
        }

        if ($transaction->status !== 'pending') {
            return redirect()->back()->with('error', 'Gagal! Transaksi sudah diproses.');
        }

        $validated = $request->validate([
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $transaction->update([
                'notes' => $validated['notes'] ?? null
            ]);

            $syncData = [];
            foreach ($validated['products'] as $item) {
                if (isset($syncData[$item['id']])) {
                    $syncData[$item['id']]['quantity'] += $item['quantity'];
                } else {
                    $syncData[$item['id']] = ['quantity' => $item['quantity']];
                }
            }
            
            $transaction->products()->sync($syncData);

            DB::commit();

            return redirect()->route('transactions.index')
                ->with('success', 'Perubahan transaksi berhasil disimpan!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Helper method untuk memisahkan logika Approval (Manager / Admin)
     */
    private function processApproval(Request $request, Transaction $transaction)
    {
        if (!in_array(Auth::user()->role, ['admin', 'manager'])) {
            abort(403, 'Akses Ditolak! Hanya Admin atau Manager yang dapat memproses persetujuan transaksi.');
        }

        $request->validate(['status' => 'required|in:approved,rejected']);

        try {
            DB::beginTransaction();

            $lockedTransaction = Transaction::with('products')
                ->where('id', $transaction->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedTransaction || $lockedTransaction->status !== 'pending') {
                DB::rollBack();
                return redirect()->back()->with('error', 'Transaksi ini sudah diproses sebelumnya.');
            }

            if ($request->status == 'approved') {
                // Akumulasi quantity per product ID untuk antisipasi duplikat baris pivot
                $qtyByProduct = [];
                foreach ($lockedTransaction->products as $product) {
                    $qtyByProduct[$product->id] = ($qtyByProduct[$product->id] ?? 0) + $product->pivot->quantity;
                }

                foreach ($qtyByProduct as $productId => $qty) {
                    $lockedProduct = Product::where('id', $productId)->lockForUpdate()->first();
                    if (!$lockedProduct) {
                        throw new \Exception('Produk tidak ditemukan.');
                    }

                    if ($lockedTransaction->type == 'incoming') {
                        $lockedProduct->increment('stock', $qty);
                    } else {
                        if ($lockedProduct->stock < $qty) {
                            throw new \Exception("Stok '{$lockedProduct->name}' tidak cukup! Sisa: {$lockedProduct->stock}");
                        }
                        $lockedProduct->decrement('stock', $qty);
                    }
                }
            }

            $lockedTransaction->update(['status' => $request->status]);
            DB::commit();
            
            $statusMsg = $request->status == 'approved' ? 'Disetujui' : 'Ditolak';
            return redirect()->route('transactions.show', $lockedTransaction)
                ->with('success', 'Status transaksi berhasil diperbarui: ' . $statusMsg);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses: ' . $e->getMessage());
        }
    }

    public function destroy(Transaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()->with('error', 'Gagal! Hanya transaksi status Pending yang bisa dihapus.');
        }

        $user = Auth::user();
        if ($user->role == 'staff' && $transaction->user_id !== $user->id) {
            return redirect()->back()
                ->with('error', 'AKSES DITOLAK: Anda tidak memiliki izin menghapus transaksi milik orang lain.');
        }

        $transaction->delete();

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil dihapus!');
    }
}