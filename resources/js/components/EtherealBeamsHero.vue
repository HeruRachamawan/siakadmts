<template>
  <div
    class="relative w-full bg-[#032218] border-b border-emerald-900/60 pt-24 pb-12 sm:pt-32 sm:pb-16 overflow-hidden font-inter text-white"
    @mouseenter="isHovered = true"
    @mouseleave="isHovered = false"
  >
    <!-- Subtle Elegant Grid Pattern -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#064e3b15_1px,transparent_1px),linear-gradient(to_bottom,#064e3b15_1px,transparent_1px)] bg-[size:4rem_4rem] pointer-events-none opacity-70"></div>

    <!-- Soft Organic Gradient Wash -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-emerald-600/10 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-teal-500/10 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <Transition name="hero-slide" mode="out-in">
        <!-- SLIDE TYPE 1: PROFIL MADRASAH UTAMA (DEFAULT) -->
        <div
          v-if="currentSlide.type === 'profile'"
          key="hero-profile-slide"
          class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center"
        >
          <!-- LEFT COLUMN: Authentic School Proposition & CTA -->
          <div class="lg:col-span-7 text-left space-y-6">
            <!-- Official Accreditation & Academic Year Badge -->
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-900/70 border border-emerald-700/60 text-emerald-200 text-xs font-semibold shadow-xs">
              <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
              <span class="tracking-wider uppercase text-[11px] font-bold text-white">{{ accreditationText }}</span>
              <span class="text-emerald-500">&bull;</span>
              <span class="text-emerald-300 font-medium">T.A. {{ activeAcademicYearText }}</span>
            </div>

            <!-- Main Dynamic Human-Centered Headline -->
            <div class="space-y-3">
              <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight leading-[1.18] font-lexend whitespace-pre-line">
                <template v-if="settings.hero_title">
                  {{ settings.hero_title }}
                </template>
                <template v-else>
                  Mendidik Generasi Qur'ani, <br class="hidden sm:inline" />
                  <span class="text-emerald-300 font-extrabold">Berakhlak Mulia &amp; Unggul</span> di Era Digital.
                </template>
              </h1>
              <p class="text-xs sm:text-base text-emerald-100/80 max-w-2xl font-normal leading-relaxed whitespace-pre-line">
                {{ settings.hero_description || `Selamat datang di portal resmi ${settings.app_name || 'MTs Al - Hasanah'}. Lembaga pendidikan madrasah terpadu yang memadukan penguatan karakter keislaman, tahfidzul qur'an, dan sains teknologi modern.` }}
              </p>
            </div>

            <!-- 3 Key Value Pills -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1">
              <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-emerald-950/60 border border-emerald-800/60 text-emerald-100 text-xs">
                <BookOpen class="w-4 h-4 text-emerald-400 flex-shrink-0" />
                <span class="font-medium">Tahfidz &amp; Bimbingan Ibadah</span>
              </div>
              <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-emerald-950/60 border border-emerald-800/60 text-emerald-100 text-xs">
                <GraduationCap class="w-4 h-4 text-emerald-400 flex-shrink-0" />
                <span class="font-medium">Kurikulum Merdeka &amp; Kemenag</span>
              </div>
              <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-emerald-950/60 border border-emerald-800/60 text-emerald-100 text-xs">
                <Sparkles class="w-4 h-4 text-emerald-400 flex-shrink-0" />
                <span class="font-medium">Ujian CBT &amp; Rapor Digital</span>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
              <RouterLink
                to="/ppdb"
                class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl text-xs sm:text-sm font-black bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-200 text-slate-950 shadow-md shadow-amber-400/20 transition-all duration-200 active:scale-95 cursor-pointer"
              >
                <UserPlus class="w-4 h-4 text-slate-950" />
                <span>Daftar Siswa Baru (PPDB Online)</span>
                <ArrowRight class="w-4 h-4 text-slate-950" />
              </RouterLink>

              <a
                href="#profil"
                class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl text-xs sm:text-sm font-bold bg-emerald-900/60 hover:bg-emerald-900/90 text-white border border-emerald-700/60 transition-all duration-200 active:scale-95 cursor-pointer"
              >
                <span>Profil &amp; Visi Misi</span>
                <ChevronRight class="w-4 h-4 text-emerald-300" />
              </a>
            </div>
          </div>

          <!-- RIGHT COLUMN: Prestigious Academic Card with Real Metrics -->
          <div class="lg:col-span-5">
            <div class="bg-gradient-to-b from-emerald-900/40 to-emerald-950/80 rounded-3xl border border-emerald-700/60 p-5 sm:p-7 shadow-2xl relative space-y-6">
              <!-- Card Header: Madrasah Identity -->
              <div class="flex items-center justify-between border-b border-emerald-800/80 pb-4">
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 rounded-2xl bg-white p-2 flex items-center justify-center shadow-md">
                    <img v-if="settings.app_logo" :src="getStorageUrl(settings.app_logo)" class="w-full h-full object-contain" alt="Logo Madrasah" />
                    <School v-else class="w-6 h-6 text-emerald-800" />
                  </div>
                  <div>
                    <h3 class="text-sm font-black text-white uppercase tracking-wider font-lexend">{{ settings.app_name || 'MTs Al - Hasanah' }}</h3>
                    <p class="text-[11px] text-emerald-300 font-medium">NSM / NPSN Resmi Kemenag</p>
                  </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 uppercase">
                  Aktif
                </span>
              </div>

              <!-- Stats Showcase -->
              <div class="grid grid-cols-3 gap-3">
                <div class="bg-emerald-950/80 rounded-2xl border border-emerald-800/60 p-3.5 text-center">
                  <p class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider">Siswa Aktif</p>
                  <p class="text-2xl font-black text-white font-lexend mt-1">{{ animatedStats.students }}</p>
                  <p class="text-[9px] text-emerald-300/60 mt-0.5">Peserta Didik</p>
                </div>

                <div class="bg-emerald-950/80 rounded-2xl border border-emerald-800/60 p-3.5 text-center">
                  <p class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider">Dewan Guru</p>
                  <p class="text-2xl font-black text-white font-lexend mt-1">{{ animatedStats.teachers }}</p>
                  <p class="text-[9px] text-emerald-300/60 mt-0.5">Pendidik &amp; Staf</p>
                </div>

                <div class="bg-emerald-950/80 rounded-2xl border border-emerald-800/60 p-3.5 text-center">
                  <p class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider">Rombel</p>
                  <p class="text-2xl font-black text-white font-lexend mt-1">{{ animatedStats.classes }}</p>
                  <p class="text-[9px] text-emerald-300/60 mt-0.5">Rombel Utama</p>
                </div>
              </div>

              <!-- Operational & Location Detail -->
              <div class="space-y-2.5 text-xs text-emerald-100/90 bg-emerald-950/60 rounded-2xl border border-emerald-800/60 p-4">
                <div class="flex items-start gap-2.5">
                  <MapPin class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                  <span class="leading-relaxed">{{ currentAddress }}</span>
                </div>
                <div class="flex items-center gap-2.5 pt-1 border-t border-emerald-900/80">
                  <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                  <span class="font-medium text-[11px] text-emerald-200">KBM Reguler: Senin &ndash; Sabtu | Pukul 07.00 &ndash; 15.00 WIB</span>
                </div>
              </div>

              <!-- Portal Login Quick Access -->
              <div class="pt-1">
                <RouterLink
                  to="/login"
                  class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-emerald-700/80 hover:bg-emerald-600 text-white font-bold text-xs transition-colors shadow-sm cursor-pointer"
                >
                  <span>Masuk ke Portal Akademik (Siswa &amp; Guru)</span>
                  <ArrowRight class="w-3.5 h-3.5" />
                </RouterLink>
              </div>
            </div>
          </div>
        </div>

        <!-- SLIDE TYPE 2: IKLAN PPDB & BROSUR DINAMIS (DARI ADMIN) -->
        <div
          v-else
          :key="'hero-promo-slide-' + currentSlide.id"
          class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center"
        >
          <!-- LEFT COLUMN: Promo Badge, Headline, Description & CTA -->
          <div class="lg:col-span-6 text-left space-y-5">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-400/15 border border-amber-400/50 text-amber-200 text-xs font-bold shadow-xs">
              <Megaphone class="w-3.5 h-3.5 text-amber-300 animate-pulse" />
              <span class="tracking-wider uppercase text-[11px] font-black text-amber-200">
                {{ currentSlide.badge_text || `PPDB ONLINE T.A. ${activeAcademicYearText}` }}
              </span>
            </div>

            <div class="space-y-3">
              <h1 class="text-3xl sm:text-4xl lg:text-[2.75rem] font-black text-white tracking-tight leading-[1.18] font-lexend whitespace-pre-line">
                {{ currentSlide.title }}
              </h1>
              <p
                v-if="currentSlide.description"
                class="text-xs sm:text-base text-emerald-100/85 max-w-2xl font-normal leading-relaxed whitespace-pre-line"
              >
                {{ currentSlide.description }}
              </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2 flex-wrap">
              <component
                :is="isInternalRoute(currentSlide.cta_url) ? 'RouterLink' : 'a'"
                v-if="currentSlide.cta_text || currentSlide.cta_url"
                :to="isInternalRoute(currentSlide.cta_url) ? (currentSlide.cta_url || '/ppdb') : undefined"
                :href="!isInternalRoute(currentSlide.cta_url) ? (currentSlide.cta_url || '/ppdb') : undefined"
                :target="isExternalUrl(currentSlide.cta_url) ? '_blank' : undefined"
                :rel="isExternalUrl(currentSlide.cta_url) ? 'noopener noreferrer' : undefined"
                class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl text-xs sm:text-sm font-black bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-200 text-slate-950 shadow-md shadow-amber-400/20 transition-all duration-200 active:scale-95 cursor-pointer"
              >
                <UserPlus class="w-4 h-4 text-slate-950" />
                <span>{{ currentSlide.cta_text || 'Daftar PPDB Online' }}</span>
                <ArrowRight class="w-4 h-4 text-slate-950" />
              </component>

              <button
                v-if="currentSlideImageUrl"
                type="button"
                @click="openBrochureLightbox(currentSlide)"
                class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl text-xs sm:text-sm font-bold bg-emerald-900/70 hover:bg-emerald-800/90 text-white border border-emerald-600/60 transition-all duration-200 active:scale-95 cursor-pointer"
              >
                <ZoomIn class="w-4 h-4 text-emerald-300" />
                <span>Perbesar Brosur</span>
              </button>
            </div>
          </div>

          <!-- RIGHT COLUMN: Brochure Poster Showcase (atau Kartu Identitas bila tanpa foto) -->
          <div class="lg:col-span-6">
            <div
              v-if="currentSlideImageUrl"
              class="bg-gradient-to-b from-emerald-900/50 to-emerald-950/90 rounded-3xl border border-emerald-700/60 p-3 sm:p-4 shadow-2xl relative group"
            >
              <div
                @click="openBrochureLightbox(currentSlide)"
                class="relative rounded-2xl overflow-hidden bg-slate-950/70 border border-emerald-800/60 cursor-zoom-in flex items-center justify-center min-h-[240px] max-h-[410px]"
              >
                <img
                  :src="currentSlideImageUrl"
                  :alt="currentSlide.title"
                  class="w-full max-h-[400px] object-contain transition-transform duration-500 group-hover:scale-[1.02]"
                />
                <div class="absolute bottom-3 right-3 px-3 py-1.5 rounded-xl bg-slate-950/80 backdrop-blur-md border border-white/15 text-[11px] font-bold text-white flex items-center gap-1.5 shadow-lg">
                  <ZoomIn class="w-3.5 h-3.5 text-amber-300" />
                  <span>Klik untuk Zoom Brosur</span>
                </div>
              </div>

              <div class="flex items-center justify-between gap-3 pt-3 px-1 text-[11px] text-emerald-200/80">
                <span class="font-semibold truncate">{{ currentSlide.badge_text || 'Brosur Resmi PPDB Madrasah' }}</span>
                <a
                  :href="currentSlideImageUrl"
                  :download="`Brosur_${slugify(currentSlide.title)}.jpg`"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-800/70 hover:bg-emerald-700 text-white font-bold transition-colors flex-shrink-0"
                >
                  <Download class="w-3 h-3" />
                  <span>Unduh Brosur</span>
                </a>
              </div>
            </div>

            <!-- Fallback apabila Admin membuat slide iklan teks tanpa upload foto brosur -->
            <div v-else class="bg-gradient-to-b from-emerald-900/40 to-emerald-950/80 rounded-3xl border border-emerald-700/60 p-6 shadow-2xl space-y-5">
              <div class="flex items-center gap-3 border-b border-emerald-800/80 pb-4">
                <div class="w-12 h-12 rounded-2xl bg-white p-2 flex items-center justify-center shadow-md">
                  <img v-if="settings.app_logo" :src="getStorageUrl(settings.app_logo)" class="w-full h-full object-contain" alt="Logo Madrasah" />
                  <School v-else class="w-6 h-6 text-emerald-800" />
                </div>
                <div>
                  <h3 class="text-sm font-black text-white uppercase tracking-wider font-lexend">{{ settings.app_name || 'MTs Al - Hasanah' }}</h3>
                  <p class="text-[11px] text-emerald-300 font-medium">Informasi Resmi PPDB T.A. {{ activeAcademicYearText }}</p>
                </div>
              </div>
              <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-emerald-950/80 rounded-2xl border border-emerald-800/60 p-3">
                  <p class="text-[10px] font-bold text-emerald-400 uppercase">Siswa Aktif</p>
                  <p class="text-xl font-black text-white font-lexend mt-1">{{ animatedStats.students }}</p>
                </div>
                <div class="bg-emerald-950/80 rounded-2xl border border-emerald-800/60 p-3">
                  <p class="text-[10px] font-bold text-emerald-400 uppercase">Dewan Guru</p>
                  <p class="text-xl font-black text-white font-lexend mt-1">{{ animatedStats.teachers }}</p>
                </div>
                <div class="bg-emerald-950/80 rounded-2xl border border-emerald-800/60 p-3">
                  <p class="text-[10px] font-bold text-emerald-400 uppercase">Rombel</p>
                  <p class="text-xl font-black text-white font-lexend mt-1">{{ animatedStats.classes }}</p>
                </div>
              </div>
              <div class="text-xs text-emerald-100/80 bg-emerald-950/60 rounded-2xl border border-emerald-800/60 p-4 flex items-start gap-2.5">
                <MapPin class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                <span class="leading-relaxed">{{ currentAddress }}</span>
              </div>
            </div>
          </div>
        </div>
      </Transition>

      <!-- CAROUSEL CONTROLS & INDICATOR DOTS (Muncul jika slide > 1) -->
      <div
        v-if="slidesList.length > 1"
        class="mt-8 pt-5 border-t border-emerald-800/50 flex flex-col sm:flex-row items-center justify-between gap-4"
      >
        <!-- Dots / Named Pills -->
        <div class="flex items-center gap-2 flex-wrap justify-center sm:justify-start">
          <button
            v-for="(slide, idx) in slidesList"
            :key="'dot-' + slide.id"
            type="button"
            @click="goToSlide(idx)"
            class="px-3 py-1.5 rounded-full text-[11px] font-bold transition-all cursor-pointer flex items-center gap-1.5 border"
            :class="activeSlideIndex === idx
              ? 'bg-amber-400 text-slate-950 border-amber-300 shadow-md shadow-amber-400/20'
              : 'bg-emerald-900/60 hover:bg-emerald-800/80 text-emerald-100/80 border-emerald-700/60'"
          >
            <span
              class="w-1.5 h-1.5 rounded-full"
              :class="activeSlideIndex === idx ? 'bg-slate-950' : 'bg-emerald-400'"
            ></span>
            <span class="max-w-[160px] truncate">
              {{ slide.type === 'profile' ? 'Profil Madrasah' : (slide.badge_text || slide.title) }}
            </span>
          </button>
        </div>

        <!-- Prev / Next & Timer Status -->
        <div class="flex items-center gap-2">
          <span
            v-if="autoRotateEnabled"
            class="text-[10px] font-mono font-bold px-2.5 py-1 rounded-full bg-emerald-950/80 border border-emerald-800/60 text-emerald-300"
          >
            {{ isHovered ? 'Dijeda' : `Auto ${intervalSeconds}s` }}
          </span>
          <button
            type="button"
            @click="prevSlide"
            class="w-8 h-8 rounded-full bg-emerald-900/70 hover:bg-emerald-800 border border-emerald-700/60 flex items-center justify-center text-white transition-all cursor-pointer active:scale-95"
            title="Slide Sebelumnya"
          >
            <ChevronLeft class="w-4 h-4" />
          </button>
          <button
            type="button"
            @click="nextSlide"
            class="w-8 h-8 rounded-full bg-emerald-900/70 hover:bg-emerald-800 border border-emerald-700/60 flex items-center justify-center text-white transition-all cursor-pointer active:scale-95"
            title="Slide Berikutnya"
          >
            <ChevronRight class="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>

    <!-- Bottom Timer Progress Bar -->
    <div
      v-if="slidesList.length > 1 && autoRotateEnabled"
      class="absolute bottom-0 inset-x-0 h-1 bg-emerald-950/90 overflow-hidden"
    >
      <div
        class="h-full bg-gradient-to-r from-amber-400 to-emerald-400 transition-[width] duration-100 ease-linear"
        :style="{ width: progressPercent + '%' }"
      ></div>
    </div>

    <!-- LIGHTBOX MODAL UNTUK ZOOM BROSUR PPDB -->
    <Teleport to="body">
      <div
        v-if="brochureLightbox"
        @click.self="closeBrochureLightbox"
        class="fixed inset-0 z-[100] bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4 sm:p-8"
      >
        <div class="relative max-w-4xl w-full flex flex-col items-center space-y-4">
          <div class="w-full flex items-center justify-between gap-3 text-white">
            <div class="min-w-0">
              <span class="text-[10px] font-black uppercase tracking-wider text-amber-300 block">
                {{ brochureLightbox.badge_text || 'Brosur Resmi PPDB' }}
              </span>
              <h3 class="text-sm sm:text-base font-bold truncate">{{ brochureLightbox.title }}</h3>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
              <a
                :href="brochureLightbox.imageUrl"
                :download="`Brosur_${slugify(brochureLightbox.title)}.jpg`"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center gap-1.5 transition-colors"
              >
                <Download class="w-4 h-4" />
                <span>Unduh Brosur</span>
              </a>
              <button
                type="button"
                @click="closeBrochureLightbox"
                class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer transition-colors"
                title="Tutup"
              >
                <X class="w-5 h-5" />
              </button>
            </div>
          </div>

          <div class="w-full max-h-[80vh] rounded-2xl overflow-hidden bg-slate-900 border border-white/10 shadow-2xl flex items-center justify-center p-2">
            <img
              :src="brochureLightbox.imageUrl"
              :alt="brochureLightbox.title"
              class="max-w-full max-h-[76vh] object-contain rounded-xl"
            />
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue';
import {
  BookOpen,
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  School,
  GraduationCap,
  MapPin,
  Sparkles,
  UserPlus,
  Megaphone,
  ZoomIn,
  Download,
  X
} from 'lucide-vue-next';

const props = defineProps({
  settings: {
    type: Object,
    default: () => ({})
  },
  stats: {
    type: Object,
    default: () => ({ students: 0, teachers: 0, classes: 0 })
  },
  heroSlides: {
    type: Array,
    default: () => []
  },
  sliderConfig: {
    type: Object,
    default: () => ({
      enabled: true,
      interval_seconds: 6,
      show_profile_slide: true
    })
  }
});

const slidesList = computed(() => {
  const promoSlides = (props.heroSlides || []).map((s) => ({
    ...s,
    type: 'promo'
  }));
  const showProfile = props.sliderConfig?.show_profile_slide !== false || promoSlides.length === 0;
  if (showProfile) {
    return [{ id: 'default-profile', type: 'profile' }, ...promoSlides];
  }
  return promoSlides;
});

const activeSlideIndex = ref(0);
const isHovered = ref(false);
const brochureLightbox = ref(null);
const elapsedMs = ref(0);
let tickTimer = null;

const autoRotateEnabled = computed(() => props.sliderConfig?.enabled !== false);
const intervalSeconds = computed(() => {
  const sec = Number(props.sliderConfig?.interval_seconds || 6);
  return Math.max(2, Math.min(60, Number.isNaN(sec) ? 6 : sec));
});
const progressPercent = computed(() => {
  const totalMs = intervalSeconds.value * 1000;
  return Math.min(100, Math.round((elapsedMs.value / totalMs) * 100));
});

const currentSlide = computed(() => {
  if (!slidesList.value.length) return { id: 'default-profile', type: 'profile' };
  const safeIdx = activeSlideIndex.value % slidesList.value.length;
  return slidesList.value[safeIdx] || { id: 'default-profile', type: 'profile' };
});

const currentSlideImageUrl = computed(() => {
  const s = currentSlide.value;
  if (!s || s.type !== 'promo') return '';
  return getStorageUrl(s.image_url || s.image_path || '');
});

function resetTimer() {
  elapsedMs.value = 0;
}

function nextSlide() {
  if (slidesList.value.length <= 1) return;
  activeSlideIndex.value = (activeSlideIndex.value + 1) % slidesList.value.length;
  resetTimer();
}

function prevSlide() {
  if (slidesList.value.length <= 1) return;
  activeSlideIndex.value = (activeSlideIndex.value - 1 + slidesList.value.length) % slidesList.value.length;
  resetTimer();
}

function goToSlide(idx) {
  activeSlideIndex.value = idx;
  resetTimer();
}

function openBrochureLightbox(slide) {
  const imageUrl = getStorageUrl(slide?.image_url || slide?.image_path || '');
  if (!imageUrl) return;
  brochureLightbox.value = {
    title: slide.title,
    badge_text: slide.badge_text,
    imageUrl
  };
}

function closeBrochureLightbox() {
  brochureLightbox.value = null;
}

function isInternalRoute(url) {
  if (!url) return true;
  return url.startsWith('/') && !url.startsWith('//');
}

function isExternalUrl(url) {
  if (!url) return false;
  return url.startsWith('http://') || url.startsWith('https://');
}

function slugify(str) {
  return String(str || 'PPDB').replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'PPDB';
}

const accreditationText = computed(() => {
  const acc = props.settings.school_accreditation || 'Terakreditasi A';
  if (acc.toLowerCase().startsWith('akreditasi')) {
    return acc;
  }
  return `Akreditasi ${acc}`;
});

const activeAcademicYearText = computed(() => {
  return props.settings.active_academic_year?.year || '2026/2027';
});

const currentAddress = computed(() => {
  return props.settings.school_address || 'Jl. Raya Ciomas No. 123, Kabupaten Bogor, Jawa Barat 16610';
});

function getStorageUrl(path) {
  if (!path) return '';
  if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:')) {
    return path;
  }
  const cleanPath = path.replace(/^\/?storage\//, '').replace(/^\//, '');
  return `/storage/${cleanPath}`;
}

const animatedStats = reactive({
  students: 0,
  teachers: 0,
  classes: 0
});

function animateValue(key, targetValue, duration = 1200) {
  if (!targetValue || isNaN(targetValue)) {
    animatedStats[key] = 0;
    return;
  }
  const start = 0;
  const end = parseInt(targetValue, 10);
  const startTime = performance.now();

  function update(currentTime) {
    const elapsed = currentTime - startTime;
    const progress = Math.min(elapsed / duration, 1);
    const easeProgress = 1 - Math.pow(1 - progress, 3);
    animatedStats[key] = Math.floor(start + (end - start) * easeProgress);

    if (progress < 1) {
      requestAnimationFrame(update);
    } else {
      animatedStats[key] = end;
    }
  }

  requestAnimationFrame(update);
}

function runCountUp() {
  animateValue('students', props.stats.students || 0);
  animateValue('teachers', props.stats.teachers || 0);
  animateValue('classes', props.stats.classes || 0);
}

function startRotationLoop() {
  if (tickTimer) clearInterval(tickTimer);
  tickTimer = setInterval(() => {
    if (slidesList.value.length <= 1 || !autoRotateEnabled.value) return;
    if (isHovered.value || brochureLightbox.value) return;

    elapsedMs.value += 100;
    if (elapsedMs.value >= intervalSeconds.value * 1000) {
      nextSlide();
    }
  }, 100);
}

onMounted(() => {
  runCountUp();
  startRotationLoop();
});

onUnmounted(() => {
  if (tickTimer) clearInterval(tickTimer);
});

watch(
  () => props.stats,
  () => {
    runCountUp();
  },
  { deep: true }
);

watch(
  () => slidesList.value.length,
  (len) => {
    if (activeSlideIndex.value >= len) {
      activeSlideIndex.value = 0;
    }
    resetTimer();
  }
);
</script>

<style scoped>
.hero-slide-enter-active,
.hero-slide-leave-active {
  transition: opacity 0.35s ease, transform 0.35s ease;
}

.hero-slide-enter-from {
  opacity: 0;
  transform: translateY(8px);
}

.hero-slide-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
