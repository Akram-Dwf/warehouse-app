<?php

namespace App\Http\Controllers;

use App\Models\Restock;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RestockController extends Controller
{
    /**
     * Menampilkan daftar restock order.
     */
    public function index()
    {
        $user = Auth::user();
        $query = Restock::with(['user', 'supplier'])->latest();

        if ($user->role == 'supplier') {
            $query->where('supplier_id', $user->id);
        }

        $restocks = $query->paginate(10);

        return view('restocks.index', compact('restocks'));
    }

    /**
     * Menampilkan form buat restock baru.
     */
    public function create()
    {
        if (!in_array(Auth::user()->role, ['admin', 'manager'])) {
            abort(403, 'Akses Ditolak! Hanya Admin atau Manager yang dapat membuat Restock Order.');
        }

        $products = Product::all();
        
        $suppliers = User::where('role', 'supplier')->get();

        return view('restocks.create', compact('products', 'suppliers'));
    }

    /**
     * Menyimpan restock order baru.
     */
    public function store(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin', 'manager'])) {
            abort(403, 'Akses Ditolak! Hanya Admin atau Manager yang dapat membuat Restock Order.');
        }

        $validated = $request->validate([
            'supplier_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'supplier'),
            ],
            'date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after_or_equal:date',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $today = date('Ymd');
            $prefix = 'PO-' . $today . '-';
            $lastRestock = Restock::where('po_number', 'like', $prefix . '%')
                ->orderByDesc('po_number')
                ->lockForUpdate()
                ->first();

            $nextSeq = $lastRestock
                ? ((int) substr($lastRestock->po_number, strlen($prefix))) + 1
                : 1;
            $poNumber = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

            $restock = Restock::create([
                'po_number' => $poNumber,
                'user_id' => Auth::id(),
                'supplier_id' => $validated['supplier_id'],
                'date' => $validated['date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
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

            $restock->products()->attach($attachData);

            DB::commit();

            return redirect()->route('restocks.index')
                ->with('success', 'Restock Order berhasil dibuat! Menunggu konfirmasi Supplier.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal membuat order: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Menampilkan detail restock order.
     */
    public function show(Restock $restock)
    {
        $user = Auth::user();
        if ($user->role == 'supplier' && $restock->supplier_id !== $user->id) {
            abort(403, 'Akses Ditolak! Anda tidak memiliki izin melihat pesanan supplier lain.');
        }

        $restock->load(['products', 'user', 'supplier']);
        
        return view('restocks.show', compact('restock'));
    }

    /**
     * Update status restock (Flow Approval).
     */
    public function update(Request $request, Restock $restock)
    {
        $request->validate([
            'status' => 'required|in:confirmed,rejected,in_transit,received',
        ]);

        $user = Auth::user();
        $newStatus = $request->status;

        if ($user->role == 'supplier') {
            if ($restock->supplier_id !== $user->id) {
                abort(403, 'Akses Ditolak! Anda tidak memiliki izin mengubah pesanan supplier lain.');
            }
            if ($restock->status != 'pending') {
                return back()->with('error', 'Pesanan ini sudah diproses.');
            }
            if (!in_array($newStatus, ['confirmed', 'rejected'])) {
                return back()->with('error', 'Status tidak valid untuk Supplier.');
            }
        } 
        elseif ($user->role == 'manager' || $user->role == 'admin') {
            if (!in_array($newStatus, ['in_transit', 'received'])) {
                return back()->with('error', 'Status tidak valid untuk Admin/Manager.');
            }
            if ($newStatus == 'in_transit' && $restock->status != 'confirmed') {
                return back()->with('error', 'Pesanan harus dikonfirmasi supplier dulu.');
            }
            if ($newStatus == 'received' && $restock->status != 'in_transit') {
                return back()->with('error', 'Pesanan harus dalam pengiriman dulu.');
            }
        } else {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengubah status.');
        }

        $restock->update(['status' => $newStatus]);

        $message = 'Status Restock berhasil diperbarui menjadi: ' . ucfirst($newStatus);
        
        if ($newStatus == 'received') {
            $message .= '. Silakan informasikan Staff untuk membuat Transaksi Masuk.';
        }

        return redirect()->route('restocks.show', $restock)
            ->with('success', $message);
    }

}