<template>
  <div class="space-y-5 font-inter">

    <!-- Executive Page Header (Deep Madrasah Emerald - Institutional & Dignified) -->
    <div class="relative bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-950 text-white rounded-lg border border-emerald-800/80 p-5 sm:p-6 shadow-sm overflow-hidden">
      <!-- Ambient depth -->
      <div class="absolute right-0 top-0 bottom-0 w-96 bg-radial from-emerald-500/10 to-transparent pointer-events-none"></div>

      <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
          <div class="w-12 h-12 bg-white/10 rounded-md border border-white/20 p-1.5 flex items-center justify-center flex-shrink-0 shadow-inner">
            <img v-if="appSettings?.app_logo" :src="getImageUrl(appSettings.app_logo)" class="w-full h-full object-contain" alt="Logo Sekolah" />
            <School v-else class="w-6 h-6 text-emerald-300" />
          </div>
          <div>
            <div class="flex items-center gap-2 mb-0.5">
              <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Portal Utama Administrator
              </span>
              <span class="text-xs text-emerald-300/40 font-medium">&bull;</span>
              <span class="text-xs font-semibold text-emerald-200/90 font-mono tabular-nums">
                T.A. {{ activeAcademicYear?.year || '2026/2027' }}
              </span>
            </div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-white uppercase font-sans">
              {{ appSettings?.app_name || 'MTs AL - HASANAH' }}
            </h1>
            <p class="text-emerald-200/80 text-xs mt-0.5 max-w-2xl font-normal">
              {{ appSettings?.app_tagline || 'Pusat kendali operasional madrasah. Kelola data siswa, guru, mata pelajaran, dan kelas secara terpadu.' }}
            </p>
          </div>
        </div>

        <!-- Action Shortcuts -->
        <div class="flex items-center gap-2 flex-shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-emerald-800/60">
          <RouterLink to="/admin/students" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold bg-white/10 text-white border border-white/20 hover:bg-white/20 transition-colors">
            <Users class="w-3.5 h-3.5 text-emerald-200" />
            <span>Data Siswa</span>
          </RouterLink>
          <RouterLink to="/admin/print-center" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold bg-emerald-600 text-white border border-emerald-500 hover:bg-emerald-500 transition-colors shadow-2xs">
            <Printer class="w-3.5 h-3.5" />
            <span>Pusat Cetak</span>
          </RouterLink>
        </div>
      </div>
    </div>

    <!-- Metric Cards Grid (High-Density Enterprise Standard) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
      <div
        v-for="stat in stats"
        :key="stat.label"
        class="bg-white rounded-lg border border-slate-200 p-4 shadow-2xs hover:border-slate-300 transition-colors cursor-pointer flex items-center justify-between"
        @click="$router.push(stat.link)"
      >
        <div class="space-y-0.5">
          <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ stat.label }}</p>
          <p class="text-2xl font-bold tracking-tight text-slate-900 font-mono tabular-nums">
            {{ loadingStats ? '—' : stat.value }}
          </p>
        </div>
        <div :class="[stat.iconBg, 'w-9 h-9 rounded-md flex items-center justify-center flex-shrink-0 border']">
          <component :is="stat.iconComp" class="w-4 h-4" />
        </div>
      </div>
    </div>

    <!-- Rincian Siswa per Kelas (Rombel Utama & Rombel Lokal) -->
    <div class="shadcn-card p-5 space-y-4">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-semibold border border-emerald-200 flex-shrink-0">
            <School class="w-4 h-4" />
          </div>
          <div>
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">
              Jumlah Siswa per Kelas &amp; Gender
            </h3>
            <p class="text-[11px] text-slate-500 font-normal">
              Pemisahan jumlah siswa aktif (Laki-laki &amp; Perempuan) antara Rombel Utama dan Rombel Lokal.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          <!-- Tab Pemisah Rombel Utama vs Rombel Lokal -->
          <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl border border-slate-200/80">
            <button
              type="button"
              @click="classTab = 'utama'"
              :class="classTab === 'utama' ? 'bg-white text-emerald-800 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
              class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
            >
              <span>Rombel Utama</span>
              <span
                class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold"
                :class="classTab === 'utama' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
              >
                {{ classStats.utama.length }}
              </span>
            </button>
            <button
              type="button"
              @click="classTab = 'lokal'"
              :class="classTab === 'lokal' ? 'bg-white text-teal-800 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
              class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
            >
              <span>Rombel Lokal</span>
              <span
                class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold"
                :class="classTab === 'lokal' ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-600'"
              >
                {{ classStats.lokal.length }}
              </span>
            </button>
          </div>

          <!-- Toggle Kartu / Tabel -->
          <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl border border-slate-200/80">
            <button
              type="button"
              @click="classViewMode = 'grid'"
              :class="classViewMode === 'grid' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800'"
              class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-all flex items-center gap-1 cursor-pointer"
              title="Tampilan Kartu"
            >
              <LayoutGrid class="w-3.5 h-3.5" />
              <span class="hidden sm:inline">Kartu</span>
            </button>
            <button
              type="button"
              @click="classViewMode = 'table'"
              :class="classViewMode === 'table' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800'"
              class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-all flex items-center gap-1 cursor-pointer"
              title="Tampilan Tabel"
            >
              <List class="w-3.5 h-3.5" />
              <span class="hidden sm:inline">Tabel</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Strip Ringkasan Total Tab Aktif -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="rounded-lg border border-slate-200 bg-slate-50/80 px-3.5 py-2.5">
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">
            {{ classTab === 'utama' ? 'Jumlah Rombel Utama' : 'Jumlah Rombel Lokal' }}
          </p>
          <p class="text-base sm:text-lg font-bold text-slate-900 font-mono tabular-nums mt-0.5">
            {{ activeClassSummary.classes_count }} Kelas
          </p>
        </div>
        <div class="rounded-lg border border-emerald-200 bg-emerald-50/60 px-3.5 py-2.5">
          <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider">Total Siswa Aktif</p>
          <p class="text-base sm:text-lg font-bold text-emerald-900 font-mono tabular-nums mt-0.5">
            {{ activeClassSummary.total }} Siswa
          </p>
        </div>
        <div class="rounded-lg border border-sky-200 bg-sky-50/70 px-3.5 py-2.5">
          <p class="text-[10px] font-bold text-sky-700 uppercase tracking-wider">Laki-Laki (L)</p>
          <p class="text-base sm:text-lg font-bold text-sky-900 font-mono tabular-nums mt-0.5">
            {{ activeClassSummary.male }} <span class="text-xs font-semibold text-sky-700">({{ activeClassSummary.male_pct }}%)</span>
          </p>
        </div>
        <div class="rounded-lg border border-rose-200 bg-rose-50/70 px-3.5 py-2.5">
          <p class="text-[10px] font-bold text-rose-700 uppercase tracking-wider">Perempuan (P)</p>
          <p class="text-base sm:text-lg font-bold text-rose-900 font-mono tabular-nums mt-0.5">
            {{ activeClassSummary.female }} <span class="text-xs font-semibold text-rose-700">({{ activeClassSummary.female_pct }}%)</span>
          </p>
        </div>
      </div>

      <div v-if="loadingStats" class="py-8 text-center text-xs text-slate-400 font-medium">
        Memuat rincian jumlah siswa per kelas...
      </div>

      <div v-else-if="activeClassList.length === 0" class="py-8 text-center text-xs text-slate-400 font-medium">
        Belum ada data kelas pada kategori {{ classTab === 'utama' ? 'Rombel Utama' : 'Rombel Lokal' }}.
      </div>

      <!-- Mode Kartu Grid -->
      <div v-else-if="classViewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
        <div
          v-for="cls in activeClassList"
          :key="`${cls.category}-${cls.id}`"
          class="rounded-xl border border-slate-200 bg-white p-4 hover:border-emerald-300 hover:shadow-xs transition-all space-y-3"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <span
                  class="px-2.5 py-0.5 rounded-md text-xs font-black tracking-wide"
                  :class="classTab === 'utama' ? 'bg-emerald-100 text-emerald-900' : 'bg-teal-100 text-teal-900'"
                >
                  Kelas {{ cls.name }}
                </span>
                <span
                  v-if="cls.is_bucket"
                  class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200"
                >
                  Gabungan Tingkat
                </span>
              </div>
              <p class="text-[11px] text-slate-500 truncate mt-1">
                Wali: <span class="font-semibold text-slate-700">{{ cls.homeroom_teacher || 'Belum diatur' }}</span>
              </p>
            </div>

            <div class="text-right flex-shrink-0">
              <span class="text-xl font-black text-slate-900 font-mono tabular-nums leading-none">{{ cls.total }}</span>
              <span class="block text-[10px] font-semibold text-slate-400 uppercase mt-0.5">Siswa</span>
            </div>
          </div>

          <!-- Rincian Laki-laki vs Perempuan -->
          <div class="grid grid-cols-2 gap-2">
            <div class="rounded-lg bg-sky-50/80 border border-sky-200/80 px-3 py-2 flex items-center justify-between">
              <span class="text-[11px] font-bold text-sky-800">Laki-laki</span>
              <span class="text-xs font-black text-sky-950 font-mono tabular-nums">
                {{ cls.male }} <span class="text-[10px] font-semibold text-sky-700">({{ cls.male_pct }}%)</span>
              </span>
            </div>
            <div class="rounded-lg bg-rose-50/80 border border-rose-200/80 px-3 py-2 flex items-center justify-between">
              <span class="text-[11px] font-bold text-rose-800">Perempuan</span>
              <span class="text-xs font-black text-rose-950 font-mono tabular-nums">
                {{ cls.female }} <span class="text-[10px] font-semibold text-rose-700">({{ cls.female_pct }}%)</span>
              </span>
            </div>
          </div>

          <!-- Bar Proporsi Visual L/P -->
          <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden flex">
            <div
              class="bg-sky-500 transition-all duration-300"
              :style="{ width: `${cls.male_pct}%` }"
              :title="`Laki-laki: ${cls.male} siswa (${cls.male_pct}%)`"
            ></div>
            <div
              class="bg-rose-400 transition-all duration-300"
              :style="{ width: `${cls.female_pct}%` }"
              :title="`Perempuan: ${cls.female} siswa (${cls.female_pct}%)`"
            ></div>
          </div>
        </div>
      </div>

      <!-- Mode Tabel -->
      <div v-else class="overflow-x-auto rounded-lg border border-slate-200">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="border-b border-slate-200 text-slate-600 bg-slate-50">
              <th class="py-2.5 px-3 text-[11px] font-bold uppercase tracking-wider text-center w-12">No</th>
              <th class="py-2.5 px-4 text-[11px] font-bold uppercase tracking-wider">Kelas / Rombel</th>
              <th class="py-2.5 px-4 text-[11px] font-bold uppercase tracking-wider">Wali Kelas</th>
              <th class="py-2.5 px-4 text-[11px] font-bold uppercase tracking-wider text-center text-sky-800">Laki-Laki (L)</th>
              <th class="py-2.5 px-4 text-[11px] font-bold uppercase tracking-wider text-center text-rose-800">Perempuan (P)</th>
              <th class="py-2.5 px-4 text-[11px] font-bold uppercase tracking-wider text-center">Total Siswa</th>
              <th class="py-2.5 px-4 text-[11px] font-bold uppercase tracking-wider">Proporsi L / P</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="(cls, idx) in activeClassList" :key="`tbl-${cls.category}-${cls.id}`" class="hover:bg-slate-50/80 transition-colors">
              <td class="py-2.5 px-3 text-xs font-mono font-bold text-slate-500 text-center">{{ idx + 1 }}</td>
              <td class="py-2.5 px-4">
                <span class="text-xs font-bold text-slate-900">Kelas {{ cls.name }}</span>
                <span v-if="cls.is_bucket" class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                  Gabungan Tingkat
                </span>
              </td>
              <td class="py-2.5 px-4 text-xs text-slate-600">{{ cls.homeroom_teacher || '-' }}</td>
              <td class="py-2.5 px-4 text-center font-mono text-xs font-bold text-sky-800">
                {{ cls.male }} <span class="text-[10px] font-normal text-sky-600">({{ cls.male_pct }}%)</span>
              </td>
              <td class="py-2.5 px-4 text-center font-mono text-xs font-bold text-rose-800">
                {{ cls.female }} <span class="text-[10px] font-normal text-rose-600">({{ cls.female_pct }}%)</span>
              </td>
              <td class="py-2.5 px-4 text-center font-mono text-xs font-black text-slate-900">{{ cls.total }}</td>
              <td class="py-2.5 px-4 w-40">
                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden flex">
                  <div class="bg-sky-500" :style="{ width: `${cls.male_pct}%` }"></div>
                  <div class="bg-rose-400" :style="{ width: `${cls.female_pct}%` }"></div>
                </div>
              </td>
            </tr>
          </tbody>
          <tfoot>
            <tr class="bg-slate-100/90 border-t-2 border-slate-200 font-bold text-slate-900">
              <td colspan="3" class="py-2.5 px-4 text-xs uppercase tracking-wider">
                Total {{ classTab === 'utama' ? 'Rombel Utama' : 'Rombel Lokal' }} ({{ activeClassSummary.classes_count }} Kelas)
              </td>
              <td class="py-2.5 px-4 text-center font-mono text-xs font-black text-sky-900">
                {{ activeClassSummary.male }} ({{ activeClassSummary.male_pct }}%)
              </td>
              <td class="py-2.5 px-4 text-center font-mono text-xs font-black text-rose-900">
                {{ activeClassSummary.female }} ({{ activeClassSummary.female_pct }}%)
              </td>
              <td class="py-2.5 px-4 text-center font-mono text-sm font-black text-emerald-900">
                {{ activeClassSummary.total }}
              </td>
              <td class="py-2.5 px-4 text-[10px] text-slate-500 font-semibold">Siswa Aktif</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <!-- Recent Students Table Section -->
    <div class="shadcn-card p-5 space-y-4">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-slate-100 pb-3">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-md bg-slate-100 text-slate-700 flex items-center justify-center font-semibold border border-slate-200">
            <Users class="w-4 h-4 text-slate-600" />
          </div>
          <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Siswa Terdaftar Terbaru</h3>
            <p class="text-[11px] text-slate-500 font-normal">5 siswa yang baru diinputkan ke dalam sistem</p>
          </div>
        </div>
        <RouterLink to="/admin/students" class="btn btn-secondary">
          <span>Lihat Semua Data</span>
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </RouterLink>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="border-b border-slate-200/80 text-slate-500 bg-slate-50/80">
              <th class="py-2.5 px-4 text-[11px] font-semibold uppercase tracking-wider">SISWA</th>
              <th class="py-2.5 px-4 text-[11px] font-semibold uppercase tracking-wider">NISN / NIS</th>
              <th class="py-2.5 px-4 text-[11px] font-semibold uppercase tracking-wider">KELAS</th>
              <th class="py-2.5 px-4 text-[11px] font-semibold uppercase tracking-wider text-right">GENDER</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="loadingStats">
              <td colspan="4" class="py-8 text-center text-xs text-slate-400 font-medium">Memuat data terbaru...</td>
            </tr>
            <template v-else>
              <tr v-for="student in recentStudents" :key="student.id" class="hover:bg-slate-50 transition-colors">
                <td class="py-3 px-4 flex items-center gap-3">
                  <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-semibold text-xs flex items-center justify-center flex-shrink-0 border border-slate-200">
                    {{ (student.full_name || 'S').charAt(0).toUpperCase() }}
                  </div>
                  <div>
                    <span class="text-xs font-semibold text-slate-900 block">{{ student.full_name }}</span>
                    <span class="text-[10px] text-slate-400 font-normal">{{ student.birth_place || '-' }}</span>
                  </div>
                </td>
                <td class="py-3 px-4 text-xs font-medium text-slate-700">
                  <span>{{ student.nisn || '-' }}</span>
                  <span class="text-slate-300 px-1">/</span>
                  <span class="text-slate-400 font-normal">{{ student.nis || '-' }}</span>
                </td>
                <td class="py-3 px-4">
                  <span class="badge badge-success text-[11px]">
                    {{ student.classRoom?.name || 'Belum diatur' }}
                  </span>
                </td>
                <td class="py-3 px-4 text-right">
                  <span :class="[student.gender === 'L' ? 'badge badge-primary' : 'badge badge-secondary', 'text-[10px]']">
                    {{ student.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                  </span>
                </td>
              </tr>
              <tr v-if="recentStudents.length === 0">
                <td colspan="4" class="py-8 text-center text-xs text-slate-400 font-medium">Belum ada data siswa terdaftar.</td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Chart & Timeline Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <!-- Chart -->
      <div class="lg:col-span-2 shadcn-card p-6">
        <h3 class="text-sm font-semibold text-slate-900 tracking-tight mb-5 border-b border-slate-100 pb-3">Distribusi Siswa (Gender)</h3>
        <div class="h-64 flex items-center justify-center">
          <Pie v-if="chartData.datasets[0].data[0] || chartData.datasets[0].data[1]" :data="chartData" :options="chartOptions" />
          <div v-else class="text-slate-400 text-xs font-medium uppercase tracking-wider">Memuat grafik...</div>
        </div>
      </div>

      <!-- Timeline (Recent Activities) -->
      <div class="shadcn-card p-6">
        <h3 class="text-sm font-semibold text-slate-900 tracking-tight mb-5 border-b border-slate-100 pb-3">Aktivitas Terbaru</h3>
        <div class="space-y-5">
          <div v-for="(activity, index) in recentActivities" :key="index" class="flex gap-3.5 relative">
            <div v-if="index !== recentActivities.length - 1" class="absolute left-3.5 top-7 bottom-[-20px] w-[1px] bg-emerald-100"></div>
            <div class="w-7 h-7 rounded-full bg-emerald-50 border border-emerald-200/80 flex items-center justify-center flex-shrink-0 relative z-10 text-emerald-700 shadow-2xs">
              <User v-if="activity.icon === 'user'" class="w-3.5 h-3.5 text-emerald-600" />
              <Building2 v-else class="w-3.5 h-3.5 text-emerald-600" />
            </div>
            <div>
              <p class="font-semibold text-slate-900 text-xs">{{ activity.title }}</p>
              <p class="text-[11px] text-slate-500 mt-0.5 font-normal">{{ activity.description }}</p>
            </div>
          </div>
          <div v-if="!recentActivities.length" class="text-slate-400 text-xs text-center py-4 font-normal">Belum ada aktivitas.</div>
        </div>
      </div>
    </div>

    <!-- Academic Calendar -->
    <div class="shadcn-card p-8 animate-slide-up" style="animation-delay: 0.4s;">
      <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-100">
        <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider font-lexend">Kalender Akademik</h3>
        <div class="text-[10px] font-black text-emerald-700 bg-emerald-50 border border-emerald-100 px-4 py-2 rounded-xl tracking-widest uppercase">{{ currentMonthName }} {{ currentYear }}</div>
      </div>
      <div class="grid grid-cols-7 gap-3">
        <div v-for="(day, index) in ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']" :key="day" 
             class="text-center text-[10px] font-black py-2 uppercase tracking-widest rounded-lg"
             :class="index >= 5 ? 'text-rose-500 bg-rose-50/50' : 'text-slate-500 bg-slate-50/50'">
          {{ day.substring(0, 3) }}
        </div>
        <div v-for="blank in firstDayOfMonth" :key="'blank-'+blank" class="h-20 sm:h-28 rounded-2xl border border-transparent"></div>
        <div v-for="date in daysInMonth" :key="'date-'+date" 
          class="h-20 sm:h-28 rounded-2xl border p-2 sm:p-3 flex flex-col hover:shadow-md transition-all cursor-pointer group"
          :class="getCellBackgroundClass(date)"
          :style="getCellStyle(date)">
          <span class="text-xs font-black w-6 h-6 sm:w-8 sm:h-8 flex items-center justify-center rounded-full transition-colors" :class="getDateNumberClass(date)">
            {{ date }}
          </span>
          <div v-if="getEventsForDate(date).length > 0" class="mt-auto hidden sm:block space-y-1">
            <div v-for="ev in getEventsForDate(date).slice(0, 2)" :key="ev.id" 
                 class="text-[9px] font-extrabold uppercase tracking-widest px-2 py-1 rounded-lg truncate shadow-sm"
                 :style="{ backgroundColor: (colorHexMap[ev.color] || '#8b5cf6'), color: '#ffffff' }">
              {{ ev.title }}
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted, computed, markRaw } from 'vue';
import { api } from '../api';
import { Chart as ChartJS, ArcElement, Tooltip, Legend } from 'chart.js';
import { Pie } from 'vue-chartjs';
import {
  Users,
  UserCheck,
  BookOpen,
  Building2,
  ChevronRight,
  User,
  GraduationCap,
  School,
  Printer,
  LayoutGrid,
  List
} from 'lucide-vue-next';

ChartJS.register(ArcElement, Tooltip, Legend);

const stats = ref([]);
const loadingStats = ref(true);
const recentStudents = ref([]);
const recentActivities = ref([]);
const genderStats = ref({ L: 0, P: 0 });
const activeAcademicYear = ref(null);
const classStats = ref({
  utama: [],
  lokal: [],
  utama_summary: { classes_count: 0, total: 0, male: 0, female: 0, male_pct: 0, female_pct: 0 },
  lokal_summary: { classes_count: 0, total: 0, male: 0, female: 0, male_pct: 0, female_pct: 0 }
});
const classTab = ref('utama');
const classViewMode = ref('grid');
const appSettings = ref({});
const calendarEvents = ref([]);

const activeClassList = computed(() =>
  classTab.value === 'lokal' ? (classStats.value.lokal || []) : (classStats.value.utama || [])
);
const activeClassSummary = computed(() =>
  classTab.value === 'lokal'
    ? (classStats.value.lokal_summary || { classes_count: 0, total: 0, male: 0, female: 0, male_pct: 0, female_pct: 0 })
    : (classStats.value.utama_summary || { classes_count: 0, total: 0, male: 0, female: 0, male_pct: 0, female_pct: 0 })
);

const getImageUrl = (path) => {
  if (!path) return '';
  if (typeof path !== 'string') return '';
  if (path.startsWith('http') || path.startsWith('data:')) return path;
  if (path.startsWith('/storage/')) return path;
  if (path.startsWith('storage/')) return '/' + path;
  return '/storage/' + path.replace(/^\//, '');
};

const getCount = (res) => {
  if (!res) return 0;
  const payload = res.data !== undefined ? res.data : res;
  if (payload?.meta?.total !== undefined) return payload.meta.total;
  if (Array.isArray(payload?.data)) return payload.data.length;
  if (Array.isArray(payload)) return payload.length;
  return 0;
};

onMounted(async () => {
  localStorage.removeItem('admin_dashboard_cache');

  try {
    const [dashboardRes, settingsRes] = await Promise.all([
      api.get('admin/dashboard').catch(() => null),
      api.get('/settings').catch(() => null),
    ]);

    if (settingsRes) {
      const s = settingsRes.data || settingsRes;
      if (s && typeof s === 'object') {
        appSettings.value = s;
      }
    }

    let dbData = dashboardRes?.data?.data || dashboardRes?.data || {};
    recentActivities.value = dbData.recent_activities || [];
    recentStudents.value = dbData.recent_students || [];
    genderStats.value = dbData.student_gender_stats || { L: 0, P: 0 };
    activeAcademicYear.value = dbData.active_academic_year || null;
    if (dbData.class_student_stats) {
      classStats.value = dbData.class_student_stats;
    }
    calendarEvents.value = dbData.calendar_events || [];

    const newStats = [
      { label: 'Total Siswa', value: dbData.students || 0, iconComp: markRaw(Users), iconBg: 'bg-indigo-50 text-indigo-600 border-indigo-100', link: '/admin/students' },
      { label: 'Total Guru', value: dbData.teachers || 0, iconComp: markRaw(UserCheck), iconBg: 'bg-purple-50 text-purple-600 border-purple-100', link: '/admin/teachers' },
      { label: 'Mata Pelajaran', value: dbData.subjects || 0, iconComp: markRaw(BookOpen), iconBg: 'bg-emerald-50 text-emerald-600 border-emerald-100', link: '/admin/subjects' },
      { label: 'Jumlah Kelas', value: dbData.classes || 0, iconComp: markRaw(Building2), iconBg: 'bg-sky-50 text-sky-600 border-sky-100', link: '/admin/classes' },
    ];
    stats.value = newStats;

    // Save cache for next 0ms load
    try {
      localStorage.setItem('admin_dashboard_cache', JSON.stringify({
        appSettings: appSettings.value,
        recentActivities: recentActivities.value,
        recentStudents: recentStudents.value,
        genderStats: genderStats.value,
        calendarEvents: calendarEvents.value,
        stats: newStats
      }));
    } catch (e) {}
  } catch (e) {
    console.error('Error fetching dashboard stats:', e);
  } finally {
    loadingStats.value = false;
  }
});

// Chart Logic (Shadcn Emerald Palette)
const chartData = computed(() => ({
  labels: ['Laki-Laki', 'Perempuan'],
  datasets: [
    {
      backgroundColor: ['#059669', '#34d399'],
      hoverBackgroundColor: ['#047857', '#10b981'],
      borderWidth: 2,
      borderColor: '#ffffff',
      data: [genderStats.value.L, genderStats.value.P]
    }
  ]
}));

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: 'bottom',
      labels: { 
        font: { family: "'Plus Jakarta Sans', 'Inter', sans-serif", size: 11, weight: '600' },
        color: '#334155',
        usePointStyle: true,
        padding: 16
      }
    }
  }
};

// Calendar Logic
const today = new Date();
const currentMonth = today.getMonth();
const currentYear = today.getFullYear();
const currentMonthName = new Intl.DateTimeFormat('id-ID', { month: 'long' }).format(today);
const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
const firstDayOfMonth = new Date(currentYear, currentMonth, 1).getDay() === 0 ? 6 : new Date(currentYear, currentMonth, 1).getDay() - 1;

const isToday = (date) => {
  return date === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear();
};

const colorHexMap = {
  'emerald-500': '#10b981',
  'rose-500': '#f43f5e',
  'violet-500': '#8b5cf6',
  'blue-500': '#3b82f6',
  'amber-500': '#f59e0b',
  'teal-500': '#14b8a6',
  'pink-500': '#ec4899',
  'cyan-500': '#06b6d4',
  'slate-500': '#64748b',
};

const getEventsForDate = (date) => {
  const targetDateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(date).padStart(2, '0')}`;
  return calendarEvents.value.filter(ev => {
    const start = ev.start_date || ev.date;
    const end = ev.end_date || start;
    return targetDateStr >= start && targetDateStr <= end;
  });
};

const getCellBackgroundClass = (date) => {
  if (isToday(date)) return 'border-indigo-400 ring-2 ring-indigo-500/20';
  return 'border-slate-100 hover:border-indigo-300';
};

const getCellStyle = (date) => {
  const events = getEventsForDate(date);
  if (!events || events.length === 0) return {};
  if (events.length === 1) {
    const hex = colorHexMap[events[0].color] || '#8b5cf6';
    return { backgroundColor: hex + '15', borderColor: hex + '40' };
  }
  // 2+ events -> Split Dual Color
  const hex1 = colorHexMap[events[0].color] || '#10b981';
  const hex2 = colorHexMap[events[1].color] || '#f43f5e';
  return {
    background: `linear-gradient(135deg, ${hex1} 50%, ${hex2} 50%)`,
    borderColor: '#94a3b8'
  };
};

const getDateNumberClass = (date) => {
  const events = getEventsForDate(date);
  if (isToday(date)) return 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30';
  if (events.length >= 2) return 'bg-slate-900/60 text-white backdrop-blur-sm';
  if (events.length === 1) {
    const colorClass = events[0].color || 'violet-500';
    return `text-${colorClass.replace('500', '700')} font-black`;
  }
  return 'text-slate-700';
};

const getEventColor = (type) => {
  if (type === 'exam') return 'bg-emerald-100 text-emerald-700';
  if (type === 'holiday') return 'bg-rose-100 text-rose-700';
  return 'bg-violet-100 text-violet-700';
};
</script>

<style scoped>
.font-inter { font-family: 'Inter', system-ui, sans-serif; }
.font-lexend { font-family: 'Lexend', system-ui, sans-serif; }
</style>
