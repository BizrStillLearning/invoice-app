<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const config = useRuntimeConfig()
const { $swal } = useNuxtApp()

const invoice = ref(null)
const isLoading = ref(true)
const isError = ref(false)
const isProcessing = ref(false)

useHead({
  script: [
    {
      src: 'https://app.sandbox.midtrans.com/snap/snap.js',
      'data-client-key': config.public.midtransClientKey,
      defer: true
    }
  ]
})

const fetchPublicInvoice = async () => {
  try {
    const response = await $fetch(`${config.public.apiBase}/public/invoices/${route.params.uuid}`)
    invoice.value = response
  } catch (error) {
    console.error('Invoice tidak ditemukan', error)
    isError.value = true
  } finally {
    isLoading.value = false
  }
}

const formatRupiah = (angka) => {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(angka)
}

const handlePaymentClick = async () => {
  isProcessing.value = true
  try {
    const response = await $fetch(`${config.public.apiBase}/public/invoices/${route.params.uuid}/pay`, {
      method: 'POST'
    })

    window.snap.pay(response.snap_token, {
      onSuccess: function(result){
        $swal.fire('Berhasil!', 'Pembayaran Anda telah diterima sistem.', 'success')
        fetchPublicInvoice()
      },
      onPending: function(result){
        $swal.fire('Menunggu Pembayaran', 'Silakan selesaikan pembayaran di aplikasi bank/e-wallet Anda.', 'info')
      },
      onError: function(result){
        $swal.fire('Gagal!', 'Transaksi pembayaran gagal.', 'error')
      },
      onClose: function(){
        $swal.fire({
          toast: true, position: 'bottom-end', icon: 'warning',
          title: 'Anda menutup layar sebelum membayar', showConfirmButton: false, timer: 3000
        })
      }
    })
  } catch (error) {
    $swal.fire('Oops!', error.data?.message || 'Gagal memuat sistem pembayaran.', 'error')
    console.error(error)
  } finally {
    isProcessing.value = false
  }
}

onMounted(() => fetchPublicInvoice())
</script>

<template>
  <div class="min-h-screen bg-gray-100 py-10 px-4 sm:px-6 lg:px-8 flex justify-center items-start font-sans">

    <div v-if="isLoading" class="text-center mt-20 text-gray-500">
      <p class="animate-pulse">Memuat tagihan aman Anda...</p>
    </div>

    <div v-else-if="isError" class="max-w-md w-full bg-white p-8 text-center rounded-2xl shadow-lg mt-10 border-t-4 border-red-500">
      <div class="text-red-500 text-5xl mb-4">⚠️</div>
      <h2 class="text-2xl font-bold text-gray-800">Tagihan Tidak Ditemukan</h2>
      <p class="text-gray-500 mt-2">Tautan ini mungkin sudah kadaluarsa atau tidak valid. Silakan hubungi penyedia layanan Anda.</p>
    </div>

    <div v-else class="max-w-3xl w-full bg-white shadow-2xl rounded-2xl overflow-hidden">

      <div :class="invoice.status === 'paid' ? 'bg-green-500' : 'bg-blue-600'" class="px-8 py-6 text-white flex justify-between items-center">
        <div>
          <p class="text-sm opacity-80 uppercase tracking-wider font-semibold">Total Tagihan</p>
          <h1 class="text-3xl font-bold mt-1">{{ formatRupiah(invoice.total) }}</h1>
        </div>
        <div class="text-right">
          <div class="inline-block px-4 py-1.5 rounded-full text-sm font-bold uppercase tracking-wider bg-white/20 backdrop-blur-sm border border-white/30">
            {{ invoice.status === 'paid' ? '✅ LUNAS' : '⏳ MENUNGGU PEMBAYARAN' }}
          </div>
        </div>
      </div>

      <div class="p-8">
        <div class="flex flex-col md:flex-row justify-between mb-8 pb-8 border-b">
          <div>
            <p class="text-xs text-gray-500 uppercase tracking-wider font-bold mb-1">Dari:</p>
            <h3 class="text-lg font-bold text-gray-800">{{ invoice.user?.name }}</h3>
            <p class="text-gray-600 text-sm">{{ invoice.user?.email }}</p>
          </div>
          <div class="mt-4 md:mt-0 md:text-right">
            <p class="text-xs text-gray-500 uppercase tracking-wider font-bold mb-1">Ditagihkan Kepada:</p>
            <h3 class="text-lg font-bold text-gray-800">{{ invoice.client?.name }}</h3>
            <p class="text-gray-600 text-sm">{{ invoice.client?.email }}</p>
          </div>
        </div>

        <div class="mb-8">
          <h4 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-4 border-b pb-2">Rincian Layanan</h4>
          <div v-for="item in invoice.items" :key="item.id" class="flex justify-between py-3 border-b border-gray-100 last:border-0 text-sm">
            <div>
              <p class="font-medium text-gray-800">{{ item.description }}</p>
              <p class="text-gray-500 text-xs mt-0.5">{{ item.quantity }} x {{ formatRupiah(item.unit_price) }}</p>
            </div>
            <p class="font-semibold text-gray-900">{{ formatRupiah(item.total) }}</p>
          </div>
        </div>

        <div class="flex justify-between items-center text-sm text-gray-600 mb-8 bg-gray-50 p-4 rounded-xl">
          <div>
            <p><span class="font-medium">No. Invoice:</span> {{ invoice.invoice_number }}</p>
            <p><span class="font-medium">Tgl. Terbit:</span> {{ invoice.issue_date }}</p>
          </div>
          <div class="text-right">
            <p><span class="font-medium">Jatuh Tempo:</span> <span class="text-red-600 font-semibold">{{ invoice.due_date }}</span></p>
          </div>
        </div>

        <div v-if="invoice.status !== 'paid'" class="mt-8 border-t pt-8 text-center">
          <p class="text-sm text-gray-500 mb-4">Silakan selesaikan pembayaran untuk menghindari keterlambatan.</p>
          <button @click="handlePaymentClick" class="w-full sm:w-auto px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white text-lg font-bold rounded-xl shadow-lg transition-transform transform hover:scale-105">
            💳 Bayar Sekarang via QRIS / E-Wallet
          </button>
        </div>

        <div v-else class="mt-8 border-t pt-8 text-center">
          <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 text-green-500 rounded-full mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
          </div>
          <h3 class="text-xl font-bold text-gray-800">Pembayaran Berhasil</h3>
          <p class="text-gray-500 mt-1">Terima kasih, tagihan ini telah lunas.</p>
        </div>

      </div>
    </div>
  </div>
</template>

