<script setup>
import { ref, onMounted } from 'vue'

const token = useCookie('auth_token')
const config = useRuntimeConfig()
const { $swal } = useNuxtApp()

const items = ref([])
const isLoading = ref(false)
const isModalOpen = ref(false)

const form = ref({ name: '', price: 0, description: '' })

const fetchItems = async () => {
  try {
    const response = await $fetch(`${config.public.apiBase}/items`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
    items.value = response
  } catch (error) {
    console.error('Gagal mengambil data:', error)
  }
}

const openAddModal = () => {
  form.value = { name: '', price: 0, description: '' }
  isModalOpen.value = true
}

const saveItem = async () => {
  if (!form.value.name.trim()) {
    $swal.fire({ icon: 'warning', title: 'Oops...', text: 'Nama layanan tidak boleh kosong!' })
    return
  }
  if (form.value.price <= 0) {
    $swal.fire({ icon: 'warning', title: 'Oops...', text: 'Harga harus lebih dari Rp 0!' })
    return
  }

  isLoading.value = true

  try {
    await $fetch(`${config.public.apiBase}/items`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token.value}`,
        'Content-Type': 'application/json'
      },
      body: form.value
    })

    isModalOpen.value = false
    await fetchItems()

    $swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      title: 'Layanan berhasil ditambahkan!',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    })

  } catch (error) {
    $swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan sistem saat menyimpan.' })
  } finally {
    isLoading.value = false
  }
}

const deleteItem = async (id) => {
  const result = await $swal.fire({
    title: 'Hapus layanan ini?',
    text: "Data yang dihapus tidak bisa dikembalikan!",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: 'Ya, hapus!',
    cancelButtonText: 'Batal'
  })

  if (result.isConfirmed) {
    try {
      await $fetch(`${config.public.apiBase}/items/${id}`, {
        method: 'DELETE',
        headers: { Authorization: `Bearer ${token.value}` }
      })
      await fetchItems()

      $swal.fire('Terhapus!', 'Layanan telah dihapus dari katalog.', 'success')
    } catch (error) {
      $swal.fire('Gagal!', 'Terjadi kesalahan saat menghapus data.', 'error')
    }
  }
}

const formatRupiah = (angka) => {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(angka)
}

onMounted(() => fetchItems())
</script>

<template>
  <div class="min-h-screen bg-gray-50 p-8">
    <div class="mx-auto max-w-5xl">

      <div class="flex items-center justify-between mb-8">
        <div>
          <h1 class="text-2xl font-bold text-gray-800">Master Item & Layanan</h1>
          <p class="text-sm text-gray-500">Kelola daftar harga standar untuk kemudahan pengisian invoice.</p>
        </div>
        <div class="space-x-3">
          <NuxtLink to="/dashboard" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border rounded-lg shadow-sm hover:bg-gray-50">Kembali</NuxtLink>
          <button @click="openAddModal" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg shadow-sm hover:bg-blue-700">+ Tambah Layanan</button>
        </div>
      </div>

      <div class="overflow-hidden bg-white border rounded-xl shadow-sm">
        <table class="w-full text-sm text-left text-gray-500">
          <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b">
          <tr>
            <th scope="col" class="px-6 py-4">Nama Jasa / Barang</th>
            <th scope="col" class="px-6 py-4">Deskripsi</th>
            <th scope="col" class="px-6 py-4 text-right">Harga Standar</th>
            <th scope="col" class="px-6 py-4 text-center">Aksi</th>
          </tr>
          </thead>
          <tbody>
          <tr v-if="items.length === 0">
            <td colspan="4" class="px-6 py-8 text-center text-gray-500">Katalog masih kosong.</td>
          </tr>
          <tr v-for="item in items" :key="item.id" class="border-b hover:bg-gray-50">
            <td class="px-6 py-4 font-medium text-gray-900">{{ item.name }}</td>
            <td class="px-6 py-4">{{ item.description || '-' }}</td>
            <td class="px-6 py-4 text-right font-semibold text-gray-900">{{ formatRupiah(item.price) }}</td>
            <td class="px-6 py-4 text-center">
              <button @click="deleteItem(item.id)" class="text-red-600 hover:text-red-800 font-medium">Hapus</button>
            </td>
          </tr>
          </tbody>
        </table>
      </div>

      <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
          <div class="px-6 py-4 border-b flex justify-between items-center bg-gray-50">
            <h3 class="text-lg font-bold text-gray-900">Tambah Katalog Baru</h3>
            <button @click="isModalOpen = false" class="text-gray-400 hover:text-gray-600">✕</button>
          </div>

          <form @submit.prevent="saveItem" class="p-6 space-y-4">

            <div v-if="validationError" class="p-3 text-sm text-red-600 bg-red-50 rounded-lg">
              {{ validationError }}
            </div>

            <div>
              <label class="block mb-1 text-sm font-medium text-gray-700">Nama Layanan</label>
              <input v-model="form.name" type="text" placeholder="Misal: Pembuatan Landing Page" class="w-full px-3 py-2 border rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>

            <div>
              <label class="block mb-1 text-sm font-medium text-gray-700">Harga Standar (Rp)</label>
              <input v-model="form.price" type="number" class="w-full px-3 py-2 border rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>

            <div>
              <label class="block mb-1 text-sm font-medium text-gray-700">Keterangan (Opsional)</label>
              <textarea v-model="form.description" rows="2" class="w-full px-3 py-2 border rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm"></textarea>
            </div>

            <div class="mt-6 flex justify-end space-x-3 pt-4 border-t">
              <button type="button" @click="isModalOpen = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">Batal</button>
              <button type="submit" :disabled="isLoading" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-70">
                {{ isLoading ? 'Menyimpan...' : 'Simpan Layanan' }}
              </button>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</template>

