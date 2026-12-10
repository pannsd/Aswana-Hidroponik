<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan - Aswana Hidroponik</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#E5F1E8] min-h-screen p-4">
    <div class="max-w-md mx-auto bg-white rounded-3xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-5">
            <h1 class="text-xl font-bold text-[#063320]">Daftar Pesanan</h1>
            <a href="{{ route('dashboard') }}" class="text-sm text-emerald-700 font-semibold">&larr; Dashboard</a>
        </div>

        @if(session('success'))
            <div class="mb-4 p-3 rounded-xl bg-emerald-100 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif

        <!-- Tambah Pesanan Cepat -->
        <form action="{{ route('pesanan.store') }}" method="POST" class="space-y-3 mb-6 bg-slate-50 p-4 rounded-2xl">
            @csrf
            <input type="text" name="customer_name" placeholder="Nama Pemesan" required class="w-full px-3 py-2 rounded-xl border text-sm">
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 rounded-xl border text-sm">
                <input type="number" name="total_price" placeholder="Total Harga (Rp)" required class="w-full px-3 py-2 rounded-xl border text-sm">
            </div>
            <input type="hidden" name="status" value="pending">
            <button type="submit" class="w-full bg-[#063320] text-white font-semibold py-2.5 rounded-xl text-sm">
                + Simpan Pesanan
            </button>
        </form>

        <!-- List Pesanan -->
        <div class="space-y-3">
            @forelse($orders as $order)
                <div class="p-4 border rounded-2xl flex items-center justify-between">
                    <div>
                        <p class="font-bold text-slate-800">{{ $order->customer_name }}</p>
                        <p class="text-xs text-slate-500">{{ $order->order_date }} &bull; Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                    </div>
                    <form action="{{ route('pesanan.status', $order->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border bg-emerald-50 text-emerald-800">
                            <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="processed" {{ $order->status == 'processed' ? 'selected' : '' }}>Diproses</option>
                            <option value="completed" {{ $order->status == 'completed' ? 'selected' : '' }}>Selesai</option>
                            <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>Batal</option>
                        </select>
                    </form>
                </div>
            @empty
                <p class="text-center text-sm text-slate-400 py-6">Belum ada data pesanan.</p>
            @endforelse
        </div>
    </div>
</body>
</html>