<template>
  <div class="space-y-6 font-inter pb-12">
    <!-- Header -->
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-xs border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center shadow-md shadow-emerald-600/20 flex-shrink-0">
          <Megaphone class="w-5 h-5" />
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight font-lexend">Banner &amp; Iklan PPDB Beranda</h1>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-900 text-amber-300">
              Khusus Admin
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5">
            Atur slide iklan PPDB otomatis, upload foto brosur, ubah keterangan iklan, dan tentukan durasi timer pergantian slide di halaman utama website.
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        <a
          href="/"
          target="_blank"
          rel="noopener noreferrer"
          class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <ExternalLink class="w-3.5 h-3.5" />
          <span>Lihat Website</span>
        </a>
        <button
          type="button"
          @click="openCreateModal"
          class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs font-black transition-all shadow-md shadow-emerald-600/20 flex items-center gap-1.5 cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Tambah Iklan PPDB</span>
        </button>
      </div>
    </div>

    <!-- Timer & Slider Global Configuration Card -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="px-5 sm:px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <Clock3 class="w-4 h-4 text-emerald-600" />
          <div>
            <h2 class="text-sm font-bold text-slate-900">Pengaturan Timer &amp; Slide Otomatis</h2>
            <p class="text-[11px] text-slate-500">Slide akan berhenti sejenak saat kursor pengunjung berada di atas banner.</p>
          </div>
        </div>
        <button
          type="button"
          @click="saveConfig"
          :disabled="savingConfig"
          class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-all cursor-pointer disabled:opacity-50 flex items-center justify-center gap-1.5"
        >
          <Save class="w-3.5 h-3.5 text-emerald-400" />
          <span>{{ savingConfig ? 'Menyimpan...' : 'Simpan Pengaturan Timer' }}</span>
        </button>
      </div>

      <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-3 gap-5 items-start">
        <!-- Toggle Auto-Rotate -->
        <label class="p-4 rounded-2xl border cursor-pointer transition-all flex items-start justify-between gap-3"
          :class="config.enabled ? 'bg-emerald-50/60 border-emerald-200' : 'bg-slate-50 border-slate-200'"
        >
          <div class="space-y-1">
            <span class="text-xs font-black text-slate-900 block">Slide Berganti Otomatis</span>
            <span class="text-[11px] text-slate-500 block leading-relaxed">
              {{ config.enabled ? 'Aktif — banner berpindah otomatis mengikuti timer.' : 'Nonaktif — pengunjung pindah slide secara manual.' }}
            </span>
          </div>
          <input
            v-model="config.enabled"
            type="checkbox"
            class="mt-0.5 w-4 h-4 rounded text-emerald-600 border-slate-300 focus:ring-emerald-500 cursor-pointer"
          />
        </label>

        <!-- Timer Interval Seconds -->
        <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/60 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-black text-slate-900">Timer Berganti (Detik)</span>
            <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 text-[11px] font-black font-mono">
              {{ config.interval_seconds }} detik
            </span>
          </div>
          <div class="flex items-center gap-1.5 flex-wrap">
            <button
              v-for="sec in [4, 6, 8, 10, 15]"
              :key="'preset-' + sec"
              type="button"
              @click="config.interval_seconds = sec"
              class="px-2.5 py-1 rounded-lg text-[11px] font-bold border cursor-pointer transition-all"
              :class="Number(config.interval_seconds) === sec
                ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs'
                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
            >
              {{ sec }}d
            </button>
            <input
              v-model.number="config.interval_seconds"
              type="number"
              min="2"
              max="60"
              class="w-16 bg-white border border-slate-300 rounded-lg py-1 px-2 text-center text-xs font-bold text-slate-800 focus:ring-2 focus:ring-emerald-400"
              title="Custom detik (2 - 60)"
            />
          </div>
        </div>

        <!-- Toggle Profile Slide 1 -->
        <label class="p-4 rounded-2xl border cursor-pointer transition-all flex items-start justify-between gap-3"
          :class="config.show_profile_slide ? 'bg-indigo-50/50 border-indigo-200' : 'bg-slate-50 border-slate-200'"
        >
          <div class="space-y-1">
            <span class="text-xs font-black text-slate-900 block">Tampilkan Slide Profil Madrasah</span>
            <span class="text-[11px] text-slate-500 block leading-relaxed">
              {{ config.show_profile_slide ? 'Slide 1 Profil Madrasah ikut tampil bergantian dengan iklan PPDB.' : 'Hanya tampilkan slide iklan PPDB aktif (jika ada).' }}
            </span>
          </div>
          <input
            v-model="config.show_profile_slide"
            type="checkbox"
            class="mt-0.5 w-4 h-4 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500 cursor-pointer"
          />
        </label>
      </div>
    </div>

    <!-- Slides List -->
    <div class="space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
          <span>Daftar Slide Iklan &amp; Brosur PPDB</span>
          <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-xs font-bold">{{ slides.length }}</span>
        </h2>
      </div>

      <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="i in 2" :key="'sk-' + i" class="h-52 rounded-2xl bg-white border border-slate-200 animate-pulse"></div>
      </div>

      <div
        v-else-if="slides.length === 0"
        class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-12 text-center space-y-3"
      >
        <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
          <ImageIcon class="w-7 h-7" />
        </div>
        <h3 class="text-base font-bold text-slate-800">Belum Ada Slide Iklan PPDB</h3>
        <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
          Tambahkan slide iklan PPDB pertama Anda beserta keterangan promo dan foto brosur agar tampil bergantian otomatis di halaman utama website.
        </p>
        <button
          type="button"
          @click="openCreateModal"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition-all cursor-pointer shadow-md"
        >
          <Plus class="w-4 h-4" />
          <span>Buat Iklan PPDB Pertama</span>
        </button>
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div
          v-for="(slide, idx) in slides"
          :key="slide.id"
          class="bg-white rounded-3xl border shadow-xs overflow-hidden flex flex-col justify-between transition-all"
          :class="slide.is_active ? 'border-emerald-200/90 hover:border-emerald-400' : 'border-slate-200 opacity-80'"
        >
          <div>
            <!-- Top Strip Status & Ordering -->
            <div class="px-5 py-3 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-lg bg-slate-900 text-white text-[10px] font-black font-mono">
                  #{{ idx + 1 }}
                </span>
                <button
                  type="button"
                  @click="toggleSlide(slide)"
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border cursor-pointer transition-colors"
                  :class="slide.is_active
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                    : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200'"
                  title="Klik untuk aktif/nonaktifkan slide ini"
                >
                  {{ slide.is_active ? '● Tayang Aktif' : '○ Draft / Disembunyikan' }}
                </button>
                <span
                  v-if="slide.start_date || slide.end_date"
                  class="text-[10px] font-medium text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-full"
                >
                  📅 {{ formatDateRange(slide.start_date, slide.end_date) }}
                </span>
              </div>

              <div class="flex items-center gap-1">
                <button
                  type="button"
                  @click="moveSlide(idx, -1)"
                  :disabled="idx === 0"
                  class="p-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 disabled:opacity-30 cursor-pointer disabled:cursor-not-allowed"
                  title="Geser Urutan Naik"
                >
                  <ChevronUp class="w-3.5 h-3.5" />
                </button>
                <button
                  type="button"
                  @click="moveSlide(idx, 1)"
                  :disabled="idx === slides.length - 1"
                  class="p-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 disabled:opacity-30 cursor-pointer disabled:cursor-not-allowed"
                  title="Geser Urutan Turun"
                >
                  <ChevronDown class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <!-- Card Body: Brochure Thumbnail + Text Preview -->
            <div class="p-5 flex flex-col sm:flex-row gap-4">
              <div
                @click="slide.image_url ? previewZoomUrl = slide.image_url : null"
                class="w-full sm:w-40 h-44 rounded-2xl border border-slate-200 bg-slate-900 overflow-hidden flex items-center justify-center flex-shrink-0 relative group"
                :class="slide.image_url ? 'cursor-zoom-in' : ''"
              >
                <img
                  v-if="slide.image_url"
                  :src="slide.image_url"
                  :alt="slide.title"
                  class="w-full h-full object-contain p-1 group-hover:scale-105 transition-transform duration-300"
                />
                <div v-else class="text-center p-3 text-slate-400 space-y-1">
                  <ImageIcon class="w-7 h-7 mx-auto opacity-50" />
                  <span class="text-[10px] block font-semibold">Tanpa Foto Brosur</span>
                </div>
                <span
                  v-if="slide.image_url"
                  class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-slate-950/75 text-white text-[9px] font-bold"
                >
                  Zoom
                </span>
              </div>

              <div class="flex-1 min-w-0 space-y-2">
                <span
                  v-if="slide.badge_text"
                  class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200 text-[10px] font-black uppercase tracking-wider"
                >
                  {{ slide.badge_text }}
                </span>
                <h3 class="text-sm sm:text-base font-black text-slate-900 leading-snug">
                  {{ slide.title }}
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line line-clamp-4">
                  {{ slide.description || 'Tidak ada keterangan tambahan.' }}
                </p>
                <div class="pt-1 flex items-center gap-2 text-[11px] text-slate-500 flex-wrap">
                  <span class="px-2 py-0.5 rounded-lg bg-slate-100 font-semibold text-slate-700">
                    Tombol: {{ slide.cta_text || 'Daftar PPDB Online' }}
                  </span>
                  <span class="font-mono text-[10px] text-emerald-700 truncate">
                    &rarr; {{ slide.cta_url || '/ppdb' }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Card Footer Actions -->
          <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 flex items-center justify-end gap-2">
            <button
              type="button"
              @click="openEditModal(slide)"
              class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-indigo-50 text-indigo-700 border border-slate-200 hover:border-indigo-200 text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer"
            >
              <Pencil class="w-3.5 h-3.5" />
              <span>Edit Iklan &amp; Brosur</span>
            </button>
            <button
              type="button"
              @click="deleteSlide(slide)"
              class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer"
              title="Hapus Slide Iklan"
            >
              <Trash2 class="w-3.5 h-3.5" />
              <span>Hapus</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL TAMBAH / EDIT SLIDE IKLAN PPDB -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
      <div class="bg-white w-full max-w-3xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh] my-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 flex-shrink-0">
          <div>
            <h3 class="text-base font-black text-slate-900 font-lexend">
              {{ editingSlideId ? 'Edit Slide Iklan PPDB' : 'Tambah Slide Iklan PPDB Baru' }}
            </h3>
            <p class="text-[11px] text-slate-500">Upload foto brosur PPDB dan atur teks keterangan yang tampil di halaman utama website.</p>
          </div>
          <button @click="closeModal" class="p-1.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitSlide" class="p-6 space-y-5 overflow-y-auto flex-1">
          <!-- Upload Foto Brosur PPDB -->
          <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/80 space-y-3">
            <div class="flex items-center justify-between gap-2">
              <div>
                <label class="block text-xs font-black text-emerald-950">Foto Brosur / Poster Iklan PPDB</label>
                <p class="text-[11px] text-emerald-800/80">Format JPG, PNG, atau WEBP (Maks. 10MB). Brosur tampil utuh &amp; bisa di-zoom pengunjung.</p>
              </div>
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  @click="$refs.slideImageInput.click()"
                  class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors cursor-pointer flex items-center gap-1.5 shadow-xs"
                >
                  <Upload class="w-3.5 h-3.5" />
                  <span>{{ imagePreviewUrl ? 'Ganti Foto Brosur' : 'Upload Foto Brosur' }}</span>
                </button>
                <button
                  v-if="imagePreviewUrl"
                  type="button"
                  @click="clearSelectedImage"
                  class="px-3 py-2 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-bold cursor-pointer"
                >
                  Hapus Foto
                </button>
              </div>
              <input ref="slideImageInput" type="file" accept="image/*" class="hidden" @change="onImageSelected" />
            </div>

            <div
              v-if="imagePreviewUrl"
              class="rounded-2xl bg-[#032218] p-3 border border-emerald-800/60 flex justify-center"
            >
              <img :src="imagePreviewUrl" class="max-h-60 object-contain rounded-xl" alt="Preview Brosur" />
            </div>
          </div>

          <!-- Badge & Title -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700">Badge / Label Atas</label>
              <input
                v-model="form.badge_text"
                type="text"
                placeholder="Contoh: PPDB ONLINE • GELOMBANG 1"
                class="form-input"
              />
            </div>
            <div class="space-y-1.5 md:col-span-2">
              <label class="block text-xs font-bold text-slate-700">Judul Besar Iklan (Headline) *</label>
              <input
                v-model="form.title"
                type="text"
                required
                placeholder="Contoh: Penerimaan Peserta Didik Baru T.A. 2026/2027 Telah Dibuka!"
                class="form-input font-semibold"
              />
            </div>
          </div>

          <!-- Keterangan / Deskripsi Iklan -->
          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-slate-700">Keterangan / Detail Informasi Iklan PPDB</label>
            <textarea
              v-model="form.description"
              rows="4"
              placeholder="Contoh:&#10;• Gelombang 1: Januari – Maret 2026&#10;• Gratis Seragam & Beasiswa Tahfidz untuk Pendaftar Awal&#10;• Daftar online cepat melalui portal resmi MTs Al - Hasanah."
              class="form-input resize-y min-h-[100px] leading-relaxed"
            ></textarea>
          </div>

          <!-- Tombol CTA -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700">Teks Tombol Utama</label>
              <input
                v-model="form.cta_text"
                type="text"
                placeholder="Contoh: Daftar PPDB Online"
                class="form-input"
              />
            </div>
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700">Link Tujuan Tombol</label>
              <input
                v-model="form.cta_url"
                type="text"
                placeholder="/ppdb"
                class="form-input font-mono text-xs"
              />
              <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                <button type="button" @click="form.cta_url = '/ppdb'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-600 cursor-pointer">/ppdb</button>
                <button type="button" @click="form.cta_url = '#profil'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-600 cursor-pointer">#profil</button>
                <button type="button" @click="form.cta_url = '#berita'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-600 cursor-pointer">#berita</button>
              </div>
            </div>
          </div>

          <!-- Status & Jadwal Tayang Opsional -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
              <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded text-emerald-600 border-slate-300 cursor-pointer" />
              <div>
                <span class="text-xs font-bold text-slate-800 block">Status Tayang Aktif</span>
                <span class="text-[10px] text-slate-500">Tampilkan di halaman utama</span>
              </div>
            </label>

            <div class="space-y-1">
              <label class="block text-xs font-bold text-slate-700">Tanggal Mulai (Opsional)</label>
              <input v-model="form.start_date" type="date" class="form-input text-xs" />
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-bold text-slate-700">Tanggal Selesai (Opsional)</label>
              <input v-model="form.end_date" type="date" class="form-input text-xs" />
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
            <button
              type="button"
              @click="closeModal"
              class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-md shadow-emerald-600/20 cursor-pointer disabled:opacity-50"
            >
              {{ submitting ? 'Menyimpan...' : (editingSlideId ? 'Simpan Perubahan' : 'Terbitkan Slide Iklan') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL ZOOM PREVIEW BROSUR -->
    <div
      v-if="previewZoomUrl"
      @click.self="previewZoomUrl = ''"
      class="fixed inset-0 z-[70] bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4"
    >
      <div class="relative max-w-3xl w-full bg-slate-900 rounded-2xl p-3 border border-white/10">
        <button
          type="button"
          @click="previewZoomUrl = ''"
          class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-white text-slate-900 flex items-center justify-center shadow-lg cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
        <img :src="previewZoomUrl" class="w-full max-h-[82vh] object-contain rounded-xl" alt="Zoom Brosur" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from '../api';
import { useToast } from '../composables/useToast';
import { useConfirm } from '../composables/useConfirm';
import {
  Megaphone,
  ExternalLink,
  Plus,
  Clock3,
  Save,
  Image as ImageIcon,
  ChevronUp,
  ChevronDown,
  Pencil,
  Trash2,
  X,
  Upload
} from 'lucide-vue-next';

const toast = useToast();
const { confirm } = useConfirm();

const loading = ref(false);
const savingConfig = ref(false);
const submitting = ref(false);
const slides = ref([]);
const previewZoomUrl = ref('');

const config = reactive({
  enabled: true,
  interval_seconds: 6,
  show_profile_slide: true
});

const showModal = ref(false);
const editingSlideId = ref(null);
const selectedFile = ref(null);
const imagePreviewUrl = ref('');
const removeImageFlag = ref(false);
const slideImageInput = ref(null);

const form = reactive({
  badge_text: 'PPDB ONLINE • PENDAFTARAN DIBUKA',
  title: '',
  description: '',
  cta_text: 'Daftar PPDB Online',
  cta_url: '/ppdb',
  is_active: true,
  start_date: '',
  end_date: ''
});

async function fetchSlides() {
  loading.value = true;
  try {
    const res = await api.get('/admin/hero-slides');
    const data = res?.data || res || {};
    slides.value = data.slides || [];
    if (data.config) {
      config.enabled = data.config.enabled !== false;
      config.interval_seconds = Number(data.config.interval_seconds || 6);
      config.show_profile_slide = data.config.show_profile_slide !== false;
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memuat daftar slide iklan PPDB.');
  } finally {
    loading.value = false;
  }
}

async function saveConfig() {
  const sec = Math.max(2, Math.min(60, Number(config.interval_seconds) || 6));
  config.interval_seconds = sec;
  savingConfig.value = true;
  try {
    const res = await api.post('/admin/hero-slides/config', {
      enabled: Boolean(config.enabled),
      interval_seconds: sec,
      show_profile_slide: Boolean(config.show_profile_slide)
    });
    toast.success(res?.message || 'Pengaturan timer slide berhasil disimpan!');
  } catch (err) {
    if (err.response?.status !== 422) {
      toast.error(err.response?.data?.message || 'Gagal menyimpan pengaturan timer.');
    }
  } finally {
    savingConfig.value = false;
  }
}

function openCreateModal() {
  editingSlideId.value = null;
  selectedFile.value = null;
  imagePreviewUrl.value = '';
  removeImageFlag.value = false;
  form.badge_text = 'PPDB ONLINE • PENDAFTARAN DIBUKA';
  form.title = '';
  form.description = '';
  form.cta_text = 'Daftar PPDB Online';
  form.cta_url = '/ppdb';
  form.is_active = true;
  form.start_date = '';
  form.end_date = '';
  showModal.value = true;
}

function openEditModal(slide) {
  editingSlideId.value = slide.id;
  selectedFile.value = null;
  imagePreviewUrl.value = slide.image_url || '';
  removeImageFlag.value = false;
  form.badge_text = slide.badge_text || '';
  form.title = slide.title || '';
  form.description = slide.description || '';
  form.cta_text = slide.cta_text || '';
  form.cta_url = slide.cta_url || '/ppdb';
  form.is_active = Boolean(slide.is_active);
  form.start_date = slide.start_date ? String(slide.start_date).slice(0, 10) : '';
  form.end_date = slide.end_date ? String(slide.end_date).slice(0, 10) : '';
  showModal.value = true;
}

function closeModal() {
  showModal.value = false;
}

function onImageSelected(e) {
  const file = e.target.files?.[0];
  if (!file) return;
  selectedFile.value = file;
  removeImageFlag.value = false;
  imagePreviewUrl.value = URL.createObjectURL(file);
}

function clearSelectedImage() {
  selectedFile.value = null;
  imagePreviewUrl.value = '';
  removeImageFlag.value = true;
  if (slideImageInput.value) {
    slideImageInput.value.value = '';
  }
}

async function submitSlide() {
  if (!form.title.trim()) {
    toast.warning('Judul iklan PPDB wajib diisi.');
    return;
  }

  submitting.value = true;
  try {
    const fd = new FormData();
    fd.append('badge_text', form.badge_text || '');
    fd.append('title', form.title.trim());
    fd.append('description', form.description || '');
    fd.append('cta_text', form.cta_text || '');
    fd.append('cta_url', form.cta_url || '');
    fd.append('is_active', form.is_active ? '1' : '0');
    if (form.start_date) fd.append('start_date', form.start_date);
    if (form.end_date) fd.append('end_date', form.end_date);
    if (selectedFile.value) fd.append('image', selectedFile.value);
    if (removeImageFlag.value) fd.append('remove_image', '1');

    const endpoint = editingSlideId.value
      ? `/admin/hero-slides/${editingSlideId.value}`
      : '/admin/hero-slides';
    const res = await api.postForm(endpoint, fd);

    toast.success(res?.message || 'Slide iklan PPDB berhasil disimpan!');
    showModal.value = false;
    await fetchSlides();
  } catch (err) {
    if (err.response?.status !== 422) {
      toast.error(err.response?.data?.message || 'Gagal menyimpan slide iklan.');
    }
  } finally {
    submitting.value = false;
  }
}

async function toggleSlide(slide) {
  try {
    const res = await api.post(`/admin/hero-slides/${slide.id}/toggle`);
    slide.is_active = !slide.is_active;
    toast.success(res?.message || 'Status tayang slide diperbarui.');
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal mengubah status slide.');
  }
}

async function moveSlide(idx, delta) {
  const targetIdx = idx + delta;
  if (targetIdx < 0 || targetIdx >= slides.value.length) return;
  const list = [...slides.value];
  const [moved] = list.splice(idx, 1);
  list.splice(targetIdx, 0, moved);
  slides.value = list;

  try {
    await api.post('/admin/hero-slides/reorder', {
      slide_ids: list.map((s) => s.id)
    });
    toast.success('Urutan slide diperbarui.');
  } catch (err) {
    toast.error('Gagal menyimpan urutan slide.');
    fetchSlides();
  }
}

async function deleteSlide(slide) {
  const ok = await confirm({
    title: 'Hapus Slide Iklan PPDB',
    message: `Hapus slide iklan "${slide.title}" beserta foto brosurnya? Tindakan ini tidak dapat dibatalkan.`,
    type: 'danger',
    confirmText: 'Ya, Hapus Slide',
    cancelText: 'Batal'
  });
  if (!ok) return;

  try {
    const res = await api.delete(`/admin/hero-slides/${slide.id}`);
    slides.value = slides.value.filter((s) => s.id !== slide.id);
    toast.success(res?.message || 'Slide iklan berhasil dihapus.');
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menghapus slide.');
  }
}

function formatDateRange(start, end) {
  const s = start ? String(start).slice(0, 10) : '...';
  const e = end ? String(end).slice(0, 10) : '...';
  return `${s} s.d. ${e}`;
}

onMounted(() => {
  fetchSlides();
});
</script>
