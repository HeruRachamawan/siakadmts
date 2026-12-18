<template>
  <div
    class="relative w-full bg-[#032218] border-b border-emerald-900/60 pt-24 pb-12 sm:pt-32 sm:pb-16 overflow-hidden font-inter text-white"
    @mouseenter="isHovered = true"
    @mouseleave="isHovered = false"
    @touchstart.passive="onHeroTouchStart"
    @touchend.passive="onHeroTouchEnd"
  >
    <!-- Subtle Elegant Grid Pattern -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#064e3b15_1px,transparent_1px),linear-gradient(to_bottom,#064e3b15_1px,transparent_1px)] bg-[size:4rem_4rem] pointer-events-none opacity-70"></div>

    <!-- Soft Organic Gradient Wash -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-emerald-600/10 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-teal-500/10 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <Transition :name="slideDirection === 'next' ? 'hero-slide-next' : 'hero-slide-prev'" mode="out-in">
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
            <div class="hero-stagger-1 inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-400/15 border border-amber-400/50 text-amber-200 text-xs font-bold shadow-xs">
              <Megaphone class="w-3.5 h-3.5 text-amber-300 animate-pulse" />
              <span class="tracking-wider uppercase text-[11px] font-black text-amber-200">
                {{ currentSlide.badge_text || `PPDB ONLINE T.A. ${activeAcademicYearText}` }}
              </span>
            </div>

            <div class="hero-stagger-2 space-y-3">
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

            <div class="hero-stagger-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2 flex-wrap">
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

          <!-- RIGHT COLUMN: Interactive 3D Brochure Poster Showcase -->
          <div class="lg:col-span-6 hero-stagger-card">
            <div
              v-if="currentSlideImageUrl"
              class="hero-perspective-wrap"
              @mousemove="handleCardMouseMove"
              @mouseleave="handleCardMouseLeave"
            >
              <div
                :style="cardTiltStyle"
                class="bg-gradient-to-b from-emerald-900/55 via-emerald-950/90 to-slate-950/95 rounded-3xl border border-emerald-600/50 p-3 sm:p-4 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.65)] relative group overflow-hidden will-change-transform"
                :class="tiltState.hovering ? '' : 'hero-card-float'"
              >
                <!-- Interactive Glossy Glare Layer -->
                <div
                  class="absolute inset-0 pointer-events-none transition-opacity duration-300 rounded-3xl z-20"
                  :style="cardGlareStyle"
                ></div>

                <div
                  @click="openBrochureLightbox(currentSlide)"
                  class="relative rounded-2xl overflow-hidden bg-slate-950 border border-emerald-700/50 cursor-zoom-in flex items-center justify-center min-h-[260px] max-h-[420px] p-2.5 sm:p-3.5"
                >
                  <!-- Ambient Blurred Backdrop Layer (Eliminates Empty Dark Sidebars) -->
                  <img
                    :src="currentSlideImageUrl"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 w-full h-full object-cover scale-125 blur-2xl opacity-45 brightness-75 saturate-150 pointer-events-none select-none transition-transform duration-700 ease-out group-hover:scale-[1.32]"
                  />
                  <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/15 to-emerald-950/35 pointer-events-none"></div>

                  <!-- Shimmer Light Sweep on Hover -->
                  <div class="hero-shine-sweep pointer-events-none z-20"></div>

                  <!-- Main Sharp Brochure Image -->
                  <img
                    :src="currentSlideImageUrl"
                    :alt="currentSlide.title"
                    class="relative z-10 w-full max-h-[390px] object-contain rounded-xl drop-shadow-[0_18px_32px_rgba(0,0,0,0.6)] transition-transform duration-500 ease-out group-hover:scale-[1.035]"
                  />

                  <div class="absolute bottom-3 right-3 z-20 px-3 py-1.5 rounded-xl bg-slate-950/80 group-hover:bg-amber-400 group-hover:text-slate-950 backdrop-blur-md border border-white/20 group-hover:border-amber-300 text-[11px] font-bold text-white flex items-center gap-1.5 shadow-lg transition-all duration-300">
                    <ZoomIn class="w-3.5 h-3.5 text-amber-300 group-hover:text-slate-950 transition-colors" />
                    <span>Klik Brosur untuk Zoom</span>
                  </div>
                </div>

                <div class="relative z-20 flex items-center justify-between gap-3 pt-3 px-1 text-[11px] text-emerald-200/85">
                  <span class="font-semibold truncate flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse flex-shrink-0"></span>
                    <span class="truncate">{{ currentSlide.badge_text || 'Brosur Resmi PPDB Madrasah' }}</span>
                  </span>
                  <a
                    :href="currentSlideImageUrl"
                    :download="`Brosur_${slugify(currentSlide.title)}.jpg`"
                    @click.stop
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-800/80 hover:bg-emerald-700 text-white font-bold transition-all active:scale-95 flex-shrink-0 border border-emerald-600/50"
                  >
                    <Download class="w-3 h-3" />
                    <span>Unduh Brosur</span>
                  </a>
                </div>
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

    <!-- LIGHTBOX MODAL INTERAKTIF UNTUK ZOOM BROSUR PPDB -->
    <Teleport to="body">
      <Transition name="lightbox-fade">
        <div
          v-if="brochureLightbox"
          @click.self="closeBrochureLightbox"
          class="fixed inset-0 z-[100] bg-slate-950/92 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
        >
          <div class="relative max-w-5xl w-full flex flex-col items-center space-y-3 sm:space-y-4">
            <!-- Header & Controls -->
            <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white bg-white/5 border border-white/10 rounded-2xl px-4 py-3 backdrop-blur-md">
              <div class="min-w-0">
                <span class="text-[10px] font-black uppercase tracking-wider text-amber-300 block">
                  {{ brochureLightbox.badge_text || 'Brosur Resmi PPDB' }}
                </span>
                <h3 class="text-sm sm:text-base font-bold truncate">{{ brochureLightbox.title }}</h3>
              </div>

              <div class="flex items-center gap-2 flex-wrap justify-end flex-shrink-0">
                <!-- Zoom Controls -->
                <div class="flex items-center gap-1 bg-slate-900/90 border border-white/15 rounded-xl p-1">
                  <button
                    type="button"
                    @click="adjustLightboxZoom(-0.5)"
                    :disabled="lightboxZoom <= 1"
                    class="w-8 h-8 rounded-lg hover:bg-white/10 disabled:opacity-40 flex items-center justify-center text-white transition-colors cursor-pointer disabled:cursor-not-allowed"
                    title="Perkecil"
                  >
                    <ZoomOut class="w-4 h-4" />
                  </button>
                  <span class="px-2 text-[11px] font-mono font-bold text-amber-300 min-w-[46px] text-center">
                    {{ Math.round(lightboxZoom * 100) }}%
                  </span>
                  <button
                    type="button"
                    @click="adjustLightboxZoom(0.5)"
                    :disabled="lightboxZoom >= 2.5"
                    class="w-8 h-8 rounded-lg hover:bg-white/10 disabled:opacity-40 flex items-center justify-center text-white transition-colors cursor-pointer disabled:cursor-not-allowed"
                    title="Perbesar"
                  >
                    <ZoomIn class="w-4 h-4" />
                  </button>
                  <button
                    v-if="lightboxZoom > 1"
                    type="button"
                    @click="resetLightboxView"
                    class="w-8 h-8 rounded-lg hover:bg-white/10 flex items-center justify-center text-emerald-300 transition-colors cursor-pointer"
                    title="Reset Zoom"
                  >
                    <RotateCcw class="w-3.5 h-3.5" />
                  </button>
                </div>

                <!-- Navigation inside Lightbox if multiple brochures -->
                <div v-if="brochureSlidesList.length > 1" class="flex items-center gap-1 bg-slate-900/90 border border-white/15 rounded-xl p-1">
                  <button
                    type="button"
                    @click="navigateLightbox(-1)"
                    class="w-8 h-8 rounded-lg hover:bg-white/10 flex items-center justify-center text-white transition-colors cursor-pointer"
                    title="Brosur Sebelumnya (←)"
                  >
                    <ChevronLeft class="w-4 h-4" />
                  </button>
                  <span class="px-1.5 text-[11px] font-mono text-white/80">
                    {{ currentLightboxBrochureIndex + 1 }}/{{ brochureSlidesList.length }}
                  </span>
                  <button
                    type="button"
                    @click="navigateLightbox(1)"
                    class="w-8 h-8 rounded-lg hover:bg-white/10 flex items-center justify-center text-white transition-colors cursor-pointer"
                    title="Brosur Berikutnya (→)"
                  >
                    <ChevronRight class="w-4 h-4" />
                  </button>
                </div>

                <a
                  :href="brochureLightbox.imageUrl"
                  :download="`Brosur_${slugify(brochureLightbox.title)}.jpg`"
                  class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center gap-1.5 transition-colors"
                >
                  <Download class="w-4 h-4" />
                  <span class="hidden sm:inline">Unduh Brosur</span>
                </a>
                <button
                  type="button"
                  @click="closeBrochureLightbox"
                  class="w-9 h-9 rounded-xl bg-white/15 hover:bg-rose-500/80 text-white flex items-center justify-center cursor-pointer transition-colors"
                  title="Tutup (Esc)"
                >
                  <X class="w-5 h-5" />
                </button>
              </div>
            </div>

            <!-- Interactive Zoom & Pan Canvas -->
            <div
              ref="lightboxStageRef"
              class="relative w-full h-[76vh] rounded-2xl overflow-hidden bg-slate-900/95 border border-white/15 shadow-2xl flex items-center justify-center select-none"
              :class="lightboxZoom > 1 ? (lightboxPan.dragging ? 'cursor-grabbing' : 'cursor-grab') : 'cursor-zoom-in'"
              @mousedown="onLightboxMouseDown"
              @mousemove="onLightboxMouseMove"
              @mouseup="onLightboxMouseUp"
              @mouseleave="onLightboxMouseUp"
              @click="onLightboxImageClick"
            >
              <!-- Subtle Ambient Glow Behind Lightbox Poster -->
              <img
                :src="brochureLightbox.imageUrl"
                alt=""
                aria-hidden="true"
                class="absolute inset-0 w-full h-full object-cover blur-3xl opacity-25 scale-125 pointer-events-none"
              />

              <Transition :name="lightboxDirection === 'next' ? 'hero-slide-next' : 'hero-slide-prev'" mode="out-in">
                <img
                  :key="brochureLightbox.imageUrl"
                  :src="brochureLightbox.imageUrl"
                  :alt="brochureLightbox.title"
                  draggable="false"
                  :style="lightboxImageStyle"
                  class="relative z-10 max-w-[96%] max-h-[72vh] object-contain rounded-xl shadow-2xl will-change-transform"
                />
              </Transition>

              <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 px-3 py-1 rounded-full bg-slate-950/75 border border-white/15 text-[10px] sm:text-[11px] text-white/80 backdrop-blur-md pointer-events-none whitespace-nowrap">
                {{ lightboxZoom > 1 ? 'Tahan & geser gambar untuk membaca detail • Klik Reset untuk kembali' : 'Klik gambar untuk Zoom 175% • Gunakan tombol + / − di atas' }}
              </div>
            </div>
          </div>
        </div>
      </Transition>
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
  ZoomOut,
  RotateCcw,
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
const slideDirection = ref('next');
const isHovered = ref(false);
const brochureLightbox = ref(null);
const lightboxZoom = ref(1);
const lightboxDirection = ref('next');
const lightboxStageRef = ref(null);
const lightboxPan = reactive({
  x: 0,
  y: 0,
  dragging: false,
  moved: false,
  startX: 0,
  startY: 0,
  originX: 0,
  originY: 0
});
const tiltState = reactive({
  rotateX: 0,
  rotateY: 0,
  glareX: 50,
  glareY: 50,
  hovering: false
});
let touchStartX = 0;
let touchStartY = 0;
const elapsedMs = ref(0);
let tickTimer = null;

const brochureSlidesList = computed(() => {
  return slidesList.value
    .filter((s) => s.type === 'promo' && getStorageUrl(s.image_url || s.image_path || ''))
    .map((s) => ({
      id: s.id,
      title: s.title,
      badge_text: s.badge_text,
      imageUrl: getStorageUrl(s.image_url || s.image_path || '')
    }));
});

const currentLightboxBrochureIndex = computed(() => {
  if (!brochureLightbox.value || !brochureSlidesList.value.length) return 0;
  const idx = brochureSlidesList.value.findIndex((b) => b.imageUrl === brochureLightbox.value.imageUrl);
  return idx >= 0 ? idx : 0;
});

const cardTiltStyle = computed(() => ({
  transform: `rotateX(${tiltState.rotateX}deg) rotateY(${tiltState.rotateY}deg)`,
  transition: tiltState.hovering
    ? 'transform 0.12s ease-out, box-shadow 0.25s ease'
    : 'transform 0.55s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.4s ease'
}));

const cardGlareStyle = computed(() => ({
  opacity: tiltState.hovering ? 1 : 0,
  background: `radial-gradient(circle at ${tiltState.glareX}% ${tiltState.glareY}%, rgba(255, 255, 255, 0.16), transparent 58%)`
}));

const lightboxImageStyle = computed(() => ({
  transform: `translate3d(${lightboxPan.x}px, ${lightboxPan.y}px, 0) scale(${lightboxZoom.value})`,
  transition: lightboxPan.dragging ? 'none' : 'transform 0.28s cubic-bezier(0.22, 1, 0.36, 1)'
}));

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

function handleCardMouseMove(e) {
  const el = e.currentTarget;
  if (!el) return;
  const rect = el.getBoundingClientRect();
  const x = (e.clientX - rect.left) / rect.width;
  const y = (e.clientY - rect.top) / rect.height;
  tiltState.hovering = true;
  tiltState.rotateY = Number(((x - 0.5) * 9).toFixed(2));
  tiltState.rotateX = Number(((0.5 - y) * 9).toFixed(2));
  tiltState.glareX = Math.round(x * 100);
  tiltState.glareY = Math.round(y * 100);
}

function handleCardMouseLeave() {
  tiltState.hovering = false;
  tiltState.rotateX = 0;
  tiltState.rotateY = 0;
}

function onHeroTouchStart(e) {
  if (!e.touches || !e.touches.length) return;
  touchStartX = e.touches[0].clientX;
  touchStartY = e.touches[0].clientY;
}

function onHeroTouchEnd(e) {
  if (brochureLightbox.value || !e.changedTouches || !e.changedTouches.length) return;
  const dx = e.changedTouches[0].clientX - touchStartX;
  const dy = e.changedTouches[0].clientY - touchStartY;
  if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.2) {
    if (dx < 0) {
      nextSlide();
    } else {
      prevSlide();
    }
  }
}

function nextSlide() {
  if (slidesList.value.length <= 1) return;
  slideDirection.value = 'next';
  activeSlideIndex.value = (activeSlideIndex.value + 1) % slidesList.value.length;
  resetTimer();
}

function prevSlide() {
  if (slidesList.value.length <= 1) return;
  slideDirection.value = 'prev';
  activeSlideIndex.value = (activeSlideIndex.value - 1 + slidesList.value.length) % slidesList.value.length;
  resetTimer();
}

function goToSlide(idx) {
  if (idx === activeSlideIndex.value) return;
  slideDirection.value = idx > activeSlideIndex.value ? 'next' : 'prev';
  activeSlideIndex.value = idx;
  resetTimer();
}

function resetLightboxView() {
  lightboxZoom.value = 1;
  lightboxPan.x = 0;
  lightboxPan.y = 0;
  lightboxPan.dragging = false;
  lightboxPan.moved = false;
}

function adjustLightboxZoom(delta) {
  const next = Math.max(1, Math.min(2.5, Number((lightboxZoom.value + delta).toFixed(2))));
  lightboxZoom.value = next;
  if (next <= 1) {
    lightboxPan.x = 0;
    lightboxPan.y = 0;
  }
}

function openBrochureLightbox(slide) {
  const imageUrl = getStorageUrl(slide?.image_url || slide?.image_path || '');
  if (!imageUrl) return;
  resetLightboxView();
  lightboxDirection.value = 'next';
  brochureLightbox.value = {
    id: slide.id,
    title: slide.title,
    badge_text: slide.badge_text,
    imageUrl
  };
}

function navigateLightbox(step) {
  const list = brochureSlidesList.value;
  if (list.length <= 1) return;
  lightboxDirection.value = step >= 0 ? 'next' : 'prev';
  const nextIdx = (currentLightboxBrochureIndex.value + step + list.length) % list.length;
  resetLightboxView();
  brochureLightbox.value = { ...list[nextIdx] };
}

function onLightboxMouseDown(e) {
  if (lightboxZoom.value <= 1) return;
  lightboxPan.dragging = true;
  lightboxPan.moved = false;
  lightboxPan.startX = e.clientX;
  lightboxPan.startY = e.clientY;
  lightboxPan.originX = lightboxPan.x;
  lightboxPan.originY = lightboxPan.y;
}

function onLightboxMouseMove(e) {
  if (!lightboxPan.dragging) return;
  const dx = e.clientX - lightboxPan.startX;
  const dy = e.clientY - lightboxPan.startY;
  if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
    lightboxPan.moved = true;
  }
  const limit = 380;
  lightboxPan.x = Math.max(-limit, Math.min(limit, lightboxPan.originX + dx));
  lightboxPan.y = Math.max(-limit, Math.min(limit, lightboxPan.originY + dy));
}

function onLightboxMouseUp() {
  lightboxPan.dragging = false;
}

function onLightboxImageClick() {
  if (lightboxPan.moved) {
    lightboxPan.moved = false;
    return;
  }
  if (lightboxZoom.value > 1) {
    resetLightboxView();
  } else {
    lightboxZoom.value = 1.75;
  }
}

function closeBrochureLightbox() {
  brochureLightbox.value = null;
  resetLightboxView();
}

function handleHeroKeydown(e) {
  if (!brochureLightbox.value) return;
  if (e.key === 'Escape') {
    closeBrochureLightbox();
  } else if (e.key === 'ArrowRight') {
    navigateLightbox(1);
  } else if (e.key === 'ArrowLeft') {
    navigateLightbox(-1);
  }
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
  window.addEventListener('keydown', handleHeroKeydown);
});

onUnmounted(() => {
  if (tickTimer) clearInterval(tickTimer);
  window.removeEventListener('keydown', handleHeroKeydown);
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
/* Directional Horizontal Slide + Smooth Blur Transition */
.hero-slide-next-enter-active,
.hero-slide-prev-enter-active {
  transition: opacity 0.45s cubic-bezier(0.22, 1, 0.36, 1),
    transform 0.45s cubic-bezier(0.22, 1, 0.36, 1),
    filter 0.45s ease;
}
.hero-slide-next-leave-active,
.hero-slide-prev-leave-active {
  transition: opacity 0.28s ease-in,
    transform 0.28s ease-in,
    filter 0.28s ease-in;
}

.hero-slide-next-enter-from {
  opacity: 0;
  transform: translate3d(34px, 0, 0) scale(0.985);
  filter: blur(4px);
}
.hero-slide-next-leave-to {
  opacity: 0;
  transform: translate3d(-28px, 0, 0) scale(0.985);
  filter: blur(3px);
}

.hero-slide-prev-enter-from {
  opacity: 0;
  transform: translate3d(-34px, 0, 0) scale(0.985);
  filter: blur(4px);
}
.hero-slide-prev-leave-to {
  opacity: 0;
  transform: translate3d(28px, 0, 0) scale(0.985);
  filter: blur(3px);
}

/* Staggered Micro-Entrance on Active Slide */
.hero-stagger-1 {
  animation: heroRiseIn 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.hero-stagger-2 {
  animation: heroRiseIn 0.54s cubic-bezier(0.22, 1, 0.36, 1) 0.06s both;
}
.hero-stagger-3 {
  animation: heroRiseIn 0.58s cubic-bezier(0.22, 1, 0.36, 1) 0.12s both;
}
.hero-stagger-card {
  animation: heroCardPopIn 0.62s cubic-bezier(0.22, 1, 0.36, 1) 0.08s both;
}

@keyframes heroRiseIn {
  from {
    opacity: 0;
    transform: translate3d(0, 12px, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

@keyframes heroCardPopIn {
  from {
    opacity: 0;
    transform: translate3d(0, 16px, 0) scale(0.96);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0) scale(1);
  }
}

/* 3D Perspective & Idle Floating Brochure Card */
.hero-perspective-wrap {
  perspective: 1100px;
}

.hero-card-float {
  animation: heroFloatSoft 5.5s ease-in-out infinite;
}

@keyframes heroFloatSoft {
  0%, 100% {
    transform: translate3d(0, 0, 0);
  }
  50% {
    transform: translate3d(0, -5px, 0);
  }
}

/* Glossy Shimmer Light Sweep Across Brochure on Hover */
.hero-shine-sweep {
  position: absolute;
  top: -20%;
  left: -75%;
  width: 50%;
  height: 140%;
  background: linear-gradient(
    115deg,
    transparent 0%,
    rgba(255, 255, 255, 0.03) 35%,
    rgba(255, 255, 255, 0.22) 50%,
    rgba(255, 255, 255, 0.03) 65%,
    transparent 100%
  );
  transform: skewX(-18deg);
  transition: left 0.85s cubic-bezier(0.22, 1, 0.36, 1);
}

.group:hover .hero-shine-sweep {
  left: 135%;
}

/* Lightbox Smooth Pop-In */
.lightbox-fade-enter-active,
.lightbox-fade-leave-active {
  transition: opacity 0.28s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
}

.lightbox-fade-enter-from,
.lightbox-fade-leave-to {
  opacity: 0;
  transform: scale(0.96);
}

@media (prefers-reduced-motion: reduce) {
  .hero-card-float,
  .hero-stagger-1,
  .hero-stagger-2,
  .hero-stagger-3,
  .hero-stagger-card {
    animation: none !important;
  }
}
</style>
