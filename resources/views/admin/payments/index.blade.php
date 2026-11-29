@extends('admin.layouts.app')

@section('title', 'Manajemen Bukti Pembayaran')

@section('content')
    <div class="bg-white p-6 rounded-xl shadow-lg">
        <h3 class="text-xl font-semibold mb-4">
            <i class="fas fa-check-double mr-2 text-emerald-600"></i> Daftar Semua Submission Pembayaran
        </h3>
        
        <div class="mb-4">
            <form action="{{ route('admin.payments.index') }}" method="GET" class="flex flex-wrap gap-2 items-center">
                <input 
                    type="text" 
                    name="search" 
                    placeholder="Cari berdasarkan Nama Peserta..." 
                    value="{{ request('search') }}"
                    class="block w-full sm:w-auto sm:flex-1 min-w-0 rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-emerald-400 focus:ring-3 focus:ring-emerald-200/50 sm:text-sm"
                >
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                    <i class="fas fa-search mr-1"></i> Cari
                </button>
                @if (request('search'))
                    <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        <i class="fas fa-sync mr-1"></i> Reset
                    </a>
                @endif
                <a href="{{ route('admin.payments.export-excel', array_filter(['search' => request('search')])) }}"
                   title="{{ request('search') ? 'Download hasil pencarian ke Excel' : 'Download semua data pembayaran ke Excel' }}"
                   class="inline-flex items-center px-4 py-2 rounded-md shadow-sm text-sm font-medium text-white bg-emerald-700 hover:bg-emerald-800 whitespace-nowrap">
                    <i class="fas fa-file-excel mr-1"></i> Excel
                </a>
                <a href="{{ route('admin.payments.export-pdf', array_filter(['search' => request('search')])) }}"
                   title="{{ request('search') ? 'Download hasil pencarian ke PDF' : 'Download semua data pembayaran ke PDF' }}"
                   class="inline-flex items-center px-4 py-2 rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 whitespace-nowrap">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </a>
            </form>
        </div>
        @if ($payments->isEmpty())
            <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-lg flex items-center gap-2">
                <i class="fas fa-info-circle text-lg text-emerald-600"></i>
                <div>
                    <p class="font-bold">Informasi!</p>
                    <p>
                        @if (request('search'))
                            Tidak ditemukan bukti pembayaran untuk pencarian **"{{ request('search') }}"**.
                        @else
                            Belum ada satupun bukti pembayaran yang diunggah oleh peserta.
                        @endif
                    </p>
                </div>
            </div>
        @else
            @php
                $gayaStatus = [
                    'pending' => ['bg-yellow-100 text-yellow-800 border-yellow-300', 'fas fa-hourglass-half'],
                    'verified' => ['bg-green-100 text-green-800 border-green-300', 'fas fa-check-circle'],
                    'rejected' => ['bg-red-100 text-red-800 border-red-300', 'fas fa-times-circle'],
                ];
            @endphp

            {{-- TAMPILAN HP: kartu per pembayaran (tanpa geser ke samping) --}}
            <div class="md:hidden space-y-3">
                @foreach ($payments as $payment)
                    @php [$warna, $ikon] = $gayaStatus[$payment->status] ?? ['bg-gray-100 text-gray-800 border-gray-300', 'fas fa-question-circle']; @endphp
                    <div class="border border-gray-200 rounded-xl p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs text-gray-400">#{{ $payments->firstItem() + $loop->index }} &middot; {{ $payment->created_at->format('d M Y H:i') }}</p>
                                <p class="font-semibold text-gray-900 break-words">{{ $payment->user->nama_lengkap ?? '-' }}</p>
                            </div>
                            <span class="shrink-0 px-2 inline-flex items-center text-xs leading-5 font-semibold rounded-full border {{ $warna }}">
                                <i class="{{ $ikon }} mr-1"></i>{{ $payment->labelStatus() }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm font-medium text-gray-700">{{ $payment->labelKategori() }}</p>
                        @if($payment->abstrak)
                            <p class="mt-1 text-xs text-gray-500 leading-snug line-clamp-2" title="{{ $payment->abstrak->judul_abstrak }}">
                                <i class="fas fa-file-lines mr-1"></i>{{ $payment->abstrak->judul_abstrak }}
                            </p>
                        @endif
                        <div class="mt-3 flex items-center justify-between gap-3">
                            <span class="text-base font-bold text-gray-900">Rp {{ number_format($payment->nominal, 0, ',', '.') }}</span>
                            <a href="{{ route('admin.payments.show', $payment->id) }}"
                               class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-sm font-semibold">
                                <i class="fas fa-eye mr-1"></i> {{ $payment->status == 'verified' ? 'Lihat Detail' : 'Proses' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- TAMPILAN LAPTOP/PC: tabel, judul abstrak maks. 2 baris --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-12">No.</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider w-28">Tanggal Upload</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Nama Peserta</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kategori &amp; Abstrak</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider w-28">Nominal</th>
                            <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-32">Status</th>
                            <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($payments as $payment)
                            @php [$warna, $ikon] = $gayaStatus[$payment->status] ?? ['bg-gray-100 text-gray-800 border-gray-300', 'fas fa-question-circle']; @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-3 py-4 text-sm text-gray-500 text-center">
                                    {{ $payments->firstItem() + $loop->index }}
                                </td>
                                <td class="px-3 py-4 text-sm text-gray-500">
                                    {{ $payment->created_at->format('d M Y') }}
                                    <span class="block text-xs text-gray-400">{{ $payment->created_at->format('H:i') }}</span>
                                </td>
                                <td class="px-3 py-4 text-sm font-medium text-gray-900 min-w-[10rem]">
                                    <span class="break-words">{{ $payment->user->nama_lengkap ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-4 text-sm text-gray-700 font-medium min-w-[14rem]">
                                    {{ $payment->labelKategori() }}
                                    @if($payment->abstrak)
                                        <span class="block mt-0.5 text-xs font-normal text-gray-500 leading-snug line-clamp-2 max-w-md" title="{{ $payment->abstrak->judul_abstrak }}">
                                            <i class="fas fa-file-lines mr-1"></i>{{ $payment->abstrak->judul_abstrak }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap text-sm text-gray-900 font-bold text-right">
                                    Rp {{ number_format($payment->nominal, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap text-center">
                                    <span class="px-2 inline-flex items-center text-xs leading-5 font-semibold rounded-full border {{ $warna }}">
                                        <i class="{{ $ikon }} mr-1"></i>{{ $payment->labelStatus() }}
                                    </span>
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap text-sm font-medium text-center">
                                    <a href="{{ route('admin.payments.show', $payment->id) }}" class="text-emerald-600 hover:text-emerald-800 inline-flex items-center font-semibold">
                                        <i class="fas fa-eye mr-1"></i> {{ $payment->status == 'verified' ? 'Lihat Detail' : 'Proses' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
@endsection