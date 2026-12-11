<template>
  <div class="space-y-6 pb-12">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="flex items-center gap-3">
        <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
          <BookOpen class="w-6 h-6" />
        </div>
        <div>
          <h1 class="text-xl font-bold text-slate-800">Bank Soal & Kisi-Kisi Ujian</h1>
          <p class="text-sm text-slate-500">Penyusunan naskah soal, kunci jawaban, dan kisi-kisi terintegrasi otomatis untuk telaah kurikulum</p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          @click="downloadDocxTemplate"
          class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-sm font-semibold rounded-xl transition cursor-pointer"
          title="Download Template Naskah Soal Word (.docx) yang siap diisi dan di-import balik"
        >
          <Printer class="w-4 h-4 text-indigo-600" />
          <span>Template Naskah (.docx)</span>
        </button>
        <button
          type="button"
          @click="downloadTemplate"
          class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition cursor-pointer"
        >
          <FileSpreadsheet class="w-4 h-4 text-emerald-600" />
          <span>Template Excel</span>
        </button>
        <button
          type="button"
          @click="openCreateModal"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Buat Paket Soal</span>
        </button>
      </div>
    </div>

    <!-- Locked Period Banner -->
    <div v-if="options.locked_exam_types?.length" class="flex items-start gap-2.5 px-4 py-3 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
      <Lock class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
      <div>
        <strong>Mode Periode Ujian:</strong> Jenis ujian
        <span class="font-bold uppercase">{{ formatLockedTypesLabel(options.locked_exam_types) }}</span>
        saat ini <strong>dikunci oleh Kurikulum</strong> (tidak dapat membuat paket baru atau mengubah soal kategori tersebut; paket lama tetap dapat dilihat dan dicetak).
        <span v-if="options.active_exam_type" class="ml-1">
          Periode aktif saat ini: <strong class="text-emerald-700 uppercase">{{ formatExamTypeShort(options.active_exam_type) }}</strong>.
        </span>
      </div>
    </div>

    <!-- Interactive Assessment Metric Cards (Gaya Card Pengelompokan ASTS & ASAS) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <!-- 1. Semua Paket -->
      <button
        type="button"
        @click="activeExamTypeTab = 'all'"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs"
        :class="activeExamTypeTab === 'all'
          ? 'bg-slate-900 text-white border-slate-900 ring-2 ring-emerald-500 shadow-md'
          : 'bg-white hover:bg-slate-50 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'all' ? 'text-slate-300' : 'text-slate-500'">Semua Paket</span>
          <div class="p-2 rounded-xl" :class="activeExamTypeTab === 'all' ? 'bg-white/10 text-emerald-400' : 'bg-slate-100 text-slate-600'">
            <Layers class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black">{{ examTypeCounts.all }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'all' ? 'text-slate-300' : 'text-slate-400'">Total Seluruh Paket Soal</div>
      </button>

      <!-- 2. ASTS -->
      <button
        type="button"
        @click="activeExamTypeTab = 'sts'"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="activeExamTypeTab === 'sts'
          ? 'bg-indigo-600 text-white border-indigo-600 ring-2 ring-indigo-300 shadow-md'
          : 'bg-white hover:bg-indigo-50/30 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'sts' ? 'text-indigo-100' : 'text-indigo-600'">Kelompok ASTS</span>
            <span
              v-if="isExamTypeLocked('sts')"
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sts' ? 'bg-rose-500/90 text-white border-rose-300/60' : 'bg-rose-50 text-rose-700 border-rose-200'"
            >
              <Lock class="w-2.5 h-2.5" /> Dikunci
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sts' ? 'bg-emerald-500/90 text-white border-emerald-300/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
            >
              <Unlock class="w-2.5 h-2.5" /> {{ options.active_exam_type === 'sts' ? 'Dibuka • Aktif' : 'Dibuka' }}
            </span>
          </div>
          <div class="p-2 rounded-xl shrink-0" :class="activeExamTypeTab === 'sts' ? 'bg-white/10 text-white' : 'bg-indigo-50 text-indigo-600'">
            <Lock v-if="isExamTypeLocked('sts')" class="w-4 h-4" />
            <BookOpen v-else class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black">{{ examTypeCounts.sts }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'sts' ? 'text-indigo-100' : 'text-slate-400'">Sumatif Tengah Semester</div>
      </button>

      <!-- 3. ASAS -->
      <button
        type="button"
        @click="activeExamTypeTab = 'sas'"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="activeExamTypeTab === 'sas'
          ? 'bg-purple-600 text-white border-purple-600 ring-2 ring-purple-300 shadow-md'
          : 'bg-white hover:bg-purple-50/30 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'sas' ? 'text-purple-100' : 'text-purple-600'">Kelompok ASAS</span>
            <span
              v-if="isExamTypeLocked('sas')"
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sas' ? 'bg-rose-500/90 text-white border-rose-300/60' : 'bg-rose-50 text-rose-700 border-rose-200'"
            >
              <Lock class="w-2.5 h-2.5" /> Dikunci
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sas' ? 'bg-emerald-500/90 text-white border-emerald-300/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
            >
              <Unlock class="w-2.5 h-2.5" /> {{ options.active_exam_type === 'sas' ? 'Dibuka • Aktif' : 'Dibuka' }}
            </span>
          </div>
          <div class="p-2 rounded-xl shrink-0" :class="activeExamTypeTab === 'sas' ? 'bg-white/10 text-white' : 'bg-purple-50 text-purple-600'">
            <Lock v-if="isExamTypeLocked('sas')" class="w-4 h-4" />
            <Award v-else class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black">{{ examTypeCounts.sas }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'sas' ? 'text-purple-100' : 'text-slate-400'">Sumatif Akhir Semester</div>
      </button>

      <!-- 4. Formatif / Lainnya -->
      <button
        type="button"
        @click="activeExamTypeTab = (activeExamTypeTab === 'uh' ? 'other' : 'uh')"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="(activeExamTypeTab === 'uh' || activeExamTypeTab === 'other')
          ? 'bg-teal-600 text-white border-teal-600 ring-2 ring-teal-300 shadow-md'
          : 'bg-white hover:bg-teal-50/30 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-wider" :class="(activeExamTypeTab === 'uh' || activeExamTypeTab === 'other') ? 'text-teal-100' : 'text-teal-600'">Formatif / Lainnya</span>
            <span
              v-if="otherTypesLockStatus === 'all'"
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="(activeExamTypeTab === 'uh' || activeExamTypeTab === 'other') ? 'bg-rose-500/90 text-white border-rose-300/60' : 'bg-rose-50 text-rose-700 border-rose-200'"
            >
              <Lock class="w-2.5 h-2.5" /> Dikunci
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="(activeExamTypeTab === 'uh' || activeExamTypeTab === 'other') ? 'bg-emerald-500/90 text-white border-emerald-300/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
            >
              <Unlock class="w-2.5 h-2.5" /> {{ otherTypesLockStatus === 'partial' ? 'Sebagian Dibuka' : 'Dibuka' }}
            </span>
          </div>
          <div class="p-2 rounded-xl shrink-0" :class="(activeExamTypeTab === 'uh' || activeExamTypeTab === 'other') ? 'bg-white/10 text-white' : 'bg-teal-50 text-teal-600'">
            <Lock v-if="otherTypesLockStatus === 'all'" class="w-4 h-4" />
            <Calendar v-else class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black">{{ examTypeCounts.uh + examTypeCounts.other }}</div>
        <div class="text-[11px] mt-1" :class="(activeExamTypeTab === 'uh' || activeExamTypeTab === 'other') ? 'text-teal-100' : 'text-slate-400'">Formatif, AM & Lainnya</div>
      </button>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div>
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Tahun Ajaran</label>
          <select v-model="filters.academic_year_id" @change="fetchPackages" class="form-select">
            <option value="">Semua Tahun Ajaran</option>
            <option v-for="y in options.academic_years" :key="y.id" :value="y.id">{{ y.year }} ({{ y.semester }})</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Mata Pelajaran</label>
          <select v-model="filters.subject_id" @change="fetchPackages" class="form-select">
            <option value="">Semua Mata Pelajaran</option>
            <option v-for="s in options.subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Kelas</label>
          <select v-model="filters.class_room_id" @change="fetchPackages" class="form-select">
            <option value="">Semua Kelas</option>
            <option v-for="c in options.classes" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Status Kurikulum</label>
          <select v-model="filters.status_kurikulum" @change="fetchPackages" class="form-select">
            <option value="">Semua Status</option>
            <option value="draft">Draft / Belum Diajukan</option>
            <option value="submitted">Menunggu Telaah</option>
            <option value="revision_needed">Perlu Revisi</option>
            <option value="approved">Disetujui / Approved</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Pencarian</label>
          <div class="relative">
            <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              v-model="filters.search"
              @keyup.enter="fetchPackages"
              placeholder="Cari judul soal..."
              class="form-input pl-9"
            />
          </div>
        </div>
      </div>

      <!-- Filter Progres Input Soal (Merah / Kuning / Hijau) -->
      <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="text-[11px] font-semibold text-slate-500 mr-1">Progres Soal:</span>
          <button
            type="button"
            @click="fillStatusFilter = 'all'"
            class="px-2.5 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="fillStatusFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          >
            Semua ({{ packages.length }})
          </button>
          <button
            type="button"
            @click="fillStatusFilter = 'empty'"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="fillStatusFilter === 'empty' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'"
          >
            <span class="w-2 h-2 rounded-full" :class="fillStatusFilter === 'empty' ? 'bg-white' : 'bg-rose-500'"></span>
            Belum Input ({{ fillStatusCounts.empty }})
          </button>
          <button
            type="button"
            @click="fillStatusFilter = 'partial'"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="fillStatusFilter === 'partial' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'"
          >
            <span class="w-2 h-2 rounded-full" :class="fillStatusFilter === 'partial' ? 'bg-white' : 'bg-amber-500'"></span>
            Proses ({{ fillStatusCounts.partial }})
          </button>
          <button
            type="button"
            @click="fillStatusFilter = 'done'"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="fillStatusFilter === 'done' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'"
          >
            <span class="w-2 h-2 rounded-full" :class="fillStatusFilter === 'done' ? 'bg-white' : 'bg-emerald-500'"></span>
            Sudah Input ({{ fillStatusCounts.done }})
          </button>
        </div>
        <span class="text-[11px] text-slate-400 hidden sm:inline">Merah = Kosong • Kuning = Proses • Hijau = Lengkap</span>
      </div>
    </div>

    <!-- Package List -->
    <div v-if="loading" class="flex justify-center py-16">
      <div class="flex flex-col items-center gap-3">
        <div class="w-8 h-8 border-3 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
        <p class="text-sm text-slate-500">Memuat paket soal...</p>
      </div>
    </div>

    <div v-else-if="packages.length === 0" class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-sm">
      <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
        <FileQuestion class="w-7 h-7" />
      </div>
      <h3 class="text-base font-bold text-slate-800">Belum Ada Paket Soal</h3>
      <p class="text-sm text-slate-500 max-w-md mx-auto mt-1 mb-5">
        Mulai buat paket soal dan susun kisi-kisi terintegrasi agar siap ditelaah kurikulum.
      </p>
      <button
        type="button"
        @click="openCreateModal"
        class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition"
      >
        <Plus class="w-4 h-4" />
        <span>Buat Paket Soal Pertama</span>
      </button>
    </div>

    <div v-else-if="groupedPackages.length === 0" class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center shadow-sm space-y-3">
      <FileQuestion class="w-10 h-10 mx-auto text-slate-300" />
      <p class="text-sm font-semibold text-slate-700">Tidak ada paket soal pada kategori progres yang dipilih.</p>
      <button
        type="button"
        @click="fillStatusFilter = 'all'"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-xl transition cursor-pointer"
      >
        Tampilkan Semua Progres Soal
      </button>
    </div>

    <div v-else class="space-y-8">
      <div
        v-for="grp in groupedPackages"
        :key="grp.key"
        class="space-y-4"
      >
        <!-- Group Section Header -->
        <div class="flex items-center justify-between pb-3 border-b-2" :class="grp.headerBorderClass">
          <div class="flex items-center gap-3">
            <div class="p-2.5 rounded-xl shadow-2xs" :class="grp.iconBg">
              <component :is="grp.icon" class="w-5 h-5" />
            </div>
            <div>
              <div class="flex items-center gap-2.5">
                <h2 class="text-base sm:text-lg font-black text-slate-800">{{ grp.label }}</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-black shadow-2xs" :class="grp.badgeClass">
                  {{ grp.packages.length }} Paket
                </span>
              </div>
              <p class="text-xs text-slate-400 font-medium">{{ grp.subLabel }}</p>
            </div>
          </div>
          <button
            type="button"
            :disabled="isExamTypeLocked(grp.key)"
            @click="openCreateModalWithExamType(grp.key)"
            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-700 transition shadow-2xs disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <Lock v-if="isExamTypeLocked(grp.key)" class="w-3.5 h-3.5 text-rose-500" />
            <Plus v-else class="w-3.5 h-3.5" />
            <span>{{ isExamTypeLocked(grp.key) ? `${grp.shortLabel} Dikunci Kurikulum` : `Tambah ${grp.shortLabel}` }}</span>
          </button>
        </div>

        <!-- Empty state within group if selected specifically and empty -->
        <div v-if="grp.packages.length === 0" class="bg-white rounded-2xl border border-dashed border-slate-200 p-8 text-center">
          <p class="text-xs text-slate-500 mb-3">Belum ada paket soal untuk kategori {{ grp.shortLabel }}.</p>
          <button
            type="button"
            :disabled="isExamTypeLocked(grp.key)"
            @click="openCreateModalWithExamType(grp.key)"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl hover:bg-emerald-700 transition shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <Lock v-if="isExamTypeLocked(grp.key)" class="w-3.5 h-3.5" />
            <Plus v-else class="w-3.5 h-3.5" />
            <span>{{ isExamTypeLocked(grp.key) ? `${grp.shortLabel} Dikunci Kurikulum` : `Buat Paket ${grp.shortLabel} Baru` }}</span>
          </button>
        </div>

        <!-- Cards Grid for this group -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          <div
            v-for="pkg in grp.packages"
            :key="pkg.id"
            class="bg-white rounded-2xl border shadow-sm hover:shadow-md transition flex flex-col justify-between overflow-hidden"
            :class="getPackageFillState(pkg).cardBorderClass"
          >
            <!-- Top Color Status Bar (Merah / Kuning / Hijau) -->
            <div class="h-1.5 w-full" :class="getPackageFillState(pkg).topBarClass"></div>

            <!-- Card Header -->
            <div class="p-5 border-b border-slate-100">
              <div class="flex items-start justify-between gap-3 mb-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span
                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                    :class="getPackageFillState(pkg).badgeClass"
                  >
                    <span class="w-1.5 h-1.5 rounded-full" :class="getPackageFillState(pkg).dotClass"></span>
                    <span>{{ getPackageFillState(pkg).label }}</span>
                  </span>
                  <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize"
                    :class="getStatusBadgeClass(pkg.status_kurikulum)"
                  >
                    {{ getStatusLabel(pkg.status_kurikulum) }}
                  </span>
                  <span
                    v-if="isExamTypeLocked(pkg.exam_type)"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                    title="Jenis ujian ini dikunci oleh Kurikulum"
                  >
                    <Lock class="w-3 h-3" /> Dikunci
                  </span>
                </div>
                <span
                  class="text-[11px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg shadow-2xs"
                  :class="getExamTypeBadge(pkg.exam_type).class"
                >
                  {{ getExamTypeBadge(pkg.exam_type).label }}
                </span>
              </div>

              <h3 class="text-base font-bold text-slate-800 line-clamp-1 mb-1" :title="pkg.title">
                {{ pkg.title }}
              </h3>

              <div class="text-xs text-slate-500 space-y-1">
                <div class="flex items-center gap-1.5">
                  <GraduationCap class="w-3.5 h-3.5 text-slate-400" />
                  <span>
                    {{ pkg.subject?.name }} &bull; 
                    <span :class="pkg.target_grade ? 'font-bold text-indigo-700' : ''">
                      {{ pkg.target_grade ? ('Kelas ' + pkg.target_grade + ' (Global)') : ('Kelas ' + (pkg.class_room?.name || '')) }}
                    </span>
                  </span>
                </div>
                <div class="flex items-center gap-1.5 flex-wrap">
                  <Calendar class="w-3.5 h-3.5 text-slate-400" />
                  <span>Semester {{ pkg.semester === 'ganjil' ? 'Ganjil' : 'Genap' }} ({{ pkg.academic_phase || 'Fase D' }})</span>
                  <span v-if="pkg.execution_date" class="text-slate-400">&bull; {{ pkg.execution_date }}</span>
                </div>
                <div v-if="pkg.target_grade" class="pt-1 flex items-center gap-1.5 flex-wrap">
                  <span
                    v-if="pkg.correction_children && pkg.correction_children.length > 0"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                  >
                    <CheckCircle2 class="w-3 h-3" />
                    Koreksi Terpisah: {{ pkg.correction_children.map(c => c.class_room?.name).filter(Boolean).join(', ') }}
                  </span>
                  <span
                    v-else-if="pkg.package_scope === 'bank_only'"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200"
                  >
                    🔒 Hanya di Bank Soal
                  </span>
                  <span
                    v-else
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200"
                  >
                    🌐 Koreksi Gabungan Global
                  </span>
                  <button
                    type="button"
                    @click="openSplitModal(pkg)"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition cursor-pointer"
                    title="Atur atau pecah penyaluran ke Menu Koreksi per kelas (9A / 9B)"
                  >
                    <Layers class="w-3 h-3" />
                    {{ pkg.correction_children?.length ? 'Kelola Kelas Koreksi' : 'Pecah ke Koreksi' }}
                  </button>
                </div>
              </div>
            </div>

            <!-- Card Body / Dynamic Question Type Stats -->
            <div class="p-5 bg-slate-50/50 space-y-3">
              <div
                class="grid gap-2 text-center"
                :class="{
                  'grid-cols-1': getPackageQuestionStats(pkg).length === 1,
                  'grid-cols-2': getPackageQuestionStats(pkg).length === 2,
                  'grid-cols-3': getPackageQuestionStats(pkg).length === 3 || getPackageQuestionStats(pkg).length >= 5,
                  'grid-cols-2 sm:grid-cols-4': getPackageQuestionStats(pkg).length === 4
                }"
              >
                <div
                  v-for="st in getPackageQuestionStats(pkg)"
                  :key="st.key"
                  class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs flex flex-col justify-center min-w-0"
                >
                  <div class="text-[11px] text-slate-400 font-medium truncate" :title="st.label">{{ st.label }}</div>
                  <div class="text-base font-bold mt-0.5" :class="st.color">{{ st.count }}</div>
                </div>
              </div>

              <!-- Progress Pengisian Soal & Kisi-Kisi -->
              <div class="bg-white p-2.5 rounded-xl border border-slate-100 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-semibold">
                  <span :class="getPackageFillState(pkg).textClass">
                    Naskah Soal: {{ getPackageFillState(pkg).filled }}/{{ getPackageFillState(pkg).total }} ({{ getPackageFillState(pkg).percent }}%)
                  </span>
                  <span class="text-slate-500">
                    Kisi-Kisi: <strong class="text-slate-700">{{ getPackageFillState(pkg).kisi }}/{{ getPackageFillState(pkg).total }}</strong>
                  </span>
                </div>
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="getPackageFillState(pkg).barClass"
                    :style="{ width: (getPackageFillState(pkg).percent > 0 ? getPackageFillState(pkg).percent : 4) + '%' }"
                  ></div>
                </div>
              </div>

              <!-- Revision Notes alert if any -->
              <div v-if="pkg.status_kurikulum === 'revision_needed' && pkg.review_notes" class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
                <div class="font-bold flex items-center gap-1 mb-1">
                  <AlertCircle class="w-3.5 h-3.5" />
                  Catatan Telaah Kurikulum:
                </div>
                <p class="line-clamp-2 italic">{{ pkg.review_notes }}</p>
              </div>
            </div>

            <!-- Card Actions -->
            <div class="p-4 bg-white border-t border-slate-100 flex flex-col gap-2 rounded-b-2xl">
              <!-- Primary Actions -->
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  @click="openEditor(pkg.id)"
                  class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-white text-xs font-semibold rounded-xl shadow-2xs transition"
                  :class="isExamTypeLocked(pkg.exam_type) ? 'bg-slate-600 hover:bg-slate-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                >
                  <Lock v-if="isExamTypeLocked(pkg.exam_type)" class="w-3.5 h-3.5" />
                  <Edit3 v-else class="w-3.5 h-3.5" />
                  <span>{{ isExamTypeLocked(pkg.exam_type) ? 'Lihat Soal (Dikunci)' : 'Kelola Soal & Kisi-Kisi' }}</span>
                </button>
                <button
                  v-if="!isExamTypeLocked(pkg.exam_type)"
                  type="button"
                  @click="openImportModal(pkg)"
                  class="p-2 text-slate-600 hover:text-emerald-700 bg-slate-100 hover:bg-emerald-50 rounded-xl transition cursor-pointer"
                  title="Import Soal (.docx / Copy-Paste Word / Excel)"
                >
                  <Upload class="w-4 h-4" />
                </button>
              </div>

              <!-- Secondary Toolbar: Cetak & Status Workflow -->
              <div class="flex items-center justify-between pt-1 border-t border-slate-50 gap-2">
                <!-- Print Dropdown -->
                <button
                  type="button"
                  data-print-menu-trigger
                  @click.stop="togglePrintMenu(pkg, $event)"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition cursor-pointer"
                  :class="openPrintMenuId === pkg.id ? 'bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                >
                  <Printer class="w-3.5 h-3.5" :class="openPrintMenuId === pkg.id ? 'text-emerald-600' : 'text-slate-600'" />
                  <span>Cetak</span>
                  <ChevronDown
                    class="w-3 h-3 transition duration-200"
                    :class="openPrintMenuId === pkg.id ? 'rotate-180 text-emerald-500' : 'text-slate-400'"
                  />
                </button>

                <div class="flex items-center gap-1.5">
                  <button
                    v-if="!isExamTypeLocked(pkg.exam_type)"
                    type="button"
                    @click="openEditModal(pkg)"
                    class="p-1.5 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                    title="Edit Info & Jenis Asesmen Paket"
                  >
                    <Settings class="w-4 h-4" />
                  </button>
                  <button
                    v-if="pkg.status_kurikulum !== 'approved' && !isExamTypeLocked(pkg.exam_type)"
                    type="button"
                    @click="submitToKurikulum(pkg)"
                    :disabled="submittingKurikulumId === pkg.id || deletingPackageId === pkg.id"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    title="Ajukan ke Kurikulum"
                  >
                    <Loader2 v-if="submittingKurikulumId === pkg.id" class="w-3.5 h-3.5 animate-spin" />
                    <Send v-else class="w-3.5 h-3.5" />
                    <span>{{ submittingKurikulumId === pkg.id ? 'Mengajukan...' : 'Ajukan' }}</span>
                  </button>
                  <button
                    v-if="pkg.status_kurikulum !== 'approved' && !isExamTypeLocked(pkg.exam_type)"
                    type="button"
                    @click="deletePackage(pkg)"
                    :disabled="deletingPackageId === pkg.id || submittingKurikulumId === pkg.id"
                    class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    title="Hapus Paket Soal"
                  >
                    <Loader2 v-if="deletingPackageId === pkg.id" class="w-4 h-4 animate-spin" />
                    <Trash2 v-else class="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Buat Paket Soal Baru -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto">
      <div class="bg-white w-full max-w-2xl rounded-2xl shadow-xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh] my-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
          <h3 class="text-base font-bold text-slate-800">Buat Paket Soal Baru</h3>
          <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>
        <form @submit.prevent="createPackage" class="p-6 space-y-4 overflow-y-auto flex-1">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Judul Paket Soal *</label>
            <input type="text" v-model="createForm.title" placeholder="Contoh: STS Ganjil Matematika Kelas 7" required class="form-input" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran *</label>
              <select v-model="createForm.subject_id" required class="form-select">
                <option value="">Pilih Mapel</option>
                <option v-for="s in options.subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Kelas Target *</label>
              <select v-model="createForm.target_selection" @change="syncCreateCorrectionClasses" required class="form-select text-xs font-medium">
                <option value="">Pilih Kelas Target</option>
                <optgroup v-if="globalTargetOptions.length" label="🌐 Tingkat Global (Soal Bersama / ASAS / ASTS)">
                  <option v-for="opt in globalTargetOptions" :key="opt.key" :value="opt.key">
                    {{ opt.label }}
                  </option>
                </optgroup>
                <optgroup v-if="specificTargetOptions.length" label="🏫 Rombel Spesifik (Khusus Guru / Kelas Tertentu)">
                  <option v-for="opt in specificTargetOptions" :key="opt.key" :value="opt.key">
                    {{ opt.label }}
                  </option>
                </optgroup>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Ujian *</label>
              <select v-model="createForm.exam_type" required class="form-select">
                <option
                  v-for="t in options.exam_types"
                  :key="t.value"
                  :value="t.value"
                  :disabled="isExamTypeLocked(t.value)"
                >
                  {{ t.label }}{{ isExamTypeLocked(t.value) ? ' (🔒 Dikunci Kurikulum)' : '' }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Semester *</label>
              <select v-model="createForm.semester" required class="form-select">
                <option value="ganjil">Ganjil</option>
                <option value="genap">Genap</option>
              </select>
            </div>
          </div>
          <!-- Bulan & Tahun Pelaksanaan Ujian (Titimangsa Cetak Dokumen) -->
          <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="flex items-center justify-between">
              <label class="block text-xs font-bold text-slate-700 flex items-center gap-1.5">
                <Calendar class="w-3.5 h-3.5 text-indigo-600" />
                Bulan & Tahun Pelaksanaan Ujian
              </label>
              <span class="text-[10px] text-slate-500 font-medium">Titimangsa Tanda Tangan Cetak</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Bulan Pelaksanaan</label>
                <select v-model="createForm.execution_month" class="form-select text-xs">
                  <option v-for="m in monthOptions" :key="m" :value="m">{{ m }}</option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tahun Pelaksanaan</label>
                <input
                  type="number"
                  v-model.number="createForm.execution_year"
                  min="2020"
                  max="2035"
                  class="form-input text-xs"
                  placeholder="2026"
                />
              </div>
            </div>
            <p class="text-[10px] text-slate-400">
              Otomatis diterapkan ke Titimangsa Lembar Kisi-Kisi, Lembar Telaah, & Kunci Jawaban (contoh: <em>Bogor, &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; {{ createForm.execution_month }} {{ createForm.execution_year }}</em>).
            </p>
          </div>
          <!-- Pola & Komposisi Soal (Preset Cerdas) -->
          <div class="p-3.5 bg-gradient-to-br from-indigo-50/80 to-slate-50 border border-indigo-100 rounded-xl space-y-2.5">
            <div class="flex items-center justify-between">
              <label class="block text-xs font-bold text-indigo-950 flex items-center gap-1.5">
                <Sparkles class="w-3.5 h-3.5 text-indigo-600" />
                Pola & Komposisi Tipe Soal
              </label>
              <span class="text-[10px] font-bold text-indigo-600 bg-white px-2 py-0.5 rounded-full border border-indigo-200 shadow-2xs">
                Otomatisasi Tipe & Bobot
              </span>
            </div>
            
            <select
              v-model="createForm.composition_preset"
              @change="handleCompositionPresetChange"
              class="form-select font-bold text-xs bg-white border-indigo-200 text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
            >
              <option value="standard_mts_45">🎯 Standar Baku MTs (45 Butir - Template Resmi ASAS)</option>
              <option value="custom_distribution">✏️ Kustom Pembagian per Tipe Soal (Atur Bebas Jumlah Tiap Tipe)</option>
              <option value="classic_pg_essay">📝 Standar Sederhana (Hanya PG & Uraian)</option>
              <option value="custom">⚙️ Polos / Bebas (Tanpa Pembagian Tipe di Awal)</option>
            </select>

            <!-- Preview Khusus Standar MTs 45 Butir -->
            <div v-if="createForm.composition_preset === 'standard_mts_45'" class="bg-white p-3 rounded-lg border border-indigo-100 text-[11px] text-slate-700 space-y-1.5 shadow-2xs">
              <div class="flex items-center justify-between font-bold text-indigo-950 border-b border-indigo-50 pb-1">
                <span>Rincian Struktur Paket Soal:</span>
                <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded text-[10px] font-bold">100 Poin Pas</span>
              </div>
              <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-[11px] pt-0.5">
                <div>• <strong>No. 1–20</strong> : PG Tunggal (20 × 1 = 20 Poin)</div>
                <div>• <strong>No. 21–30</strong> : PG Kompleks (10 × 3 = 30 Poin)</div>
                <div>• <strong>No. 31–35</strong> : Benar / Salah (5 × 2 = 10 Poin)</div>
                <div>• <strong>No. 36–40</strong> : Menjodohkan (5 × 3 = 15 Poin)</div>
                <div class="col-span-2">• <strong>No. 41–45</strong> : Uraian / Essay (5 × 5 = 25 Poin)</div>
              </div>
              <p class="text-[10px] text-indigo-600 font-medium italic pt-1 border-t border-slate-100">
                ✨ Begitu paket dibuat, seluruh 45 nomor langsung memiliki tipe soal dan bobot nilai yang siap pakai.
              </p>
            </div>

            <!-- Builder Kustom Pembagian Butir & Poin per Tipe Soal -->
            <div v-if="createForm.composition_preset === 'custom_distribution'" class="bg-white p-3 rounded-xl border border-indigo-200 text-xs text-slate-700 space-y-2.5 shadow-2xs">
              <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-50 pb-1.5">
                <div>
                  <span class="font-bold text-indigo-950 flex items-center gap-1.5">
                    <span>✏️ Atur Urutan, Jumlah Butir & Poin Tiap Tipe:</span>
                  </span>
                  <p class="text-[10px] text-slate-400 mt-0.5">Gunakan tombol &uarr;&darr; atau geser baris untuk mengubah urutan nomor soal (mis. Menjodohkan dulu sebelum B/S).</p>
                </div>
                <div class="flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="resetCustomQuestionTypeOrder"
                    class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 transition cursor-pointer"
                    title="Kembalikan ke urutan default"
                  >
                    Reset Urutan
                  </button>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="Math.abs(customTotalPoints - 100) < 0.01 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200'">
                    Total Skor: {{ customTotalPoints }} Poin
                  </span>
                </div>
              </div>

              <!-- Column Captions (Desktop) -->
              <div class="hidden sm:grid sm:grid-cols-[minmax(0,1fr)_auto_auto_92px] items-center gap-2 px-2.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                <span>Urutan &amp; Tipe Soal</span>
                <span class="w-[84px] text-center">Jumlah</span>
                <span class="w-[82px] text-center">Poin/Butir</span>
                <span class="text-right">Bobot Nilai</span>
              </div>

              <div class="space-y-2">
                <div
                  v-for="(qt, qIdx) in customQuestionTypes"
                  :key="qt.key"
                  draggable="true"
                  @dragstart="onCustomTypeDragStart(qIdx)"
                  @dragover.prevent="onCustomTypeDragOver(qIdx)"
                  @drop.prevent="onCustomTypeDrop(qIdx)"
                  @dragend="onCustomTypeDragEnd"
                  class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 p-2.5 rounded-xl border transition"
                  :class="[
                    dragOverCustomTypeIndex === qIdx ? 'bg-indigo-50 border-indigo-400 ring-1 ring-indigo-300' : 'bg-slate-50/80 border-slate-200/70',
                    draggedCustomTypeIndex === qIdx ? 'opacity-60' : ''
                  ]"
                >
                  <div class="flex items-center gap-2 min-w-0 flex-1">
                    <div class="flex flex-col gap-0.5 shrink-0 relative z-10">
                      <button
                        type="button"
                        @click="moveCustomQuestionType(qIdx, -1)"
                        :disabled="qIdx === 0"
                        class="w-5 h-4 rounded bg-white border border-slate-300/80 hover:bg-indigo-50 hover:border-indigo-400 disabled:opacity-30 flex items-center justify-center text-[10px] font-bold text-slate-700 cursor-pointer disabled:cursor-not-allowed leading-none shadow-2xs"
                        title="Naikkan urutan"
                      >&uarr;</button>
                      <button
                        type="button"
                        @click="moveCustomQuestionType(qIdx, 1)"
                        :disabled="qIdx === customQuestionTypes.length - 1"
                        class="w-5 h-4 rounded bg-white border border-slate-300/80 hover:bg-indigo-50 hover:border-indigo-400 disabled:opacity-30 flex items-center justify-center text-[10px] font-bold text-slate-700 cursor-pointer disabled:cursor-not-allowed leading-none shadow-2xs"
                        title="Turunkan urutan"
                      >&darr;</button>
                    </div>
                    <span class="hidden sm:inline text-slate-300 cursor-grab select-none text-xs font-bold shrink-0" title="Geser untuk ubah urutan">&#8942;&#8942;</span>
                    <span class="w-8 h-7 shrink-0 rounded-md font-bold text-[10px] flex items-center justify-center" :class="qt.badgeClass">{{ qt.badge }}</span>
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-bold text-slate-800 text-[11px] leading-tight">{{ qt.label }}</span>
                        <span v-if="customTypeRanges[qt.key]" class="px-1.5 py-0.5 rounded bg-indigo-100/80 text-indigo-800 text-[9px] font-bold shrink-0 leading-none">
                          {{ customTypeRanges[qt.key] }}
                        </span>
                      </div>
                      <div class="text-[10px] text-slate-400 mt-0.5">
                        {{ qt.isEssay ? 'Kelompok Uraian' : 'Kelompok Objektif' }} &bull; Default {{ qt.defaultPoint }} pt
                      </div>
                    </div>
                  </div>
                  <div class="flex items-center justify-between sm:justify-end gap-1.5 shrink-0 pl-7 sm:pl-0">
                    <div class="flex items-center gap-1">
                      <input
                        type="number"
                        v-model.number="createForm.custom_counts[qt.key]"
                        min="0"
                        max="100"
                        class="!w-15 h-8 rounded-md border border-slate-200 bg-white px-1.5 py-1 text-center font-bold text-xs text-slate-900 shadow-2xs focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-600"
                        @input="recalculateCustomDistribution"
                      />
                      <span class="text-[10px] text-slate-500 shrink-0">btr</span>
                    </div>
                    <span class="text-[11px] text-slate-400 font-bold shrink-0">&times;</span>
                    <div class="flex items-center gap-1">
                      <input
                        type="number"
                        v-model.number="createForm.custom_points[qt.key]"
                        min="0.01"
                        step="any"
                        max="100"
                        class="!w-16 h-8 rounded-md border border-slate-200 bg-white px-1.5 py-1 text-center font-bold text-xs text-indigo-700 shadow-2xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                        @input="recalculateCustomDistribution"
                      />
                      <span class="text-[10px] text-slate-500 shrink-0">pt</span>
                    </div>
                    <div class="w-[92px] text-right shrink-0">
                      <span
                        v-if="customTypeBreakdown[qt.key]?.count > 0"
                        class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold border whitespace-nowrap"
                        :class="qt.isEssay ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                      >
                        {{ customTypeBreakdown[qt.key].subtotal }} pt ({{ customTypeBreakdown[qt.key].percent }}%)
                      </span>
                      <span v-else class="text-[10px] text-slate-300 font-medium whitespace-nowrap">0 pt (0%)</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Live Summary Box -->
              <div class="p-2 bg-indigo-50/70 rounded-lg border border-indigo-100 text-[11px] space-y-1">
                <div class="flex items-center justify-between font-bold text-indigo-950">
                  <span>📊 Total Soal Otomatis:</span>
                  <span class="text-xs text-indigo-700 bg-white px-2 py-0.5 rounded border border-indigo-200">
                    {{ createForm.total_questions }} Butir Soal
                  </span>
                </div>
                <div class="text-[10px] text-slate-600 pt-0.5 leading-relaxed">
                  Struktur Nomor:
                  <span class="font-bold text-indigo-900">{{ customDistributionPlanText }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Butir Soal *</label>
              <input
                type="number"
                v-model.number="createForm.total_questions"
                min="1"
                max="100"
                :disabled="createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution'"
                required
                class="form-input"
                :class="createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution' ? 'bg-slate-100 text-slate-500 font-bold cursor-not-allowed' : ''"
              />
              <span v-if="createForm.composition_preset === 'standard_mts_45'" class="text-[10px] text-slate-400">Terkunci 45 butir (Standar MTs)</span>
              <span v-else-if="createForm.composition_preset === 'custom_distribution'" class="text-[10px] text-slate-400">Dihitung otomatis dari komposisi di atas</span>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">KKM / KKTP</label>
              <input type="number" v-model.number="createForm.kkm" min="0" max="100" class="form-input" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Kurikulum / Fase</label>
              <select v-model="createForm.academic_phase" class="form-select">
                <option value="Fase D">Fase D (Kurikulum Merdeka MTs)</option>
                <option value="K-13">Kurikulum 2013 (K13)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution' ? 'Rasio Objektif : Uraian' : 'Bobot Objektif : Uraian (%)' }}
              </label>
              <div class="flex items-center gap-2">
                <input
                  type="number"
                  step="any"
                  min="0"
                  max="100"
                  v-model.number="createForm.pg_weight"
                  placeholder="Objektif"
                  class="form-input text-center"
                  :disabled="createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution'"
                  :class="createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution' ? 'bg-slate-100 text-slate-500 font-bold cursor-not-allowed' : ''"
                />
                <span class="text-xs text-slate-400">:</span>
                <input
                  type="number"
                  step="any"
                  min="0"
                  max="100"
                  v-model.number="createForm.essay_weight"
                  placeholder="Uraian"
                  class="form-input text-center"
                  :disabled="createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution'"
                  :class="createForm.composition_preset === 'standard_mts_45' || createForm.composition_preset === 'custom_distribution' ? 'bg-slate-100 text-slate-500 font-bold cursor-not-allowed' : ''"
                />
              </div>
              <span v-if="createForm.composition_preset === 'standard_mts_45'" class="text-[10px] text-slate-400">75 Poin Objektif : 25 Poin Uraian</span>
              <span v-else-if="createForm.composition_preset === 'custom_distribution'" class="text-[10px] text-slate-400">{{ createForm.pg_weight }}% Objektif : {{ createForm.essay_weight }}% Uraian</span>
              <span v-else class="text-[10px] text-slate-400">Total persentase bobot = 100%</span>
            </div>
          </div>

          <!-- Penyaluran ke Menu Koreksi (Khusus Paket Global) -->
          <div v-if="isCreateGlobalSelected" class="p-3.5 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-2.5">
            <div class="flex items-start justify-between gap-2">
              <div>
                <label class="block text-xs font-bold text-indigo-900">
                  🌐 Penyaluran ke Menu Koreksi (Kelas {{ selectedCreateGrade }})
                </label>
                <p class="text-[11px] text-indigo-700/80 leading-relaxed mt-0.5">
                  Bank Soal tetap menjadi <strong>1 Master Global</strong> untuk telaah kurikulum. Pilih bagaimana paket ini muncul di Menu Koreksi:
                </p>
              </div>
            </div>

            <div class="space-y-1.5">
              <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition"
                :class="createForm.correction_mode === 'split_selected' ? 'bg-white border-emerald-400 shadow-2xs' : 'bg-white/60 border-indigo-100 hover:bg-white'">
                <input type="radio" v-model="createForm.correction_mode" value="split_selected" class="mt-0.5 text-emerald-600 focus:ring-emerald-500" />
                <div class="flex-1 text-xs">
                  <div class="font-bold text-slate-800">Pecah per Kelas di Menu Koreksi (Disarankan)</div>
                  <div class="text-[11px] text-slate-500">Buat paket koreksi terpisah per rombel dan hubungkan otomatis ke guru pengampu masing-masing kelas.</div>
                  <div v-if="createForm.correction_mode === 'split_selected' && createGradeRombelClasses.length" class="mt-2 pt-2 border-t border-slate-100">
                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1.5">Pilih Rombel Kelas yang Ingin Langsung Diisi:</div>
                    <div class="flex flex-wrap gap-2">
                      <label
                        v-for="cls in createGradeRombelClasses"
                        :key="cls.id"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold cursor-pointer transition"
                        :class="createForm.correction_class_ids.includes(cls.id) ? 'bg-emerald-50 border-emerald-400 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500'"
                      >
                        <input
                          type="checkbox"
                          :value="cls.id"
                          v-model="createForm.correction_class_ids"
                          class="rounded text-emerald-600 focus:ring-emerald-500"
                        />
                        <span>Kelas {{ cls.name }}</span>
                      </label>
                    </div>
                  </div>
                </div>
              </label>

              <label class="flex items-start gap-2.5 p-2 rounded-lg border cursor-pointer transition"
                :class="createForm.correction_mode === 'global_single' ? 'bg-white border-indigo-400 shadow-2xs' : 'bg-white/60 border-indigo-100 hover:bg-white'">
                <input type="radio" v-model="createForm.correction_mode" value="global_single" class="mt-0.5 text-indigo-600 focus:ring-indigo-500" />
                <div class="text-xs">
                  <div class="font-bold text-slate-800">1 Paket Koreksi Gabungan Global</div>
                  <div class="text-[11px] text-slate-500">Semua kelas tingkat {{ selectedCreateGrade }} berada dalam 1 paket koreksi (dapat dipecah nanti).</div>
                </div>
              </label>

              <label class="flex items-start gap-2.5 p-2 rounded-lg border cursor-pointer transition"
                :class="createForm.correction_mode === 'none' ? 'bg-white border-amber-400 shadow-2xs' : 'bg-white/60 border-indigo-100 hover:bg-white'">
                <input type="radio" v-model="createForm.correction_mode" value="none" class="mt-0.5 text-amber-600 focus:ring-amber-500" />
                <div class="text-xs">
                  <div class="font-bold text-slate-800">Simpan di Bank Soal Saja (Tarik Manual per Guru)</div>
                  <div class="text-[11px] text-slate-500">Tidak otomatis masuk Menu Koreksi; masing-masing guru menarik ke kelasnya lewat tombol "Tarik dari Bank Soal".</div>
                </div>
              </label>
            </div>
          </div>

          <div class="pt-3 sticky bottom-0 bg-white/95 backdrop-blur-xs flex justify-end gap-2 border-t border-slate-100 mt-4 -mx-6 -mb-6 p-6 shrink-0">
            <button type="button" @click="showCreateModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-sm font-semibold hover:bg-slate-50 cursor-pointer">
              Batal
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-sm cursor-pointer">
              {{ submitting ? 'Membuat...' : 'Buat Paket Soal' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Pecah / Salurkan Paket Global ke Menu Koreksi -->
    <div v-if="showSplitModal && splitTargetPkg" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
      <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
          <div>
            <h3 class="text-base font-bold text-slate-800">Salurkan ke Menu Koreksi</h3>
            <p class="text-xs text-slate-500 line-clamp-1">{{ splitTargetPkg.title }}</p>
          </div>
          <button @click="showSplitModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-xl text-xs text-indigo-800 leading-relaxed">
            Pilih rombel kelas tingkat <strong>Kelas {{ splitTargetPkg.target_grade }}</strong> yang ingin dibuatkan paket koreksinya secara terpisah.
            <span v-if="splitTargetPkg.correction_children?.length" class="block mt-1 font-semibold text-emerald-700">
              Sudah tersalur ke: {{ splitTargetPkg.correction_children.map(c => c.class_room?.name).filter(Boolean).join(', ') }}
            </span>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">Rombel Tujuan di Menu Koreksi:</label>
            <div class="flex flex-wrap gap-2">
              <label
                v-for="cls in splitModalClasses"
                :key="cls.id"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer transition"
                :class="splitSelectedClassIds.includes(cls.id) ? 'bg-emerald-50 border-emerald-400 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-600'"
              >
                <input type="checkbox" :value="cls.id" v-model="splitSelectedClassIds" class="rounded text-emerald-600 focus:ring-emerald-500" />
                <span>Kelas {{ cls.name }}</span>
              </label>
            </div>
            <p v-if="splitModalClasses.length === 0" class="text-xs text-rose-600 mt-1">Tidak ditemukan daftar rombel untuk tingkat ini.</p>
          </div>
          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" @click="showSplitModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-semibold hover:bg-slate-50 cursor-pointer">
              Batal
            </button>
            <button
              type="button"
              @click="submitSplitToCorrection"
              :disabled="submittingSplit || splitSelectedClassIds.length === 0"
              class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer"
            >
              {{ submittingSplit ? 'Menyalurkan...' : 'Salurkan ke Menu Koreksi' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Edit Info & Jenis Asesmen Paket Soal -->
    <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto">
      <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh] my-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
          <div class="flex items-center gap-2.5">
            <div class="p-2 bg-indigo-50 text-indigo-600 rounded-xl">
              <Settings class="w-4 h-4" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-800">Edit Info & Jenis Asesmen</h3>
              <p class="text-xs text-slate-400">Sesuaikan judul, kategori ujian (ASTS/ASAS), kelas, dan semester</p>
            </div>
          </div>
          <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>
        <form @submit.prevent="updatePackageInfo" class="p-6 space-y-4 overflow-y-auto flex-1">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Judul Paket Soal *</label>
            <input type="text" v-model="editForm.title" required class="form-input" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Asesmen *</label>
              <select v-model="editForm.exam_type" required class="form-select font-semibold" :disabled="isExamTypeLocked(editForm.exam_type)">
                <option
                  v-for="t in options.exam_types"
                  :key="t.value"
                  :value="t.value"
                  :disabled="isExamTypeLocked(t.value)"
                >
                  {{ t.label }}{{ isExamTypeLocked(t.value) ? ' (🔒 Dikunci Kurikulum)' : '' }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Semester *</label>
              <select v-model="editForm.semester" required class="form-select">
                <option value="ganjil">Ganjil</option>
                <option value="genap">Genap</option>
              </select>
            </div>
          </div>
          <!-- Bulan & Tahun Pelaksanaan Ujian (Titimangsa Cetak Dokumen) -->
          <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="flex items-center justify-between">
              <label class="block text-xs font-bold text-slate-700 flex items-center gap-1.5">
                <Calendar class="w-3.5 h-3.5 text-indigo-600" />
                Bulan & Tahun Pelaksanaan Ujian
              </label>
              <span class="text-[10px] text-slate-500 font-medium">Titimangsa Tanda Tangan Cetak</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Bulan Pelaksanaan</label>
                <select v-model="editForm.execution_month" class="form-select text-xs">
                  <option v-for="m in monthOptions" :key="m" :value="m">{{ m }}</option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tahun Pelaksanaan</label>
                <input
                  type="number"
                  v-model.number="editForm.execution_year"
                  min="2020"
                  max="2035"
                  class="form-input text-xs"
                  placeholder="2026"
                />
              </div>
            </div>
            <p class="text-[10px] text-slate-400">
              Otomatis diterapkan ke Titimangsa Lembar Kisi-Kisi, Lembar Telaah, & Kunci Jawaban (contoh: <em>Bogor, &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; {{ editForm.execution_month }} {{ editForm.execution_year }}</em>).
            </p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran *</label>
              <select v-model="editForm.subject_id" required class="form-select">
                <option v-for="s in options.subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Kelas Target *</label>
              <select v-model="editForm.target_selection" required class="form-select text-xs font-medium">
                <option value="">Pilih Kelas Target</option>
                <optgroup v-if="globalTargetOptions.length" label="🌐 Tingkat Global (Soal Bersama / ASAS / ASTS)">
                  <option v-for="opt in globalTargetOptions" :key="opt.key" :value="opt.key">
                    {{ opt.label }}
                  </option>
                </optgroup>
                <optgroup v-if="specificTargetOptions.length" label="🏫 Rombel Spesifik (Khusus Guru / Kelas Tertentu)">
                  <option v-for="opt in specificTargetOptions" :key="opt.key" :value="opt.key">
                    {{ opt.label }}
                  </option>
                </optgroup>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Butir Soal *</label>
              <input type="number" v-model.number="editForm.total_questions" min="1" max="100" required class="form-input" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">KKM / KKTP</label>
              <input type="number" step="any" v-model.number="editForm.kkm" min="0" max="100" class="form-input" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Kurikulum / Fase</label>
              <select v-model="editForm.academic_phase" class="form-select">
                <option value="Fase D">Fase D (Kurikulum Merdeka MTs)</option>
                <option value="K-13">Kurikulum 2013 (K13)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Bobot Objektif : Uraian (%)</label>
              <div class="flex items-center gap-2">
                <input type="number" step="any" min="0" max="100" v-model.number="editForm.pg_weight" placeholder="Objektif" class="form-input text-center" />
                <span class="text-xs text-slate-400">:</span>
                <input type="number" step="any" min="0" max="100" v-model.number="editForm.essay_weight" placeholder="Uraian" class="form-input text-center" />
              </div>
              <span class="text-[10px] text-slate-400">Total proporsi persentase harus 100%</span>
            </div>
          </div>
          <div class="pt-3 sticky bottom-0 bg-white/95 backdrop-blur-xs flex justify-end gap-2 border-t border-slate-100 mt-4 -mx-6 -mb-6 p-6 shrink-0">
            <button type="button" @click="showEditModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-sm font-semibold hover:bg-slate-50 cursor-pointer">
              Batal
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold shadow-sm transition cursor-pointer">
              {{ submitting ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Import Soal (Naskah Word .docx / Paste Sekaligus / Excel) -->
    <div v-if="showImportModal" class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div
        class="bg-white w-full rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]"
        :class="importPreviewQuestions.length > 0 ? 'max-w-4xl' : 'max-w-xl'"
      >
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50 shrink-0">
          <div>
            <h3 class="text-base font-bold text-slate-800">Import Naskah Soal Otomatis</h3>
            <p class="text-xs text-slate-500">
              {{ targetImportPackage?.title }} &mdash; tanpa ketik satu per satu
            </p>
          </div>
          <button @click="showImportModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Preview Stage (after parsing .docx or bulk text) -->
        <div v-if="importPreviewQuestions.length > 0" class="flex flex-col flex-1 overflow-hidden">
          <div class="px-6 py-3 bg-emerald-50 border-b border-emerald-100 space-y-2 shrink-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div class="text-xs text-emerald-900 font-semibold">
                ✅ Berhasil membaca <strong>{{ importPreviewQuestions.length }}</strong> butir soal. Cek sekilas di bawah sebelum dimasukkan ke paket!
              </div>
              <div class="flex items-center gap-2 text-xs">
                <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-slate-700">
                  <input type="radio" v-model="importCommitMode" value="merge" class="text-emerald-600" />
                  <span>Gabung/Timpa Nomor Sama</span>
                </label>
                <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-rose-700">
                  <input type="radio" v-model="importCommitMode" value="replace" class="text-rose-600" />
                  <span>Ganti Semua Soal</span>
                </label>
              </div>
            </div>
            <!-- Ringkasan Hitung Per Tipe Soal & Status Kunci -->
            <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] font-bold">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-emerald-800 mr-1">Rekap Tipe:</span>
                <span v-if="importPreviewTypeCounts.pg" class="px-2 py-0.5 rounded-full bg-white text-emerald-700 border border-emerald-200">PG: {{ importPreviewTypeCounts.pg }}</span>
                <span v-if="importPreviewTypeCounts.pg_complex" class="px-2 py-0.5 rounded-full bg-white text-indigo-700 border border-indigo-200">PGK: {{ importPreviewTypeCounts.pg_complex }}</span>
                <span v-if="importPreviewTypeCounts.true_false" class="px-2 py-0.5 rounded-full bg-white text-purple-700 border border-purple-200">Benar/Salah: {{ importPreviewTypeCounts.true_false }}</span>
                <span v-if="importPreviewTypeCounts.matching" class="px-2 py-0.5 rounded-full bg-white text-teal-700 border border-teal-200">Menjodohkan: {{ importPreviewTypeCounts.matching }}</span>
                <span v-if="importPreviewTypeCounts.short_answer" class="px-2 py-0.5 rounded-full bg-white text-amber-700 border border-amber-200">Isian: {{ importPreviewTypeCounts.short_answer }}</span>
                <span v-if="importPreviewTypeCounts.essay" class="px-2 py-0.5 rounded-full bg-white text-blue-700 border border-blue-200">Uraian: {{ importPreviewTypeCounts.essay }}</span>
              </div>
              <span
                class="px-2.5 py-0.5 rounded-full border"
                :class="importPreviewKeyedCount === importPreviewQuestions.length ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-white text-slate-700 border-slate-200'"
              >
                🔑 Kunci Terisi: {{ importPreviewKeyedCount }} / {{ importPreviewQuestions.length }}
              </span>
            </div>
          </div>

          <div v-if="importPreviewWarnings.length > 0" class="px-6 py-2.5 bg-amber-50 border-b border-amber-200 text-[11px] text-amber-800 max-h-24 overflow-y-auto shrink-0">
            <strong class="block mb-0.5">⚠️ Catatan Pemeriksaan ({{ importPreviewWarnings.length }}):</strong>
            <ul class="list-disc pl-4 space-y-0.5">
              <li v-for="(w, wIdx) in importPreviewWarnings" :key="wIdx">{{ w }}</li>
            </ul>
          </div>

          <div class="p-5 overflow-y-auto flex-1 space-y-4 bg-slate-50/60">
            <input
              type="file"
              ref="previewImageFileInput"
              accept="image/*"
              class="hidden"
              @change="handlePreviewImageFileChange"
            />
            <template v-for="blk in importPreviewBlocks" :key="blk.key">
              <!-- TABEL MENJODOHKAN (MODE PER-BARIS) -->
              <div v-if="blk.kind === 'matching_table'" class="bg-white rounded-xl border border-teal-200 shadow-2xs overflow-hidden">
                <div class="px-4 py-2 bg-teal-50 border-b border-teal-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                  <span class="font-bold text-teal-900">🔗 Bagian Menjodohkan ({{ blk.items.length }} Soal)</span>
                  <div class="flex items-center gap-2">
                    <span class="text-[11px] text-teal-700">1 Baris = 1 Nomor Soal</span>
                    <button
                      v-if="blk.items.length >= 2"
                      type="button"
                      @click="mergeMatchingPreviewToMatrix(blk.items)"
                      class="px-2 py-0.5 rounded-md bg-white hover:bg-teal-100 text-teal-800 border border-teal-300 text-[11px] font-bold transition cursor-pointer"
                      title="Gabungkan seluruh baris tabel ini menjadi 1 butir soal Menjodohkan (Mode Matriks)"
                    >
                      Gabung Jadi 1 Soal
                    </button>
                  </div>
                </div>
                <div v-if="blk.items[0]?.options?.stimulus" class="px-4 py-2.5 bg-amber-50/70 border-b border-amber-200 text-xs text-slate-800 leading-relaxed">
                  <span class="text-[10px] font-bold uppercase tracking-wide text-amber-800 block mb-0.5">📖 Wacana / Bacaan Pengantar Tabel:</span>
                  <div v-html="formatExamMathHtml(blk.items[0].options.stimulus)"></div>
                </div>
                <div class="overflow-x-auto">
                  <table class="w-full text-xs border-collapse">
                    <thead>
                      <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
                        <th class="px-3 py-2 text-center w-12 font-bold border-r border-slate-200">No</th>
                        <th class="px-3 py-2 text-left font-bold border-r border-slate-200">Kolom A (Pernyataan)</th>
                        <th class="px-3 py-2 text-center w-20 font-bold border-r border-slate-200">Kunci</th>
                        <th class="px-3 py-2 text-left font-bold border-r border-slate-200">Kolom B (Pilihan Pasangan)</th>
                        <th class="px-2 py-2 text-center w-10 font-bold">Hapus</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="mq in blk.items" :key="'pm-' + mq.question_number" class="hover:bg-slate-50/70">
                        <td class="px-3 py-2 text-center font-bold text-slate-800 border-r border-slate-100 align-top">{{ mq.question_number }}.</td>
                        <td class="px-3 py-2 text-slate-800 border-r border-slate-100 align-top">
                          <div v-html="formatExamMathHtml(mq.question_text || '-')"></div>
                        </td>
                        <td class="px-3 py-2 text-center border-r border-slate-100 align-middle">
                          <input
                            type="text"
                            v-model="mq.correct_answer"
                            maxlength="2"
                            class="w-10 text-center font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded py-0.5 uppercase"
                          />
                        </td>
                        <td class="px-3 py-2 text-slate-700 border-r border-slate-100 align-top">
                          <span class="font-bold text-slate-900">{{ mq.options?.key || mq.correct_answer || 'A' }}.</span>
                          <span v-html="formatExamMathHtml(mq.options?.right_text || '-', { plainText: true })"></span>
                        </td>
                        <td class="px-2 py-2 text-center align-middle">
                          <button
                            type="button"
                            @click="removePreviewQuestion(mq)"
                            class="p-1 text-rose-500 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                            title="Hapus baris ini & urutkan ulang nomor"
                          >
                            <Trash2 class="w-3.5 h-3.5" />
                          </button>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- TABEL MENJODOHKAN (MODE MATRIKS: 1 SOAL = 1 TABEL) -->
              <div v-else-if="blk.kind === 'matching_matrix'" class="bg-white rounded-xl border border-teal-200 shadow-2xs overflow-hidden">
                <div class="px-4 py-2 bg-teal-50 border-b border-teal-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                  <span class="font-bold text-teal-900">🔗 Soal No. {{ blk.q.question_number }} — Menjodohkan Matriks ({{ blk.q.options?.pairs?.length || 0 }} Pasangan)</span>
                  <div class="flex items-center gap-2">
                    <button
                      v-if="(blk.q.options?.pairs?.length || 0) >= 2"
                      type="button"
                      @click="splitMatrixPreviewToSingle(blk.q)"
                      class="px-2 py-0.5 rounded-md bg-white hover:bg-teal-100 text-teal-800 border border-teal-300 text-[11px] font-bold transition cursor-pointer"
                      title="Pecah setiap baris menjadi nomor soal tersendiri"
                    >
                      Pecah Per Baris ({{ blk.q.options?.pairs?.length }})
                    </button>
                    <button
                      type="button"
                      @click="removePreviewQuestion(blk.q)"
                      class="p-1 text-rose-500 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                      title="Hapus soal ini"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
                <div v-if="blk.q.question_text" class="px-4 py-2 bg-slate-50/70 border-b border-slate-100 text-xs text-slate-800">
                  <div v-html="formatExamMathHtml(blk.q.question_text)"></div>
                </div>
                <div class="overflow-x-auto">
                  <table class="w-full text-xs border-collapse">
                    <thead>
                      <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
                        <th class="px-3 py-2 text-center w-10 font-bold border-r border-slate-200">#</th>
                        <th class="px-3 py-2 text-left font-bold border-r border-slate-200">Kolom A (Pernyataan)</th>
                        <th class="px-3 py-2 text-center w-20 font-bold border-r border-slate-200">Kunci</th>
                        <th class="px-3 py-2 text-left font-bold">Kolom B (Istilah / Pasangan)</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="(pair, pIdx) in (blk.q.options?.pairs || [])" :key="'pmx-' + blk.q.question_number + '-' + pIdx" class="hover:bg-slate-50/70">
                        <td class="px-3 py-2 text-center font-bold text-slate-700 border-r border-slate-100">{{ pIdx + 1 }}.</td>
                        <td class="px-3 py-2 text-slate-800 border-r border-slate-100" v-html="formatExamMathHtml(pair.left || '-', { plainText: true })"></td>
                        <td class="px-3 py-2 text-center border-r border-slate-100">
                          <select
                            v-model="pair.key"
                            @change="syncPreviewMatrixKey(blk.q)"
                            class="form-select py-0.5 px-1 text-xs font-bold text-emerald-700 bg-emerald-50 border-emerald-200 w-14 text-center"
                          >
                            <option
                              v-for="(_, oIdx) in (blk.q.options?.pairs || [])"
                              :key="oIdx"
                              :value="String.fromCharCode(65 + oIdx)"
                            >
                              {{ String.fromCharCode(65 + oIdx) }}
                            </option>
                          </select>
                        </td>
                        <td class="px-3 py-2 text-slate-700">
                          <span class="font-bold text-slate-900">{{ String.fromCharCode(65 + pIdx) }}.</span>
                          <span v-html="formatExamMathHtml(pair.right || '-', { plainText: true })"></span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- TABEL BENAR / SALAH -->
              <div v-else-if="blk.kind === 'tf_table'" class="bg-white rounded-xl border border-purple-200 shadow-2xs overflow-hidden">
                <div class="px-4 py-2 bg-purple-50 border-b border-purple-200 flex items-center justify-between text-xs">
                  <span class="font-bold text-purple-900">
                    ⚖️ Bagian {{ blk.items[0]?.options?.left_label ? `${blk.items[0].options.left_label} / ${blk.items[0].options.right_label}` : 'Benar / Salah' }} ({{ blk.items.length }} Pernyataan)
                  </span>
                  <span class="text-[11px] text-purple-700">Terbaca sebagai Tabel 2 Pilihan</span>
                </div>
                <div v-if="blk.items[0]?.options?.stimulus" class="px-4 py-2.5 bg-amber-50/70 border-b border-amber-200 text-xs text-slate-800 leading-relaxed">
                  <span class="text-[10px] font-bold uppercase tracking-wide text-amber-800 block mb-0.5">📖 Petunjuk / Pengantar Tabel:</span>
                  <div v-html="formatExamMathHtml(blk.items[0].options.stimulus)"></div>
                </div>
                <div class="overflow-x-auto">
                  <table class="w-full text-xs border-collapse">
                    <thead>
                      <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
                        <th class="px-3 py-2 text-center w-12 font-bold border-r border-slate-200">No</th>
                        <th class="px-3 py-2 text-left font-bold border-r border-slate-200">Pernyataan</th>
                        <th
                          class="px-3 py-2 text-center font-bold border-r border-slate-200"
                          :class="blk.items[0]?.options?.left_label ? 'w-28' : 'w-14'"
                        >{{ blk.items[0]?.options?.left_label || 'B' }}</th>
                        <th
                          class="px-3 py-2 text-center font-bold border-r border-slate-200"
                          :class="blk.items[0]?.options?.right_label ? 'w-28' : 'w-14'"
                        >{{ blk.items[0]?.options?.right_label || 'S' }}</th>
                        <th class="px-2 py-2 text-center w-10 font-bold">Hapus</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="tq in blk.items" :key="'ptf-' + tq.question_number" class="hover:bg-slate-50/70">
                        <td class="px-3 py-2 text-center font-bold text-slate-800 border-r border-slate-100 align-top">{{ tq.question_number }}.</td>
                        <td class="px-3 py-2 text-slate-800 border-r border-slate-100 align-top space-y-1.5">
                          <div v-html="formatExamMathHtml(tq.question_text || '-')"></div>
                          <div v-if="tq.question_image" class="flex items-center gap-2 pt-1 flex-wrap">
                            <img
                              :src="getStorageUrl(tq.question_image)"
                              class="max-h-20 rounded border border-slate-200 bg-slate-50 p-0.5 object-contain"
                              alt="Gambar B/S"
                            />
                            <button
                              type="button"
                              @click="triggerPreviewImageUpload(tq, 'question')"
                              class="px-2 py-0.5 rounded bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-bold cursor-pointer"
                            >
                              Ganti
                            </button>
                            <button
                              type="button"
                              @click="clearPreviewQuestionImage(tq)"
                              class="px-2 py-0.5 rounded bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-[10px] font-bold cursor-pointer"
                            >
                              Hapus
                            </button>
                          </div>
                          <div
                            v-else-if="tq.needs_image"
                            tabindex="0"
                            @paste.prevent="handlePreviewCardPaste($event, tq, 'question')"
                            @focus="previewPasteActiveQuestionNum = tq.question_number"
                            @blur="previewPasteActiveQuestionNum = null"
                            class="p-2 rounded-lg border-2 border-dashed transition outline-none flex items-center justify-between gap-2"
                            :class="previewPasteActiveQuestionNum === tq.question_number ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-amber-300 bg-amber-50/70 hover:border-amber-400'"
                          >
                            <span class="text-[10px] text-amber-900 leading-snug">
                              🖼️ <strong>Slot Gambar No. {{ tq.question_number }}</strong> — klik lalu <strong>Ctrl+V</strong> atau pilih gambar.
                            </span>
                            <button
                              type="button"
                              @click.stop="triggerPreviewImageUpload(tq, 'question')"
                              :disabled="previewUploadingQuestionNum === tq.question_number"
                              class="shrink-0 px-2 py-1 rounded bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white text-[10px] font-bold cursor-pointer"
                            >
                              {{ previewUploadingQuestionNum === tq.question_number ? '...' : 'Pilih' }}
                            </button>
                          </div>
                          <div v-else class="pt-0.5">
                            <button
                              type="button"
                              @click="triggerPreviewImageUpload(tq, 'question')"
                              class="px-2 py-0.5 rounded bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-700 border border-slate-200 text-[10px] font-semibold cursor-pointer"
                              title="Tambahkan gambar untuk pernyataan ini"
                            >
                              + Gambar
                            </button>
                          </div>
                        </td>
                        <td class="px-3 py-2 text-center border-r border-slate-100 align-middle">
                          <button
                            type="button"
                            @click="setPreviewTfKey(tq, 'B')"
                            class="w-7 h-7 rounded-lg font-bold transition cursor-pointer"
                            :class="tq.correct_answer === 'B' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'"
                          >B</button>
                        </td>
                        <td class="px-3 py-2 text-center border-r border-slate-100 align-middle">
                          <button
                            type="button"
                            @click="setPreviewTfKey(tq, 'S')"
                            class="w-7 h-7 rounded-lg font-bold transition cursor-pointer"
                            :class="tq.correct_answer === 'S' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'"
                          >S</button>
                        </td>
                        <td class="px-2 py-2 text-center align-middle">
                          <button
                            type="button"
                            @click="removePreviewQuestion(tq)"
                            class="p-1 text-rose-500 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                            title="Hapus baris ini & urutkan ulang nomor"
                          >
                            <Trash2 class="w-3.5 h-3.5" />
                          </button>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- KARTU BIASA (PG, PGK, ISIAN, URAIAN) -->
              <div
                v-else
                class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs space-y-2 text-xs"
              >
                <div class="flex items-center justify-between gap-2 flex-wrap border-b border-slate-100 pb-2">
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white font-bold text-[11px]">No. {{ blk.q.question_number }}</span>
                    <select v-model="blk.q.question_type" class="border border-slate-200 rounded-lg px-2 py-0.5 text-[11px] font-bold text-indigo-700 bg-indigo-50/50">
                      <option value="pg">Pilihan Ganda</option>
                      <option value="pg_complex">PG Kompleks</option>
                      <option value="true_false">Benar / Salah</option>
                      <option value="matching">Menjodohkan</option>
                      <option value="short_answer">Isian Singkat</option>
                      <option value="essay">Uraian / Essay</option>
                    </select>
                    <span v-if="blk.q.question_image" class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                      🖼️ Ada Gambar
                    </span>
                    <span v-else-if="blk.q.needs_image" class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-bold">
                      ⚠️ Perlu Tempel Gambar
                    </span>
                  </div>
                  <div class="flex items-center gap-2 text-[11px]">
                    <span v-if="blk.q.correct_answer" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">
                      ✓ Kunci: {{ blk.q.correct_answer }}
                    </span>
                    <span v-else class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-medium">
                      {{ ['pg', 'pg_complex'].includes(blk.q.question_type) ? 'Klik opsi untuk kunci' : 'Kunci belum diset' }}
                    </span>
                    <button
                      v-if="!blk.q.question_image"
                      type="button"
                      @click="triggerPreviewImageUpload(blk.q)"
                      class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 text-[10px] font-bold transition cursor-pointer"
                      title="Tambahkan gambar untuk soal ini"
                    >
                      + Gambar
                    </button>
                    <label class="inline-flex items-center gap-1 text-slate-500 font-semibold">
                      <span>Bobot:</span>
                      <input
                        type="number"
                        step="any"
                        min="0.01"
                        max="100"
                        v-model.number="blk.q.score_weight"
                        class="w-14 px-1.5 py-0.5 text-center text-[11px] font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-md focus:ring-1 focus:ring-emerald-400 focus:border-emerald-500"
                      />
                    </label>
                    <button
                      type="button"
                      @click="removePreviewQuestion(blk.q)"
                      class="p-1 text-rose-500 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                      title="Hapus item ini & urutkan ulang nomor"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
                <div
                  class="gap-3"
                  :class="blk.q.question_image && (blk.q.image_position === 'right' || blk.q.image_position === 'left') ? 'flex items-end justify-between' : 'space-y-1.5'"
                >
                  <div v-if="blk.q.question_image && blk.q.image_position === 'above'" class="pb-1">
                    <img
                      :src="getStorageUrl(blk.q.question_image)"
                      :style="{ maxHeight: (blk.q.image_height || 110) + 'px' }"
                      class="rounded-lg border border-slate-200 object-contain bg-slate-50 p-1"
                      alt="Gambar soal"
                    />
                  </div>
                  <div v-if="blk.q.question_image && blk.q.image_position === 'left'" class="shrink-0 max-w-[40%]">
                    <img
                      :src="getStorageUrl(blk.q.question_image)"
                      :style="{ maxHeight: (blk.q.image_height || 80) + 'px' }"
                      class="rounded-lg object-contain"
                      alt="Gambar soal"
                    />
                  </div>
                  <div class="flex-1 min-w-0 text-slate-800 leading-relaxed [&_table]:w-full [&_table]:border-collapse [&_table]:my-2 [&_table]:text-[11px] [&_th]:border [&_th]:border-slate-300 [&_th]:bg-slate-100 [&_th]:px-2 [&_th]:py-1 [&_th]:text-left [&_td]:border [&_td]:border-slate-300 [&_td]:px-2 [&_td]:py-1" v-html="blk.q.question_text ? formatExamMathHtml(blk.q.question_text) : '<i>(Soal gambar / teks kosong)</i>'"></div>
                  <div v-if="blk.q.question_image && blk.q.image_position === 'right'" class="shrink-0 max-w-[40%]">
                    <img
                      :src="getStorageUrl(blk.q.question_image)"
                      :style="{ maxHeight: (blk.q.image_height || 80) + 'px' }"
                      class="rounded-lg object-contain"
                      alt="Gambar soal"
                    />
                  </div>
                  <div v-if="blk.q.question_image && (!blk.q.image_position || blk.q.image_position === 'below')" class="pt-1">
                    <img
                      :src="getStorageUrl(blk.q.question_image)"
                      :style="{ maxHeight: (blk.q.image_height || 120) + 'px' }"
                      class="rounded-lg border border-slate-200 object-contain bg-slate-50 p-1"
                      alt="Gambar soal"
                    />
                  </div>
                </div>
                <div v-if="blk.q.question_image" class="pt-1 flex items-center gap-2 flex-wrap">
                  <label class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-600">
                    <span>Posisi:</span>
                    <select
                      v-model="blk.q.image_position"
                      class="px-2 py-0.5 rounded-md border border-slate-300 bg-white text-[10px] font-bold text-slate-700 focus:ring-1 focus:ring-indigo-400"
                    >
                      <option value="below">Di Bawah</option>
                      <option value="right">Sejajar Kanan</option>
                      <option value="left">Sejajar Kiri</option>
                      <option value="above">Di Atas</option>
                    </select>
                  </label>
                  <label class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-600">
                    <span>Ukuran:</span>
                    <select
                      :value="blk.q.image_height ?? ''"
                      @change="blk.q.image_height = $event.target.value ? Number($event.target.value) : null"
                      class="px-2 py-0.5 rounded-md border border-slate-300 bg-white text-[10px] font-bold text-slate-700 focus:ring-1 focus:ring-indigo-400"
                    >
                      <option value="">Otomatis</option>
                      <option :value="45">Sangat Kecil (45px)</option>
                      <option :value="65">Kecil (65px)</option>
                      <option :value="90">Sedang (90px)</option>
                      <option :value="120">Besar (120px)</option>
                    </select>
                  </label>
                  <button
                    type="button"
                    @click="triggerPreviewImageUpload(blk.q)"
                    class="px-2.5 py-0.5 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-[10px] font-bold transition cursor-pointer"
                  >
                    Ganti Gambar
                  </button>
                  <button
                    type="button"
                    @click="clearPreviewQuestionImage(blk.q)"
                    class="px-2.5 py-0.5 rounded-md bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-[10px] font-bold transition cursor-pointer"
                  >
                    Hapus Gambar
                  </button>
                </div>
                <div
                  v-else-if="blk.q.needs_image"
                  tabindex="0"
                  @paste.prevent="handlePreviewCardPaste($event, blk.q)"
                  @focus="previewPasteActiveQuestionNum = blk.q.question_number"
                  @blur="previewPasteActiveQuestionNum = null"
                  class="p-2.5 rounded-lg border-2 border-dashed transition outline-none flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                  :class="previewPasteActiveQuestionNum === blk.q.question_number ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-amber-300 bg-amber-50/70 hover:border-amber-400'"
                >
                  <div class="text-[11px] text-amber-900 leading-snug">
                    <strong class="block">🖼️ Slot Gambar Soal No. {{ blk.q.question_number }}</strong>
                    <span>Klik di area ini lalu tekan <strong>Ctrl+V</strong> (setelah <em>Copy Image</em> dari Word), atau pilih file gambar.</span>
                  </div>
                  <button
                    type="button"
                    @click.stop="triggerPreviewImageUpload(blk.q)"
                    :disabled="previewUploadingQuestionNum === blk.q.question_number"
                    class="shrink-0 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white text-[11px] font-bold cursor-pointer"
                  >
                    {{ previewUploadingQuestionNum === blk.q.question_number ? 'Mengunggah...' : 'Pilih File Gambar' }}
                  </button>
                </div>
                <div v-if="blk.q.options && ['pg', 'pg_complex'].includes(blk.q.question_type)" class="space-y-1.5 pt-1">
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px]">
                    <button
                      v-for="(val, key) in blk.q.options"
                      :key="key"
                      type="button"
                      @click="togglePreviewOptionKey(blk.q, String(key))"
                      class="flex items-start justify-between gap-2 text-left px-2.5 py-1.5 rounded-lg border transition cursor-pointer"
                      :class="isPreviewOptionSelected(blk.q, String(key))
                        ? 'bg-emerald-50 border-emerald-400 text-emerald-950 ring-1 ring-emerald-300 shadow-2xs'
                        : 'bg-slate-50 border-slate-200/80 text-slate-700 hover:bg-emerald-50/40 hover:border-emerald-300'"
                    >
                      <span class="leading-snug">
                        <strong :class="isPreviewOptionSelected(blk.q, String(key)) ? 'text-emerald-700' : 'text-slate-800'">{{ key }}.</strong>
                        <span v-html="formatExamMathHtml(val || '-', { plainText: true })"></span>
                      </span>
                      <span
                        v-if="isPreviewOptionSelected(blk.q, String(key))"
                        class="shrink-0 px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-bold uppercase tracking-wide"
                      >
                        Kunci
                      </span>
                    </button>
                  </div>
                </div>
                <div v-else-if="blk.q.question_type === 'short_answer'" class="pt-1">
                  <input
                    type="text"
                    v-model="blk.q.correct_answer"
                    placeholder="Ketik kunci jawaban singkat di sini (opsional)..."
                    class="w-full px-2.5 py-1.5 text-[11px] rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-emerald-400 focus:border-emerald-500"
                  />
                </div>
                <div v-else-if="blk.q.question_type === 'essay'" class="pt-1 space-y-1.5">
                  <textarea
                    v-model="blk.q.correct_answer"
                    rows="2"
                    placeholder="Ketik kunci / pedoman jawaban uraian di sini (opsional)..."
                    class="w-full px-2.5 py-1.5 text-[11px] rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-emerald-400 focus:border-emerald-500"
                  ></textarea>
                  <div v-if="extractKeyImages(blk.q.correct_answer).length > 0" class="flex flex-wrap gap-2">
                    <div
                      v-for="kImg in extractKeyImages(blk.q.correct_answer)"
                      :key="kImg"
                      class="relative group border border-emerald-200 rounded-lg bg-emerald-50/40 p-1"
                    >
                      <img :src="getStorageUrl(kImg)" class="max-h-24 rounded object-contain" alt="Gambar kunci jawaban" />
                      <button
                        type="button"
                        @click="removeKeyImageToken(blk.q, kImg)"
                        class="mt-1 w-full px-1.5 py-0.5 rounded bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-[9px] font-bold cursor-pointer"
                      >
                        Hapus Gambar Kunci
                      </button>
                    </div>
                  </div>
                  <div
                    tabindex="0"
                    @paste.prevent="handlePreviewCardPaste($event, blk.q, 'key')"
                    @focus="previewPasteActiveQuestionNum = 'key-' + blk.q.question_number"
                    @blur="previewPasteActiveQuestionNum = null"
                    class="px-2.5 py-1.5 rounded-lg border border-dashed transition outline-none flex items-center justify-between gap-2 text-[10px]"
                    :class="blk.q.needs_key_image
                      ? (previewPasteActiveQuestionNum === 'key-' + blk.q.question_number ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200 text-indigo-900' : 'border-amber-300 bg-amber-50/80 text-amber-900')
                      : (previewPasteActiveQuestionNum === 'key-' + blk.q.question_number ? 'border-emerald-500 bg-emerald-50/70 text-emerald-900' : 'border-slate-200 bg-slate-50/70 text-slate-600 hover:border-emerald-300')"
                  >
                    <span>
                      {{ blk.q.needs_key_image ? '🖼️ Gambar Kunci Word tertunda —' : '🖼️ Gambar Kunci Jawaban (opsional):' }}
                      klik lalu <strong>Ctrl+V</strong> setelah <em>Copy Image</em>, atau pilih file.
                    </span>
                    <button
                      type="button"
                      @click.stop="triggerPreviewImageUpload(blk.q, 'key')"
                      :disabled="previewUploadingQuestionNum === blk.q.question_number"
                      class="shrink-0 px-2 py-0.5 rounded font-bold border cursor-pointer"
                      :class="blk.q.needs_key_image ? 'bg-amber-600 hover:bg-amber-700 text-white border-amber-600' : 'bg-white hover:bg-emerald-50 text-emerald-700 border-emerald-200'"
                    >
                      + Gambar Kunci
                    </button>
                  </div>
                </div>
              </div>
            </template>
          </div>

          <div class="px-6 py-4 border-t border-slate-100 bg-white flex items-center justify-between gap-2 shrink-0">
            <button
              type="button"
              @click="resetDocxPreview"
              class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer"
            >
              &larr; Kembali / Pilih Ulang
            </button>
            <button
              type="button"
              @click="commitDocxOrTextImport"
              :disabled="importing"
              class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-sm cursor-pointer"
            >
              {{ importing ? 'Menyimpan...' : `Masukkan ${importPreviewQuestions.length} Soal ke Paket` }}
            </button>
          </div>
        </div>

        <!-- Input Stage (Tabs: Word .docx / Bulk Paste / Excel) -->
        <div v-else class="flex flex-col flex-1 overflow-hidden">
          <div class="px-6 pt-3 border-b border-slate-100 flex items-center gap-1.5 bg-white shrink-0">
            <button
              type="button"
              @click="importTab = 'docx'"
              class="px-3 py-2 text-xs font-bold border-b-2 transition cursor-pointer"
              :class="importTab === 'docx' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
              📝 File Word (.docx)
            </button>
            <button
              type="button"
              @click="importTab = 'paste'"
              class="px-3 py-2 text-xs font-bold border-b-2 transition cursor-pointer"
              :class="importTab === 'paste' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
              📋 Paste Sekaligus (Google Docs/Word)
            </button>
            <button
              type="button"
              @click="importTab = 'excel'"
              class="px-3 py-2 text-xs font-bold border-b-2 transition cursor-pointer"
              :class="importTab === 'excel' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
              📊 Excel (.xlsx)
            </button>
          </div>

          <!-- Tab 1: Upload Word .docx -->
          <div v-if="importTab === 'docx'" class="p-6 space-y-4 overflow-y-auto flex-1">
            <div class="p-3 bg-indigo-50/80 border border-indigo-200 rounded-xl text-xs text-indigo-900 space-y-1.5">
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <span class="font-bold">Gunakan Template Naskah Soal (.docx) atau File .docx Biasa:</span>
                <button
                  type="button"
                  @click="downloadDocxTemplate"
                  class="px-2.5 py-1 bg-white hover:bg-indigo-100 text-indigo-700 border border-indigo-300 rounded-lg text-[11px] font-bold transition cursor-pointer"
                >
                  ⬇️ Download Template (.docx)
                </button>
              </div>
              <p class="text-[11px] text-indigo-700 leading-relaxed">
                Otomatis membaca teks soal, tulisan Arab, format tebal/miring, gambar soal, opsi A–D, bagian tipe soal (`[PG]`, `[PGK]`, `[BENAR_SALAH]`, `[ISIAN]`, `[ESSAY]`), serta tag `[Kunci: ...]`. Jika file dibuka di Google Docs, pilih <em>File &rarr; Download &rarr; Microsoft Word (.docx)</em>.
              </p>
            </div>

            <div class="border-2 border-dashed border-slate-200 hover:border-indigo-500 rounded-xl p-6 text-center cursor-pointer transition">
              <input type="file" ref="docxFileInput" accept=".docx" class="hidden" @change="handleDocxFileSelect" />
              <div @click="$refs.docxFileInput.click()" class="space-y-2">
                <UploadCloud class="w-8 h-8 text-indigo-600 mx-auto" />
                <div class="text-xs font-semibold text-slate-700">
                  {{ selectedDocxFile ? selectedDocxFile.name : 'Klik untuk memilih file Naskah Word (.docx)' }}
                </div>
                <div class="text-[11px] text-slate-400">Maksimal ukuran file 10 MB</div>
              </div>
            </div>

            <div class="pt-2 flex justify-end gap-2">
              <button type="button" @click="showImportModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
                Batal
              </button>
              <button
                type="button"
                @click="previewDocxImport"
                :disabled="!selectedDocxFile || parsingImport"
                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-sm cursor-pointer"
              >
                {{ parsingImport ? 'Membaca Dokumen...' : 'Baca & Preview Soal' }}
              </button>
            </div>
          </div>

          <!-- Tab 2: Bulk Copy-Paste from Word / Google Docs -->
          <div v-if="importTab === 'paste'" class="p-6 space-y-3 overflow-y-auto flex-1">
            <div class="p-3 bg-indigo-50/80 border border-indigo-200 rounded-xl text-[11px] text-indigo-900 leading-relaxed space-y-1">
              <div>
                Blok &amp; copy puluhan soal sekaligus (mis. No. 1 sampai No. 45 beserta opsi A–D) dari <strong>Google Docs atau Microsoft Word</strong>, lalu tempel (<strong>Ctrl+V</strong>) di bawah ini:
              </div>
              <div class="text-[10px] text-indigo-700">
                🖼️ <strong>Soal bergambar:</strong> Gambar dari <strong>Google Docs</strong> atau hasil <strong>Copy Image / Screenshot (Ctrl+V)</strong> langsung ke baris soal akan otomatis diunggah sebagai <code class="px-1 bg-white/80 rounded">[IMG:...]</code>. Jika copy campuran teks+gambar dari <strong>Word Desktop</strong>, posisi gambar akan ditandai <code class="px-1 bg-white/80 rounded">[IMG_PENDING]</code> agar bisa langsung ditempel (Ctrl+V) di layar Preview.
              </div>
            </div>
            <div v-if="bulkPasteUploadingCount > 0" class="px-3 py-2 bg-sky-50 border border-sky-200 rounded-xl text-[11px] font-semibold text-sky-800 flex items-center gap-2">
              <span class="inline-block w-2 h-2 rounded-full bg-sky-500 animate-ping"></span>
              <span>Sedang mengunggah {{ bulkPasteUploadingCount }} gambar dari clipboard ke posisi soal...</span>
            </div>
            <div v-if="bulkPastePendingLocalCount > 0" class="px-3 py-2 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900 leading-snug">
              ⚠️ Terdeteksi <strong>{{ bulkPastePendingLocalCount }}</strong> gambar dari Word Desktop yang diblokir akses file lokalnya oleh browser. Posisi sudah ditandai <code class="px-1 bg-white rounded">[IMG_PENDING]</code> — setelah klik <strong>Proses &amp; Preview Soal</strong>, Mase bisa langsung klik slot gambar di soal tersebut lalu <strong>Ctrl+V</strong>.
            </div>
            <textarea
              v-model="bulkPasteText"
              @paste="handleBulkPaste($event)"
              rows="10"
              placeholder="Contoh:&#10;I. PILIHAN GANDA [PG]&#10;1. Teks soal pertama...&#10;A. Pilihan A&#10;B. Pilihan B&#10;C. Pilihan C&#10;D. Pilihan D&#10;[Kunci: A]&#10;&#10;2. Teks soal kedua..."
              class="w-full rounded-xl border border-slate-300 p-3 text-xs font-sans focus:ring-2 focus:ring-indigo-400 focus:border-indigo-500"
            ></textarea>
            <div class="flex justify-end gap-2 pt-1">
              <button type="button" @click="showImportModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
                Batal
              </button>
              <button
                type="button"
                @click="previewBulkPasteImport"
                :disabled="!bulkPasteText.trim() || parsingImport || bulkPasteUploadingCount > 0"
                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-sm cursor-pointer"
              >
                {{ bulkPasteUploadingCount > 0 ? `Mengunggah Gambar (${bulkPasteUploadingCount})...` : (parsingImport ? 'Memproses...' : 'Proses & Preview Soal') }}
              </button>
            </div>
          </div>

          <!-- Tab 3: Legacy Excel Upload -->
          <div v-if="importTab === 'excel'" class="p-6 space-y-4 overflow-y-auto flex-1">
            <p class="text-xs text-slate-500">
              Pastikan format kolom sesuai dengan <strong>Template Excel Resmi</strong>. Teks soal, opsi A-D, kunci, materi, indikator, dan level kognitif akan langsung terisi.
            </p>
            <div class="border-2 border-dashed border-slate-200 hover:border-emerald-500 rounded-xl p-6 text-center cursor-pointer transition">
              <input type="file" ref="excelFileInput" accept=".xlsx, .xls" class="hidden" @change="handleExcelFileSelect" />
              <div @click="$refs.excelFileInput.click()" class="space-y-2">
                <UploadCloud class="w-8 h-8 text-emerald-600 mx-auto" />
                <div class="text-xs font-semibold text-slate-700">
                  {{ selectedExcelFile ? selectedExcelFile.name : 'Klik untuk memilih file Excel (.xlsx)' }}
                </div>
                <div class="text-[11px] text-slate-400">Maksimal ukuran file 5 MB</div>
              </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
              <button type="button" @click="showImportModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-50 cursor-pointer">
                Batal
              </button>
              <button
                type="button"
                @click="submitImportExcel"
                :disabled="!selectedExcelFile || importing"
                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-sm cursor-pointer"
              >
                {{ importing ? 'Mengimpor...' : 'Mulai Import Excel' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- FULLSCREEN QUESTION & KISI-KISI STUDIO WORKSPACE -->
    <div v-if="activePackage" class="fixed inset-0 z-50 bg-slate-900 flex flex-col overflow-hidden">
      <!-- 1. STUDIO TOP NAVBAR -->
      <header class="h-14 px-3 sm:px-6 bg-slate-900 text-white flex items-center justify-between shrink-0 border-b border-slate-800 z-20">
        <!-- Left: Back Button & Package Title Info -->
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
          <button
            type="button"
            @click="closeEditor"
            class="px-2.5 py-1.5 text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-lg border border-slate-700 transition flex items-center gap-1.5 shrink-0"
            title="Kembali ke Daftar Paket Soal"
          >
            <ArrowLeft class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Kembali</span>
          </button>
          <div class="h-5 w-px bg-slate-750 hidden sm:block"></div>
          <div class="p-1.5 bg-emerald-500/20 text-emerald-400 rounded-lg shrink-0 hidden sm:block">
            <BookOpen class="w-4 h-4" />
          </div>
          <div class="min-w-0">
            <h2 class="text-xs sm:text-sm font-bold truncate">{{ activePackage.title }}</h2>
            <p class="text-[10px] sm:text-[11px] text-slate-400 truncate">
              {{ activePackage.subject?.name }} &bull; Kelas {{ activePackage.class_room?.name }} &bull; {{ activePackage.academic_phase || 'Fase D' }}
            </p>
          </div>
        </div>

        <!-- Center: Dynamic Progress Bar Pill (Desktop) -->
        <div class="hidden xl:flex items-center gap-3 px-3.5 py-1.5 bg-slate-800/80 border border-slate-700 rounded-xl text-xs">
          <span class="text-slate-400 text-[11px]">Progres:</span>
          <div class="w-24 2xl:w-32 bg-slate-750 h-2 rounded-full overflow-hidden">
            <div
              class="bg-emerald-500 h-full rounded-full transition-all duration-300"
              :style="{ width: progressPercent + '%' }"
            ></div>
          </div>
          <span class="font-bold text-emerald-400 text-[11px]">
            {{ completedQuestionsCount }}/{{ activeQuestions.length }} Lengkap ({{ progressPercent }}%)
          </span>
        </div>

        <!-- Right: Actions (Preview, Toggle, Save, Close) -->
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
          <!-- Toggle Panel Kisi-Kisi on Desktop -->
          <button
            type="button"
            @click="showRightPane = !showRightPane"
            class="hidden lg:flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-lg border transition"
            :class="showRightPane ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white'"
            title="Tampilkan / Sembunyikan Panel Samping Kisi-Kisi"
          >
            <TableProperties class="w-3.5 h-3.5" />
            <span class="hidden xl:inline">Panel Kisi-Kisi</span>
          </button>

          <!-- Quick Print Preview (Desktop) -->
          <div class="hidden md:flex items-center gap-1">
            <button
              v-if="!isActivePackageLocked"
              type="button"
              @click="openImportModal(activePackage, 'docx')"
              class="px-2.5 py-1.5 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg border border-indigo-500 transition flex items-center gap-1 cursor-pointer"
              title="Import Naskah Word (.docx) atau Paste Sekaligus dari Word / Google Docs"
            >
              <Upload class="w-3.5 h-3.5" />
              <span class="hidden xl:inline">Import Naskah</span>
            </button>
            <button
              type="button"
              @click="exportPackageDocx(activePackage)"
              class="px-2.5 py-1.5 text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition flex items-center gap-1 cursor-pointer"
              title="Export Paket Soal ke File Word (.docx)"
            >
              <Printer class="w-3.5 h-3.5 text-indigo-300" />
              <span class="hidden xl:inline">Export .docx</span>
            </button>
            <button
              type="button"
              @click="previewNaskah"
              class="px-2.5 py-1.5 text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition flex items-center gap-1"
              title="Preview Naskah Soal 2 Kolom"
            >
              <Eye class="w-3.5 h-3.5 text-slate-400" />
              <span class="hidden xl:inline">Naskah</span>
            </button>
            <button
              type="button"
              @click="previewKisiKisi"
              class="px-2.5 py-1.5 text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition flex items-center gap-1"
              title="Preview Format Kisi-Kisi Standar Kemenag"
            >
              <TableProperties class="w-3.5 h-3.5 text-slate-400" />
              <span class="hidden xl:inline">Kisi-Kisi</span>
            </button>
            <button
              type="button"
              @click="previewTelaah"
              class="px-2.5 py-1.5 text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition flex items-center gap-1"
              title="Preview Instrumen Telaah Soal"
            >
              <ClipboardCheck class="w-3.5 h-3.5 text-slate-400" />
              <span class="hidden xl:inline">Telaah</span>
            </button>
            <button
              type="button"
              @click="previewKunci"
              class="px-2.5 py-1.5 text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition flex items-center gap-1"
              title="Preview Kunci Jawaban & Pedoman Penskoran"
            >
              <Key class="w-3.5 h-3.5 text-slate-400" />
              <span class="hidden xl:inline">Kunci</span>
            </button>
          </div>

          <!-- Auto-Fill All Kisi-Kisi Button -->
          <button
            type="button"
            @click="autoGenerateAllKisiKisi"
            class="hidden sm:inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 text-xs font-bold rounded-lg shadow-sm transition cursor-pointer"
            title="Otomatis rumuskan Kisi-Kisi (TP, Materi, Indikator, Level Kognitif) untuk semua nomor soal"
          >
            <Sparkles class="w-3.5 h-3.5 text-slate-950" />
            <span>Auto-Kisi</span>
          </button>

          <!-- Reset All Kisi-Kisi Button -->
          <button
            v-if="!isActivePackageLocked"
            type="button"
            @click="resetAllKisiKisi"
            class="hidden sm:inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 bg-slate-800 hover:bg-rose-950/70 text-slate-300 hover:text-rose-200 text-xs font-semibold rounded-lg border border-slate-700 hover:border-rose-700/50 shadow-sm transition cursor-pointer"
            title="Kosongkan isian kisi-kisi (TP, Materi, Indikator) pada semua nomor soal"
          >
            <RotateCcw class="w-3.5 h-3.5 text-slate-400 group-hover:text-rose-300" />
            <span>Reset Kisi</span>
          </button>

          <!-- Save All Button -->
          <span
            v-if="isActivePackageLocked"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-950/80 text-rose-200 text-xs font-bold rounded-lg border border-rose-700/70"
          >
            <Lock class="w-3.5 h-3.5" />
            <span>Dikunci Kurikulum (Baca Saja)</span>
          </span>
          <button
            v-else
            type="button"
            @click="saveAllQuestions"
            :disabled="savingQuestions"
            class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition disabled:opacity-50"
            title="Simpan Semua (Ctrl+S)"
          >
            <Save class="w-3.5 h-3.5" />
            <span>{{ savingQuestions ? 'Menyimpan...' : 'Simpan Semua' }}</span>
          </button>

          <!-- Close Icon -->
          <button
            type="button"
            @click="closeEditor"
            class="p-1.5 text-slate-400 hover:text-white rounded-lg transition"
            title="Tutup Studio"
          >
            <X class="w-5 h-5" />
          </button>
        </div>
      </header>

      <!-- 1.1 MOBILE SUBNAV / TAB BAR (< lg only) -->
      <div class="lg:hidden flex items-center bg-slate-900 border-b border-slate-800 px-3 py-1.5 gap-1.5 shrink-0 z-10">
        <button
          type="button"
          @click="mobileStudioTab = 'soal'"
          class="flex-1 py-1.5 px-2 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5"
          :class="mobileStudioTab === 'soal' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-800 text-slate-300 hover:bg-slate-750'"
        >
          <Edit3 class="w-3.5 h-3.5" />
          <span>1. Naskah</span>
        </button>
        <button
          type="button"
          @click="mobileStudioTab = 'kisi'"
          class="flex-1 py-1.5 px-2 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5"
          :class="mobileStudioTab === 'kisi' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-800 text-slate-300 hover:bg-slate-750'"
        >
          <TableProperties class="w-3.5 h-3.5" />
          <span>2. Kisi-Kisi</span>
        </button>
        <button
          type="button"
          @click="mobileStudioTab = 'nomor'"
          class="flex-1 py-1.5 px-2 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5"
          :class="mobileStudioTab === 'nomor' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-800 text-slate-300 hover:bg-slate-750'"
        >
          <span class="w-2 h-2 rounded-full" :class="isQuestionComplete(activeQuestions[currentQuestionIndex]) ? 'bg-emerald-400' : 'bg-amber-400'"></span>
          <span>3. No. {{ currentQuestionIndex + 1 }}</span>
        </button>
      </div>

      <!-- 2. STUDIO WORKSPACE BODY (3 Panes: Nav Sidebar, Center Question Form, Right Kisi-Kisi Studio) -->
      <div class="flex-1 flex overflow-hidden bg-slate-100">
        <!-- PANE 1: LEFT NAVIGATION (Nomor Soal) - Desktop only (hidden on < lg) -->
        <aside
          v-if="showLeftSidebar"
          class="hidden lg:flex w-56 xl:w-60 bg-white border-r border-slate-200 shrink-0 flex-col justify-between overflow-hidden shadow-2xs transition-all duration-200"
        >
          <!-- Sidebar Header -->
          <div class="p-3.5 border-b border-slate-100 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                Nomor Soal
              </span>
              <div class="flex items-center gap-1">
                <button
                  type="button"
                  @click="addNewQuestion"
                  class="px-2 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold rounded-md border border-emerald-200 flex items-center gap-1 transition"
                  title="Tambah 1 nomor soal di akhir"
                >
                  <Plus class="w-3 h-3" /> Tambah
                </button>
                <button
                  type="button"
                  @click="showLeftSidebar = false"
                  class="p-1 text-slate-400 hover:text-slate-600 rounded hover:bg-slate-100 transition"
                  title="Ciutkan Panel Nomor Soal"
                >
                  <ChevronLeft class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <!-- Quick Filter Tabs & Batch Button -->
            <div class="space-y-1.5">
              <div class="grid grid-cols-2 gap-1 p-0.5 bg-slate-100 rounded-lg text-[11px]">
                <button
                  type="button"
                  @click="questionFilter = 'all'"
                  class="py-1 font-semibold rounded-md transition text-center"
                  :class="questionFilter === 'all' ? 'bg-white text-slate-800 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                >
                  Semua ({{ activeQuestions.length }})
                </button>
                <button
                  type="button"
                  @click="questionFilter = 'incomplete'"
                  class="py-1 font-semibold rounded-md transition text-center"
                  :class="questionFilter === 'incomplete' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-500 hover:text-amber-700'"
                >
                  Belum ({{ activeQuestions.length - completedQuestionsCount }})
                </button>
              </div>

              <button
                type="button"
                @click="openBatchTypeModal"
                class="w-full py-1 px-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold rounded-lg border border-indigo-200 flex items-center justify-center gap-1.5 transition shadow-2xs cursor-pointer"
                title="Atur tipe soal untuk rentang nomor tertentu sekaligus (misal No. 31-35 Benar/Salah)"
              >
                <Zap class="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                <span>Atur Rentang Tipe Soal</span>
              </button>
            </div>
          </div>

          <!-- Number Grid -->
          <div class="flex-1 overflow-y-auto p-3">
            <div class="grid grid-cols-4 gap-1.5">
              <button
                v-for="(q, idx) in activeQuestions"
                :key="q.question_number"
                type="button"
                v-show="questionFilter === 'all' || !isQuestionComplete(q)"
                @click="currentQuestionIndex = idx"
                class="h-11 rounded-lg text-xs font-bold border transition flex flex-col items-center justify-center relative select-none"
                :class="[
                  currentQuestionIndex === idx
                    ? 'bg-slate-900 text-white border-slate-900 ring-2 ring-indigo-500 shadow-xs'
                    : isQuestionComplete(q)
                      ? 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100'
                      : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                ]"
              >
                <span class="text-[12px] leading-tight">{{ q.question_number }}</span>
                <span
                  class="text-[8.5px] font-extrabold uppercase mt-0.5 tracking-tighter"
                  :class="[
                    currentQuestionIndex === idx
                      ? 'text-indigo-300'
                      : isQuestionComplete(q)
                        ? 'text-emerald-600'
                        : 'text-slate-400'
                  ]"
                >
                  {{ getShortTypeLabel(q.question_type) }}
                </span>
              </button>
            </div>
          </div>

          <!-- Sidebar Footer / Legend -->
          <div class="p-3 border-t border-slate-100 bg-slate-50/60 text-[11px] text-slate-500 space-y-1">
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
              <span>Hijau: Lengkap & Siap Cetak</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-slate-300 shrink-0"></span>
              <span>Putih: Belum Lengkap</span>
            </div>
          </div>
        </aside>

        <!-- Collapsed Mini Sidebar Button (Desktop only when collapsed) -->
        <div v-else class="hidden lg:flex flex-col items-center py-3 px-1.5 bg-white border-r border-slate-200 shrink-0">
          <button
            type="button"
            @click="showLeftSidebar = true"
            class="p-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition"
            title="Buka Panel Nomor Soal"
          >
            <ChevronRight class="w-4 h-4" />
          </button>
          <span class="[writing-mode:vertical-lr] rotate-180 text-[11px] font-bold text-slate-400 tracking-wider mt-4">
            No. Soal
          </span>
        </div>

        <!-- MOBILE VIEW FOR TAB 3: DAFTAR NOMOR SOAL (lg:hidden) -->
        <div
          v-if="mobileStudioTab === 'nomor'"
          class="flex-1 lg:hidden flex flex-col justify-between overflow-hidden bg-white"
        >
          <div class="p-4 border-b border-slate-100 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                Daftar Nomor Soal ({{ activeQuestions.length }})
              </span>
              <button
                type="button"
                @click="addNewQuestion"
                class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold rounded-lg border border-emerald-200 flex items-center gap-1 transition"
              >
                <Plus class="w-3.5 h-3.5" /> Tambah Soal
              </button>
            </div>

            <!-- Quick Filter Tabs & Batch Button -->
            <div class="space-y-2">
              <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 rounded-xl text-xs">
                <button
                  type="button"
                  @click="questionFilter = 'all'"
                  class="py-1.5 font-bold rounded-lg transition text-center"
                  :class="questionFilter === 'all' ? 'bg-white text-slate-800 shadow-2xs' : 'text-slate-500'"
                >
                  Semua ({{ activeQuestions.length }})
                </button>
                <button
                  type="button"
                  @click="questionFilter = 'incomplete'"
                  class="py-1.5 font-bold rounded-lg transition text-center"
                  :class="questionFilter === 'incomplete' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-500'"
                >
                  Belum Lengkap ({{ activeQuestions.length - completedQuestionsCount }})
                </button>
              </div>

              <button
                type="button"
                @click="openBatchTypeModal"
                class="w-full py-2 px-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl border border-indigo-200 flex items-center justify-center gap-1.5 transition"
              >
                <Zap class="w-4 h-4 text-indigo-600" />
                <span>Atur Rentang Tipe Soal (Batch)</span>
              </button>
            </div>
          </div>

          <!-- Number Grid Mobile (5 cols) -->
          <div class="flex-1 overflow-y-auto p-4">
            <div class="grid grid-cols-5 sm:grid-cols-6 gap-2">
              <button
                v-for="(q, idx) in activeQuestions"
                :key="q.question_number"
                type="button"
                v-show="questionFilter === 'all' || !isQuestionComplete(q)"
                @click="currentQuestionIndex = idx; mobileStudioTab = 'soal'"
                class="h-14 rounded-xl text-xs font-bold border transition flex flex-col items-center justify-center relative select-none"
                :class="[
                  currentQuestionIndex === idx
                    ? 'bg-slate-900 text-white border-slate-900 ring-2 ring-indigo-500 shadow-xs'
                    : isQuestionComplete(q)
                      ? 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100'
                      : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                ]"
              >
                <span class="text-sm font-bold leading-tight">{{ q.question_number }}</span>
                <span
                  class="text-[9px] font-extrabold uppercase mt-0.5 tracking-tighter"
                  :class="[
                    currentQuestionIndex === idx
                      ? 'text-indigo-300'
                      : isQuestionComplete(q)
                        ? 'text-emerald-600'
                        : 'text-slate-400'
                  ]"
                >
                  {{ getShortTypeLabel(q.question_type) }}
                </span>
              </button>
            </div>
          </div>

          <!-- Legend -->
          <div class="p-3.5 border-t border-slate-100 bg-slate-50 text-xs text-slate-500 flex items-center justify-around">
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
              <span>Hijau: Lengkap</span>
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-slate-300 shrink-0"></span>
              <span>Putih: Belum Lengkap</span>
            </div>
          </div>
        </div>

        <!-- PANE 2: CENTER (Naskah Soal & Pilihan Jawaban AKM) -->
        <main
          v-if="activeQuestions[currentQuestionIndex]"
          class="flex-1 overflow-y-auto p-3.5 sm:p-6 space-y-4"
          :class="{ 'hidden lg:block': mobileStudioTab !== 'soal' }"
        >
          <!-- Card 1: Question Meta Header -->
          <div class="bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
              <span class="px-2.5 py-1 bg-slate-900 text-white font-bold text-xs rounded-lg shadow-2xs shrink-0">
                Soal No. {{ activeQuestions[currentQuestionIndex].question_number }}
              </span>
              <select
                v-model="activeQuestions[currentQuestionIndex].question_type"
                @change="handleTypeChange(activeQuestions[currentQuestionIndex])"
                class="form-select py-1 px-2.5 text-xs font-bold text-slate-800 bg-slate-50 border-slate-300 rounded-lg max-w-[240px] sm:max-w-none"
              >
                <option value="pg">Pilihan Ganda (PG Tunggal)</option>
                <option value="pg_complex">Pilihan Ganda Kompleks (Multi Kunci)</option>
                <option value="true_false">Benar / Salah (True / False)</option>
                <option value="matching">Menjodohkan (Matching)</option>
                <option value="short_answer">Isian Singkat (Short Answer)</option>
                <option value="essay">Uraian / Essay</option>
              </select>

              <button
                type="button"
                @click="openBatchTypeModal"
                class="px-2.5 py-1 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg border border-indigo-200 flex items-center gap-1 transition shrink-0 cursor-pointer"
                title="Atur tipe soal untuk rentang nomor tertentu sekaligus (misal No. 31-35 Benar/Salah)"
              >
                <Zap class="w-3.5 h-3.5 text-indigo-600" />
                <span class="hidden sm:inline">Atur Rentang Tipe</span>
              </button>
            </div>

            <div class="flex items-center gap-2.5 ml-auto sm:ml-0">
              <div class="flex items-center gap-1.5">
                <label class="text-xs text-slate-500 font-medium">Bobot:</label>
                <input
                  type="number"
                  v-model.number="activeQuestions[currentQuestionIndex].score_weight"
                  step="any"
                  min="0.01"
                  class="form-input !w-16 sm:!w-20 py-1 text-xs text-center font-bold bg-slate-50 border-slate-300 rounded-lg"
                />
              </div>

              <button
                type="button"
                @click="removeQuestion(currentQuestionIndex)"
                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                title="Hapus butir soal ini"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </div>
          </div>

          <!-- Card 2: Question Narration & Stimulus -->
          <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-2xs space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                Teks Soal / Narasi Stimulus *
              </label>
              <!-- Upload Image Trigger -->
              <div>
                <input
                  type="file"
                  ref="stimulusFileInput"
                  accept="image/*"
                  class="hidden"
                  @change="handleQuestionImageUpload($event, activeQuestions[currentQuestionIndex])"
                />
                <button
                  type="button"
                  @click="triggerStimulusUpload"
                  :disabled="uploadingImage"
                  class="text-xs text-emerald-600 hover:text-emerald-700 font-semibold flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition disabled:opacity-50"
                  title="Klik untuk memilih file gambar stimulus"
                >
                  <Image class="w-3.5 h-3.5" />
                  <span class="text-[11px] sm:text-xs">
                    {{ uploadingImage ? 'Mengunggah...' : (activeQuestions[currentQuestionIndex].question_image ? 'Ganti Gambar' : '+ Unggah Gambar') }}
                  </span>
                </button>
              </div>
            </div>

            <QuestionRichEditor
              v-model="activeQuestions[currentQuestionIndex].question_text"
              placeholder="Tuliskan rumusan butir soal secara jelas, lugas, dan tegas di sini..."
            />

            <!-- Image Preview, Position & Size Control -->
            <div v-if="activeQuestions[currentQuestionIndex].question_image" class="flex flex-wrap items-start gap-4 pt-1">
              <div class="relative inline-block border border-slate-200 rounded-lg p-1.5 bg-slate-50">
                <img
                  :src="getStorageUrl(activeQuestions[currentQuestionIndex].question_image)"
                  :style="{ maxHeight: (activeQuestions[currentQuestionIndex].image_height || 120) + 'px' }"
                  class="rounded object-contain transition-all"
                  alt="Stimulus"
                />
                <button
                  type="button"
                  @click="activeQuestions[currentQuestionIndex].question_image = null; activeQuestions[currentQuestionIndex].image_height = null"
                  class="absolute -top-2 -right-2 p-1 bg-rose-600 text-white rounded-full shadow hover:bg-rose-700 transition"
                  title="Hapus gambar"
                >
                  <X class="w-3 h-3" />
                </button>
              </div>
              <div class="space-y-2 min-w-[220px]">
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-0.5">Posisi Gambar di Naskah Soal:</label>
                  <select
                    v-model="activeQuestions[currentQuestionIndex].image_position"
                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 focus:ring-2 focus:ring-emerald-400 focus:border-emerald-500"
                  >
                    <option value="below">Di Bawah Teks Soal</option>
                    <option value="right">Sejajar di Kanan Teks</option>
                    <option value="left">Sejajar di Kiri Teks</option>
                    <option value="above">Di Atas Teks Soal</option>
                  </select>
                </div>
                <div>
                  <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 mb-1">
                    <span>Ukuran Tinggi Gambar:</span>
                    <span class="text-emerald-700">{{ activeQuestions[currentQuestionIndex].image_height ? activeQuestions[currentQuestionIndex].image_height + ' px' : 'Otomatis' }}</span>
                  </div>
                  <input
                    type="range"
                    min="30"
                    max="220"
                    step="5"
                    :value="activeQuestions[currentQuestionIndex].image_height || 90"
                    @input="activeQuestions[currentQuestionIndex].image_height = Number($event.target.value)"
                    class="w-full accent-emerald-600 cursor-pointer"
                  />
                  <div class="flex flex-wrap gap-1 mt-1">
                    <button
                      v-for="preset in [{ label: 'Kecil 45px', val: 45 }, { label: 'Sedang 70px', val: 70 }, { label: 'Normal 100px', val: 100 }, { label: 'Besar 140px', val: 140 }, { label: 'Otomatis', val: null }]"
                      :key="String(preset.val)"
                      type="button"
                      @click="activeQuestions[currentQuestionIndex].image_height = preset.val"
                      class="px-2 py-0.5 rounded border text-[10px] font-bold transition cursor-pointer"
                      :class="activeQuestions[currentQuestionIndex].image_height === preset.val ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                    >
                      {{ preset.label }}
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 3: Pilihan Jawaban & Kunci Berdasarkan Tipe AKM -->
          <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-2xs space-y-3">
            <!-- 1. PG TUNGGAL -->
            <div v-if="activeQuestions[currentQuestionIndex].question_type === 'pg'" class="space-y-2">
              <div class="text-xs font-bold text-slate-700 flex flex-wrap items-center justify-between gap-1 pb-1 border-b border-slate-100">
                <span class="flex items-center gap-1.5">
                  <span>PILIHAN JAWABAN ({{ getOptionRangeLabel(activeQuestions[currentQuestionIndex]) }}):</span>
                  <span class="text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full font-medium hidden sm:inline">💡 Bisa copy sekaligus dari Word, nomor otomatis bersih!</span>
                </span>
                <div class="flex items-center gap-2">
                  <button
                    v-if="canAddOption(activeQuestions[currentQuestionIndex])"
                    type="button"
                    @click="addOption(activeQuestions[currentQuestionIndex])"
                    class="px-2 py-0.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold flex items-center gap-1 transition"
                    title="Tambah Opsi Pilihan Jawaban"
                  >
                    <Plus class="w-3 h-3" /> Tambah Opsi
                  </button>
                  <span class="text-[11px] text-emerald-600 font-semibold hidden md:inline">Klik lingkaran huruf untuk memilih 1 Kunci</span>
                </div>
              </div>

              <div
                v-for="opt in getOptionKeys(activeQuestions[currentQuestionIndex])"
                :key="opt"
                class="flex items-center gap-2 p-2 rounded-xl border transition group"
                :class="activeQuestions[currentQuestionIndex].correct_answer === opt ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 border-slate-200'"
              >
                <button
                  type="button"
                  @click="activeQuestions[currentQuestionIndex].correct_answer = opt"
                  class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shrink-0 transition"
                  :class="activeQuestions[currentQuestionIndex].correct_answer === opt ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-300 hover:border-emerald-500'"
                  :title="'Pilih ' + opt + ' sebagai Kunci Jawaban'"
                >
                  {{ opt }}
                </button>
                <input
                  type="text"
                  v-model="ensureOptions(activeQuestions[currentQuestionIndex])[opt]"
                  @paste="handleOptionPaste($event, activeQuestions[currentQuestionIndex], opt)"
                  @blur="ensureOptions(activeQuestions[currentQuestionIndex])[opt] = cleanOptionPrefix(ensureOptions(activeQuestions[currentQuestionIndex])[opt])"
                  :placeholder="'Tulis isi pilihan ' + opt + '...'"
                  class="form-input flex-1 py-1.5 text-xs bg-white min-w-0"
                  :title="'Ketik pilihan ' + opt + ' atau paste (bisa paste opsi sekaligus dari Word)'"
                />
                <span v-if="activeQuestions[currentQuestionIndex].correct_answer === opt" class="text-[11px] font-bold text-emerald-700 px-1.5 py-0.5 bg-emerald-100 rounded shrink-0">
                  ✓ KUNCI
                </span>
                <button
                  v-if="canRemoveOption(activeQuestions[currentQuestionIndex], opt)"
                  type="button"
                  @click="removeOption(activeQuestions[currentQuestionIndex], opt)"
                  class="p-1 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition shrink-0"
                  :title="'Hapus Opsi ' + opt"
                >
                  <Trash2 class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <!-- 2. PG KOMPLEKS (Multi Kunci) -->
            <div v-else-if="activeQuestions[currentQuestionIndex].question_type === 'pg_complex'" class="space-y-2">
              <div class="text-xs font-bold text-slate-700 flex flex-wrap items-center justify-between gap-1 pb-1 border-b border-slate-100">
                <span class="flex items-center gap-1.5">
                  <span class="text-indigo-900 font-bold">PILIHAN GANDA KOMPLEKS ({{ getOptionRangeLabel(activeQuestions[currentQuestionIndex]) }}):</span>
                  <span class="text-[10px] text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-full font-medium hidden sm:inline">💡 Bisa copy sekaligus dari Word, nomor otomatis bersih!</span>
                </span>
                <div class="flex items-center gap-2">
                  <button
                    v-if="canAddOption(activeQuestions[currentQuestionIndex])"
                    type="button"
                    @click="addOption(activeQuestions[currentQuestionIndex])"
                    class="px-2 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold flex items-center gap-1 transition"
                    title="Tambah Opsi Pilihan Ganda Kompleks"
                  >
                    <Plus class="w-3 h-3" /> Tambah Opsi
                  </button>
                  <span class="text-[11px] text-indigo-600 font-semibold hidden md:inline">Klik kotak huruf untuk memilih beberapa kunci</span>
                </div>
              </div>

              <div
                v-for="opt in getOptionKeys(activeQuestions[currentQuestionIndex])"
                :key="opt"
                class="flex items-center gap-2 p-2 rounded-xl border transition group"
                :class="isComplexKeySelected(activeQuestions[currentQuestionIndex], opt) ? 'bg-indigo-50/70 border-indigo-300' : 'bg-slate-50 border-slate-200'"
              >
                <button
                  type="button"
                  @click="toggleComplexKey(activeQuestions[currentQuestionIndex], opt)"
                  class="w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs shrink-0 transition"
                  :class="isComplexKeySelected(activeQuestions[currentQuestionIndex], opt) ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-300 hover:border-indigo-500'"
                >
                  {{ opt }}
                </button>
                <input
                  type="text"
                  v-model="ensureOptions(activeQuestions[currentQuestionIndex])[opt]"
                  @paste="handleOptionPaste($event, activeQuestions[currentQuestionIndex], opt)"
                  @blur="ensureOptions(activeQuestions[currentQuestionIndex])[opt] = cleanOptionPrefix(ensureOptions(activeQuestions[currentQuestionIndex])[opt])"
                  :placeholder="'Tulis opsi / pernyataan ' + opt + '...'"
                  class="form-input flex-1 py-1.5 text-xs bg-white min-w-0"
                  :title="'Ketik opsi ' + opt + ' atau paste (bisa paste opsi sekaligus dari Word)'"
                />
                <span v-if="isComplexKeySelected(activeQuestions[currentQuestionIndex], opt)" class="text-[11px] font-bold text-indigo-700 px-1.5 py-0.5 bg-indigo-100 rounded shrink-0">
                  ✓ KUNCI
                </span>
                <button
                  v-if="canRemoveOption(activeQuestions[currentQuestionIndex], opt)"
                  type="button"
                  @click="removeOption(activeQuestions[currentQuestionIndex], opt)"
                  class="p-1 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition shrink-0"
                  :title="'Hapus Opsi ' + opt"
                >
                  <Trash2 class="w-3.5 h-3.5" />
                </button>
              </div>
              <div class="text-xs text-slate-400 italic pt-1">
                Kunci Terpilih: <strong class="text-indigo-600">{{ activeQuestions[currentQuestionIndex].correct_answer || '(Belum ada kunci dipilih)' }}</strong>
              </div>
            </div>

            <!-- 3. BENAR / SALAH (Dual Mode: Mandiri Per-Nomor vs Matriks AKM) -->
            <div v-else-if="activeQuestions[currentQuestionIndex].question_type === 'true_false'" class="space-y-3">
              <!-- Switcher Header -->
              <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-purple-900 uppercase tracking-wide">Kunci Benar / Salah:</span>
                  <span
                    class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                    :class="isTfSingleMode(activeQuestions[currentQuestionIndex]) ? 'bg-purple-100 text-purple-700' : 'bg-slate-100 text-slate-600'"
                  >
                    {{ isTfSingleMode(activeQuestions[currentQuestionIndex]) ? 'Mode Per-Nomor (Tunggal)' : 'Mode Tabel Matriks (AKM)' }}
                  </span>
                </div>
                <!-- Dual Mode Toggle -->
                <div class="inline-flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200 text-xs">
                  <button
                    type="button"
                    @click="setTfMode(activeQuestions[currentQuestionIndex], 'single')"
                    class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1.5"
                    :class="isTfSingleMode(activeQuestions[currentQuestionIndex]) ? 'bg-white text-purple-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                  >
                    <span>1 Soal 1 Kunci (Standar)</span>
                  </button>
                  <button
                    type="button"
                    @click="setTfMode(activeQuestions[currentQuestionIndex], 'matrix')"
                    class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1.5"
                    :class="!isTfSingleMode(activeQuestions[currentQuestionIndex]) ? 'bg-white text-purple-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                  >
                    <span>Tabel Matriks (1 Soal Banyak Pernyataan)</span>
                  </button>
                </div>
              </div>

              <!-- MODE A: SINGLE (1 Soal = 1 Kunci, misal No. 31 s/d 35) -->
              <div v-if="isTfSingleMode(activeQuestions[currentQuestionIndex])" class="space-y-3">
                <p class="text-xs text-slate-500">
                  Tuliskan bunyi pernyataan pada kotak <strong>Teks Soal / Narasi Stimulus</strong> di atas, lalu tentukan apakah pernyataan tersebut bernilai <strong>Benar (B)</strong> atau <strong>Salah (S)</strong>:
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-lg">
                  <!-- Tombol BENAR -->
                  <button
                    type="button"
                    @click="setSingleTfKey(activeQuestions[currentQuestionIndex], 'B')"
                    class="p-3.5 rounded-xl border-2 text-left transition flex items-center gap-3 cursor-pointer"
                    :class="activeQuestions[currentQuestionIndex].correct_answer === 'B'
                      ? 'border-emerald-500 bg-emerald-50/80 text-emerald-900 shadow-sm ring-2 ring-emerald-400/30'
                      : 'border-slate-200 bg-white hover:border-emerald-300 hover:bg-slate-50 text-slate-700'"
                  >
                    <div
                      class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm shrink-0 transition"
                      :class="activeQuestions[currentQuestionIndex].correct_answer === 'B' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500 border border-slate-300'"
                    >
                      B
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-sm">BENAR (B)</div>
                      <div class="text-[11px] text-slate-500">Pernyataan bernilai tepat / valid</div>
                    </div>
                  </button>

                  <!-- Tombol SALAH -->
                  <button
                    type="button"
                    @click="setSingleTfKey(activeQuestions[currentQuestionIndex], 'S')"
                    class="p-3.5 rounded-xl border-2 text-left transition flex items-center gap-3 cursor-pointer"
                    :class="activeQuestions[currentQuestionIndex].correct_answer === 'S'
                      ? 'border-rose-500 bg-rose-50/80 text-rose-900 shadow-sm ring-2 ring-rose-400/30'
                      : 'border-slate-200 bg-white hover:border-rose-300 hover:bg-slate-50 text-slate-700'"
                  >
                    <div
                      class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm shrink-0 transition"
                      :class="activeQuestions[currentQuestionIndex].correct_answer === 'S' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-500 border border-slate-300'"
                    >
                      S
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-sm">SALAH (S)</div>
                      <div class="text-[11px] text-slate-500">Pernyataan bernilai keliru / tidak valid</div>
                    </div>
                  </button>
                </div>

                <div v-if="activeQuestions[currentQuestionIndex].options?.stimulus" class="p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-slate-800 space-y-1">
                  <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-amber-800">📖 Wacana / Bacaan Pengantar Tabel (Otomatis Tampil di Naskah Cetak):</span>
                    <button
                      type="button"
                      @click="delete activeQuestions[currentQuestionIndex].options.stimulus"
                      class="text-[10px] text-rose-600 hover:underline font-semibold cursor-pointer"
                    >Hapus Wacana</button>
                  </div>
                  <div class="leading-relaxed" v-html="activeQuestions[currentQuestionIndex].options.stimulus"></div>
                </div>

                <div class="flex items-center gap-2 text-xs text-slate-500 pt-1">
                  <span>Kunci Terpilih Soal No. {{ activeQuestions[currentQuestionIndex].question_number }}:</span>
                  <strong
                    class="px-2 py-0.5 rounded font-bold"
                    :class="activeQuestions[currentQuestionIndex].correct_answer === 'B' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                  >
                    {{ activeQuestions[currentQuestionIndex].correct_answer === 'B' ? '✓ BENAR (B)' : (activeQuestions[currentQuestionIndex].correct_answer === 'S' ? '✗ SALAH (S)' : 'Belum dipilih') }}
                  </strong>
                  <span class="text-slate-400">| Bobot: {{ activeQuestions[currentQuestionIndex].score_weight || 1 }} Poin</span>
                </div>
              </div>

              <!-- MODE B: MATRIX (1 Soal = Banyak Baris Pernyataan AKM) -->
              <div v-else class="space-y-3">
                <div class="flex items-center justify-between pb-1">
                  <span class="text-xs font-semibold text-slate-600">Daftar Baris Pernyataan dalam Soal No. {{ activeQuestions[currentQuestionIndex].question_number }}:</span>
                  <button
                    type="button"
                    @click="addTfStatement(activeQuestions[currentQuestionIndex])"
                    class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 text-xs font-bold rounded-lg border border-purple-200 flex items-center gap-1 transition"
                  >
                    <Plus class="w-3.5 h-3.5" /> Tambah Pernyataan
                  </button>
                </div>

                <div class="space-y-2">
                  <div
                    v-for="(st, sIdx) in ensureTrueFalse(activeQuestions[currentQuestionIndex])"
                    :key="sIdx"
                    class="flex flex-wrap sm:flex-nowrap items-center gap-2 p-2.5 bg-slate-50 border border-slate-200 rounded-xl"
                  >
                    <span class="w-5 text-center font-bold text-xs text-slate-500 shrink-0">{{ sIdx + 1 }}.</span>
                    <input
                      type="text"
                      v-model="st.text"
                      @paste="handleGenericTextPaste($event, st, 'text')"
                      @blur="st.text = cleanOptionPrefix(st.text)"
                      :placeholder="'Tulis pernyataan ' + (sIdx + 1) + '...'"
                      class="form-input flex-1 py-1.5 text-xs bg-white min-w-[180px]"
                    />
                    <!-- Toggle Benar / Salah -->
                    <div class="flex items-center bg-white border border-slate-200 rounded-lg p-0.5 shrink-0 ml-auto sm:ml-0">
                      <button
                        type="button"
                        @click="st.answer = 'B'; syncTfAnswer(activeQuestions[currentQuestionIndex])"
                        class="px-2.5 py-1 text-xs font-bold rounded-md transition"
                        :class="st.answer === 'B' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
                      >
                        Benar
                      </button>
                      <button
                        type="button"
                        @click="st.answer = 'S'; syncTfAnswer(activeQuestions[currentQuestionIndex])"
                        class="px-2.5 py-1 text-xs font-bold rounded-md transition"
                        :class="st.answer === 'S' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
                      >
                        Salah
                      </button>
                    </div>
                    <button
                      type="button"
                      @click="removeTfStatement(activeQuestions[currentQuestionIndex], sIdx)"
                      class="p-1.5 text-slate-400 hover:text-rose-600 shrink-0"
                      title="Hapus baris pernyataan"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
                <div class="text-xs text-slate-400 italic">
                  Kunci Matriks: <strong class="text-purple-600">{{ activeQuestions[currentQuestionIndex].correct_answer }}</strong>
                </div>
              </div>
            </div>

            <!-- 4. MENJODOHKAN (Dual Mode: Mandiri Per-Nomor vs Matriks AKM) -->
            <div v-else-if="activeQuestions[currentQuestionIndex].question_type === 'matching'" class="space-y-3">
              <!-- Switcher Header -->
              <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-teal-900 uppercase tracking-wide">Pasangan Menjodohkan:</span>
                  <span
                    class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                    :class="isMatchingSingleMode(activeQuestions[currentQuestionIndex]) ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-600'"
                  >
                    {{ isMatchingSingleMode(activeQuestions[currentQuestionIndex]) ? 'Mode Per-Nomor (Tunggal)' : 'Mode Tabel Matriks (AKM)' }}
                  </span>
                </div>
                <!-- Dual Mode Toggle -->
                <div class="inline-flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200 text-xs">
                  <button
                    type="button"
                    @click="setMatchingMode(activeQuestions[currentQuestionIndex], 'single')"
                    class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1.5"
                    :class="isMatchingSingleMode(activeQuestions[currentQuestionIndex]) ? 'bg-white text-teal-800 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                  >
                    <span>1 Soal 1 Pasangan (Standar No. {{ activeQuestions[currentQuestionIndex].question_number }})</span>
                  </button>
                  <button
                    type="button"
                    @click="setMatchingMode(activeQuestions[currentQuestionIndex], 'matrix')"
                    class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1.5"
                    :class="!isMatchingSingleMode(activeQuestions[currentQuestionIndex]) ? 'bg-white text-teal-800 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                  >
                    <span>Tabel Matriks (1 Soal Banyak Pasangan)</span>
                  </button>
                </div>
              </div>

              <!-- MODE A: SINGLE (1 Soal = 1 Pasangan Menjodohkan, misal No. 36 s/d 40) -->
              <div v-if="isMatchingSingleMode(activeQuestions[currentQuestionIndex])" class="space-y-3">
                <div class="p-3 bg-teal-50/60 border border-teal-200 rounded-xl space-y-2">
                  <div class="text-xs text-teal-900 font-semibold flex items-center gap-1.5">
                    <span>💡 <strong>Cara Pengisian Soal No. {{ activeQuestions[currentQuestionIndex].question_number }}:</strong></span>
                  </div>
                  <ul class="text-[11px] text-teal-800 list-disc list-inside space-y-0.5">
                    <li><strong>Kolom Kiri (Premis):</strong> Tuliskan istilah atau pernyataan pada kotak <strong>Teks Soal / Narasi Stimulus</strong> di atas (misal: <em>Mouse (Tetikus)</em>).</li>
                    <li><strong>Kolom Kanan (Pasangan Jawaban):</strong> Masukkan teks pilihan jawaban pasangannya dan tentukan huruf kuncinya di bawah ini:</li>
                  </ul>
                </div>

                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                  <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                      Teks Jawaban Pasangan (Kolom Kanan) *
                    </label>
                    <input
                      type="text"
                      v-model="ensureSingleMatching(activeQuestions[currentQuestionIndex]).right_text"
                      @paste="handleGenericTextPaste($event, ensureSingleMatching(activeQuestions[currentQuestionIndex]), 'right_text')"
                      @blur="ensureSingleMatching(activeQuestions[currentQuestionIndex]).right_text = cleanOptionPrefix(ensureSingleMatching(activeQuestions[currentQuestionIndex]).right_text)"
                      placeholder="Contoh: Perangkat penunjuk untuk menggerakkan kursor di layar..."
                      class="form-input text-xs bg-white w-full font-medium"
                    />
                  </div>

                  <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                      Pilih Huruf Kunci Pasangan (Kunci Benar di Kolom Kanan):
                    </label>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        v-for="letter in ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']"
                        :key="letter"
                        type="button"
                        @click="setSingleMatchingKey(activeQuestions[currentQuestionIndex], letter)"
                        class="w-9 h-8 rounded-lg font-bold text-xs transition border flex items-center justify-center cursor-pointer"
                        :class="activeQuestions[currentQuestionIndex].correct_answer === letter
                          ? 'bg-teal-600 text-white border-teal-600 shadow-sm ring-2 ring-teal-400/30'
                          : 'bg-white text-slate-700 border-slate-300 hover:border-teal-400 hover:bg-teal-50/50'"
                      >
                        {{ letter }}
                      </button>
                    </div>
                  </div>

                  <div class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between text-xs text-slate-500">
                    <div>
                      Kunci Terpilih Soal No. {{ activeQuestions[currentQuestionIndex].question_number }}:
                      <strong class="text-teal-700 text-sm font-bold ml-1">
                        → Pilihan {{ activeQuestions[currentQuestionIndex].correct_answer || 'A' }}
                      </strong>
                    </div>
                    <div class="text-[11px] text-slate-400 italic">
                      * Saat dicetak, nomor 36-40 otomatis digabung menjadi satu tabel penjodohan rapi.
                    </div>
                  </div>
                </div>
              </div>

              <!-- MODE B: MATRIX (1 Soal = Banyak Pasangan AKM) -->
              <div v-else class="space-y-3">
                <div class="flex items-center justify-between pb-1">
                  <span class="text-xs font-semibold text-slate-600">Daftar Pasangan dalam Butir Soal No. {{ activeQuestions[currentQuestionIndex].question_number }}:</span>
                  <button
                    type="button"
                    @click="addMatchingPair(activeQuestions[currentQuestionIndex])"
                    class="px-2.5 py-1 bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-bold rounded-lg border border-teal-200 flex items-center gap-1 transition"
                  >
                    <Plus class="w-3.5 h-3.5" /> Tambah Pasangan
                  </button>
                </div>

                <div class="space-y-2">
                  <div
                    v-for="(pair, pIdx) in ensureMatching(activeQuestions[currentQuestionIndex])"
                    :key="pIdx"
                    class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2.5 bg-slate-50 border border-slate-200 rounded-xl"
                  >
                    <div class="sm:col-span-5">
                      <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Kolom Kiri (Premis {{ pIdx + 1 }})</label>
                      <input
                        type="text"
                        v-model="pair.left"
                        @paste="handleGenericTextPaste($event, pair, 'left')"
                        @blur="pair.left = cleanOptionPrefix(pair.left)"
                        :placeholder="'Pernyataan ' + (pIdx + 1)"
                        class="form-input py-1.5 text-xs bg-white w-full"
                      />
                    </div>
                    <div class="sm:col-span-5">
                      <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Kolom Kanan (Pilihan {{ String.fromCharCode(65 + pIdx) }})</label>
                      <input
                        type="text"
                        v-model="pair.right"
                        @paste="handleGenericTextPaste($event, pair, 'right')"
                        @blur="pair.right = cleanOptionPrefix(pair.right)"
                        :placeholder="'Jawaban ' + String.fromCharCode(65 + pIdx)"
                        class="form-input py-1.5 text-xs bg-white w-full"
                      />
                    </div>
                    <div class="sm:col-span-2 flex items-center justify-between sm:justify-end gap-1.5 pt-1 sm:pt-3">
                      <select
                        v-model="pair.key"
                        @change="syncMatchingAnswer(activeQuestions[currentQuestionIndex])"
                        class="form-select py-1 text-xs font-bold w-20 sm:w-16 bg-white"
                        title="Kunci Pasangan"
                      >
                        <option
                          v-for="(_, oIdx) in ensureMatching(activeQuestions[currentQuestionIndex])"
                          :key="oIdx"
                          :value="String.fromCharCode(65 + oIdx)"
                        >
                          → {{ String.fromCharCode(65 + oIdx) }}
                        </option>
                      </select>
                      <button
                        type="button"
                        @click="removeMatchingPair(activeQuestions[currentQuestionIndex], pIdx)"
                        class="p-1.5 text-slate-400 hover:text-rose-600 rounded"
                      >
                        <Trash2 class="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>
                </div>
                <div class="text-xs text-slate-400 italic">
                  Kunci Pasangan: <strong class="text-teal-600">{{ activeQuestions[currentQuestionIndex].correct_answer }}</strong>
                </div>
              </div>
            </div>

            <!-- 5. ISIAN SINGKAT -->
            <div v-else-if="activeQuestions[currentQuestionIndex].question_type === 'short_answer'" class="space-y-2">
              <label class="block text-xs font-bold text-amber-900">Kunci Jawaban Singkat / Pasti *</label>
              <input
                type="text"
                v-model="activeQuestions[currentQuestionIndex].correct_answer"
                placeholder="Contoh: 14 atau Fotosintesis atau Raden Patah"
                class="form-input text-xs font-bold text-slate-800"
              />
              <p class="text-[11px] text-slate-400">Tuliskan kata kunci jawaban eksak yang diharapkan diisi siswa.</p>
            </div>

            <!-- 6. URAIAN / ESSAY -->
            <div v-else class="space-y-2">
              <label class="block text-xs font-bold text-blue-900">Kunci Jawaban / Pedoman Penskoran Uraian</label>
              <textarea
                v-model="activeQuestions[currentQuestionIndex].correct_answer"
                rows="3"
                placeholder="Tuliskan kata kunci jawaban yang diharapkan dan kriteria penskoran..."
                class="form-textarea text-xs w-full"
              ></textarea>
            </div>
          </div>
        </main>

        <!-- PANE 3: RIGHT (Studio Pemetaan Kisi-Kisi Butir Soal) -->
        <aside
          v-if="activeQuestions[currentQuestionIndex] && showRightPane"
          class="w-full lg:w-80 xl:w-96 2xl:w-[420px] bg-white border-l border-slate-200 shrink-0 overflow-y-auto p-4 sm:p-5 space-y-4 shadow-2xs transition-all duration-200"
          :class="{ 'hidden lg:block': mobileStudioTab !== 'kisi' }"
        >
          <!-- Kisi-Kisi Header -->
          <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div class="flex items-center gap-2 min-w-0">
              <div class="p-1.5 bg-emerald-50 text-emerald-600 rounded-lg shrink-0">
                <TableProperties class="w-4 h-4" />
              </div>
              <div class="min-w-0">
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider truncate">Pemetaan Kisi-Kisi Butir Soal</h4>
                <p class="text-[11px] text-slate-400 truncate">Terintegrasi langsung ke Format Cetak Resmi</p>
              </div>
            </div>

            <!-- Actions: Reset & Auto-Generate -->
            <div class="flex items-center gap-1.5 shrink-0">
              <button
                type="button"
                @click="resetSingleKisiKisi(currentQuestionIndex)"
                class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-200 hover:border-rose-200 text-[11px] font-bold rounded-lg shadow-2xs transition cursor-pointer"
                title="Kosongkan isian TP, Materi, dan Indikator pada butir soal ini"
              >
                <RotateCcw class="w-3.5 h-3.5 text-slate-500" />
                <span>Reset</span>
              </button>

              <button
                type="button"
                @click="autoGenerateSingleKisiKisi(currentQuestionIndex)"
                class="inline-flex items-center gap-1 px-2.5 py-1 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-[11px] font-bold rounded-lg shadow-2xs transition cursor-pointer"
                title="Otomatis rumuskan TP, Materi, Indikator, dan Level Kognitif dari teks soal ini"
              >
                <Sparkles class="w-3.5 h-3.5 text-amber-300" />
                <span>Auto-Fill</span>
              </button>
            </div>
          </div>

          <!-- Quick Inherit from previous question -->
          <div
            v-if="currentQuestionIndex > 0 && (!activeQuestions[currentQuestionIndex].material || !activeQuestions[currentQuestionIndex].basic_competency)"
            class="flex items-center justify-between p-2 bg-amber-50 border border-amber-200 rounded-lg text-[11px] text-amber-800"
          >
            <span class="truncate">Samakan materi dengan Soal No. {{ activeQuestions[currentQuestionIndex - 1].question_number }}?</span>
            <button
              type="button"
              @click="copyKisiFromPrev(currentQuestionIndex)"
              class="shrink-0 font-bold text-amber-700 hover:text-amber-900 underline ml-2 cursor-pointer"
            >
              Salin TP & Materi
            </button>
          </div>

          <!-- Form Fields Kisi-Kisi (Urutan Sinkron dengan Kolom Tabel Cetak Kisi-Kisi) -->
          <div class="space-y-3 text-xs">
            <!-- 1. Tujuan Pembelajaran (TP) / CP (Kolom 2 Cetak) -->
            <div>
              <label class="block font-bold text-slate-700 mb-1">Tujuan Pembelajaran (TP) / CP *</label>
              <input
                type="text"
                v-model="activeQuestions[currentQuestionIndex].basic_competency"
                placeholder="Contoh: Peserta didik mampu memahami antarmuka berbasis grafis (GUI)"
                class="form-input text-xs"
              />
            </div>

            <!-- 2. Materi Pokok (Kolom 3 Cetak) -->
            <div>
              <label class="block font-bold text-slate-700 mb-1">Materi Pokok / Topik *</label>
              <input
                type="text"
                v-model="activeQuestions[currentQuestionIndex].material"
                placeholder="Contoh: Antarmuka Pengguna (GUI), Operasi Aljabar, dll."
                class="form-input text-xs"
              />
            </div>

            <!-- 3. Indikator Soal (Kolom 4 Cetak) -->
            <div>
              <label class="block font-bold text-slate-700 mb-1">Indikator Soal *</label>
              <textarea
                v-model="activeQuestions[currentQuestionIndex].indicator"
                rows="3"
                placeholder="Contoh: Disajikan deskripsi tentang antarmuka berbasis ikon/grafis, peserta didik dapat menentukan kepanjangan dari GUI."
                class="form-textarea text-xs"
              ></textarea>
            </div>

            <!-- 4. Level Kognitif (Kolom 5 Cetak) -->
            <div>
              <label class="block font-bold text-slate-700 mb-1">Level Kognitif (Standar BSNP/Kemenag) *</label>
              <select
                v-model="activeQuestions[currentQuestionIndex].cognitive_level"
                @change="onCognitiveLevelChange(currentQuestionIndex)"
                class="form-select text-xs font-medium"
              >
                <option v-for="l in options.cognitive_levels" :key="l.value" :value="l.value">{{ l.label }}</option>
              </select>
            </div>

            <!-- 5. Tingkat Kesukaran (Untuk Kartu Soal & Analisis Butir) -->
            <div>
              <label class="block font-bold text-slate-700 mb-1.5">Estimasi Tingkat Kesukaran</label>
              <div class="grid grid-cols-3 gap-1.5">
                <button
                  type="button"
                  v-for="diff in [{ val: 'mudah', lbl: 'Mudah' }, { val: 'sedang', lbl: 'Sedang' }, { val: 'sukar', lbl: 'Sukar' }]"
                  :key="diff.val"
                  @click="onDifficultyChange(currentQuestionIndex, diff.val)"
                  class="py-1.5 text-xs font-bold rounded-lg border transition text-center"
                  :class="activeQuestions[currentQuestionIndex].difficulty_level === diff.val ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                >
                  {{ diff.lbl }}
                </button>
              </div>
            </div>
          </div>

          <!-- Quality Guide Card (Checklist Mandiri Guru) -->
          <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 text-[11px] text-slate-600">
            <div class="font-bold text-slate-700 flex items-center gap-1">
              <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" /> Kaidah Penulisan Butir
            </div>
            <p class="text-slate-500 leading-relaxed">
              Pastikan rumusan soal tidak menimbulkan penafsiran ganda, pokok soal dirumuskan dengan tegas, dan pilihan jawaban homogen.
            </p>
          </div>
        </aside>
      </div>

      <!-- 3. STUDIO STICKY FOOTER NAVIGATION -->
      <footer class="h-14 px-3 sm:px-6 bg-white border-t border-slate-200 flex items-center justify-between shrink-0 shadow-md z-20">
        <!-- Previous Question -->
        <button
          type="button"
          @click="prevQuestion"
          :disabled="currentQuestionIndex === 0"
          class="px-2.5 sm:px-4 py-2 border border-slate-200 text-slate-700 disabled:opacity-30 rounded-xl text-xs font-semibold hover:bg-slate-50 transition flex items-center gap-1 sm:gap-1.5"
        >
          <ChevronLeft class="w-4 h-4" />
          <span class="hidden sm:inline">Soal Sebelumnya</span>
          <span class="sm:hidden">Prev</span>
        </button>

        <!-- Current Question Info -->
        <!-- Desktop: Text Counter -->
        <div class="hidden sm:block text-xs font-medium text-slate-500">
          Nomor <strong class="text-slate-900">{{ currentQuestionIndex + 1 }}</strong> dari {{ activeQuestions.length }} Butir Soal
        </div>
        <!-- Mobile: Clickable Indicator that switches to Tab 3 (Nomor Soal) -->
        <button
          type="button"
          @click="mobileStudioTab = 'nomor'"
          class="sm:hidden px-3 py-1 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 flex items-center gap-1 transition"
        >
          <span>No. {{ currentQuestionIndex + 1 }}/{{ activeQuestions.length }}</span>
          <ChevronDown class="w-3.5 h-3.5 text-slate-500" />
        </button>

        <!-- Next Question -->
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="nextQuestion"
            :disabled="currentQuestionIndex === activeQuestions.length - 1"
            class="px-2.5 sm:px-4 py-2 bg-slate-900 text-white disabled:opacity-30 rounded-xl text-xs font-semibold hover:bg-slate-800 transition flex items-center gap-1 sm:gap-1.5 shadow-xs"
          >
            <span class="hidden sm:inline">Soal Berikutnya</span>
            <span class="sm:hidden">Next</span>
            <ChevronRight class="w-4 h-4" />
          </button>
        </div>
      </footer>

      <!-- Modal Batch Set Tipe Soal (Rentang Nomor) -->
      <div
        v-if="showBatchModal"
        class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
      >
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150 my-8">
          <!-- Header -->
          <div class="px-6 py-4 text-white flex items-center justify-between" style="background: linear-gradient(135deg, #3730a3, #4338ca);">
            <div class="flex items-center gap-2.5">
              <div class="p-1.5 bg-white/10 rounded-lg">
                <Zap class="w-5 h-5 text-amber-300" />
              </div>
              <div>
                <h3 class="text-sm font-bold">Atur Rentang Tipe Soal (Batch)</h3>
                <p class="text-[11px] text-indigo-200">Ubah tipe & bobot untuk beberapa nomor soal sekaligus</p>
              </div>
            </div>
            <button
              type="button"
              @click="showBatchModal = false"
              class="p-1 rounded-lg hover:bg-white/10 text-white/80 hover:text-white transition cursor-pointer"
            >
              <X class="w-5 h-5" />
            </button>
          </div>

          <!-- Body -->
          <form @submit.prevent="applyBatchType" class="p-6 space-y-4">
            <!-- Preset Cepat -->
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-bold text-slate-700">Preset Standar & Cepat:</label>
                <span class="text-[10px] text-slate-400">Format Resmi MTs Al-Hasanah</span>
              </div>

              <!-- Master 1-Click Button untuk 45 Butir -->
              <button
                type="button"
                @click="applyFullMtsStandardPreset"
                class="w-full mb-2 py-2 px-3 text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 rounded-xl border border-emerald-300 flex items-center justify-center gap-1.5 transition cursor-pointer shadow-2xs"
                title="Terapkan pembagian tipe dan bobot resmi (No 1-20 PG, 21-30 PGK, 31-35 B/S, 36-40 Jodoh, 41-45 Essay) total 100 poin"
              >
                <Sparkles class="w-4 h-4 text-emerald-600" />
                <span>⚡ Terapkan Format Standar Lengkap MTs (No 1–45: 5 Tipe Soal - 100 Poin)</span>
              </button>

              <div class="flex flex-wrap gap-1.5">
                <button
                  type="button"
                  @click="applyBatchPreset(1, 20, 'pg', 1.0)"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition flex items-center gap-1.5 cursor-pointer"
                  :class="batchForm.fromNumber === 1 && batchForm.toNumber === 20 && batchForm.targetType === 'pg'
                    ? 'bg-emerald-100 text-emerald-800 border-emerald-300 font-bold'
                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200'"
                >
                  <span>🔘 No. 1–20: PG Tunggal (1 Poin)</span>
                </button>

                <button
                  type="button"
                  @click="applyBatchPreset(21, 30, 'pg_complex', 3.0)"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition flex items-center gap-1.5 cursor-pointer"
                  :class="batchForm.fromNumber === 21 && batchForm.toNumber === 30 && batchForm.targetType === 'pg_complex'
                    ? 'bg-indigo-100 text-indigo-800 border-indigo-300 font-bold'
                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200'"
                >
                  <span>🔲 No. 21–30: PG Kompleks (3 Poin)</span>
                </button>

                <button
                  type="button"
                  @click="applyBatchPreset(31, 35, 'true_false', 2.0)"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition flex items-center gap-1.5 cursor-pointer"
                  :class="batchForm.fromNumber === 31 && batchForm.toNumber === 35 && batchForm.targetType === 'true_false'
                    ? 'bg-purple-100 text-purple-800 border-purple-300 font-bold'
                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-purple-50 hover:text-purple-700 hover:border-purple-200'"
                >
                  <span>🎯 No. 31–35: Benar / Salah (2 Poin)</span>
                </button>

                <button
                  type="button"
                  @click="applyBatchPreset(36, 40, 'matching', 3.0)"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition flex items-center gap-1.5 cursor-pointer"
                  :class="batchForm.fromNumber === 36 && batchForm.toNumber === 40 && batchForm.targetType === 'matching'
                    ? 'bg-teal-100 text-teal-800 border-teal-300 font-bold'
                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200'"
                >
                  <span>🔗 No. 36–40: Menjodohkan (3 Poin)</span>
                </button>

                <button
                  type="button"
                  @click="applyBatchPreset(41, 45, 'essay', 5.0)"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition flex items-center gap-1.5 cursor-pointer"
                  :class="batchForm.fromNumber === 41 && batchForm.toNumber === 45 && batchForm.targetType === 'essay'
                    ? 'bg-blue-100 text-blue-800 border-blue-300 font-bold'
                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200'"
                >
                  <span>📝 No. 41–45: Uraian / Essay (5 Poin)</span>
                </button>
              </div>
            </div>

            <!-- Input Rentang Nomor -->
            <div class="grid grid-cols-2 gap-3 pt-1">
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Dari Nomor Soal *</label>
                <input
                  type="number"
                  v-model.number="batchForm.fromNumber"
                  min="1"
                  :max="activeQuestions.length"
                  required
                  class="form-input font-bold text-center text-sm"
                />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Sampai Nomor Soal *</label>
                <input
                  type="number"
                  v-model.number="batchForm.toNumber"
                  :min="batchForm.fromNumber"
                  :max="activeQuestions.length"
                  required
                  class="form-input font-bold text-center text-sm"
                />
              </div>
            </div>

            <!-- Tipe Soal Target -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Ubah Menjadi Tipe Soal *</label>
              <select v-model="batchForm.targetType" @change="handleBatchTargetTypeChange" class="form-select font-bold text-xs" required>
                <option value="true_false">Benar / Salah (2 Poin - Standar No. 31-35)</option>
                <option value="matching">Menjodohkan (3 Poin - Standar No. 36-40)</option>
                <option value="pg">Pilihan Ganda (1 Poin - PG Tunggal Opsi A-D)</option>
                <option value="pg_complex">Pilihan Ganda Kompleks (3 Poin - Multi Kunci)</option>
                <option value="short_answer">Isian Singkat (2 Poin - Short Answer)</option>
                <option value="essay">Uraian / Essay (5 Poin)</option>
              </select>
            </div>

            <!-- Bobot Nilai -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-bold text-slate-700">Bobot Nilai per Butir Soal *</label>
                <button
                  type="button"
                  @click="resetBatchWeightToDefault"
                  class="text-[10px] text-indigo-600 hover:text-indigo-800 font-semibold underline cursor-pointer"
                >
                  Gunakan Bobot Standar
                </button>
              </div>
              <div class="flex items-center gap-2">
                <input
                  type="number"
                  v-model.number="batchForm.scoreWeight"
                  step="any"
                  min="0.01"
                  max="100"
                  required
                  class="form-input !w-28 font-bold text-center text-xs"
                />
                <span class="text-xs text-slate-500 font-medium">Poin per nomor (Total bobot rentang: <strong>{{ Math.max(0, (batchForm.toNumber - batchForm.fromNumber + 1)) * (batchForm.scoreWeight || 0) }} Poin</strong>)</span>
              </div>
            </div>

            <!-- Preview Ringkasan & Estimasi Total Paket -->
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs space-y-2 text-slate-600">
              <div class="font-bold text-slate-800 flex items-center justify-between">
                <span class="flex items-center gap-1.5">
                  <span>📋 Ringkasan Perubahan:</span>
                </span>
                <span
                  class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                  :class="batchNewTotalPoints === 100 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                >
                  {{ batchNewTotalPoints === 100 ? '✅ Pas 100 Poin' : `Total Paket: ${batchNewTotalPoints} Poin` }}
                </span>
              </div>
              <p>
                Akan mengubah total <strong class="text-indigo-700">{{ Math.max(0, (batchForm.toNumber - batchForm.fromNumber + 1)) }} butir soal</strong> (Nomor <strong>{{ batchForm.fromNumber }}</strong> s/d <strong>{{ batchForm.toNumber }}</strong>) menjadi tipe <strong class="text-slate-900">{{ getQuestionTypeLabel(batchForm.targetType) }}</strong> dengan bobot <strong class="text-emerald-700">{{ batchForm.scoreWeight }} poin</strong>.
              </p>
              <div class="pt-1.5 border-t border-slate-200/80 flex items-center justify-between text-[11px]">
                <span class="text-slate-500">Estimasi Total Skor Seluruh Paket:</span>
                <div class="flex items-center gap-2">
                  <span class="text-slate-400 line-through">{{ batchCurrentTotalPoints }} Poin</span>
                  <span class="font-bold text-slate-700">➔</span>
                  <span class="font-black" :class="batchNewTotalPoints === 100 ? 'text-emerald-600' : 'text-amber-600'">
                    {{ batchNewTotalPoints }} Poin
                  </span>
                  <span v-if="batchNewTotalPoints !== 100" class="text-[10px] text-amber-600 font-semibold">
                    ({{ 100 - batchNewTotalPoints > 0 ? 'kurang ' + (100 - batchNewTotalPoints) : 'lebih ' + (batchNewTotalPoints - 100) }} poin)
                  </span>
                </div>
              </div>

              <!-- Rekomendasi Penyeimbang Cepat (Jika Belum Pas 100 Poin) -->
              <div
                v-if="batchNewTotalPoints !== 100 && rebalanceSuggestion"
                class="mt-2 p-2.5 bg-amber-50/90 border border-amber-200/90 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
              >
                <div class="space-y-0.5">
                  <div class="flex items-center gap-1.5 font-bold text-amber-900 text-xs">
                    <Sparkles class="w-3.5 h-3.5 text-amber-600 shrink-0" />
                    <span>Rekomendasi Penyeimbang (Auto-Rebalance):</span>
                  </div>
                  <p class="text-[11px] text-amber-800 leading-tight">
                    {{ rebalanceSuggestion.description }}
                  </p>
                </div>
                <button
                  type="button"
                  @click="applyRebalanceSuggestion"
                  class="shrink-0 px-3 py-1.5 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white font-bold text-[11px] rounded-lg shadow-2xs transition flex items-center justify-center gap-1.5 cursor-pointer"
                >
                  <Zap class="w-3 h-3 text-amber-200" />
                  <span>{{ rebalanceSuggestion.buttonText }}</span>
                </button>
              </div>

              <!-- Notifikasi Rebalance Aktif -->
              <div
                v-else-if="activeRebalance"
                class="mt-2 p-2.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-xs text-emerald-800"
              >
                <div class="flex items-center gap-1.5">
                  <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                  <span>
                    Penyeimbang aktif: <strong>{{ activeRebalance.label }}</strong> diset <strong>{{ activeRebalance.targetWeight }} poin</strong> agar total paket pas 100.
                  </span>
                </div>
                <button
                  type="button"
                  @click="activeRebalance = null"
                  class="text-[10px] text-emerald-700 hover:underline ml-2 cursor-pointer font-semibold shrink-0"
                >
                  Batalkan
                </button>
              </div>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
              <button
                type="button"
                @click="showBatchModal = false"
                class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-50 transition cursor-pointer"
              >
                Batal
              </button>
              <button
                type="submit"
                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm flex items-center gap-1.5 transition cursor-pointer"
              >
                <Zap class="w-3.5 h-3.5 text-amber-300" />
                <span>Terapkan ke Nomor {{ batchForm.fromNumber }} s/d {{ batchForm.toNumber }}</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Floating Print Dropdown (Teleport to body so card overflow never clips and click-toggle stays stable) -->
    <Teleport to="body">
      <div
        v-if="activePrintPackage"
        data-print-menu-panel
        :style="printMenuStyle"
        class="fixed w-56 bg-white border border-slate-200 rounded-xl shadow-xl z-[70] py-1.5 text-left text-xs text-slate-700 divide-y divide-slate-100"
      >
        <div class="py-1">
          <a :href="getPrintUrl(activePrintPackage.id, 'naskah', { layout: '2col' })" target="_blank" @click="closePrintMenu" class="flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 font-medium transition">
            <span>📄</span>
            <span>Naskah 2 Kolom (Hemat)</span>
          </a>
          <a :href="getPrintUrl(activePrintPackage.id, 'naskah', { layout: '1col' })" target="_blank" @click="closePrintMenu" class="flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 transition">
            <span>📄</span>
            <span>Naskah 1 Kolom</span>
          </a>
        </div>
        <div class="py-1">
          <a :href="getPrintUrl(activePrintPackage.id, 'kisi-kisi')" target="_blank" @click="closePrintMenu" class="flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 transition">
            <span>📊</span>
            <span>Kisi-Kisi Resmi</span>
          </a>
          <a :href="getPrintUrl(activePrintPackage.id, 'kartu-soal')" target="_blank" @click="closePrintMenu" class="flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 transition">
            <span>🗂️</span>
            <span>Kartu Soal</span>
          </a>
        </div>
        <div class="py-1">
          <a :href="getPrintUrl(activePrintPackage.id, 'telaah')" target="_blank" @click="closePrintMenu" class="flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 transition">
            <span>📝</span>
            <span>Berita Acara Telaah</span>
          </a>
          <a :href="getPrintUrl(activePrintPackage.id, 'kunci')" target="_blank" @click="closePrintMenu" class="flex items-center gap-2 px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 transition">
            <span>🔑</span>
            <span>Kunci & Rubrik Nilai</span>
          </a>
        </div>
        <div class="py-1">
          <button
            type="button"
            @click="() => { const p = activePrintPackage; closePrintMenu(); exportPackageDocx(p); }"
            class="w-full text-left flex items-center gap-2 px-3 py-2 hover:bg-indigo-50 hover:text-indigo-700 font-semibold transition cursor-pointer"
          >
            <span>📝</span>
            <span>Export Word (.docx)</span>
          </button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import api, { getImageUrl } from '../api';
import QuestionRichEditor from '../components/QuestionRichEditor.vue';
import {
  SUPERSCRIPT_MAP as MATH_SUP_MAP,
  SUBSCRIPT_MAP as MATH_SUB_MAP,
  toScriptChars,
  normalizeMathShorthandText,
  formatExamMathHtml,
} from '../utils/mathFormat';
import { useConfirm } from '../composables/useConfirm';
import { useToast } from '../composables/useToast';

const { confirm } = useConfirm();
const toast = useToast();
import {
  BookOpen,
  Plus,
  FileSpreadsheet,
  Search,
  FileQuestion,
  GraduationCap,
  Calendar,
  AlertCircle,
  Edit3,
  Upload,
  UploadCloud,
  Printer,
  ChevronDown,
  Send,
  Trash2,
  X,
  Save,
  Image,
  TableProperties,
  ArrowLeft,
  CheckCircle2,
  Eye,
  ChevronLeft,
  ChevronRight,
  Zap,
  ClipboardCheck,
  Key,
  Sparkles,
  Layers,
  Award,
  Settings,
  RotateCcw,
  Lock,
  Unlock,
  Loader2
} from 'lucide-vue-next';

// Data State
const loading = ref(false);
const deletingPackageId = ref(null);
const submittingKurikulumId = ref(null);
const packages = ref([]);
const activeExamTypeTab = ref('all');

const examTypeCounts = computed(() => {
  const counts = {
    all: packages.value.length,
    sts: 0,
    sas: 0,
    uh: 0,
    other: 0,
  };
  packages.value.forEach(p => {
    if (p.exam_type === 'sts') counts.sts++;
    else if (p.exam_type === 'sas') counts.sas++;
    else if (p.exam_type === 'uh') counts.uh++;
    else counts.other++;
  });
  return counts;
});

const assessmentGroups = [
  {
    key: 'sts',
    label: 'Asesmen Sumatif Tengah Semester (ASTS)',
    shortLabel: 'ASTS',
    subLabel: 'Penilaian Sumatif Tengah Semester Ganjil / Genap',
    icon: BookOpen,
    iconBg: 'bg-indigo-100 text-indigo-700',
    headerBorderClass: 'border-indigo-500',
    badgeClass: 'bg-indigo-100 text-indigo-700 border border-indigo-200'
  },
  {
    key: 'sas',
    label: 'Asesmen Sumatif Akhir Semester (ASAS)',
    shortLabel: 'ASAS',
    subLabel: 'Penilaian Sumatif Akhir Semester (SAS / PAS)',
    icon: Award,
    iconBg: 'bg-purple-100 text-purple-700',
    headerBorderClass: 'border-purple-500',
    badgeClass: 'bg-purple-100 text-purple-700 border border-purple-200'
  },
  {
    key: 'uh',
    label: 'Formatif / Ulangan Harian (UH)',
    shortLabel: 'Formatif',
    subLabel: 'Penilaian Harian & Formatif Lingkup Materi',
    icon: Calendar,
    iconBg: 'bg-teal-100 text-teal-700',
    headerBorderClass: 'border-teal-500',
    badgeClass: 'bg-teal-100 text-teal-700 border border-teal-200'
  },
  {
    key: 'other',
    label: 'Asesmen Lainnya (AM / ASAT / Kuis)',
    shortLabel: 'Lainnya',
    subLabel: 'Asesmen Madrasah, Akhir Tahun, atau Kuis',
    icon: Layers,
    iconBg: 'bg-amber-100 text-amber-700',
    headerBorderClass: 'border-amber-500',
    badgeClass: 'bg-amber-100 text-amber-700 border border-amber-200'
  }
];

const fillStatusFilter = ref('all'); // 'all' | 'empty' | 'partial' | 'done'

const getPackageFillState = (pkg) => {
  const total = Number(pkg?.questions_count) || Number(pkg?.total_questions) || 0;
  const filled = Number(pkg?.filled_questions_count) || 0;
  const kisi = Number(pkg?.completed_kisi_count) || 0;
  const percent = total > 0 ? Math.min(100, Math.round((filled / total) * 100)) : 0;

  if (filled <= 0) {
    return {
      status: 'empty',
      filled,
      total,
      kisi,
      percent: 0,
      label: `Belum Input (${filled}/${total})`,
      topBarClass: 'bg-gradient-to-r from-rose-500 to-red-600',
      cardBorderClass: 'border-rose-200/90 hover:border-rose-400',
      badgeClass: 'bg-rose-50 text-rose-700 border-rose-200',
      dotClass: 'bg-rose-500',
      textClass: 'text-rose-700',
      barClass: 'bg-rose-400',
    };
  }

  if (total > 0 && filled < total) {
    return {
      status: 'partial',
      filled,
      total,
      kisi,
      percent,
      label: `Proses (${filled}/${total})`,
      topBarClass: 'bg-gradient-to-r from-amber-400 to-orange-500',
      cardBorderClass: 'border-amber-200/90 hover:border-amber-400',
      badgeClass: 'bg-amber-50 text-amber-800 border-amber-200',
      dotClass: 'bg-amber-500',
      textClass: 'text-amber-700',
      barClass: 'bg-amber-500',
    };
  }

  return {
    status: 'done',
    filled,
    total,
    kisi,
    percent: 100,
    label: `Sudah Input (${filled}/${total})`,
    topBarClass: 'bg-gradient-to-r from-emerald-500 to-teal-600',
    cardBorderClass: 'border-emerald-200/90 hover:border-emerald-400',
    badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    dotClass: 'bg-emerald-500',
    textClass: 'text-emerald-700',
    barClass: 'bg-emerald-500',
  };
};

const fillStatusCounts = computed(() => {
  const counts = { empty: 0, partial: 0, done: 0 };
  packages.value.forEach((p) => {
    const st = getPackageFillState(p).status;
    counts[st] += 1;
  });
  return counts;
});

const groupedPackages = computed(() => {
  const groups = [];

  const targetGroups = activeExamTypeTab.value === 'all'
    ? assessmentGroups
    : assessmentGroups.filter(g => g.key === activeExamTypeTab.value);

  targetGroups.forEach(grp => {
    let pkgs = [];
    if (grp.key === 'sts') {
      pkgs = packages.value.filter(p => p.exam_type === 'sts');
    } else if (grp.key === 'sas') {
      pkgs = packages.value.filter(p => p.exam_type === 'sas');
    } else if (grp.key === 'uh') {
      pkgs = packages.value.filter(p => p.exam_type === 'uh');
    } else if (grp.key === 'other') {
      pkgs = packages.value.filter(p => !['sts', 'sas', 'uh'].includes(p.exam_type));
    }

    if (fillStatusFilter.value !== 'all') {
      pkgs = pkgs.filter(p => getPackageFillState(p).status === fillStatusFilter.value);
    }

    if (pkgs.length > 0 || (activeExamTypeTab.value === grp.key && fillStatusFilter.value === 'all')) {
      groups.push({
        ...grp,
        packages: pkgs
      });
    }
  });

  return groups;
});

const getExamTypeBadge = (type) => {
  switch (type) {
    case 'sts':
      return { label: 'ASTS', class: 'bg-indigo-100 text-indigo-700 border border-indigo-200' };
    case 'sas':
      return { label: 'ASAS', class: 'bg-purple-100 text-purple-700 border border-purple-200' };
    case 'uh':
      return { label: 'Formatif / UH', class: 'bg-teal-100 text-teal-700 border border-teal-200' };
    case 'pat':
      return { label: 'ASAT / PAT', class: 'bg-amber-100 text-amber-700 border border-amber-200' };
    case 'am':
      return { label: 'Asesmen Madrasah', class: 'bg-emerald-100 text-emerald-700 border border-emerald-200' };
    case 'quiz':
      return { label: 'Kuis', class: 'bg-slate-100 text-slate-700 border border-slate-200' };
    default:
      return { label: (type || 'Ujian').toUpperCase(), class: 'bg-slate-100 text-slate-600 border border-slate-200' };
  }
};

const options = reactive({
  classes: [],
  target_classes: [],
  subjects: [],
  academic_years: [],
  active_year: null,
  exam_types: [],
  curriculum_types: [],
  cognitive_levels: [],
  difficulty_levels: [],
  locked_exam_types: [],
  active_exam_type: ''
});

const isExamTypeLocked = (type) => (options.locked_exam_types || []).includes(type);
const otherTypesLockStatus = computed(() => {
  const other = ['uh', 'pat', 'am', 'quiz'];
  const locked = options.locked_exam_types || [];
  const lockedCount = other.filter((t) => locked.includes(t)).length;
  if (lockedCount === other.length) return 'all';
  if (lockedCount > 0) return 'partial';
  return 'open';
});
const formatExamTypeShort = (type) => {
  const map = { sts: 'ASTS', sas: 'ASAS', uh: 'UH', pat: 'PAT', am: 'AM', quiz: 'Kuis' };
  return map[type] || String(type || '').toUpperCase();
};
const formatLockedTypesLabel = (types) => (types || []).map(formatExamTypeShort).join(', ');
const getDefaultUnlockedExamType = () => {
  if (options.active_exam_type && !isExamTypeLocked(options.active_exam_type)) {
    return options.active_exam_type;
  }
  const preferred = ['sas', 'sts', 'uh', 'pat', 'am', 'quiz'];
  for (const t of preferred) {
    if (!isExamTypeLocked(t)) return t;
  }
  return options.exam_types?.[0]?.value || 'sas';
};

const allTargetOptions = computed(() => {
  if (options.target_classes && options.target_classes.length > 0) {
    return options.target_classes;
  }
  const res = [];
  const classes = options.classes || [];
  const grades = [...new Set(classes.map(c => String(c.grade_level)).filter(Boolean))].sort();
  grades.forEach(g => {
    const rep = classes.find(c => String(c.grade_level) === g);
    const matching = classes.filter(c => String(c.grade_level) === g);
    const rNames = matching.map(c => c.name).join(', ');
    res.push({
      type: 'global',
      target_grade: g,
      class_room_id: rep ? rep.id : null,
      key: 'global_' + g,
      label: matching.length > 1 ? `Kelas ${g} (Global - Mencakup ${rNames})` : `Kelas ${g} (Global - Seluruh Rombel)`,
      short_label: `Kelas ${g} (Global)`,
      group: 'Tingkat Global (Soal Bersama / ASAS / ASTS)'
    });
  });
  classes.forEach(c => {
    res.push({
      type: 'specific',
      target_grade: null,
      class_room_id: c.id,
      key: 'class_' + c.id,
      label: `Kelas ${c.name} (Khusus Rombel ${c.name})`,
      short_label: `Kelas ${c.name}`,
      group: 'Rombel Spesifik (Khusus Guru / Kelas Tertentu)'
    });
  });
  return res;
});

const globalTargetOptions = computed(() => allTargetOptions.value.filter(o => o.type === 'global'));
const specificTargetOptions = computed(() => allTargetOptions.value.filter(o => o.type === 'specific'));

const filters = reactive({
  academic_year_id: '',
  subject_id: '',
  class_room_id: '',
  status_kurikulum: '',
  search: '',
  my_exams_only: true
});

// Modals & Helpers
const monthOptions = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

const getCurrentMonthName = () => {
  return monthOptions[new Date().getMonth()] || 'November';
};

const getCurrentYear = () => {
  return new Date().getFullYear() || 2026;
};

const showCreateModal = ref(false);
const submitting = ref(false);
const createForm = reactive({
  title: '',
  subject_id: '',
  class_room_id: '',
  target_selection: '',
  target_grade: null,
  exam_type: 'sts',
  semester: 'ganjil',
  execution_month: getCurrentMonthName(),
  execution_year: getCurrentYear(),
  composition_preset: 'standard_mts_45',
  custom_counts: {
    pg: 20,
    pg_complex: 10,
    true_false: 5,
    matching: 5,
    short_answer: 0,
    essay: 5
  },
  custom_points: {
    pg: 1,
    pg_complex: 3,
    true_false: 2,
    matching: 3,
    short_answer: 2,
    essay: 5
  },
  total_questions: 45,
  kkm: 75,
  academic_phase: 'Fase D',
  pg_weight: 75,
  essay_weight: 25,
  correction_mode: 'split_selected',
  correction_class_ids: []
});

const isCreateGlobalSelected = computed(() => String(createForm.target_selection || '').startsWith('global_'));
const selectedCreateGrade = computed(() => {
  if (!isCreateGlobalSelected.value) return '';
  return String(createForm.target_selection).replace('global_', '');
});
const isStandaloneLokalClass = (c) => {
  const raw = String(c?.name || '').trim();
  const clean = raw.replace(/^(kelas|kls)\s*/i, '').trim().toLowerCase();
  const lower = raw.toLowerCase();
  return ['7', '8', '9'].includes(clean) || lower.includes('lokal') || lower.startsWith('l-') || lower.startsWith('lok-');
};
const getRombelsForGrade = (grade) => {
  if (!grade) return [];
  const all = (options.classes || []).filter(c => String(c.grade_level) === String(grade));
  const regular = all.filter(c => !isStandaloneLokalClass(c));
  return regular.length > 0 ? regular : all;
};
const createGradeRombelClasses = computed(() => getRombelsForGrade(selectedCreateGrade.value));

const syncCreateCorrectionClasses = () => {
  if (isCreateGlobalSelected.value) {
    createForm.correction_mode = 'split_selected';
    createForm.correction_class_ids = createGradeRombelClasses.value.map(c => c.id);
  } else {
    createForm.correction_mode = 'global_single';
    createForm.correction_class_ids = [];
  }
};

// Split existing global package to Menu Koreksi modal state
const showSplitModal = ref(false);
const splitTargetPkg = ref(null);
const splitSelectedClassIds = ref([]);
const submittingSplit = ref(false);
const splitModalClasses = computed(() => getRombelsForGrade(splitTargetPkg.value?.target_grade));

const openSplitModal = (pkg) => {
  splitTargetPkg.value = pkg;
  const available = getRombelsForGrade(pkg.target_grade);
  const existingIds = (pkg.correction_children || []).map(c => c.class_room_id);
  splitSelectedClassIds.value = existingIds.length > 0
    ? [...new Set(existingIds)]
    : available.map(c => c.id);
  showSplitModal.value = true;
};

const submitSplitToCorrection = async () => {
  if (!splitTargetPkg.value || splitSelectedClassIds.value.length === 0) return;
  submittingSplit.value = true;
  try {
    const res = await api.post(`/teacher/exam-corrections/${splitTargetPkg.value.id}/split-by-class`, {
      class_room_ids: splitSelectedClassIds.value,
      hide_master_from_correction: true
    });
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      toast.success(d.message || 'Paket berhasil disalurkan ke Menu Koreksi!');
      showSplitModal.value = false;
      await fetchPackages();
    }
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Gagal menyalurkan paket ke Menu Koreksi.');
  } finally {
    submittingSplit.value = false;
  }
};

const DEFAULT_CUSTOM_QUESTION_TYPES = [
  { key: 'pg', badge: 'PG', shortLabel: 'PG', label: 'Pilihan Ganda Tunggal', defaultPoint: 1, badgeClass: 'bg-emerald-100 text-emerald-800', isEssay: false },
  { key: 'pg_complex', badge: 'PGK', shortLabel: 'PGK', label: 'Pilihan Ganda Kompleks', defaultPoint: 3, badgeClass: 'bg-indigo-100 text-indigo-800', isEssay: false },
  { key: 'true_false', badge: 'B/S', shortLabel: 'B/S', label: 'Benar / Salah', defaultPoint: 2, badgeClass: 'bg-purple-100 text-purple-800', isEssay: false },
  { key: 'matching', badge: 'JOD', shortLabel: 'Jodoh', label: 'Menjodohkan (Matching)', defaultPoint: 3, badgeClass: 'bg-teal-100 text-teal-800', isEssay: false },
  { key: 'short_answer', badge: 'ISI', shortLabel: 'Isian', label: 'Isian Singkat (Short Answer)', defaultPoint: 2, badgeClass: 'bg-amber-100 text-amber-800', isEssay: false },
  { key: 'essay', badge: 'ESS', shortLabel: 'Essay', label: 'Uraian / Essay', defaultPoint: 5, badgeClass: 'bg-blue-100 text-blue-800', isEssay: true },
];

const customQuestionTypes = ref(DEFAULT_CUSTOM_QUESTION_TYPES.map(t => ({ ...t })));
const draggedCustomTypeIndex = ref(null);
const dragOverCustomTypeIndex = ref(null);

const moveCustomQuestionType = (idx, delta) => {
  const targetIdx = idx + delta;
  if (targetIdx < 0 || targetIdx >= customQuestionTypes.value.length) return;
  const arr = [...customQuestionTypes.value];
  const [moved] = arr.splice(idx, 1);
  arr.splice(targetIdx, 0, moved);
  customQuestionTypes.value = arr;
};

const onCustomTypeDragStart = (idx) => {
  draggedCustomTypeIndex.value = idx;
};

const onCustomTypeDragOver = (idx) => {
  dragOverCustomTypeIndex.value = idx;
};

const onCustomTypeDrop = (targetIdx) => {
  const fromIdx = draggedCustomTypeIndex.value;
  draggedCustomTypeIndex.value = null;
  dragOverCustomTypeIndex.value = null;
  if (fromIdx === null || fromIdx === targetIdx) return;
  const arr = [...customQuestionTypes.value];
  const [moved] = arr.splice(fromIdx, 1);
  arr.splice(targetIdx, 0, moved);
  customQuestionTypes.value = arr;
};

const onCustomTypeDragEnd = () => {
  draggedCustomTypeIndex.value = null;
  dragOverCustomTypeIndex.value = null;
};

const resetCustomQuestionTypeOrder = () => {
  customQuestionTypes.value = DEFAULT_CUSTOM_QUESTION_TYPES.map(t => ({ ...t }));
};

const customTypeRanges = computed(() => {
  const map = {};
  let cursor = 1;
  customQuestionTypes.value.forEach(qt => {
    const count = Math.max(0, parseInt(createForm.custom_counts?.[qt.key]) || 0);
    if (count > 0) {
      const end = cursor + count - 1;
      map[qt.key] = count === 1 ? `No. ${cursor}` : `No. ${cursor}–${end}`;
      cursor = end + 1;
    } else {
      map[qt.key] = null;
    }
  });
  return map;
});

const getParsedCustomRows = () => {
  return customQuestionTypes.value.map(qt => {
    const count = Math.max(0, parseInt(createForm.custom_counts?.[qt.key]) || 0);
    const rawPt = parseFloat(createForm.custom_points?.[qt.key]);
    const point = rawPt > 0 ? rawPt : qt.defaultPoint;
    const subtotal = Math.round(count * point * 100) / 100;
    return { ...qt, count, point, subtotal };
  });
};

const customTotalPoints = computed(() => {
  const sum = getParsedCustomRows().reduce((acc, r) => acc + r.subtotal, 0);
  return Math.round(sum * 100) / 100;
});

const customTypeBreakdown = computed(() => {
  const rows = getParsedCustomRows();
  const total = rows.reduce((acc, r) => acc + r.subtotal, 0);
  const map = {};
  rows.forEach(r => {
    map[r.key] = {
      ...r,
      percent: total > 0 ? Math.round((r.subtotal / total) * 1000) / 10 : 0,
    };
  });
  return map;
});

const recalculateCustomDistribution = () => {
  const rows = getParsedCustomRows();
  const totalQ = rows.reduce((acc, r) => acc + r.count, 0);
  createForm.total_questions = totalQ > 0 ? totalQ : 1;

  const objPoints = rows.filter(r => !r.isEssay).reduce((acc, r) => acc + r.subtotal, 0);
  const essayPoints = rows.filter(r => r.isEssay).reduce((acc, r) => acc + r.subtotal, 0);
  const totalPoints = objPoints + essayPoints;

  if (totalPoints > 0) {
    createForm.pg_weight = Math.round((objPoints / totalPoints) * 10000) / 100;
    createForm.essay_weight = Math.round((100 - createForm.pg_weight) * 100) / 100;
  }
};

const customDistributionPlanText = computed(() => {
  const rows = getParsedCustomRows();
  const segments = [];
  let curr = 1;
  rows.forEach(r => {
    if (r.count > 0) {
      segments.push(`No ${curr}–${curr + r.count - 1} ${r.shortLabel}`);
      curr += r.count;
    }
  });

  return segments.length > 0 ? segments.join(' • ') : 'Belum ada butir soal';
});

const handleCompositionPresetChange = () => {
  if (createForm.composition_preset === 'standard_mts_45') {
    createForm.total_questions = 45;
    createForm.pg_weight = 75;
    createForm.essay_weight = 25;
  } else if (createForm.composition_preset === 'custom_distribution') {
    recalculateCustomDistribution();
  } else if (createForm.composition_preset === 'classic_pg_essay') {
    if (createForm.total_questions === 45) {
      createForm.total_questions = 35;
    }
    createForm.pg_weight = 70;
    createForm.essay_weight = 30;
  }
};

// Import & Export (.docx Word Template, Bulk Copy-Paste, & Excel)
const showImportModal = ref(false);
const targetImportPackage = ref(null);
const selectedExcelFile = ref(null);
const importing = ref(false);
const importTab = ref('docx'); // 'docx' | 'paste' | 'excel'
const selectedDocxFile = ref(null);
const bulkPasteText = ref('');
const bulkPasteUploadingCount = ref(0);
const bulkPastePendingLocalCount = ref(0);
const previewUploadingQuestionNum = ref(null);
const previewPasteActiveQuestionNum = ref(null);
const previewImageFileInput = ref(null);
const previewFileTargetQuestion = ref(null);
const previewFileTargetMode = ref('question'); // 'question' | 'key'
const parsingImport = ref(false);
const importPreviewQuestions = ref([]);
const importPreviewWarnings = ref([]);
const importCommitMode = ref('merge'); // 'merge' | 'replace'

const importPreviewBlocks = computed(() => {
  const blocks = [];
  let activeTable = null;

  importPreviewQuestions.value.forEach((q, idx) => {
    if (q.question_type === 'matching' && q.options?.mode === 'matrix') {
      if (activeTable) {
        blocks.push(activeTable);
        activeTable = null;
      }
      blocks.push({ kind: 'matching_matrix', key: `matching-matrix-${q.question_number}-${idx}`, q });
    } else if (q.question_type === 'matching' || q.question_type === 'true_false') {
      const kind = q.question_type === 'matching' ? 'matching_table' : 'tf_table';
      const sig = kind === 'tf_table'
        ? `${q.options?.left_label || ''}|${q.options?.right_label || ''}`
        : '';
      const startsNewStimulusTable = activeTable && Boolean(q.options?.stimulus);
      if (activeTable && activeTable.kind === kind && activeTable.sig === sig && !startsNewStimulusTable) {
        activeTable.items.push(q);
      } else {
        if (activeTable) blocks.push(activeTable);
        activeTable = { kind, sig, key: `${kind}-${idx}`, items: [q] };
      }
    } else {
      if (activeTable) {
        blocks.push(activeTable);
        activeTable = null;
      }
      blocks.push({ kind: 'card', key: `card-${q.question_number}-${idx}`, q });
    }
  });
  if (activeTable) blocks.push(activeTable);
  return blocks;
});

const setPreviewTfKey = (tq, ans) => {
  tq.correct_answer = ans;
  tq.options = { ...(tq.options || {}), mode: 'single', answer: ans };
};

const isPreviewOptionSelected = (q, optKey) => {
  if (!q || !q.correct_answer) return false;
  const target = String(optKey).trim().toUpperCase();
  const raw = String(q.correct_answer).trim().toUpperCase();
  if (q.question_type === 'pg_complex') {
    return raw.split(',').map(k => k.trim()).filter(Boolean).includes(target);
  }
  return raw === target;
};

const togglePreviewOptionKey = (q, optKey) => {
  if (!q) return;
  const target = String(optKey).trim().toUpperCase();
  if (q.question_type === 'pg_complex') {
    const tokens = q.correct_answer
      ? String(q.correct_answer).split(',').map(k => k.trim().toUpperCase()).filter(Boolean)
      : [];
    const idx = tokens.indexOf(target);
    if (idx > -1) {
      tokens.splice(idx, 1);
    } else {
      tokens.push(target);
      tokens.sort();
    }
    q.correct_answer = tokens.length ? tokens.join(',') : null;
    return;
  }
  const current = q.correct_answer ? String(q.correct_answer).trim().toUpperCase() : '';
  q.correct_answer = current === target ? null : target;
};

const importPreviewKeyedCount = computed(() => {
  return importPreviewQuestions.value.filter(q => String(q.correct_answer ?? '').trim() !== '').length;
});

const importPreviewTypeCounts = computed(() => {
  const counts = { pg: 0, pg_complex: 0, true_false: 0, matching: 0, short_answer: 0, essay: 0 };
  importPreviewQuestions.value.forEach(q => {
    const t = q.question_type || 'pg';
    counts[t] = (counts[t] || 0) + 1;
  });
  return counts;
});

const removePreviewQuestion = (targetQ) => {
  const filtered = importPreviewQuestions.value.filter(q => q !== targetQ);
  filtered.forEach((q, idx) => {
    q.question_number = idx + 1;
  });
  importPreviewQuestions.value = filtered;
};

const syncPreviewMatrixKey = (q) => {
  if (q?.options?.pairs) {
    q.correct_answer = q.options.pairs
      .map((p, idx) => `${idx + 1}-${String(p.key || String.fromCharCode(65 + idx)).trim().toUpperCase()}`)
      .join(', ');
  }
};

const mergeMatchingPreviewToMatrix = (items) => {
  if (!Array.isArray(items) || items.length < 2) return;
  const firstItem = items[0];
  const firstIdx = importPreviewQuestions.value.indexOf(firstItem);
  if (firstIdx === -1) return;

  const stripHtmlText = (html) => {
    const tmp = document.createElement('div');
    tmp.innerHTML = String(html || '');
    return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
  };

  const pairs = items.map((item, idx) => ({
    left: stripHtmlText(item.question_text),
    right: String(item.options?.right_text || '').trim(),
    key: String(item.correct_answer || item.options?.key || String.fromCharCode(65 + idx)).trim().toUpperCase().slice(0, 1) || String.fromCharCode(65 + idx),
  }));

  const merged = {
    question_number: firstItem.question_number,
    question_type: 'matching',
    question_text: firstItem.options?.stimulus || '<p>Pasangkan pernyataan di Kolom A dengan jawaban yang sesuai di Kolom B!</p>',
    question_image: firstItem.question_image || null,
    image_position: firstItem.image_position || 'below',
    image_height: firstItem.image_height ?? null,
    options: { mode: 'matrix', pairs },
    correct_answer: pairs.map((p, i) => `${i + 1}-${p.key}`).join(', '),
    score_weight: firstItem.score_weight || 3.0,
    material: firstItem.material || null,
    indicator: firstItem.indicator || null,
    cognitive_level: firstItem.cognitive_level || 'L2',
    difficulty_level: firstItem.difficulty_level || 'sedang',
  };

  const next = importPreviewQuestions.value.filter(q => !items.includes(q));
  next.splice(firstIdx, 0, merged);
  next.forEach((q, idx) => { q.question_number = idx + 1; });
  importPreviewQuestions.value = next;
};

const splitMatrixPreviewToSingle = (q) => {
  const pairs = q?.options?.pairs;
  if (!Array.isArray(pairs) || pairs.length === 0) return;
  const qIdx = importPreviewQuestions.value.indexOf(q);
  if (qIdx === -1) return;

  const singles = pairs.map((p, idx) => {
    const ansKey = String(p.key || String.fromCharCode(65 + idx)).trim().toUpperCase().slice(0, 1) || String.fromCharCode(65 + idx);
    const leftClean = String(p.left || '').trim();
    return {
      question_number: q.question_number + idx,
      question_type: 'matching',
      question_text: leftClean ? `<p>${leftClean}</p>` : '<p>-</p>',
      question_image: idx === 0 ? (q.question_image || null) : null,
      image_position: idx === 0 ? (q.image_position || 'below') : 'below',
      image_height: idx === 0 ? (q.image_height ?? null) : null,
      options: {
        mode: 'single',
        right_text: String(p.right || '').trim(),
        key: ansKey,
        ...(idx === 0 && q.question_text ? { stimulus: q.question_text } : {}),
      },
      correct_answer: ansKey,
      score_weight: q.score_weight || 3.0,
      material: q.material || null,
      indicator: q.indicator || null,
      cognitive_level: q.cognitive_level || 'L2',
      difficulty_level: q.difficulty_level || 'sedang',
    };
  });

  const next = [...importPreviewQuestions.value];
  next.splice(qIdx, 1, ...singles);
  next.forEach((item, idx) => { item.question_number = idx + 1; });
  importPreviewQuestions.value = next;
};

// Fullscreen Studio Workspace
const activePackage = ref(null);
const isActivePackageLocked = computed(() => isExamTypeLocked(activePackage.value?.exam_type));
const activeQuestions = ref([]);
const currentQuestionIndex = ref(0);
const savingQuestions = ref(false);
const mobileStudioTab = ref('soal');
const questionFilter = ref('all');
const showLeftSidebar = ref(true);
const showRightPane = ref(true);

const completedQuestionsCount = computed(() => {
  return activeQuestions.value.filter(q => q.correct_answer && q.indicator && q.question_text).length;
});

const progressPercent = computed(() => {
  if (!activeQuestions.value.length) return 0;
  return Math.round((completedQuestionsCount.value / activeQuestions.value.length) * 100);
});

const isQuestionComplete = (q) => {
  if (!q.correct_answer || !q.indicator) return false;
  const clean = q.question_text ? q.question_text.replace(/<[^>]*>/g, '').trim() : '';
  const hasMediaOrTable = q.question_text ? (q.question_text.includes('<img') || q.question_text.includes('<table')) : false;
  return clean.length > 0 || hasMediaOrTable;
};

const getShortTypeLabel = (type) => {
  switch (type) {
    case 'pg': return 'PG';
    case 'pg_complex': return 'PGK';
    case 'true_false': return 'B/S';
    case 'matching': return 'JOD';
    case 'short_answer': return 'ISI';
    case 'essay': return 'ESS';
    default: return 'PG';
  }
};

// Batch Type Setter State & Methods
const showBatchModal = ref(false);
const batchForm = reactive({
  fromNumber: 31,
  toNumber: 35,
  targetType: 'true_false',
  scoreWeight: 2.0,
});

const getDefaultScoreWeightForType = (type) => {
  switch (type) {
    case 'pg': return 1.0;
    case 'pg_complex': return 3.0;
    case 'true_false': return 2.0;
    case 'matching': return 3.0;
    case 'short_answer': return 2.0;
    case 'essay': return 5.0;
    default: return 1.0;
  }
};

const handleBatchTargetTypeChange = () => {
  batchForm.scoreWeight = getDefaultScoreWeightForType(batchForm.targetType);
};

const resetBatchWeightToDefault = () => {
  batchForm.scoreWeight = getDefaultScoreWeightForType(batchForm.targetType);
};

const batchCurrentTotalPoints = computed(() => {
  return activeQuestions.value.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0);
});

const activeRebalance = ref(null);

watch(
  () => [batchForm.fromNumber, batchForm.toNumber, batchForm.targetType],
  () => {
    activeRebalance.value = null;
  }
);

const batchNewTotalPoints = computed(() => {
  const from = Math.max(1, parseInt(batchForm.fromNumber) || 1);
  const to = Math.min(activeQuestions.value.length, parseInt(batchForm.toNumber) || from);
  const newWeight = Number(batchForm.scoreWeight) || 0;

  let total = 0;
  activeQuestions.value.forEach(q => {
    if (q.question_number >= from && q.question_number <= to) {
      total += newWeight;
    } else if (activeRebalance.value && activeRebalance.value.affectedNumbers?.includes(q.question_number)) {
      total += Number(activeRebalance.value.targetWeight);
    } else {
      total += (Number(q.score_weight) || 0);
    }
  });
  return Math.round(total * 10) / 10;
});

const rebalanceSuggestion = computed(() => {
  const from = Math.max(1, parseInt(batchForm.fromNumber) || 1);
  const to = Math.min(activeQuestions.value.length, parseInt(batchForm.toNumber) || from);
  const newWeight = Number(batchForm.scoreWeight) || 0;

  // Hitung total skor jika batch ini diterapkan tanpa penyeimbang
  let unadjustedTotal = 0;
  activeQuestions.value.forEach(q => {
    if (q.question_number >= from && q.question_number <= to) {
      unadjustedTotal += newWeight;
    } else {
      unadjustedTotal += (Number(q.score_weight) || 0);
    }
  });

  const diff = Math.round((unadjustedTotal - 100) * 10) / 10;
  if (diff === 0) return null;

  // 1. Cek apakah ada butir Essay di luar rentang yang sedang diubah
  const outsideEssays = activeQuestions.value.filter(q =>
    (q.question_number < from || q.question_number > to) && q.question_type === 'essay'
  );

  if (outsideEssays.length > 0) {
    const currentEssaySum = outsideEssays.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0);
    const targetEssaySum = currentEssaySum - diff;
    if (targetEssaySum > 0) {
      const newWeightPerEssay = Math.round((targetEssaySum / outsideEssays.length) * 10) / 10;
      if (newWeightPerEssay > 0) {
        const firstNum = outsideEssays[0].question_number;
        const lastNum = outsideEssays[outsideEssays.length - 1].question_number;
        const rangeText = outsideEssays.length === 1 ? `No. ${firstNum}` : `No. ${firstNum}–${lastNum}`;
        const currentW = outsideEssays[0].score_weight || 5;
        return {
          type: 'essay',
          rangeText,
          label: `Uraian / Essay (${rangeText})`,
          description: diff > 0
            ? `Turunkan bobot ${outsideEssays.length} butir Essay (${rangeText}) dari ${currentW} poin jadi ${newWeightPerEssay} poin (kurangi ${diff} poin)`
            : `Naikkan bobot ${outsideEssays.length} butir Essay (${rangeText}) dari ${currentW} poin jadi ${newWeightPerEssay} poin (tambah ${Math.abs(diff)} poin)`,
          targetWeight: newWeightPerEssay,
          targetCount: outsideEssays.length,
          affectedNumbers: outsideEssays.map(q => q.question_number),
          buttonText: `⚡ Seimbangkan via Essay (Jadikan ${newWeightPerEssay} Poin)`
        };
      }
    }
  }

  // 2. Jika tidak ada Essay di luar rentang, tawarkan menyesuaikan bobot rentang saat ini
  const countAffected = Math.max(1, to - from + 1);
  const outsideScoreSum = activeQuestions.value.reduce((sum, q) => {
    if (q.question_number >= from && q.question_number <= to) return sum;
    return sum + (Number(q.score_weight) || 0);
  }, 0);
  const neededForBatch = 100 - outsideScoreSum;
  if (neededForBatch > 0) {
    const newBatchWeight = Math.round((neededForBatch / countAffected) * 10) / 10;
    if (newBatchWeight > 0 && newBatchWeight !== newWeight) {
      return {
        type: 'batch',
        label: `Bobot Rentang No. ${from}–${to}`,
        description: `Ubah bobot rentang ini menjadi ${newBatchWeight} poin per butir agar total seluruh paket pas 100 poin.`,
        targetWeight: newBatchWeight,
        buttonText: `🎯 Set Bobot Rentang Ini Jadi ${newBatchWeight} Poin`
      };
    }
  }

  return null;
});

const applyRebalanceSuggestion = () => {
  if (!rebalanceSuggestion.value) return;
  if (rebalanceSuggestion.value.type === 'batch') {
    batchForm.scoreWeight = rebalanceSuggestion.value.targetWeight;
    activeRebalance.value = null;
  } else {
    activeRebalance.value = { ...rebalanceSuggestion.value };
  }
};

const openBatchTypeModal = () => {
  activeRebalance.value = null;
  const currNum = activeQuestions.value[currentQuestionIndex.value]?.question_number || 1;
  if (currNum >= 41) {
    batchForm.fromNumber = 41;
    batchForm.toNumber = Math.min(45, activeQuestions.value.length);
    batchForm.targetType = 'essay';
    batchForm.scoreWeight = 5.0;
  } else if (currNum >= 36) {
    batchForm.fromNumber = 36;
    batchForm.toNumber = Math.min(40, activeQuestions.value.length);
    batchForm.targetType = 'matching';
    batchForm.scoreWeight = 3.0;
  } else if (currNum >= 31) {
    batchForm.fromNumber = 31;
    batchForm.toNumber = Math.min(35, activeQuestions.value.length);
    batchForm.targetType = 'true_false';
    batchForm.scoreWeight = 2.0;
  } else if (currNum >= 21) {
    batchForm.fromNumber = 21;
    batchForm.toNumber = Math.min(30, activeQuestions.value.length);
    batchForm.targetType = 'pg_complex';
    batchForm.scoreWeight = 3.0;
  } else {
    batchForm.fromNumber = 1;
    batchForm.toNumber = Math.min(20, activeQuestions.value.length);
    batchForm.targetType = 'pg';
    batchForm.scoreWeight = 1.0;
  }
  showBatchModal.value = true;
};

const applyBatchPreset = (from, to, type, weight = 1.0) => {
  activeRebalance.value = null;
  batchForm.fromNumber = from;
  batchForm.toNumber = Math.min(to, activeQuestions.value.length);
  batchForm.targetType = type;
  batchForm.scoreWeight = weight;
};

const applyFullMtsStandardPreset = async () => {
  const isConfirmed = await confirm({
    title: 'Terapkan Format Standar MTs',
    message: 'Terapkan format standar resmi MTs Al-Hasanah ke seluruh butir soal paket ini?\n\n• No 1–20   : PG Tunggal (bobot 1 poin)\n• No 21–30 : PG Kompleks (bobot 3 poin)\n• No 31–35 : Benar / Salah (bobot 2 poin)\n• No 36–40 : Menjodohkan (bobot 3 poin)\n• No 41–45 : Uraian / Essay (bobot 5 poin)\n\nTotal Maksimal: 100 Poin Pas.',
    type: 'info',
    confirmText: 'Ya, Terapkan',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  activeQuestions.value.forEach(q => {
    const num = q.question_number;
    if (num <= 20) {
      q.question_type = 'pg';
      q.score_weight = 1.0;
      ensureOptions(q);
    } else if (num <= 30) {
      q.question_type = 'pg_complex';
      q.score_weight = 3.0;
      ensureOptions(q);
    } else if (num <= 35) {
      q.question_type = 'true_false';
      q.score_weight = 2.0;
      q.options = { mode: 'single', answer: q.correct_answer || 'B' };
      if (!q.correct_answer || (q.correct_answer !== 'B' && q.correct_answer !== 'S')) {
        q.correct_answer = 'B';
      }
    } else if (num <= 40) {
      q.question_type = 'matching';
      q.score_weight = 3.0;
      const single = ensureSingleMatching(q);
      q.options = {
        mode: 'single',
        right_text: single.right_text || '',
        key: single.key || 'A'
      };
      if (!q.correct_answer) {
        q.correct_answer = q.options.key || 'A';
      }
    } else if (num <= 45) {
      q.question_type = 'essay';
      q.score_weight = 5.0;
    }
  });

  showBatchModal.value = false;
  toast.success('Berhasil! Format standar resmi MTs Al-Hasanah (Total 100 Poin) telah diterapkan.');
};

const getQuestionTypeLabel = (type) => {
  switch (type) {
    case 'pg': return 'Pilihan Ganda (PG Tunggal)';
    case 'pg_complex': return 'Pilihan Ganda Kompleks (PGK)';
    case 'true_false': return 'Benar / Salah (Mode Mandiri)';
    case 'matching': return 'Menjodohkan (Mode Mandiri)';
    case 'short_answer': return 'Isian Singkat';
    case 'essay': return 'Uraian / Essay';
    default: return type;
  }
};

const applyBatchType = () => {
  const from = Math.max(1, parseInt(batchForm.fromNumber) || 1);
  const to = Math.min(activeQuestions.value.length, parseInt(batchForm.toNumber) || from);

  if (from > to) {
    toast.error('Nomor awal tidak boleh lebih besar dari nomor akhir!');
    return;
  }

  let count = 0;
  activeQuestions.value.forEach(q => {
    if (q.question_number >= from && q.question_number <= to) {
      q.question_type = batchForm.targetType;
      if (batchForm.scoreWeight !== undefined && batchForm.scoreWeight !== null) {
        q.score_weight = Number(batchForm.scoreWeight) || 1.0;
      }

      if (q.question_type === 'true_false') {
        q.options = { mode: 'single', answer: q.correct_answer || 'B' };
        if (!q.correct_answer || (q.correct_answer !== 'B' && q.correct_answer !== 'S')) {
          q.correct_answer = 'B';
        }
      } else if (q.question_type === 'matching') {
        const single = ensureSingleMatching(q);
        q.options = {
          mode: 'single',
          right_text: single.right_text || '',
          key: single.key || 'A'
        };
        if (!q.correct_answer) {
          q.correct_answer = q.options.key || 'A';
        }
      } else if (q.question_type === 'pg') {
        ensureOptions(q);
      } else if (q.question_type === 'pg_complex') {
        ensureOptions(q);
      }
      count++;
    }
  });

  // Apply auto-rebalance if active
  let rebalanceMsg = '';
  if (activeRebalance.value && activeRebalance.value.type === 'essay') {
    activeQuestions.value.forEach(q => {
      if (activeRebalance.value.affectedNumbers?.includes(q.question_number)) {
        q.score_weight = Number(activeRebalance.value.targetWeight);
      }
    });
    rebalanceMsg = ` • Bobot Essay disesuaikan ke ${activeRebalance.value.targetWeight} poin agar pas 100 poin.`;
  }

  // Switch to first affected question
  const targetIdx = activeQuestions.value.findIndex(q => q.question_number === from);
  if (targetIdx !== -1) {
    currentQuestionIndex.value = targetIdx;
  }

  showBatchModal.value = false;
  toast.success(`Berhasil! ${count} butir soal (No ${from} s/d ${to}) telah diubah menjadi tipe "${getQuestionTypeLabel(batchForm.targetType)}"${rebalanceMsg}`);
  activeRebalance.value = null;
};

const removeQuestion = async (idx) => {
  if (activeQuestions.value.length <= 1) {
    toast.warning('Paket soal harus memiliki minimal 1 butir soal.');
    return;
  }
  const qNum = activeQuestions.value[idx].question_number;
  const isConfirmed = await confirm({
    title: 'Hapus Butir Soal',
    message: `Hapus butir soal nomor ${qNum}? Nomor soal setelahnya akan otomatis diurutkan ulang.`,
    type: 'danger',
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;
  activeQuestions.value.splice(idx, 1);
  activeQuestions.value.forEach((q, i) => {
    q.question_number = i + 1;
  });
  if (currentQuestionIndex.value >= activeQuestions.value.length) {
    currentQuestionIndex.value = activeQuestions.value.length - 1;
  }
  toast.success(`Butir soal nomor ${qNum} berhasil dihapus.`);
};

const getPrintUrl = (pkgId, type, params = {}) => {
  const token = localStorage.getItem('token') || '';
  const searchParams = new URLSearchParams(params);
  if (token) searchParams.set('token', token);
  const qs = searchParams.toString();
  return `/prints/exam/${pkgId}/${type}${qs ? `?${qs}` : ''}`;
};

const previewNaskah = () => {
  if (!activePackage.value) return;
  window.open(getPrintUrl(activePackage.value.id, 'naskah', { layout: '2col' }), '_blank');
};

const previewKisiKisi = () => {
  if (!activePackage.value) return;
  window.open(getPrintUrl(activePackage.value.id, 'kisi-kisi'), '_blank');
};

const previewTelaah = () => {
  if (!activePackage.value) return;
  window.open(getPrintUrl(activePackage.value.id, 'telaah'), '_blank');
};

const previewKunci = () => {
  if (!activePackage.value) return;
  window.open(getPrintUrl(activePackage.value.id, 'kunci'), '_blank');
};

// Smart Auto-Generate Kisi-Kisi Engine (Multi-Subject, Arabic/Quran/Hadith Aware & Natural NLP)
const analyzeQuestionContent = (q, prevQ = null, subjectNameOverride = '') => {
  const rawOriginal = (q.question_text || '').trim();
  const cleanHtml = rawOriginal
    .replace(/<[^>]*>/g, ' ')
    .replace(/&nbsp;/g, ' ')
    .replace(/&quot;/g, '"')
    .replace(/&amp;/g, '&')
    .replace(/\s+/g, ' ')
    .trim();
  const lowerText = cleanHtml.toLowerCase();
  const noTashkeelText = cleanHtml.replace(/[\u064B-\u065F\u0670]/g, '').toLowerCase();
  const currentSubject = (subjectNameOverride || targetImportPackage.value?.subject?.name || activePackage.value?.subject?.name || '').trim();
  const currentSubjectLower = currentSubject.toLowerCase();

  // Helper: Format string to Title Case
  const toTitleCase = (str) => {
    if (!str) return '';
    return str
      .toLowerCase()
      .split(/\s+/)
      .map(w => w.charAt(0).toUpperCase() + w.slice(1))
      .join(' ');
  };

  // 0A. DETEKSI TEKS & TULISAN ARAB (Unicode Arabic: \u0600-\u06FF, dll)
  const arabicRegex = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;
  const hasArabic = arabicRegex.test(rawOriginal);
  let arabicSnippet = '';
  if (hasArabic) {
    const arabicClauses = cleanHtml.match(/[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF\s،؛ـ\.]+/g);
    if (arabicClauses && arabicClauses.length > 0) {
      const validArabic = arabicClauses.map(w => w.trim()).filter(w => w.length >= 3);
      if (validArabic.length > 0) {
        let firstArab = validArabic[0];
        if (firstArab.length > 55) {
          firstArab = firstArab.substring(0, 52).trim() + '...';
        }
        arabicSnippet = firstArab;
      }
    }
  }

  // 0B. DETEKSI SITASI AL-QUR'AN (Nama Surah & Nomor Ayat)
  let quranCitation = null;
  const knownSurahs = 'al-fatihah|al-baqarah|ali [\'`]?imran|an-nisa|al-ma\'?idah|al-an\'?am|al-a\'?raf|al-anfal|at-taubah|yunus|hud|yusuf|ar-ra\'?d|ibrahim|al-hijr|an-nahl|al-isra|al-kahf|al-kahfi|maryam|thaha|ta ha|al-anbiya|al-hajj|al-mu\'?minun|an-nur|al-furqan|asy-syu\'?ara|an-naml|al-qashash|al-ankabut|ar-rum|luqman|as-sajdah|al-ahzab|saba|fatir|yasin|ya sin|ash-shaffat|shad|az-zumar|ghafir|fushshilat|asy-syura|az-zukhruf|ad-dukhan|al-jatsiyah|al-ahqaf|muhammad|al-fath|al-hujurat|qaf|adz-dzariyat|ath-thur|an-najm|al-qamar|ar-rahman|al-waqi\'?ah|al-hadid|al-mujadilah|al-hasyr|al-mumtahanah|ash-shaff|al-jumu\'?ah|al-munafiqun|at-taghabun|ath-thalaq|at-tahrim|al-mulk|al-qalam|al-haqqah|al-ma\'?arij|nuh|al-jinn|al-muzzammil|al-muddatstsir|al-qiyamah|al-insan|al-mursalat|an-naba|an-nazi\'?at|abasa|\'abasa|at-takwir|al-infithar|al-muthaffifin|al-insyiqaq|al-buruj|ath-thariq|al-a\'?la|al-ghasyiyah|al-fajr|al-balad|asy-syams|al-lail|adh-dhuha|ad-dhuha|al-insyirah|asy-syarh|at-tin|al-\'?alaq|al-qadr|al-bayyinah|az-zalzalah|al-\'?adiyat|al-qari\'?ah|at-takatsur|al-\'?ashr|al-humazah|al-fil|quraisy|al-ma\'?un|al-kautsar|al-kafirun|an-nashr|al-lahab|al-ikhlas|al-falaq|an-nas';
  
  const surahSpecificMatch = cleanHtml.match(new RegExp('(?:q\\.?s\\.?|surat|surah)?\\s*(' + knownSurahs + ')(?:\\s*(?:ayat|ay\\.|:|\\[?\\d+\\]?:?)\\s*(\\d+(?:\\s*[-–]\\s*\\d+)?))?', 'i'));
  const surahGenericMatch = cleanHtml.match(/(?:q\.?s\.?|surat|surah)\s+([a-zA-Z\s'\-]{3,25})(?:(?:\s*(?:ayat|ay\.|:)\s*|\s*\[?\d+\]?\s*:\s*)(\d+(?:\s*[-–]\s*\d+)?))?/i);

  if (surahSpecificMatch && surahSpecificMatch[1]) {
    const sName = toTitleCase(surahSpecificMatch[1].trim());
    const aNum = surahSpecificMatch[2] ? surahSpecificMatch[2].trim() : '';
    quranCitation = {
      surah: sName,
      ayat: aNum,
      fullRef: aNum ? `Q.S. ${sName} ayat ${aNum}` : `Q.S. ${sName}`
    };
  } else if (surahGenericMatch && surahGenericMatch[1]) {
    const rawS = surahGenericMatch[1].trim().replace(/\s+(ayat|adalah|berikut|menjelaskan).*$/i, '');
    const aNum = surahGenericMatch[2] ? surahGenericMatch[2].trim() : '';
    if (rawS && rawS.length >= 3) {
      const sName = toTitleCase(rawS);
      quranCitation = {
        surah: sName,
        ayat: aNum,
        fullRef: aNum ? `Q.S. ${sName} ayat ${aNum}` : `Q.S. ${sName}`
      };
    }
  }

  // 0C. DETEKSI SITASI HADITS
  let hadithCitation = null;
  const hadithMatch = cleanHtml.match(/(?:h\.?r\.?|hadits\s+riwayat|riwayat\s+hadits|hadis\s+riwayat)\s+([a-zA-Z\s,dan&]{3,35})/i);
  if (hadithMatch && hadithMatch[1]) {
    const rawPerawi = hadithMatch[1].trim().replace(/\s+(tentang|adalah|yang|bahwa|mengenai).*$/i, '');
    if (rawPerawi && rawPerawi.length >= 3) {
      hadithCitation = `H.R. ${toTitleCase(rawPerawi)}`;
    }
  }

  // Helper: Heuristic extraction of key subject matter directly from sentence (Bebas CP, Murni dari Soal Guru)
  const extractHeuristicSubject = (rawText, lower) => {
    if (!rawText || rawText.length < 5) return null;

    // Pola 1: Istilah dalam tanda kutip (misal "ikhtiar", 'الصَّبْرِ', «Al-Ghaffar»)
    const quoteMatch = rawText.match(/["'«“]([^"'»”]{3,45})["'»”]/);
    if (quoteMatch && quoteMatch[1] && !quoteMatch[1].match(/^(a|b|c|d|e|benar|salah)$/i)) {
      return toTitleCase(quoteMatch[1].trim());
    }

    // Pola 2: Target spesifik (fungsi/tujuan/hikmah/manfaat/rukun/syarat/pengertian/arti/definisi/hukum/ketentuan [dari/tentang] ...)
    const specificTargetMatch = rawText.match(/(?:fungsi|tujuan|manfaat|dampak|akibat|keutamaan|hikmah|ciri-ciri|ciri|karakteristik|rukun|syarat|pengertian|arti|definisi|hukum|ketentuan|tata\s+cara|larangan|bahaya)\s+(?:positif\s+|negatif\s+)?(?:yang\s+dirasakan\s+[a-zA-Z0-9'\s]+\s+)?(?:dari\s+|tentang\s+)?(?:perilaku\s+|sikap\s+|sifat\s+)?([a-zA-Z0-9\u0600-\u06FF\s\-_',]{3,45}?)(?:\s+(?:adalah|yaitu|merupakan|dalam|pada|di|[?:.;])|$)/i);
    if (specificTargetMatch && specificTargetMatch[1]) {
      let cand = specificTargetMatch[1].trim();
      cand = cand.replace(/(?:nya|pun)$/i, '').trim();
      if (cand.length >= 3 && !cand.match(/^(berikut|yang|bawah|atas|ini|itu)$/i)) {
        return toTitleCase(cand);
      }
    }

    // Pola 3: "tentang / mengenai / berkaitan dengan ..."
    const topicPatternMatch = rawText.match(/(?:tentang|mengenai|berkaitan\s+dengan|terkait)\s+([a-zA-Z0-9\u0600-\u06FF\s\-_',]{3,45}?)(?:\s+(?:adalah|yaitu|merupakan|dalam|pada|[?:.;])|$)/i);
    if (topicPatternMatch && topicPatternMatch[1]) {
      let cand = topicPatternMatch[1].trim();
      cand = cand.replace(/(?:nya|pun)$/i, '').trim();
      if (cand.length >= 3 && !cand.match(/^(hal|materi|soal|pernyataan)$/i)) {
        return toTitleCase(cand);
      }
    }

    // Pola 4: "sikap / perilaku / sifat / perbuatan ..."
    const akhlakMatch = rawText.match(/(?:sikap|perilaku|akhlak|perbuatan|sifat)\s+([a-zA-Z0-9\u0600-\u06FF\s\-_',]{3,35}?)(?:\s+(?:adalah|yaitu|merupakan|pada|dalam|[?:.;])|$)/i);
    if (akhlakMatch && akhlakMatch[1]) {
      let cand = akhlakMatch[1].trim();
      cand = cand.replace(/(?:nya|pun)$/i, '').trim();
      if (cand.length >= 3 && !cand.match(/^(tersebut|ini|itu|yang|mereka|dia|kita)$/i)) {
        return 'Perilaku ' + toTitleCase(cand);
      }
    }

    // Pola 5: Bersihkan kata-kata klise pembuka soal ujian
    let stripped = rawText
      .replace(/^(berikut\s+ini\s+yang\s+(bukan\s+)?merupakan|berikut\s+ini\s+yang\s+(bukan\s+)?termasuk|di\s+bawah\s+ini\s+yang\s+(bukan\s+)?termasuk|manakah\s+pernyataan\s+yang\s+tepat\s+mengenai|manakah\s+yang\s+(bukan\s+)?merupakan|perhatikan\s+(beberapa\s+)?(pernyataan|kutipan|ayat|hadits|tabel|gambar|data|kasus|contoh)\s+berikut(\s+ini)?[\s:,\.\-]*|salah\s+satu\s+(contoh|ciri|karakteristik|faktor|dampak|hikmah|keutamaan|tujuan|fungsi|bentuk)\s+(dari\s+)?|sikap\s+yang\s+mencerminkan|perilaku\s+yang\s+menunjukkan)\s*/i, '')
      .trim();

    // Ambil klausa inti kalimat sebelum kata penghubung (mendukung karakter Latin dan Arab \u0600-\u06FF)
    const clauseMatch = stripped.match(/^([a-zA-Z0-9\u0600-\u06FF\s\-_',]{4,55}?)(?:\s+(?:adalah|yaitu|merupakan|dinamakan|disebut|ialah|sebagai)|[?:.;]|$)/i);
    if (clauseMatch && clauseMatch[1]) {
      let core = clauseMatch[1].replace(/^(yang|pada|dalam|tentang|dari|untuk|dengan|bahwa)\s+/i, '').trim();
      const words = core.split(/\s+/).filter(w => w.length > 2);
      if (words.length >= 1 && words.length <= 6) {
        return toTitleCase(core);
      }
    }
    return null;
  };

  // 1. Determine Topic / Material
  let topic = q.material || '';
  let detectedDomain = 'umum';

  // Deteksi Domain Mapel
  if (currentSubjectLower.includes('akidah') || currentSubjectLower.includes('aqidah')) detectedDomain = 'akidah';
  else if (currentSubjectLower.includes('akhlak')) detectedDomain = 'akhlak';
  else if (currentSubjectLower.includes('fikih') || currentSubjectLower.includes('fiqih')) detectedDomain = 'fikih';
  else if (currentSubjectLower.includes('qur') || currentSubjectLower.includes('hadits') || currentSubjectLower.includes('hadis')) detectedDomain = 'qurdis';
  else if (currentSubjectLower.includes('sejarah') || currentSubjectLower.includes('ski')) detectedDomain = 'ski';
  else if (currentSubjectLower.includes('arab')) detectedDomain = 'bahasa_arab';
  else if (currentSubjectLower.includes('indonesia') || currentSubjectLower.includes('inggris')) detectedDomain = 'bahasa';
  else if (currentSubjectLower.includes('matematika')) detectedDomain = 'matematika';
  else if (currentSubjectLower.includes('ipa') || currentSubjectLower.includes('sains')) detectedDomain = 'sains';
  else if (currentSubjectLower.includes('komputer') || currentSubjectLower.includes('informatika')) detectedDomain = 'komputer';
  else if (currentSubjectLower.includes('pkn') || currentSubjectLower.includes('pancasila')) detectedDomain = 'sosial';

  if (!topic) {
    // 1A. JIKA ADA SITASI AL-QUR'AN
    if (quranCitation) {
      const extractedSub = extractHeuristicSubject(cleanHtml, lowerText);
      if (extractedSub && !extractedSub.toLowerCase().includes(quranCitation.surah.toLowerCase())) {
        topic = `${quranCitation.fullRef} (${extractedSub})`;
      } else {
        topic = quranCitation.fullRef;
      }
      detectedDomain = 'qurdis';
    // 1B. JIKA ADA SITASI HADITS
    } else if (hadithCitation) {
      const extractedSub = extractHeuristicSubject(cleanHtml, lowerText);
      if (extractedSub && !extractedSub.toLowerCase().includes('hadits')) {
        topic = `${hadithCitation} (${extractedSub})`;
      } else {
        topic = hadithCitation;
      }
      detectedDomain = 'qurdis';
    // 1C. JIKA MAPEL BAHASA ARAB ATAU MENGANDUNG HURUF ARAB
    } else if (detectedDomain === 'bahasa_arab' || (hasArabic && (currentSubjectLower.includes('pai') || currentSubjectLower.includes('agama') || currentSubjectLower.includes('arab')))) {
      const hasArabicTopic = (re) => re.test(noTashkeelText);
      if (hasArabicTopic(/التحيات|respon\s*\/\s*jawaban|ليلتك\s*سعيدة|كيف\s*حالك|الى\s*اللقاء|نهارك\s*سعيد|مساء\s*الخير/)) {
        topic = 'Ungkapan Sapaan (At-Tahiyyat)';
      } else if (hasArabicTopic(/تصريف|tashrif|الحرف\s*المزيد|فعل/)) {
        topic = 'Tashrif dan Kaidah Fi\'il (Kata Kerja)';
      } else if (hasArabicTopic(/اسم\s*الاشارة|اسماء\s*الاشارة|ايها\s*اسم\s*الاشارة|isim\s*isyarah/)) {
        topic = 'Isim Isyarah (Kata Tunjuk)';
      } else if (hasArabicTopic(/ضمائر|ضمير|الضمير|dhamir|ضميري/)) {
        topic = 'Isim Dhamir (Kata Ganti)';
      } else if (hasArabicTopic(/ادوات\s*الاستفهام|الاستفهام|adawat\s*al-istifham|kata\s*tanya|5w\s*1h/)) {
        topic = 'Adawat al-Istifham (Kata Tanya)';
      } else if (hasArabicTopic(/مذكر|مؤنث|mudzakkar|muannats/)) {
        topic = 'Isim Mudzakkar dan Muannats';
      } else if (hasArabicTopic(/الجملة\s*الاسمية|المفعول\s*به|الجملة\s*الصحيحة|tarkib|kaidah|mubtada|khabar/)) {
        topic = 'Kaidah Bahasa Arab (Tarkib)';
      } else if (lowerText.match(/arti|makna|terjemahan|artinya/) || hasArabicTopic(/ما\s*معنى|غرفة|مرافق/)) {
        topic = arabicSnippet ? `Mufradat: ${arabicSnippet}` : 'Mufradat (Kosakata) Bahasa Arab';
      } else if (arabicSnippet) {
        topic = `Teks Arab: ${arabicSnippet}`;
      } else {
        topic = 'Ungkapan dan Kalimat Bahasa Arab';
      }
      detectedDomain = 'bahasa_arab';
    }
  }

  // --- KAMUS MATERI & ATURAN BERDASARKAN DOMAIN MAPEL ---
  const matchAkidah = () => {
    if (lowerText.match(/al-ghaffar|al ghaffar|al-ghofur|maha pengampun/)) return 'Asmaul Husna: Al-Ghaffar';
    if (lowerText.match(/al-'afuw|al afuw|al-afuww|maha pemaaf/)) return 'Asmaul Husna: Al-\'Afuw';
    if (lowerText.match(/al-basith|al basith|maha melapangkan/)) return 'Asmaul Husna: Al-Basith';
    if (lowerText.match(/an-nafi|an nafi|maha pemberi manfaat/)) return 'Asmaul Husna: An-Nafi\'';
    if (lowerText.match(/ar-ra'uf|ar rauf|ar-rauf|maha pengasih/)) return 'Asmaul Husna: Ar-Ra\'uf';
    if (lowerText.match(/al-barr|al barr|maha penderma/)) return 'Asmaul Husna: Al-Barr';
    if (lowerText.match(/al-hakim|al hakim|maha bijaksana/)) return 'Asmaul Husna: Al-Hakim';
    if (lowerText.match(/al-fattah|al fattah|maha pembuka rahmat/)) return 'Asmaul Husna: Al-Fattah';
    if (lowerText.match(/al-adl|al adl|al-'adl|maha adil/)) return 'Asmaul Husna: Al-\'Adl';
    if (lowerText.match(/al-hayyu|al-qayyum|al qayyum|al hayyu/)) return 'Asmaul Husna: Al-Hayyu dan Al-Qayyum';
    if (lowerText.match(/asmaul husna|nama-nama baik allah/)) return 'Memahami Asmaul Husna';
    if (lowerText.match(/sifat wajib|sifat mustahil|sifat jaiz|wujud|qidam|baqa|mukhalafatu|qiyamuhu|wahdaniyah|qudrat|iradat|sama'|bashar|kalam/)) return 'Sifat-Sifat Allah SWT';
    if (lowerText.match(/malaikat|jibril|mikail|israfil|izrail|munkar|nakir|raqib|atid|malik|ridwan/)) return 'Iman kepada Malaikat Allah SWT';
    if (lowerText.match(/kitab|taurat|zabur|injil|suhuf|al-qur'an/)) return 'Iman kepada Kitab-Kitab Allah SWT';
    if (lowerText.match(/ulul azmi|mukjizat|karamah|karomah|ma'unah|maunah|irhas/)) return 'Mukjizat dan Keteladanan Rasul Ulul Azmi';
    if (lowerText.match(/hari kiamat|hari akhir|kiamat sugra|kiamat kubra|yaumul ba'ats|yaumul hisab|yaumul mizan|yaumul jaza|barzakh|tanda-tanda kiamat/)) return 'Iman kepada Hari Akhir (Kiamat)';
    if (lowerText.match(/qada|qadar|takdir mubram|takdir muallaq/)) return 'Iman kepada Qada dan Qadar (Takdir)';
    if (lowerText.match(/rukun iman|rukun islam|ihsan/)) return 'Hakikat Iman, Islam, dan Ihsan';
    return null;
  };

  const matchAkhlak = () => {
    // 1. Akhlak Terpuji kepada Diri Sendiri (Inovatif, Kreatif, Kerja Keras, Produktif, Mandiri, Pantang Menyerah)
    if (lowerText.match(/inovatif|kreatif|kerja keras|produktif|mandiri|pantang menyerah|kegigihan/)) {
      if (lowerText.match(/inovatif/)) return 'Akhlak Terpuji: Perilaku Inovatif';
      if (lowerText.match(/kreatif/)) return 'Akhlak Terpuji: Perilaku Kreatif';
      if (lowerText.match(/kerja keras/)) return 'Akhlak Terpuji: Kerja Keras';
      if (lowerText.match(/produktif/)) return 'Akhlak Terpuji: Perilaku Produktif';
      if (lowerText.match(/mandiri/)) return 'Akhlak Terpuji: Sikap Mandiri';
      return 'Akhlak Terpuji (Kreatif, Inovatif, Kerja Keras, Produktif)';
    }

    // 2. Akhlak Terpuji Utama Lainnya
    if (lowerText.match(/tawakal|berserah diri kepada allah/)) return 'Sifat Tawakal (Akhlak Terpuji)';
    if (lowerText.match(/ikhtiar|berusaha sungguh-sungguh/)) return 'Sifat Ikhtiar (Akhlak Terpuji)';
    if (lowerText.match(/sabar|kesabaran/)) return 'Sifat Sabar (Akhlak Terpuji)';
    if (lowerText.match(/syukur|bersyukur|nikmat allah/)) return 'Sifat Syukur (Akhlak Terpuji)';
    if (lowerText.match(/qana'ah|qanaah|merasa cukup/)) return 'Sifat Qana\'ah (Akhlak Terpuji)';
    if (lowerText.match(/husnudzan|berprasangka baik/)) return 'Perilaku Husnudzan (Prasangka Baik)';
    if (lowerText.match(/tawadhu|rendah hati/)) return 'Sikap Tawadhu (Rendah Hati)';
    if (lowerText.match(/tasamuh|toleransi/)) return 'Sikap Tasamuh (Toleransi)';
    if (lowerText.match(/ta'awun|tolong menolong/)) return 'Sikap Ta\'awun (Tolong Menolong)';
    if (lowerText.match(/istiqamah|konsisten/)) return 'Sifat Istiqamah';
    if (lowerText.match(/jujur|kejujuran|siddiq|amanah|menepati janji/)) return 'Sifat Jujur dan Amanah';
    if (lowerText.match(/rasa malu|haya'/)) return 'Sifat Rasa Malu (Haya\') dalam Islam';
    if (lowerText.match(/pemaaf|memaafkan/)) return 'Sikap Pemaaf';

    // 3. Adab dan Hubungan Sosial
    if (lowerText.match(/birrul walidain|orang tua|berbakti kepada guru|menghormati guru/)) return 'Berbakti kepada Orang Tua dan Guru';
    if (lowerText.match(/adab bergaul|adab berteman|adab media sosial|adab berpakaian|adab makan|adab berjalan/)) return 'Adab Islam dalam Kehidupan Sehari-hari';

    // 4. Menghindari Akhlak Tercela (Mazmumah)
    if (lowerText.match(/ananiyah|egois|mementingkan diri/)) return 'Menghindari Perilaku Ananiyah (Egois)';
    if (lowerText.match(/putus asa|pesimis/)) return 'Menghindari Perilaku Putus Asa';
    if (lowerText.match(/gadab|marah|pemarah/)) return 'Menghindari Sifat Gadab (Pemarah)';
    if (lowerText.match(/tamak|serakah/)) return 'Menghindari Sifat Tamak (Serakah)';
    if (lowerText.match(/riya|pamer|sum'ah/)) return 'Menghindari Perilaku Riya\' dan Sum\'ah';
    if (lowerText.match(/nifaq|munafik|ciri-ciri orang munafik/)) return 'Menghindari Sifat Nifaq (Munafik)';
    if (lowerText.match(/hasad|dengki|iri hati/)) return 'Menghindari Perilaku Hasad (Dengki)';
    if (lowerText.match(/gibah|menggunjing/)) return 'Larangan Perilaku Gibah (Menggunjing)';
    if (lowerText.match(/fitnah|menuduh/)) return 'Bahaya Perilaku Fitnah';
    if (lowerText.match(/namimah|adu domba/)) return 'Larangan Perilaku Namimah (Adu Domba)';
    if (lowerText.match(/israf|tabdzir|boros|pemborosan/)) return 'Larangan Israf dan Tabdzir';
    if (lowerText.match(/bakhil|kikir|pelit/)) return 'Menghindari Sifat Bakhil dan Kikir';

    // 5. Keteladanan Tokoh dan Sahabat
    if (lowerText.match(/abu bakar/)) return 'Keteladanan Sahabat Abu Bakar Ash-Shiddiq';
    if (lowerText.match(/umar bin khattab/)) return 'Keteladanan Sahabat Umar bin Khattab';
    if (lowerText.match(/utsman bin affan/)) return 'Keteladanan Sahabat Utsman bin Affan';
    if (lowerText.match(/ali bin abi thalib/)) return 'Keteladanan Sahabat Ali bin Abi Thalib';
    if (lowerText.match(/bilal bin rabah/)) return 'Keteladanan Sahabat Bilal bin Rabah';
    if (lowerText.match(/luqman/)) return 'Keteladanan dan Nasihat Luqman Al-Hakim';
    if (lowerText.match(/ashabul kahfi/)) return 'Kisah Keteladanan Ashabul Kahfi';

    return null;
  };

  const matchFikih = () => {
    if (lowerText.match(/thaharah|bersuci|hadas|wudhu|tayamum|mandi wajib|najis/)) return 'Ketentuan Thaharah dan Bersuci';
    if (lowerText.match(/shalat fardhu|shalat wajib|rukun shalat|syarat shalat|batal shalat/)) return 'Ketentuan Shalat Fardhu';
    if (lowerText.match(/shalat berjamaah|makmum masbuq|imam shalat/)) return 'Ketentuan Shalat Berjamaah';
    if (lowerText.match(/shalat sunnah|tahajud|dhuha|witir|tarawih|rawatib|istikharah/)) return 'Ketentuan Shalat Sunnah';
    if (lowerText.match(/sujud sahwi|sujud tilawah|sujud syukur/)) return 'Sujud Sahwi, Tilawah, dan Syukur';
    if (lowerText.match(/shalat jum'at|khutbah jumat|shalat jumat/)) return 'Ketentuan Shalat Jum\'at';
    if (lowerText.match(/shalat jamak|shalat qashar|jamak takdim|jamak takhir/)) return 'Shalat Jamak dan Qashar';
    if (lowerText.match(/shalat jenazah|memandikan jenazah|mengafani|menguburkan/)) return 'Pengurusan dan Shalat Jenazah';
    if (lowerText.match(/zakat fitrah|zakat mal|nisab|haul|mustahiq/)) return 'Ketentuan Zakat dalam Islam';
    if (lowerText.match(/puasa ramadhan|puasa sunnah|syarat puasa|rukun puasa|kaffarah|fidyah/)) return 'Ketentuan Ibadah Puasa';
    if (lowerText.match(/haji|umrah|miqat|thawaf|tawaf|sa'i|wukuf|tahallul/)) return 'Ibadah Haji dan Umrah';
    if (lowerText.match(/makanan halal|minuman halal|makanan haram|bangkai|daging babi/)) return 'Makanan dan Minuman Halal & Haram';
    if (lowerText.match(/qurban|kurban|aqiqah|penyembelihan hewan/)) return 'Penyembelihan Hewan, Qurban, dan Aqiqah';
    if (lowerText.match(/jual beli|khiyar|riba|pinjam meminjam|sewa menyewa|ariyah|qardh|ijarah/)) return 'Ketentuan Muamalah Islam';
    return null;
  };

  const matchQurdis = () => {
    if (lowerText.match(/nun sukun|tanwin|idzhar|idgham|iqlab|ikhfa/)) return 'Hukum Tajwid: Nun Sukun dan Tanwin';
    if (lowerText.match(/mim sukun|ikhfa syafawi|idgham mimi|idzhar syafawi/)) return 'Hukum Tajwid: Mim Sukun';
    if (lowerText.match(/al-syamsiyah|al-qamariyah/)) return 'Hukum Bacaan Al-Syamsiyah dan Al-Qamariyah';
    if (lowerText.match(/qalqalah|sugra|kubra/)) return 'Hukum Bacaan Qalqalah';
    if (lowerText.match(/hukum mad|mad thabi'i|mad wajib|mad jaiz|mad aridh/)) return 'Hukum Bacaan Mad';
    if (lowerText.match(/menuntut ilmu/)) return 'Hadits tentang Kewajiban Menuntut Ilmu';
    if (lowerText.match(/silaturahmi/)) return 'Hadits tentang Menjaga Silaturahmi';
    if (lowerText.match(/menyayangi anak yatim/)) return 'Hadits tentang Menyayangi Anak Yatim';
    return null;
  };

  const matchSKI = () => {
    if (lowerText.match(/khulafaur rasyidin/)) return 'Kepemimpinan Khulafaur Rasyidin';
    if (lowerText.match(/daulah umayyah|damaskus|muawiyah/)) return 'Perkembangan Daulah Umayyah';
    if (lowerText.match(/daulah abbasiyah|baghdad|harun al-rasyid|baitul hikmah/)) return 'Perkembangan Daulah Abbasiyah';
    if (lowerText.match(/daulah ayyubiyah|shalahuddin/)) return 'Perkembangan Daulah Ayyubiyah';
    if (lowerText.match(/walisongo|sunan/)) return 'Peran Walisongo dalam Dakwah Islam';
    if (lowerText.match(/kerajaan islam|samudera pasai|demak|mataram islam|banten|ternate/)) return 'Kerajaan-Kerajaan Islam di Nusantara';
    return null;
  };

  const matchBahasaArab = () => {
    if (lowerText.match(/arti|makna|terjemahan|artinya/)) return arabicSnippet ? `Mufradat: ${arabicSnippet}` : 'Mufradat (Kosakata) Bahasa Arab';
    if (lowerText.match(/tarkib|kaidah|dhamir|fi'il|isim|mubtada|khabar|jar|huruf/)) return 'Kaidah Bahasa Arab (Tarkib)';
    if (arabicSnippet) return `Teks Arab: ${arabicSnippet}`;
    return 'Ungkapan dan Kalimat Bahasa Arab';
  };

  const matchMatematika = () => {
    if (lowerText.match(/pola bilangan|barisan aritmatika|deret/)) return 'Pola Bilangan dan Barisan';
    if (lowerText.match(/koordinat kartesius|sumbu x|sumbu y|kuadran/)) return 'Sistem Koordinat Kartesius';
    if (lowerText.match(/relasi dan fungsi|domain|kodomain|range/)) return 'Relasi dan Fungsi';
    if (lowerText.match(/persamaan garis lurus|gradien/)) return 'Persamaan Garis Lurus (Gradien)';
    if (lowerText.match(/spldv|persamaan linier dua variabel/)) return 'Sistem Persamaan Linier Dua Variabel (SPLDV)';
    if (lowerText.match(/teorema pythagoras|sisi miring|hipotenusa|tripel pythagoras/)) return 'Teorema Pythagoras';
    if (lowerText.match(/lingkaran|jari-jari|diameter|juring|tembereng|sudut pusat/)) return 'Unsur dan Perhitungan Lingkaran';
    if (lowerText.match(/bangun ruang|kubus|balok|prisma|limas|luas permukaan|volume bangun/)) return 'Bangun Ruang Sisi Datar';
    if (lowerText.match(/statistika|mean|median|modus|rata-rata|diagram/)) return 'Statistika dan Pengolahan Data';
    if (lowerText.match(/peluang|ruang sampel|titik sampel/)) return 'Teori Peluang';
    if (lowerText.match(/bilangan berpangkat|bentuk akar|eksponen/)) return 'Bilangan Berpangkat dan Bentuk Akar';
    if (lowerText.match(/persamaan kuadrat|diskriminan/)) return 'Persamaan dan Fungsi Kuadrat';
    if (lowerText.match(/transformasi geometri|translasi|refleksi|rotasi|dilatasi/)) return 'Transformasi Geometri';
    if (lowerText.match(/kesebangunan|kekongruenan|sebangun|kongruen/)) return 'Kesebangunan dan Kekongruenan';
    return null;
  };

  const matchSains = () => {
    if (lowerText.match(/fotosintesis|klorofil|reaksi terang|glukosa/)) return 'Proses Fotosintesis Tumbuhan';
    if (lowerText.match(/sistem gerak|tulang|sendi|otot|rangka/)) return 'Sistem Gerak pada Manusia';
    if (lowerText.match(/sistem pencernaan|enzim|lambung|usus halus/)) return 'Sistem Pencernaan Manusia';
    if (lowerText.match(/sistem peredaran darah|jantung|arteri|vena|sel darah/)) return 'Sistem Peredaran Darah Manusia';
    if (lowerText.match(/sistem pernapasan|alveolus|paru-paru|diafragma/)) return 'Sistem Pernapasan Manusia';
    if (lowerText.match(/sistem ekskresi|ginjal|nefron|urine|kulit/)) return 'Sistem Ekskresi Manusia';
    if (lowerText.match(/hukum newton|kelembaman|aksi reaksi|gaya gesek/)) return 'Gaya dan Hukum Gerak Newton';
    if (lowerText.match(/usaha dan pesawat sederhana|tuas|katrol|bidang miring/)) return 'Usaha dan Pesawat Sederhana';
    if (lowerText.match(/tekanan hidrostatis|hukum pascal|archimedes|terapung/)) return 'Tekanan Zat dan Penerapannya';
    if (lowerText.match(/getaran|gelombang|bunyi|frekuensi|amplitudo/)) return 'Getaran, Gelombang, dan Bunyi';
    if (lowerText.match(/cahaya|cermin|lensa|alat optik|mikroskop/)) return 'Cahaya dan Alat Optik';
    if (lowerText.match(/listrik statis|listrik dinamis|muatan|arus listrik|ohm/)) return 'Listrik Statis dan Dinamis';
    if (lowerText.match(/kemagnetan|induksi elektromagnetik|transformator/)) return 'Kemagnetan dan Induksi Elektromagnetik';
    if (lowerText.match(/tata surya|planet|rotasi|revolusi|gerhana/)) return 'Sistem Tata Surya';
    if (lowerText.match(/pewarisan sifat|gen|kromosom|monohibrid|dihibrid|mendel/)) return 'Pewarisan Sifat (Genetika)';
    if (lowerText.match(/bioteknologi|fermentasi|rekayasa genetika/)) return 'Penerapan Bioteknologi';
    return null;
  };

  const matchBahasa = () => {
    if (lowerText.match(/teks deskripsi|pancaindra/)) return 'Teks Deskripsi';
    if (lowerText.match(/cerita fantasi|alur cerita/)) return 'Teks Cerita Fantasi';
    if (lowerText.match(/teks prosedur|tahapan/)) return 'Teks Prosedur';
    if (lowerText.match(/laporan hasil observasi|lho/)) return 'Teks Laporan Hasil Observasi (LHO)';
    if (lowerText.match(/puisi|larik|bait|rima|majas/)) return 'Karya Sastra Puisi';
    if (lowerText.match(/teks berita|5w\+1h|adiksimba/)) return 'Teks Berita';
    if (lowerText.match(/iklan|slogan|poster/)) return 'Iklan, Slogan, dan Poster';
    if (lowerText.match(/teks eksposisi|tesis|argumentasi/)) return 'Teks Eksposisi';
    if (lowerText.match(/teks eksplanasi|sebab akibat/)) return 'Teks Eksplanasi';
    if (lowerText.match(/cerpen|cerita pendek|latar|tema/)) return 'Teks Cerita Pendek (Cerpen)';
    if (lowerText.match(/kalimat efektif|kata baku|ejaan|konjungsi/)) return 'Kaidah Kebahasaan dan Kalimat Efektif';
    return null;
  };

  const matchSosial = () => {
    if (lowerText.match(/pancasila|bpupki|ppki|sila ke/)) return 'Nilai-Nilai dan Sejarah Pancasila';
    if (lowerText.match(/norma kesusilaan|norma kesopanan|norma hukum|norma agama/)) return 'Norma dan Keadilan dalam Masyarakat';
    if (lowerText.match(/uud 1945|konstitusi|pembukaan uud/)) return 'Konstitusi dan UUD NRI Tahun 1945';
    if (lowerText.match(/bhinneka tunggal ika|keberagaman|sara/)) return 'Keberagaman dalam Bhinneka Tunggal Ika';
    if (lowerText.match(/demokrasi|kedaulatan rakyat|lembaga negara/)) return 'Kedaulatan dan Lembaga-Lembaga Negara';
    if (lowerText.match(/bela negara|cinta tanah air|nasionalisme/)) return 'Komitmen Bela Negara';
    return null;
  };

  const matchKomputer = () => {
    if (lowerText.match(/gui|antarmuka grafis|ikon visual/)) return 'Antarmuka Pengguna (GUI)';
    if (lowerText.match(/cli|command line|baris perintah/)) return 'Interaksi Pengguna (CLI)';
    if (lowerText.match(/vui|voice|suara|siri|alexa|google assistant/)) return 'Voice User Interface (VUI)';
    if (lowerText.match(/file explorer|folder|direktori|pengelolaan file/)) return 'Pengelolaan File dan Folder';
    if (lowerText.match(/hard disk|flash drive|flashdisk|kartu memori|media simpan/)) return 'Media Penyimpanan Elektronik';
    if (lowerText.match(/ekstensi|\.jpg|\.png|\.doc|\.docx|format file/)) return 'Format dan Ekstensi File';
    if (lowerText.match(/ctrl-c|ctrl-v|shortcut|tombol pintas/)) return 'Tombol Pintas (Shortcut)';
    if (lowerText.match(/peramban|browser|chrome|firefox|safari|edge/)) return 'Peramban Web (Web Browser)';
    if (lowerText.match(/mesin pencari|search engine|google|bing/)) return 'Mesin Pencari (Search Engine)';
    if (lowerText.match(/surel|email|gmail|inbox/)) return 'Surel (Electronic Mail)';
    if (lowerText.match(/keyboard|papan tombol/)) return 'Perangkat Keras (Keyboard)';
    // Gunakan word boundary \b agar tidak salah tangkap aroma / program / diagram
    if (lowerText.match(/\b(ram|rom|random access memory|volatile)\b/)) return 'Memori Komputer (RAM dan ROM)';
    if (lowerText.match(/cloud storage|penyimpanan awan/)) return 'Penyimpanan Awan (Cloud Storage)';
    if (lowerText.match(/mouse|tetikus|cpu|monitor|printer|hardware/)) return 'Perangkat Keras Komputer';
    if (lowerText.match(/software|perangkat lunak/)) return 'Perangkat Lunak Komputer';
    return null;
  };

  // --- DISPATCHER MATERI DENGAN ISOLASI MAPEL AMAN & PRIORITAS TINGGI ---
  if (!topic) {
    const isPAISubject = ['akidah', 'akhlak', 'fikih', 'qurdis', 'ski', 'bahasa_arab'].includes(detectedDomain) ||
      currentSubjectLower.includes('akidah') ||
      currentSubjectLower.includes('aqidah') ||
      currentSubjectLower.includes('akhlak') ||
      currentSubjectLower.includes('fikih') ||
      currentSubjectLower.includes('fiqih') ||
      currentSubjectLower.includes('qur') ||
      currentSubjectLower.includes('hadits') ||
      currentSubjectLower.includes('hadis') ||
      currentSubjectLower.includes('sejarah') ||
      currentSubjectLower.includes('ski') ||
      currentSubjectLower.includes('arab') ||
      currentSubjectLower.includes('pai') ||
      currentSubjectLower.includes('agama');

    if (isPAISubject) {
      // Prioritas 1: Sesuai Sub-Mapel PAI yang sedang aktif
      if (detectedDomain === 'akidah' || detectedDomain === 'akhlak' || currentSubjectLower.includes('akidah') || currentSubjectLower.includes('akhlak')) {
        topic = matchAkhlak() || matchAkidah();
      } else if (detectedDomain === 'fikih' || currentSubjectLower.includes('fikih') || currentSubjectLower.includes('fiqih')) {
        topic = matchFikih();
      } else if (detectedDomain === 'qurdis' || currentSubjectLower.includes('qur') || currentSubjectLower.includes('hadits')) {
        topic = matchQurdis();
      } else if (detectedDomain === 'ski' || currentSubjectLower.includes('ski') || currentSubjectLower.includes('sejarah')) {
        topic = matchSKI();
      } else if (detectedDomain === 'bahasa_arab' || currentSubjectLower.includes('arab')) {
        topic = matchBahasaArab();
      }

      // Prioritas 2: Rumpun PAI secara menyeluruh jika belum cocok di sub-mapel
      if (!topic) {
        topic = matchAkhlak() || matchAkidah() || matchFikih() || matchQurdis() || matchSKI() || matchBahasaArab();
      }

      // Pastikan domain tetap di rumpun PAI
      if (topic) {
        if (!['akidah', 'akhlak', 'fikih', 'qurdis', 'ski', 'bahasa_arab'].includes(detectedDomain)) {
          detectedDomain = 'akhlak';
        }
      }
    } else if (detectedDomain === 'komputer') {
      topic = matchKomputer();
    } else if (detectedDomain === 'matematika') {
      topic = matchMatematika();
    } else if (detectedDomain === 'sains') {
      topic = matchSains();
    } else if (detectedDomain === 'sosial') {
      topic = matchSosial();
    } else if (detectedDomain === 'bahasa') {
      topic = matchBahasa();
    } else {
      // Untuk mapel umum / tidak terklasifikasi, coba deteksi semua domain
      topic = matchKomputer() || matchMatematika() || matchSains() || matchSosial() || matchBahasa() || matchAkhlak() || matchAkidah() || matchFikih() || matchQurdis() || matchSKI();
    }

    // Heuristik Cerdas: Ekstraksi langsung dari kalimat soal jika belum menemukan topik spesifik
    if (!topic) {
      const extracted = extractHeuristicSubject(cleanHtml, lowerText);
      if (extracted) {
        topic = extracted;
      } else if (prevQ && prevQ.material) {
        topic = prevQ.material;
      } else if (currentSubject) {
        topic = 'Materi ' + currentSubject;
      } else {
        topic = 'Materi Pokok';
      }
    }
  }

  // 2. Determine Indikator Soal Kontekstual
  let indicator = q.indicator || '';
  if (!indicator) {
    const qType = q.question_type || 'pg';

    // 2A. JIKA SOAL MENAMPILKAN SITASI QURAN / HADITS / ARAB
    if (quranCitation) {
      let stimulus = 'Disajikan kutipan ' + quranCitation.fullRef;
      if (arabicSnippet) stimulus += ` (${arabicSnippet})`;

      if (lowerText.match(/kandungan|pesan|makna|isi|maksud|tentang/)) {
        indicator = `${stimulus}, peserta didik dapat menganalisis dan menentukan isi kandungannya dengan tepat.`;
      } else if (lowerText.match(/arti|terjemah|makna kata|lafal/)) {
        indicator = `${stimulus}, peserta didik dapat menentukan arti/terjemahan dari lafal yang dimaksud dengan tepat.`;
      } else if (lowerText.match(/tajwid|hukum bacaan|idzhar|ikhfa|mad|idgham/)) {
        indicator = `${stimulus}, peserta didik dapat mengidentifikasi hukum bacaan tajwid yang terdapat di dalamnya dengan benar.`;
      } else if (lowerText.match(/lanjutan|sambungan|melengkapi/)) {
        indicator = `${stimulus}, peserta didik dapat melengkapi potongan lafal ayat tersebut secara tepat.`;
      } else if (lowerText.match(/contoh|perilaku|penerapan|kehidupan/)) {
        indicator = `${stimulus}, peserta didik dapat menentukan contoh perilaku yang mencerminkan pengamalan ayat tersebut dalam kehidupan sehari-hari secara tepat.`;
      } else {
        indicator = `${stimulus}, peserta didik dapat menentukan jawaban yang tepat berkaitan dengan materi yang diujikan.`;
      }
    } else if (hadithCitation) {
      let stimulus = 'Disajikan hadits ' + hadithCitation;
      if (arabicSnippet) stimulus += ` (${arabicSnippet})`;
      indicator = `${stimulus}, peserta didik dapat menganalisis dan menentukan kandungan atau hikmah yang tersirat dengan tepat.`;
    } else if (detectedDomain === 'bahasa_arab' || hasArabic) {
      const qTypeAr = q.question_type || 'pg';
      let stimulus = 'Disajikan teks atau kalimat berbahasa Arab' + (arabicSnippet ? ` (${arabicSnippet})` : '');
      if (noTashkeelText.match(/التحيات|respon\s*\/\s*jawaban|ليلتك\s*سعيدة|كيف\s*حالك|الى\s*اللقاء|نهارك\s*سعيد|مساء\s*الخير/)) {
        indicator = `${stimulus}, peserta didik dapat menentukan ungkapan sapaan atau respons (at-tahiyyat) yang sesuai dengan tepat.`;
      } else if (noTashkeelText.match(/تصريف|tashrif/)) {
        indicator = `Terkait materi ${topic}, peserta didik dapat menuliskan pola tashrif kata kerja bahasa Arab secara lengkap dan benar.`;
      } else if (qTypeAr === 'essay' || lowerText.match(/jelaskan\s+definisi|sebutkan.*contoh|perbedaan/)) {
        indicator = `Disajikan pertanyaan mengenai ${topic}, peserta didik dapat menjelaskan kaidah beserta contoh penerapannya dalam bahasa Arab dengan tepat.`;
      } else if (lowerText.match(/arti|terjemah|makna/) || noTashkeelText.match(/ما\s*معنى/)) {
        indicator = `${stimulus}, peserta didik dapat menentukan arti atau terjemahan kosakata (mufradat) dengan tepat.`;
      } else if (noTashkeelText.match(/تعيين|اسم\s*الاشارة|ضمير|ضمائر|الجملة\s*الاسمية|الجملة\s*الصحيحة|المفعول\s*به|مزيد|مذكر|مؤنث|tarkib|kaidah|dhamir|fi'il|isim/)) {
        indicator = `${stimulus}, peserta didik dapat menganalisis dan menentukan unsur tata bahasa (tarkib) yang benar.`;
      } else {
        indicator = `${stimulus}, peserta didik dapat melengkapi atau menentukan jawaban yang tepat sesuai konteks kalimat bahasa Arab.`;
      }
    } else {
      // Tentukan frasa pembuka stimulus yang tepat
      let stimulus = 'Disajikan pertanyaan';
      if (lowerText.match(/tabel|data berikut/)) stimulus = 'Disajikan tabel data';
      else if (lowerText.match(/gambar|foto|diagram/)) stimulus = 'Disajikan gambar ilustrasi';
      else if (lowerText.match(/contoh|perilaku|sikap|kasus|cerita|kisah/)) stimulus = 'Disajikan ilustrasi kasus atau perilaku';
      else if (lowerText.match(/pernyataan/)) stimulus = 'Disajikan beberapa pernyataan';

      if (qType === 'pg') {
        if (lowerText.match(/pengertian|definisi|arti|makna|istilah|disebut|dinamakan/)) {
          indicator = `${stimulus} terkait ${topic}, peserta didik dapat mengidentifikasi pengertian atau maknanya secara tepat.`;
        } else if (lowerText.match(/contoh|perilaku|penerapan|tindakan|cerminan|kehidupan/)) {
          indicator = `${stimulus}, peserta didik dapat menentukan contoh penerapan dari ${topic} dalam kehidupan nyata dengan tepat.`;
        } else if (lowerText.match(/ciri|karakteristik|tanda|sifat/)) {
          indicator = `${stimulus}, peserta didik dapat mengidentifikasi ciri-ciri atau tanda dari ${topic} dengan benar.`;
        } else if (lowerText.match(/hikmah|manfaat|keutamaan|tujuan|fungsi/)) {
          indicator = `${stimulus}, peserta didik dapat menjelaskan hikmah atau fungsi terkait ${topic} secara tepat.`;
        } else if (lowerText.match(/dampak|akibat|bahaya|larangan|tercela/)) {
          indicator = `${stimulus}, peserta didik dapat menganalisis dampak negatif atau larangan terkait ${topic} dengan benar.`;
        } else if (lowerText.match(/dalil|ayat|hadits|surat|riwayat/)) {
          indicator = `${stimulus}, peserta didik dapat menentukan kandungan dalil yang berkaitan dengan ${topic} secara tepat.`;
        } else if (lowerText.match(/hitung|hasil|kalkulasi|nilai|luas|volume|besar/)) {
          indicator = `${stimulus}, peserta didik dapat menghitung dan menentukan hasil akhir dari ${topic} dengan tepat.`;
        } else if (lowerText.match(/langkah|cara|prosedur|tahapan|urutan|syarat|rukun/)) {
          indicator = `${stimulus}, peserta didik dapat menentukan urutan tata cara/prosedur terkait ${topic} dengan benar.`;
        } else if (lowerText.match(/mengapa|alasan|keunggulan|faktor|penyebab|akibat/)) {
          indicator = `${stimulus} mengenai ${topic}, peserta didik dapat menganalisis alasan atau faktor penyebabnya dengan tepat.`;
        } else {
          indicator = `${stimulus} mengenai ${topic}, peserta didik dapat menentukan jawaban yang tepat.`;
        }
      } else if (qType === 'pg_complex') {
        indicator = `${stimulus} terkait ${topic}, peserta didik dapat menganalisis dan memilih beberapa pernyataan yang benar.`;
      } else if (qType === 'true_false') {
        indicator = `${stimulus} mengenai ${topic}, peserta didik dapat memvalidasi kebenaran pernyataan tersebut secara tepat.`;
      } else if (qType === 'matching') {
        indicator = `${stimulus} terkait ${topic}, peserta didik dapat menjodohkan konsep atau istilah dengan pasangannya yang sesuai.`;
      } else if (qType === 'short_answer') {
        indicator = `${stimulus} terkait ${topic}, peserta didik dapat menuliskan jawaban yang tepat secara ringkas.`;
      } else if (qType === 'essay') {
        indicator = `${stimulus} konseptual terkait ${topic}, peserta didik dapat menjelaskan, menganalisis, dan memberikan contoh penerapannya secara mendalam.`;
      }
    }
  }

  // 3. Determine Tujuan Pembelajaran (TP) / CP
  let tp = q.basic_competency || '';
  if (!tp) {
    if (prevQ && prevQ.basic_competency && prevQ.material === topic) {
      tp = prevQ.basic_competency;
    } else {
      if (detectedDomain === 'qurdis') {
        tp = `Peserta didik mampu membaca, memahami, dan menganalisis kandungan dalil ${topic} serta mengamalkannya dalam kehidupan beriman.`;
      } else if (detectedDomain === 'akidah') {
        tp = `Peserta didik mampu memahami, meyakini, dan meneladani nilai-nilai ${topic} dalam kehidupan sehari-hari.`;
      } else if (detectedDomain === 'akhlak') {
        tp = `Peserta didik mampu menganalisis, membiasakan, dan menerapkan perilaku terpuji terkait ${topic} dalam kehidupan sehari-hari.`;
      } else if (detectedDomain === 'fikih') {
        tp = `Peserta didik mampu memahami ketentuan hukum syariat dan mempraktikkan tata cara ibadah ${topic} secara benar.`;
      } else if (detectedDomain === 'ski') {
        tp = `Peserta didik mampu menganalisis peristiwa sejarah Islam dan meneladani nilai-nilai perjuangan ${topic}.`;
      } else if (detectedDomain === 'bahasa_arab') {
        tp = `Peserta didik mampu memahami kosakata (mufradat), kaidah struktur teks (tarkib), dan ungkapan komunikatif terkait ${topic}.`;
      } else if (detectedDomain === 'matematika' || detectedDomain === 'sains') {
        tp = `Peserta didik mampu memahami konsep, prinsip, dan menyelesaikan permasalahan kontekstual terkait ${topic}.`;
      } else if (detectedDomain === 'bahasa') {
        tp = `Peserta didik mampu menganalisis struktur, kaidah kebahasaan, dan menyajikan gagasan mengenai ${topic}.`;
      } else {
        tp = `Peserta didik mampu memahami dan menganalisis konsep ${topic} beserta penerapannya.`;
      }
    }
  }

  // 4. Determine Level Kognitif Cerdas
  let cognitive = 'L1';
  const qType = q.question_type || 'pg';

  if (
    qType === 'pg_complex' ||
    lowerText.match(/mengapa|analisis|evaluasi|simpulkan|faktor|kendala|dampak|solusi|perbedaan|membandingkan|kombinasi|strategi|merancang|buatlah|penyebab|akibat/i) ||
    noTashkeelText.match(/الجملة\s*الصحيحة|تصريف|tashrif|الحرف\s*المزيد|تعريف|لماذا/)
  ) {
    cognitive = 'L3';
  } else if (
    qType === 'matching' ||
    qType === 'true_false' ||
    qType === 'essay' ||
    lowerText.match(/langkah|cara|prosedur|fungsi|kegunaan|bagaimana|hitung|mengurutkan|terapkan|gunakan|tentukan|hasil dari|pasangkan|manfaat|contoh|perilaku|cerminan|merupakan bentuk|jelaskan/i) ||
    noTashkeelText.match(/ايها\s*اسم\s*الاشارة|المفعول\s*به|respon\s*\/\s*jawaban/)
  ) {
    cognitive = 'L2';
  } else {
    cognitive = 'L1';
  }

  // 5. Determine Tingkat Kesukaran (selaras dengan level kognitif)
  let diff = 'mudah';
  if (cognitive === 'L3') {
    diff = 'sukar';
  } else if (cognitive === 'L2') {
    diff = 'sedang';
  } else {
    diff = 'mudah';
  }

  return {
    material: topic,
    indicator: indicator,
    basic_competency: tp,
    cognitive_level: cognitive,
    difficulty_level: diff,
  };
};

const autoGenerateSingleKisiKisi = (index) => {
  const q = activeQuestions.value[index];
  if (!q) return;
  const prevQ = index > 0 ? activeQuestions.value[index - 1] : null;
  const res = analyzeQuestionContent(q, prevQ);

  q.material = res.material;
  q.indicator = res.indicator;
  q.basic_competency = res.basic_competency;
  q.cognitive_level = res.cognitive_level;
  q.difficulty_level = res.difficulty_level;
  toast.success(`Kisi-kisi soal No. ${q.question_number} berhasil dirumuskan!`);
};

const resetSingleKisiKisi = (index) => {
  const q = activeQuestions.value[index];
  if (!q) return;
  q.basic_competency = '';
  q.material = '';
  q.indicator = '';
  q.cognitive_level = 'L1';
  q.difficulty_level = 'mudah';
  toast.info(`Isian kisi-kisi soal No. ${q.question_number} dikosongkan.`);
};

const autoGenerateAllKisiKisi = async () => {
  if (!activeQuestions.value || activeQuestions.value.length === 0) return;

  const countEmpty = activeQuestions.value.filter(q => !q.indicator || !q.material || !q.basic_competency).length;
  const confirmMsg = countEmpty > 0
    ? `Generate kisi-kisi otomatis untuk ${countEmpty} butir soal yang kisi-kisinya belum lengkap? Level kognitif dan tingkat kesukaran akan dianalisis otomatis sesuai isi soal.`
    : `Semua butir soal sudah memiliki kisi-kisi. Apakah Anda ingin meng-generate ulang kisi-kisi, level kognitif, dan tingkat kesukaran untuk seluruh ${activeQuestions.value.length} butir soal?`;

  const isConfirmed = await confirm({
    title: 'Auto-Generate Kisi-Kisi',
    message: confirmMsg,
    type: 'info',
    confirmText: 'Ya, Generate Kisi-Kisi',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  let generated = 0;
  for (let i = 0; i < activeQuestions.value.length; i++) {
    const q = activeQuestions.value[i];
    const prevQ = i > 0 ? activeQuestions.value[i - 1] : null;
    const res = analyzeQuestionContent(q, prevQ);

    if (!q.material || countEmpty === 0) q.material = res.material;
    if (!q.indicator || countEmpty === 0) q.indicator = res.indicator;
    if (!q.basic_competency || countEmpty === 0) q.basic_competency = res.basic_competency;
    q.cognitive_level = res.cognitive_level;
    q.difficulty_level = res.difficulty_level;
    generated++;
  }

  toast.success(`Alhamdulillah! Kisi-kisi untuk ${generated} butir soal berhasil diisi otomatis. Jangan lupa klik tombol "Simpan Semua".`);
};

const resetAllKisiKisi = async () => {
  if (!activeQuestions.value || activeQuestions.value.length === 0) return;
  const isConfirmed = await confirm({
    title: 'Kosongkan Seluruh Kisi-Kisi',
    message: `Apakah Anda yakin ingin mengosongkan seluruh isian kisi-kisi (TP, Materi, dan Indikator) untuk seluruh ${activeQuestions.value.length} butir soal?`,
    type: 'warning',
    confirmText: 'Ya, Kosongkan',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  activeQuestions.value.forEach(q => {
    q.basic_competency = '';
    q.material = '';
    q.indicator = '';
    q.cognitive_level = 'L1';
    q.difficulty_level = 'mudah';
  });
  toast.info('Seluruh isian kisi-kisi berhasil dikosongkan. Klik "Simpan Semua" jika ingin menyimpan perubahan ini secara permanen.');
};

const copyKisiFromPrev = (index) => {
  if (index <= 0) return;
  const curQ = activeQuestions.value[index];
  const prevQ = activeQuestions.value[index - 1];
  if (!curQ || !prevQ) return;

  curQ.basic_competency = prevQ.basic_competency || curQ.basic_competency;
  curQ.material = prevQ.material || curQ.material;
  if (prevQ.cognitive_level) curQ.cognitive_level = prevQ.cognitive_level;
  if (prevQ.difficulty_level) curQ.difficulty_level = prevQ.difficulty_level;
};

const onCognitiveLevelChange = (idx) => {
  const q = activeQuestions.value[idx];
  if (!q) return;
  if (q.cognitive_level === 'L3') q.difficulty_level = 'sukar';
  else if (q.cognitive_level === 'L2') q.difficulty_level = 'sedang';
  else if (q.cognitive_level === 'L1') q.difficulty_level = 'mudah';
};

const onDifficultyChange = (idx, val) => {
  const q = activeQuestions.value[idx];
  if (!q) return;
  q.difficulty_level = val;
  if (val === 'sukar' && q.cognitive_level !== 'L3') q.cognitive_level = 'L3';
  else if (val === 'sedang' && q.cognitive_level !== 'L2') q.cognitive_level = 'L2';
  else if (val === 'mudah' && q.cognitive_level !== 'L1') q.cognitive_level = 'L1';
};

const getPackageQuestionStats = (pkg) => {
  if (!pkg) return [];
  const stats = [
    { key: 'total', label: 'Total Soal', count: Number(pkg.questions_count) || 0, color: 'text-slate-800' },
  ];

  if (Number(pkg.pg_count) > 0) {
    stats.push({ key: 'pg', label: 'Pilihan Ganda', count: Number(pkg.pg_count), color: 'text-emerald-600' });
  }
  if (Number(pkg.pg_complex_count) > 0) {
    stats.push({ key: 'pg_complex', label: 'PG Kompleks', count: Number(pkg.pg_complex_count), color: 'text-indigo-600' });
  }
  if (Number(pkg.true_false_count) > 0) {
    stats.push({ key: 'true_false', label: 'Benar/Salah', count: Number(pkg.true_false_count), color: 'text-teal-600' });
  }
  if (Number(pkg.matching_count) > 0) {
    stats.push({ key: 'matching', label: 'Menjodohkan', count: Number(pkg.matching_count), color: 'text-purple-600' });
  }
  if (Number(pkg.short_answer_count) > 0) {
    stats.push({ key: 'short_answer', label: 'Isian Singkat', count: Number(pkg.short_answer_count), color: 'text-amber-600' });
  }
  if (Number(pkg.essay_count) > 0) {
    stats.push({ key: 'essay', label: 'Uraian/Essay', count: Number(pkg.essay_count), color: 'text-blue-600' });
  }

  // Safety net: check if there are unaccounted questions with unstandardized types
  const totalCount = Number(pkg.questions_count) || 0;
  const accounted = (Number(pkg.pg_count) || 0) +
    (Number(pkg.pg_complex_count) || 0) +
    (Number(pkg.true_false_count) || 0) +
    (Number(pkg.matching_count) || 0) +
    (Number(pkg.short_answer_count) || 0) +
    (Number(pkg.essay_count) || 0);

  const diff = totalCount - accounted;
  if (diff > 0 && stats.length > 1) {
    stats.push({ key: 'other', label: 'Lainnya', count: diff, color: 'text-slate-600' });
  }

  return stats;
};

// Methods
const fetchOptions = async () => {
  try {
    const res = await api.get('/teacher/exam-bank/options');
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      Object.assign(options, d.data || d);
      if (options.active_year && !filters.academic_year_id) {
        filters.academic_year_id = options.active_year.id;
      }
    }
  } catch (err) {
    console.error('Error fetching options:', err);
  }
};

const fetchPackages = async () => {
  loading.value = true;
  try {
    const res = await api.get('/teacher/exam-bank', filters);
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      packages.value = d.data?.data || d.data || [];
    }
  } catch (err) {
    console.error('Error fetching packages:', err);
  } finally {
    loading.value = false;
  }
};

const openCreateModal = () => {
  createForm.title = '';
  createForm.subject_id = options.subjects[0]?.id || '';
  createForm.target_selection = globalTargetOptions.value[0]?.key || (options.classes[0]?.id ? 'class_' + options.classes[0].id : '');
  createForm.class_room_id = options.classes[0]?.id || '';
  createForm.target_grade = null;
  createForm.exam_type = getDefaultUnlockedExamType();
  createForm.semester = 'ganjil';
  createForm.execution_month = getCurrentMonthName();
  createForm.execution_year = getCurrentYear();
  createForm.composition_preset = 'standard_mts_45';
  createForm.custom_counts = {
    pg: 20,
    pg_complex: 10,
    true_false: 5,
    matching: 5,
    short_answer: 0,
    essay: 5
  };
  createForm.custom_points = {
    pg: 1,
    pg_complex: 3,
    true_false: 2,
    matching: 3,
    short_answer: 2,
    essay: 5
  };
  createForm.total_questions = 45;
  createForm.kkm = 75;
  createForm.academic_phase = 'Fase D';
  createForm.pg_weight = 75;
  createForm.essay_weight = 25;
  resetCustomQuestionTypeOrder();
  syncCreateCorrectionClasses();
  showCreateModal.value = true;
};

const openCreateModalWithExamType = (typeKey) => {
  if (isExamTypeLocked(typeKey)) {
    toast.warning(`Jenis ujian ${formatExamTypeShort(typeKey)} sedang dikunci oleh Kurikulum.`);
    return;
  }
  openCreateModal();
  if (['sts', 'sas', 'uh', 'pat', 'am', 'quiz'].includes(typeKey)) {
    createForm.exam_type = typeKey;
  }
};

// Edit Package Modal
const showEditModal = ref(false);
const editingPackageId = ref(null);
const editForm = reactive({
  title: '',
  subject_id: '',
  class_room_id: '',
  target_selection: '',
  target_grade: null,
  academic_year_id: '',
  exam_type: 'sts',
  semester: 'ganjil',
  execution_month: getCurrentMonthName(),
  execution_year: getCurrentYear(),
  total_questions: 20,
  kkm: 75,
  academic_phase: 'Fase D',
  pg_weight: 70,
  essay_weight: 30
});

const openEditModal = (pkg) => {
  editingPackageId.value = pkg.id;
  editForm.title = pkg.title || '';
  editForm.subject_id = pkg.subject_id || '';
  editForm.class_room_id = pkg.class_room_id || '';
  editForm.target_grade = pkg.target_grade || null;
  if (pkg.target_grade) {
    editForm.target_selection = 'global_' + pkg.target_grade;
  } else if (pkg.class_room_id) {
    editForm.target_selection = 'class_' + pkg.class_room_id;
  } else {
    editForm.target_selection = globalTargetOptions.value[0]?.key || '';
  }
  editForm.academic_year_id = pkg.academic_year_id || '';
  editForm.exam_type = pkg.exam_type || 'sts';
  editForm.semester = pkg.semester || 'ganjil';

  let execMonth = getCurrentMonthName();
  let execYear = getCurrentYear();
  if (pkg.execution_date) {
    const parts = pkg.execution_date.trim().split(/\s+/);
    if (parts.length >= 2) {
      execMonth = parts.slice(0, parts.length - 1).join(' ');
      execYear = parseInt(parts[parts.length - 1]) || getCurrentYear();
    } else if (parts.length === 1) {
      execMonth = parts[0];
    }
  }
  editForm.execution_month = execMonth;
  editForm.execution_year = execYear;

  editForm.total_questions = pkg.total_questions || 20;
  editForm.kkm = pkg.kkm || 75;
  editForm.academic_phase = pkg.academic_phase || 'Fase D';
  editForm.pg_weight = pkg.pg_weight ?? 70;
  editForm.essay_weight = pkg.essay_weight ?? 30;
  showEditModal.value = true;
};

const updatePackageInfo = async () => {
  if (!editingPackageId.value) return;
  submitting.value = true;
  try {
    const chosenOpt = allTargetOptions.value.find(o => o.key === editForm.target_selection);
    const resolvedClassId = chosenOpt ? chosenOpt.class_room_id : editForm.class_room_id;
    const resolvedTargetGrade = chosenOpt ? chosenOpt.target_grade : null;

    const payload = {
      ...editForm,
      class_room_id: resolvedClassId,
      target_grade: resolvedTargetGrade,
      execution_date: editForm.execution_month && editForm.execution_year
        ? `${editForm.execution_month} ${editForm.execution_year}`
        : null
    };
    const res = await api.put(`/teacher/exam-bank/${editingPackageId.value}`, payload);
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      showEditModal.value = false;
      await fetchPackages();
      toast.success('Informasi paket soal berhasil diperbarui!');
    }
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Gagal memperbarui paket soal.');
  } finally {
    submitting.value = false;
  }
};

const createPackage = async () => {
  if (isCreateGlobalSelected.value && createForm.correction_mode === 'split_selected' && (!createForm.correction_class_ids || createForm.correction_class_ids.length === 0)) {
    toast.error('Pilih minimal satu rombel kelas tujuan koreksi, atau pilih mode lain.');
    return;
  }
  submitting.value = true;
  try {
    const chosenOpt = allTargetOptions.value.find(o => o.key === createForm.target_selection);
    const resolvedClassId = chosenOpt ? chosenOpt.class_room_id : createForm.class_room_id;
    const resolvedTargetGrade = chosenOpt ? chosenOpt.target_grade : null;

    const payload = {
      ...createForm,
      custom_order: customQuestionTypes.value.map(qt => qt.key),
      class_room_id: resolvedClassId,
      target_grade: resolvedTargetGrade,
      execution_date: createForm.execution_month && createForm.execution_year
        ? `${createForm.execution_month} ${createForm.execution_year}`
        : null
    };
    const res = await api.post('/teacher/exam-bank', payload);
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      showCreateModal.value = false;
      await fetchPackages();
      const newId = d.data?.id || d.id;
      toast.success('Paket soal baru berhasil dibuat!');
      if (newId) openEditor(newId);
    }
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Gagal membuat paket soal.');
  } finally {
    submitting.value = false;
  }
};

const openEditor = async (packageId) => {
  try {
    const res = await api.get(`/teacher/exam-bank/${packageId}`);
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      activePackage.value = d.data || d;
      activeQuestions.value = activePackage.value.questions || [];
      // Clean up legacy questions where E is empty and not used as answer only once upon initial load
      activeQuestions.value.forEach(q => {
        if (!q.image_position) {
          q.image_position = 'below';
        }
        if (q.image_height === undefined) {
          q.image_height = null;
        }
        if (q.options && typeof q.options === 'object' && !Array.isArray(q.options)) {
          if (q.options.E !== undefined && q.options.E === '' && (!q.correct_answer || !q.correct_answer.includes('E'))) {
            delete q.options.E;
          }
        }
      });
      currentQuestionIndex.value = 0;
    }
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Gagal memuat butir soal.');
  }
};

const closeEditor = () => {
  activePackage.value = null;
  activeQuestions.value = [];
  fetchPackages();
};

const ALL_OPTION_LETTERS = ['A', 'B', 'C', 'D', 'E'];

const ensureOptions = (q) => {
  if (!q.options || typeof q.options !== 'object' || Array.isArray(q.options) || q.options.mode !== undefined) {
    q.options = { A: '', B: '', C: '', D: '' };
  }
  return q.options;
};

const getOptionKeys = (q) => {
  const opts = ensureOptions(q);
  const keys = Object.keys(opts)
    .filter(k => ALL_OPTION_LETTERS.includes(k))
    .sort();
  if (keys.length === 0) {
    ['A', 'B', 'C', 'D'].forEach(k => { opts[k] = ''; });
    return ['A', 'B', 'C', 'D'];
  }
  return keys;
};

const getOptionRangeLabel = (q) => {
  const keys = getOptionKeys(q);
  if (keys.length === 0) return 'A - D';
  return `${keys[0]} - ${keys[keys.length - 1]}`;
};

const canAddOption = (q) => {
  const keys = getOptionKeys(q);
  return keys.length < ALL_OPTION_LETTERS.length;
};

const canRemoveOption = (q, opt) => {
  const keys = getOptionKeys(q);
  // Keep minimum 2 options (A, B) and only allow removing the last option in sequence (e.g. remove E, or remove D)
  return keys.length > 2 && opt === keys[keys.length - 1];
};

const addOption = (q) => {
  const opts = ensureOptions(q);
  const keys = getOptionKeys(q);
  const nextLetter = ALL_OPTION_LETTERS.find(l => !keys.includes(l));
  if (nextLetter) {
    q.options = { ...opts, [nextLetter]: '' };
  }
};

const removeOption = (q, opt) => {
  const opts = ensureOptions(q);
  const keys = getOptionKeys(q);
  if (keys.length <= 2) {
    toast.warning('Pilihan jawaban minimal harus memiliki 2 opsi!');
    return;
  }
  
  delete opts[opt];
  q.options = { ...opts };
  
  // Clean up correct_answer if this option was selected
  if (q.question_type === 'pg' && q.correct_answer === opt) {
    q.correct_answer = '';
  } else if (q.question_type === 'pg_complex' && q.correct_answer) {
    let currentKeys = q.correct_answer.split(',').map(k => k.trim()).filter(k => k !== opt && k !== '');
    q.correct_answer = currentKeys.join(',');
  }
};

// --- Word Paste & Option Prefix Sanitizers ---
const OPTION_PREFIX_RE = /^(?:\([a-eA-E]\)\s+|[a-eA-E][\.\:\)]\s+|[a-eA-E]\s+-\s+|\d+\.\s+)(?=\S)/;

const cleanOptionPrefix = (str) => {
  if (!str || typeof str !== 'string') return '';
  // Strip only genuine option/list prefixes (e.g. "a. ", "B) ", "(c) ", "1. ") when content follows; preserve "(1)", "(2)", "(1) dan (2)", etc.
  return str.replace(OPTION_PREFIX_RE, '').trim();
};

const handleOptionPaste = (e, q, currentOpt) => {
  const clipboardData = e.clipboardData || window.clipboardData;
  if (!clipboardData) return;
  const text = clipboardData.getData('text/plain') || '';
  if (!text) return;

  const lines = text.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
  const opts = ensureOptions(q);

  if (lines.length > 1) {
    // Multi-line paste from Word: automatically distribute across options (A, B, C, D, E)
    e.preventDefault();
    const letters = ['A', 'B', 'C', 'D', 'E'];
    const startIndex = letters.indexOf(currentOpt);
    if (startIndex !== -1) {
      lines.forEach((line, idx) => {
        const targetLetter = letters[startIndex + idx];
        if (targetLetter) {
          opts[targetLetter] = cleanOptionPrefix(line);
        }
      });
    }
  } else {
    // Single line paste: if it has an option prefix, strip it automatically!
    if (OPTION_PREFIX_RE.test(text.trim())) {
      e.preventDefault();
      opts[currentOpt] = cleanOptionPrefix(text.trim());
    }
  }
};

const handleGenericTextPaste = (e, obj, field) => {
  const clipboardData = e.clipboardData || window.clipboardData;
  if (!clipboardData) return;
  const text = clipboardData.getData('text/plain') || '';
  if (!text) return;

  if (OPTION_PREFIX_RE.test(text.trim())) {
    e.preventDefault();
    obj[field] = cleanOptionPrefix(text.trim());
  }
};

const sanitizeAllQuestionsBeforeSave = () => {
  if (!Array.isArray(activeQuestions.value)) return;
  activeQuestions.value.forEach(q => {
    // 1. Sanitize question_text
    if (q.question_text && typeof q.question_text === 'string') {
      q.question_text = q.question_text
        .replace(/text-indent\s*:\s*-[^;"]+;?/gi, 'text-indent: 0;')
        .replace(/margin-left\s*:\s*-[^;"]+;?/gi, 'margin-left: 0;');
    }
    // 2. Sanitize options for pg & pg_complex
    if (q.options && typeof q.options === 'object' && !Array.isArray(q.options) && ['pg', 'pg_complex'].includes(q.question_type)) {
      ['A', 'B', 'C', 'D', 'E'].forEach(letter => {
        if (q.options[letter]) {
          q.options[letter] = cleanOptionPrefix(q.options[letter]);
        }
      });
      if (q.options.E !== undefined && (!q.options.E || q.options.E.trim() === '') && (!q.correct_answer || !q.correct_answer.includes('E'))) {
        delete q.options.E;
      }
    }
    // 3. Sanitize true_false
    if (q.question_type === 'true_false') {
      const preservedStimulus = q.options?.stimulus;
      if (isTfSingleMode(q)) {
        if (!q.correct_answer || (q.correct_answer !== 'B' && q.correct_answer !== 'S')) {
          q.correct_answer = 'B';
        }
        q.options = {
          mode: 'single',
          answer: q.correct_answer,
          ...(preservedStimulus ? { stimulus: preservedStimulus } : {})
        };
      } else if (q.options?.statements && Array.isArray(q.options.statements)) {
        q.options.mode = 'matrix';
        q.options.statements.forEach(st => {
          if (st.text) st.text = cleanOptionPrefix(st.text);
        });
        syncTfAnswer(q);
      }
    }
    // 4. Sanitize matching
    if (q.question_type === 'matching') {
      const preservedStimulus = q.options?.stimulus;
      if (isMatchingSingleMode(q)) {
        const single = ensureSingleMatching(q);
        if (single.right_text) single.right_text = cleanOptionPrefix(single.right_text);
        q.correct_answer = single.key || 'A';
        q.options = {
          mode: 'single',
          right_text: single.right_text,
          key: single.key || 'A',
          ...(preservedStimulus ? { stimulus: preservedStimulus } : {})
        };
      } else if (q.options?.pairs && Array.isArray(q.options.pairs)) {
        q.options.mode = 'matrix';
        q.options.pairs.forEach(pair => {
          if (pair.left) pair.left = cleanOptionPrefix(pair.left);
          if (pair.right) pair.right = cleanOptionPrefix(pair.right);
        });
        syncMatchingAnswer(q);
      }
    }
  });
};

const handleTypeChange = (q) => {
  if (q.question_type === 'true_false') {
    if (!q.correct_answer || (q.correct_answer !== 'B' && q.correct_answer !== 'S')) {
      q.correct_answer = 'B';
    }
    if (!q.options || typeof q.options !== 'object' || Array.isArray(q.options)) {
      q.options = { mode: 'single', answer: 'B' };
    }
  } else if (q.question_type === 'matching') {
    if (!q.correct_answer) {
      q.correct_answer = 'A';
    }
    ensureSingleMatching(q);
  } else if (q.question_type === 'pg' || q.question_type === 'pg_complex') {
    ensureOptions(q);
  }
};

const isTfSingleMode = (q) => {
  if (!q) return true;
  if (q.options?.mode === 'matrix') return false;
  if (q.options?.mode === 'single') return true;
  if (Array.isArray(q.options?.statements) && q.options.statements.length > 1) return false;
  return true;
};

const setTfMode = (q, mode) => {
  if (!q.options || typeof q.options !== 'object' || Array.isArray(q.options)) {
    q.options = {};
  }
  q.options.mode = mode;
  if (mode === 'single') {
    if (q.correct_answer !== 'B' && q.correct_answer !== 'S') {
      q.correct_answer = 'B';
    }
    q.options.answer = q.correct_answer;
  } else {
    if (!Array.isArray(q.options.statements) || q.options.statements.length === 0) {
      q.options.statements = [
        { text: '', answer: 'B' },
        { text: '', answer: 'S' },
        { text: '', answer: 'B' }
      ];
    }
    syncTfAnswer(q);
  }
};

const setSingleTfKey = (q, ans) => {
  q.correct_answer = ans;
  if (!q.options || typeof q.options !== 'object' || Array.isArray(q.options)) {
    q.options = {};
  }
  q.options.mode = 'single';
  q.options.answer = ans;
};

const isMatchingSingleMode = (q) => {
  if (!q) return true;
  if (q.options?.mode === 'matrix') return false;
  if (q.options?.mode === 'single') return true;
  if (Array.isArray(q.options?.pairs) && q.options.pairs.length > 1) return false;
  return true;
};

const ensureSingleMatching = (q) => {
  if (!q.options || typeof q.options !== 'object' || Array.isArray(q.options)) {
    q.options = { mode: 'single', right_text: '', key: q.correct_answer || 'A' };
  }
  if (q.options.mode !== 'single') {
    q.options.mode = 'single';
  }
  if (q.options.right_text === undefined) {
    const firstPair = Array.isArray(q.options.pairs) && q.options.pairs.length > 0 ? q.options.pairs[0] : null;
    q.options.right_text = firstPair?.right || '';
    q.options.key = firstPair?.key || q.correct_answer || 'A';
    if ((!q.question_text || q.question_text.trim() === '') && firstPair?.left) {
      q.question_text = firstPair.left;
    }
  }
  if (!q.options.key) {
    q.options.key = q.correct_answer || 'A';
  }
  if (!q.correct_answer) {
    q.correct_answer = q.options.key || 'A';
  }
  return q.options;
};

const setMatchingMode = (q, mode) => {
  if (!q.options || typeof q.options !== 'object' || Array.isArray(q.options)) {
    q.options = {};
  }
  q.options.mode = mode;
  if (mode === 'single') {
    ensureSingleMatching(q);
  } else {
    if (!Array.isArray(q.options.pairs) || q.options.pairs.length === 0) {
      q.options.pairs = [
        { left: '', right: q.options.right_text || '', key: q.options.key || 'A' },
        { left: '', right: '', key: 'B' }
      ];
    }
    syncMatchingAnswer(q);
  }
};

const setSingleMatchingKey = (q, letter) => {
  const opts = ensureSingleMatching(q);
  opts.key = letter;
  q.correct_answer = letter;
};

// --- AKM Diversity Helpers ---
const toggleComplexKey = (q, opt) => {
  let keys = q.correct_answer ? q.correct_answer.split(',').map(k => k.trim()).filter(Boolean) : [];
  if (keys.includes(opt)) {
    keys = keys.filter(k => k !== opt);
  } else {
    keys.push(opt);
  }
  keys.sort();
  q.correct_answer = keys.join(',');
};

const isComplexKeySelected = (q, opt) => {
  if (!q.correct_answer) return false;
  const keys = q.correct_answer.split(',').map(k => k.trim());
  return keys.includes(opt);
};

const ensureTrueFalse = (q) => {
  if (!q.options || typeof q.options !== 'object' || !Array.isArray(q.options.statements)) {
    q.options = {
      statements: [
        { text: '', answer: 'B' },
        { text: '', answer: 'S' },
        { text: '', answer: 'B' }
      ]
    };
  }
  syncTfAnswer(q);
  return q.options.statements;
};

const syncTfAnswer = (q) => {
  if (q.options?.statements) {
    q.correct_answer = q.options.statements.map((s, idx) => `${idx + 1}:${s.answer}`).join(', ');
  }
};

const addTfStatement = (q) => {
  if (!q.options?.statements) ensureTrueFalse(q);
  q.options.statements.push({ text: '', answer: 'B' });
  syncTfAnswer(q);
};

const removeTfStatement = (q, idx) => {
  if (q.options?.statements && q.options.statements.length > 1) {
    q.options.statements.splice(idx, 1);
    syncTfAnswer(q);
  }
};

const ensureMatching = (q) => {
  if (!q.options || typeof q.options !== 'object' || !Array.isArray(q.options.pairs)) {
    q.options = {
      pairs: [
        { left: '', right: '', key: 'A' },
        { left: '', right: '', key: 'B' }
      ]
    };
  }
  syncMatchingAnswer(q);
  return q.options.pairs;
};

const syncMatchingAnswer = (q) => {
  if (q.options?.pairs) {
    q.correct_answer = q.options.pairs.map((p, idx) => `${idx + 1}-${p.key}`).join(', ');
  }
};

const addMatchingPair = (q) => {
  if (!q.options?.pairs) ensureMatching(q);
  const nextKey = String.fromCharCode(65 + q.options.pairs.length);
  q.options.pairs.push({ left: '', right: '', key: nextKey });
  syncMatchingAnswer(q);
};

const removeMatchingPair = (q, idx) => {
  if (q.options?.pairs && q.options.pairs.length > 1) {
    q.options.pairs.splice(idx, 1);
    syncMatchingAnswer(q);
  }
};

const addNewQuestion = () => {
  const nextNum = activeQuestions.value.length + 1;
  activeQuestions.value.push({
    question_number: nextNum,
    question_type: 'pg',
    question_text: '',
    options: { A: '', B: '', C: '', D: '' },
    correct_answer: null,
    score_weight: 1.0,
    material: '',
    indicator: '',
    cognitive_level: 'L1',
    difficulty_level: 'sedang'
  });
  currentQuestionIndex.value = activeQuestions.value.length - 1;
};

const prevQuestion = () => {
  if (currentQuestionIndex.value > 0) {
    currentQuestionIndex.value--;
  }
};

const nextQuestion = () => {
  if (currentQuestionIndex.value < activeQuestions.value.length - 1) {
    currentQuestionIndex.value++;
  }
};

const saveAllQuestions = async () => {
  if (!activePackage.value) return;
  if (isActivePackageLocked.value) {
    toast.warning(`Paket ${formatExamTypeShort(activePackage.value.exam_type)} sedang dikunci oleh Kurikulum.`);
    return;
  }
  sanitizeAllQuestionsBeforeSave();
  savingQuestions.value = true;
  try {
    const res = await api.post(`/teacher/exam-bank/${activePackage.value.id}/questions`, {
      questions: activeQuestions.value
    });
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      toast.success('Semua butir soal dan kisi-kisi berhasil disimpan!');
    }
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Gagal menyimpan butir soal.');
  } finally {
    savingQuestions.value = false;
  }
};

const stimulusFileInput = ref(null);
const uploadingImage = ref(false);

const triggerStimulusUpload = () => {
  if (stimulusFileInput.value) {
    stimulusFileInput.value.value = '';
    stimulusFileInput.value.click();
  }
};

const handleQuestionImageUpload = async (event, question) => {
  const file = event.target.files[0];
  if (!file || !activePackage.value) return;

  uploadingImage.value = true;
  const formData = new FormData();
  formData.append('image', file);

  try {
    const res = await api.postForm(`/teacher/exam-bank/${activePackage.value.id}/upload-image`, formData);
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      question.question_image = d.filename || d.data?.filename;
      toast.success('Gambar stimulus berhasil diunggah!');
    }
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Gagal mengunggah gambar stimulus.');
  } finally {
    uploadingImage.value = false;
  }
};

const getStorageUrl = (path) => {
  return getImageUrl(path);
};

const submitToKurikulum = async (pkg) => {
  if (submittingKurikulumId.value || deletingPackageId.value) return;

  const isConfirmed = await confirm({
    title: 'Ajukan ke Tim Kurikulum',
    message: `Ajukan paket soal "${pkg.title}" ke Tim Kurikulum untuk ditelaah dan diverifikasi?`,
    type: 'info',
    confirmText: 'Ya, Ajukan',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  submittingKurikulumId.value = pkg.id;
  try {
    const res = await api.post(`/teacher/exam-bank/${pkg.id}/submit-kurikulum`);
    const d = res?.data || res;
    if (res?.status === 'success' || d?.status === 'success') {
      toast.success(d?.message || res?.message || 'Paket soal berhasil diajukan ke Tim Kurikulum!');
      await fetchPackages();
    }
  } catch (err) {
    if (err.response?.status !== 422) {
      toast.error(err.response?.data?.message || 'Gagal mengajukan paket soal.');
    }
  } finally {
    submittingKurikulumId.value = null;
  }
};

const deletePackage = async (pkg) => {
  if (deletingPackageId.value || submittingKurikulumId.value) return;

  const isConfirmed = await confirm({
    title: 'Hapus Paket Soal',
    message: `Hapus paket soal "${pkg.title}" beserta seluruh butir soalnya? Tindakan ini tidak dapat dibatalkan.`,
    type: 'danger',
    confirmText: 'Ya, Hapus Paket',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  deletingPackageId.value = pkg.id;
  try {
    const res = await api.delete(`/teacher/exam-bank/${pkg.id}`);
    const d = res?.data || res;
    if (res?.status === 'success' || d?.status === 'success') {
      packages.value = packages.value.filter(item => item.id !== pkg.id);
      toast.success(d?.message || res?.message || 'Paket soal berhasil dihapus!');
      await fetchPackages();
    }
  } catch (err) {
    if (err.response?.status !== 422) {
      toast.error(err.response?.data?.message || 'Gagal menghapus paket soal.');
    }
  } finally {
    deletingPackageId.value = null;
  }
};

// Shared Blob Download + Word (.docx) & Excel Template / Import / Export
const triggerBlobDownload = async (endpoint, fallbackFilename) => {
  try {
    const blobData = await api.get(endpoint, { responseType: 'blob' });
    const url = window.URL.createObjectURL(new Blob([blobData]));
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', fallbackFilename);
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal mengunduh file.');
  }
};

const downloadTemplate = () => {
  triggerBlobDownload('/teacher/exam-bank/template', 'Template_Soal_KisiKisi.xlsx');
};

const downloadDocxTemplate = () => {
  triggerBlobDownload('/teacher/exam-bank/template-docx', 'Template_Naskah_Soal_MTs.docx');
};

const exportPackageDocx = (pkg) => {
  if (!pkg) return;
  const safeName = String(pkg.title || `Paket_${pkg.id}`).replace(/[^a-zA-Z0-9_\-]+/g, '_');
  triggerBlobDownload(`/teacher/exam-bank/${pkg.id}/export-docx`, `Naskah_Soal_${safeName}.docx`);
};

const openImportModal = (pkg, initialTab = 'docx') => {
  targetImportPackage.value = pkg;
  selectedExcelFile.value = null;
  selectedDocxFile.value = null;
  bulkPasteText.value = '';
  bulkPasteUploadingCount.value = 0;
  bulkPastePendingLocalCount.value = 0;
  previewUploadingQuestionNum.value = null;
  previewPasteActiveQuestionNum.value = null;
  importPreviewQuestions.value = [];
  importPreviewWarnings.value = [];
  importCommitMode.value = 'merge';
  importTab.value = initialTab;
  showImportModal.value = true;
};

const handleExcelFileSelect = (event) => {
  selectedExcelFile.value = event.target.files[0] || null;
};

const handleDocxFileSelect = (event) => {
  selectedDocxFile.value = event.target.files[0] || null;
};

const resetDocxPreview = () => {
  importPreviewQuestions.value = [];
  importPreviewWarnings.value = [];
  previewUploadingQuestionNum.value = null;
  previewPasteActiveQuestionNum.value = null;
};

const previewDocxImport = async () => {
  if (!selectedDocxFile.value || !targetImportPackage.value) return;
  parsingImport.value = true;
  const formData = new FormData();
  formData.append('file', selectedDocxFile.value);

  try {
    const res = await api.postForm(`/teacher/exam-bank/${targetImportPackage.value.id}/import-docx-preview`, formData);
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      const payload = d.data || d;
      importPreviewQuestions.value = payload.questions || [];
      importPreviewWarnings.value = payload.warnings || [];
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal membaca file Word (.docx).');
  } finally {
    parsingImport.value = false;
  }
};

const insertTextAtCursor = (el, textToInsert) => {
  const start = typeof el?.selectionStart === 'number' ? el.selectionStart : bulkPasteText.value.length;
  const end = typeof el?.selectionEnd === 'number' ? el.selectionEnd : bulkPasteText.value.length;
  const before = bulkPasteText.value.slice(0, start);
  const after = bulkPasteText.value.slice(end);
  const needLeadingNl = before && !before.endsWith('\n') ? '\n' : '';
  const needTrailingNl = after && !after.startsWith('\n') ? '\n' : '';
  bulkPasteText.value = `${before}${needLeadingNl}${textToInsert}${needTrailingNl}${after}`;
};

const extractClipboardImageFile = (clipboard) => {
  if (!clipboard) return null;
  if (clipboard.files && clipboard.files.length > 0) {
    const imgFile = Array.from(clipboard.files).find((f) => String(f.type || '').startsWith('image/'));
    if (imgFile) return imgFile;
  }
  if (clipboard.items && clipboard.items.length > 0) {
    for (const item of Array.from(clipboard.items)) {
      if (item.kind === 'file' && String(item.type || '').startsWith('image/')) {
        const f = item.getAsFile();
        if (f) return f;
      }
    }
  }
  return null;
};

const dataUrlToImageFile = (dataUrl) => {
  const m = /^data:(image\/(?:png|jpeg|jpg|gif|webp));base64,([A-Za-z0-9+/=\s]+)$/i.exec(String(dataUrl || '').trim());
  if (!m) return null;
  const mime = m[1].toLowerCase() === 'image/jpg' ? 'image/jpeg' : m[1].toLowerCase();
  const extMap = { 'image/png': 'png', 'image/jpeg': 'jpg', 'image/gif': 'gif', 'image/webp': 'webp' };
  const ext = extMap[mime] || 'png';
  const b64 = m[2].replace(/\s+/g, '');
  const binStr = atob(b64);
  if (binStr.length > 5242880) return null;
  const bytes = new Uint8Array(binStr.length);
  for (let i = 0; i < binStr.length; i++) {
    bytes[i] = binStr.charCodeAt(i);
  }
  return new File([bytes], `paste_${Date.now()}.${ext}`, { type: mime });
};

const uploadPackageImageFile = async (file, packageId) => {
  const extFromType = String(file.type || '').split('/')[1]?.replace('jpeg', 'jpg') || 'png';
  const safeName = file.name && file.name.includes('.') ? file.name : `paste_${Date.now()}.${extFromType}`;
  const namedFile = file instanceof File && file.name ? file : new File([file], safeName, { type: file.type || 'image/png' });
  const formData = new FormData();
  formData.append('image', namedFile);
  const res = await api.postForm(`/teacher/exam-bank/${packageId}/upload-image`, formData);
  const d = res.data || res;
  if (res.status === 'success' || d.status === 'success') {
    return d.filename || d.data?.filename || null;
  }
  return null;
};

const uploadPackageImageUrl = async (url, packageId) => {
  const res = await api.post(`/teacher/exam-bank/${packageId}/upload-image-url`, { url });
  const d = res.data || res;
  if (res.status === 'success' || d.status === 'success') {
    return d.filename || d.data?.filename || null;
  }
  return null;
};

const clearNeedsImageWarning = (questionNumber, mode = 'question') => {
  const prefix = mode === 'key'
    ? `No. ${questionNumber}: Gambar pada kunci jawaban`
    : `No. ${questionNumber}: Gambar dari Word desktop`;
  importPreviewWarnings.value = importPreviewWarnings.value.filter((w) => !String(w).startsWith(prefix));
};

const extractKeyImages = (keyText) => {
  const matches = String(keyText || '').matchAll(/\[IMG:(exam-questions\/[A-Za-z0-9_\-\.]+\.(?:png|jpe?g|gif|webp))\]/gi);
  return Array.from(matches, (m) => m[1]);
};

const removeKeyImageToken = (question, imgPath) => {
  if (!question || !imgPath) return;
  const escaped = String(imgPath).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  question.correct_answer = String(question.correct_answer || '')
    .replace(new RegExp(`\\s*\\[IMG:${escaped}\\]`, 'gi'), '')
    .trim();
};

const appendUploadedKeyImageToken = (question, filename) => {
  const tok = `[IMG:${filename}]`;
  const cur = String(question.correct_answer || '').trim();
  question.correct_answer = cur ? `${cur}\n${tok}` : tok;
  question.needs_key_image = false;
  clearNeedsImageWarning(question.question_number, 'key');
};

const attachUploadedPreviewImage = async (file, question, mode = 'question') => {
  if (!file || !targetImportPackage.value || !question) return;
  previewUploadingQuestionNum.value = question.question_number;
  try {
    const filename = await uploadPackageImageFile(file, targetImportPackage.value.id);
    if (filename) {
      if (mode === 'key') {
        appendUploadedKeyImageToken(question, filename);
        toast.success(`Gambar kunci jawaban No. ${question.question_number} berhasil ditempel!`);
      } else {
        question.question_image = filename;
        question.needs_image = false;
        clearNeedsImageWarning(question.question_number, 'question');
        toast.success(`Gambar untuk soal No. ${question.question_number} berhasil ditempel!`);
      }
    } else {
      toast.error('Gagal mengunggah gambar.');
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal mengunggah gambar.');
  } finally {
    previewUploadingQuestionNum.value = null;
  }
};

const triggerPreviewImageUpload = (question, mode = 'question') => {
  previewFileTargetQuestion.value = question;
  previewFileTargetMode.value = mode;
  if (previewImageFileInput.value) {
    previewImageFileInput.value.value = '';
    previewImageFileInput.value.click();
  }
};

const handlePreviewImageFileChange = async (event) => {
  const file = event.target.files?.[0];
  const targetQ = previewFileTargetQuestion.value;
  const mode = previewFileTargetMode.value || 'question';
  previewFileTargetQuestion.value = null;
  previewFileTargetMode.value = 'question';
  if (!file || !targetQ) return;
  await attachUploadedPreviewImage(file, targetQ, mode);
};

const handlePreviewCardPaste = async (event, question, mode = 'question') => {
  const clipboard = event.clipboardData || window.clipboardData;
  const imgFile = extractClipboardImageFile(clipboard);
  if (imgFile) {
    await attachUploadedPreviewImage(imgFile, question, mode);
    return;
  }
  const html = clipboard?.getData('text/html') || '';
  if (html && /<img[\s>]/i.test(html) && targetImportPackage.value) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const src = doc.querySelector('img')?.getAttribute('src')?.trim() || '';
    if (src.startsWith('data:image/')) {
      const f = dataUrlToImageFile(src);
      if (f) {
        await attachUploadedPreviewImage(f, question, mode);
        return;
      }
    } else if (src.startsWith('https://')) {
      previewUploadingQuestionNum.value = question.question_number;
      try {
        const filename = await uploadPackageImageUrl(src, targetImportPackage.value.id);
        if (filename) {
          if (mode === 'key') {
            appendUploadedKeyImageToken(question, filename);
            toast.success(`Gambar kunci jawaban No. ${question.question_number} berhasil diunduh!`);
          } else {
            question.question_image = filename;
            question.needs_image = false;
            clearNeedsImageWarning(question.question_number, 'question');
            toast.success(`Gambar untuk soal No. ${question.question_number} berhasil diunduh!`);
          }
          return;
        }
      } catch (_) {
        // Fall through to warning toast below
      } finally {
        previewUploadingQuestionNum.value = null;
      }
    } else if (src.startsWith('file://')) {
      toast.warning('Anda menyalin teks + gambar dari Word (diblokir browser). Klik KANAN gambarnya saja di Word -> Copy -> lalu Ctrl+V di sini, atau klik Pilih File Gambar.');
      return;
    }
  }
  toast.warning('Clipboard tidak berisi gambar yang bisa dibaca browser. Gunakan klik kanan Copy Image atau Pilih File Gambar.');
};

const clearPreviewQuestionImage = (question) => {
  if (!question) return;
  question.question_image = null;
};

const processBulkImageJobs = async (jobs, packageId) => {
  if (!jobs.length || !packageId) return;
  bulkPasteUploadingCount.value += jobs.length;
  let uploadedOk = 0;
  let failedCount = 0;

  const chunkSize = 3;
  for (let i = 0; i < jobs.length; i += chunkSize) {
    const chunk = jobs.slice(i, i + chunkSize);
    await Promise.all(
      chunk.map(async (job) => {
        try {
          let filename = null;
          if (job.kind === 'file' && job.file) {
            filename = await uploadPackageImageFile(job.file, packageId);
          } else if (job.kind === 'data') {
            const f = dataUrlToImageFile(job.src);
            if (f) filename = await uploadPackageImageFile(f, packageId);
          } else if (job.kind === 'https') {
            filename = await uploadPackageImageUrl(job.src, packageId);
          }
          if (filename) {
            bulkPasteText.value = bulkPasteText.value.split(job.token).join(`[IMG:${filename}]`);
            uploadedOk++;
          } else {
            bulkPasteText.value = bulkPasteText.value.split(job.token).join('[IMG_PENDING]');
            bulkPastePendingLocalCount.value += 1;
            failedCount++;
          }
        } catch (_) {
          bulkPasteText.value = bulkPasteText.value.split(job.token).join('[IMG_PENDING]');
          bulkPastePendingLocalCount.value += 1;
          failedCount++;
        } finally {
          bulkPasteUploadingCount.value = Math.max(0, bulkPasteUploadingCount.value - 1);
        }
      })
    );
  }

  if (uploadedOk > 0 && failedCount === 0) {
    toast.success(`${uploadedOk} gambar dari clipboard berhasil diunggah sesuai posisi soal.`);
  } else if (uploadedOk > 0 && failedCount > 0) {
    toast.warning(`${uploadedOk} gambar berhasil diunggah, ${failedCount} gambar gagal diakses dan ditandai [IMG_PENDING].`);
  } else if (failedCount > 0) {
    toast.warning(`${failedCount} gambar URL tidak dapat diakses publik (ditandai [IMG_PENDING]).`);
  }
};

const handleBulkPaste = (event) => {
  const clipboard = event.clipboardData || window.clipboardData;
  if (!clipboard) return;
  const plainText = clipboard.getData('text/plain') || '';
  const html = clipboard.getData('text/html') || '';
  const pkgId = targetImportPackage.value?.id;
  const el = event.target;

  // Case 1: Pure single image / screenshot paste (no text in clipboard)
  const directImgFile = plainText.trim() === '' && !/<table[\s>]/i.test(html)
    ? extractClipboardImageFile(clipboard)
    : null;
  if (directImgFile && pkgId) {
    event.preventDefault();
    const token = `[[IMG_JOB_${Date.now()}_0]]`;
    insertTextAtCursor(el, token);
    bulkPasteUploadingCount.value += 1;
    uploadPackageImageFile(directImgFile, pkgId)
      .then((filename) => {
        if (filename) {
          bulkPasteText.value = bulkPasteText.value.split(token).join(`[IMG:${filename}]`);
          toast.success('Gambar berhasil diunggah dan disisipkan ke posisi kursor.');
        } else {
          bulkPasteText.value = bulkPasteText.value.split(token).join('[IMG_PENDING]');
        }
      })
      .catch(() => {
        bulkPasteText.value = bulkPasteText.value.split(token).join('[IMG_PENDING]');
        toast.error('Gagal mengunggah gambar dari clipboard.');
      })
      .finally(() => {
        bulkPasteUploadingCount.value = Math.max(0, bulkPasteUploadingCount.value - 1);
      });
    return;
  }

  if (!html || !/<(?:table|img|sup|sub)[\s>]|msEquation|m:oMath/i.test(html)) {
    if (plainText && /(?:\^\{[^{}\s]{1,12}\}|[\p{L}\d)]\^-?\d{1,3}\b|(?<![a-zA-Z])sqrt\()/iu.test(plainText)) {
      const normalizedPlain = normalizeMathShorthandText(plainText);
      if (normalizedPlain !== plainText) {
        event.preventDefault();
        insertTextAtCursor(el, normalizedPlain);
      }
    }
    return;
  }

  try {
    const SUP_MAP = MATH_SUP_MAP;
    const SUB_MAP = MATH_SUB_MAP;
    const wrapCompound = (txt) => {
      const t = String(txt || '').trim();
      if (!t) return '';
      return /[\s+\-*\/×÷:=]/.test(t) && !(/^\([^()]+\)$/.test(t)) ? `(${t})` : t;
    };
    const localTag = (el) => String(el?.localName || el?.tagName || '').replace(/^[^:]+:/, '').toLowerCase();
    const childByLocal = (el, name) => Array.from(el?.children || []).find((c) => localTag(c) === name) || null;
    const childrenByLocal = (el, name) => Array.from(el?.children || []).filter((c) => localTag(c) === name);

    const normalizeMathShorthand = normalizeMathShorthandText;
    const ommlNodeToText = (node) => {
      if (!node || node.nodeType !== Node.ELEMENT_NODE) return '';
      const tag = localTag(node);

      if (tag === 't') {
        return normalizeMathShorthand(String(node.textContent || '').replace(/[\r\n]+/g, ' '));
      }
      if (tag === 'rpr' || tag === 'ctrlpr' || tag === 'fpr' || tag === 'radpr' || tag === 'dpr' || tag === 'narypr' || tag === 'barpr' || tag === 'accpr' || tag === 'ssuppr' || tag === 'ssubpr' || tag === 'ssubsuppr' || tag === 'funcpr' || tag === 'mpr') {
        return '';
      }
      if (tag === 'r') {
        return Array.from(node.children || []).map(ommlNodeToText).join('');
      }
      if (tag === 'omath' || tag === 'omathpara' || tag === 'e' || tag === 'num' || tag === 'den' || tag === 'sub' || tag === 'sup' || tag === 'deg' || tag === 'lim' || tag === 'fname') {
        return Array.from(node.children || []).map(ommlNodeToText).join('');
      }
      if (tag === 'f') {
        const fPr = childByLocal(node, 'fpr');
        const typeEl = fPr ? childByLocal(fPr, 'type') : null;
        const fType = String(typeEl?.getAttribute('m:val') || typeEl?.getAttribute('val') || '').toLowerCase();
        const num = ommlNodeToText(childByLocal(node, 'num')).trim();
        const den = ommlNodeToText(childByLocal(node, 'den')).trim();
        if (!num && !den) return '';
        if (fType === 'nobar') return `(${num}; ${den})`;
        return `${wrapCompound(num)}/${wrapCompound(den)}`;
      }
      if (tag === 'ssup') {
        const base = ommlNodeToText(childByLocal(node, 'e')).trim();
        const sup = ommlNodeToText(childByLocal(node, 'sup')).trim();
        if (!sup) return base;
        const unicodeSup = toScriptChars(sup, SUP_MAP);
        return unicodeSup ? `${base}${unicodeSup}` : `${base}^${wrapCompound(sup)}`;
      }
      if (tag === 'ssub') {
        const base = ommlNodeToText(childByLocal(node, 'e')).trim();
        const sub = ommlNodeToText(childByLocal(node, 'sub')).trim();
        if (!sub) return base;
        const unicodeSub = toScriptChars(sub, SUB_MAP);
        return unicodeSub ? `${base}${unicodeSub}` : `${base}_${wrapCompound(sub)}`;
      }
      if (tag === 'ssubsup') {
        const base = ommlNodeToText(childByLocal(node, 'e')).trim();
        const sub = ommlNodeToText(childByLocal(node, 'sub')).trim();
        const sup = ommlNodeToText(childByLocal(node, 'sup')).trim();
        const uSub = toScriptChars(sub, SUB_MAP);
        const uSup = toScriptChars(sup, SUP_MAP);
        return `${base}${sub ? (uSub || `_${wrapCompound(sub)}`) : ''}${sup ? (uSup || `^${wrapCompound(sup)}`) : ''}`;
      }
      if (tag === 'rad') {
        const deg = ommlNodeToText(childByLocal(node, 'deg')).trim();
        const expr = ommlNodeToText(childByLocal(node, 'e')).trim();
        const body = expr.length > 1 && /[\s+\-*\/×÷:=]/.test(expr) ? `(${expr})` : expr;
        if (deg && deg !== '2') {
          const uDeg = toScriptChars(deg, SUP_MAP);
          return `${uDeg || `(${deg})`}√${body}`;
        }
        return `√${body}`;
      }
      if (tag === 'd') {
        const dPr = childByLocal(node, 'dpr');
        const begEl = dPr ? childByLocal(dPr, 'begchr') : null;
        const endEl = dPr ? childByLocal(dPr, 'endchr') : null;
        const sepEl = dPr ? childByLocal(dPr, 'sepchr') : null;
        const beg = begEl ? (begEl.getAttribute('m:val') ?? begEl.getAttribute('val') ?? '(') : '(';
        const end = endEl ? (endEl.getAttribute('m:val') ?? endEl.getAttribute('val') ?? ')') : ')';
        const sep = sepEl ? (sepEl.getAttribute('m:val') ?? sepEl.getAttribute('val') ?? '|') : '|';
        const parts = childrenByLocal(node, 'e').map((eNode) => ommlNodeToText(eNode).trim());
        return `${beg}${parts.join(sep)}${end}`;
      }
      if (tag === 'nary') {
        const nPr = childByLocal(node, 'narypr');
        const chrEl = nPr ? childByLocal(nPr, 'chr') : null;
        const chr = chrEl ? (chrEl.getAttribute('m:val') || chrEl.getAttribute('val') || '∫') : '∫';
        const sub = ommlNodeToText(childByLocal(node, 'sub')).trim();
        const sup = ommlNodeToText(childByLocal(node, 'sup')).trim();
        const expr = ommlNodeToText(childByLocal(node, 'e')).trim();
        return `${chr}${sub ? `_${wrapCompound(sub)}` : ''}${sup ? `^${wrapCompound(sup)}` : ''} ${expr}`.trim();
      }
      if (tag === 'func') {
        const fName = ommlNodeToText(childByLocal(node, 'fname')).trim();
        const expr = ommlNodeToText(childByLocal(node, 'e')).trim();
        return `${fName} ${expr}`.trim();
      }
      if (tag === 'limlow' || tag === 'limupp') {
        const expr = ommlNodeToText(childByLocal(node, 'e')).trim();
        const lim = ommlNodeToText(childByLocal(node, 'lim')).trim();
        return `${expr}(${lim})`.trim();
      }
      if (tag === 'm') {
        return childrenByLocal(node, 'mr')
          .map((mr) => childrenByLocal(mr, 'e').map((eNode) => ommlNodeToText(eNode).trim()).join(', '))
          .join('; ');
      }
      return Array.from(node.children || []).map(ommlNodeToText).join('');
    };

    const convertOmmlXmlFragmentToText = (xmlFragment) => {
      try {
        const sanitizedXml = String(xmlFragment || '')
          .replace(/<\?xml:namespace[^>]*?\?>/gi, '')
          .replace(/&nbsp;/gi, '&#160;')
          .replace(/&times;/gi, '×')
          .replace(/&divide;/gi, '÷')
          .replace(/&minus;/gi, '−')
          .replace(/&plusmn;/gi, '±')
          .replace(/&le;/gi, '≤')
          .replace(/&ge;/gi, '≥')
          .replace(/&ne;/gi, '≠');
        const xmlParser = new DOMParser();
        const wrapped = `<root xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">${sanitizedXml}</root>`;
        const xmlDoc = xmlParser.parseFromString(wrapped, 'text/xml');
        let rootEl = xmlDoc && !xmlDoc.querySelector('parsererror') ? xmlDoc.documentElement : null;
        if (!rootEl) {
          const htmlFallbackDoc = xmlParser.parseFromString(`<div>${sanitizedXml}</div>`, 'text/html');
          rootEl = htmlFallbackDoc?.body?.firstElementChild || null;
        }
        if (!rootEl) return '';
        const text = ommlNodeToText(rootEl);
        return text.replace(/[\u00A0\u200E\u200F\uFEFF]/g, ' ').replace(/\s+/g, ' ').trim();
      } catch (_) {
        return '';
      }
    };

    let hadConvertedWordEquations = false;
    const htmlWithConvertedEquations = html.replace(
      /<!--\[if\s+gte\s+msEquation\s+\d+\]>([\s\S]*?)<!\[endif\]-->\s*(?:<!--\[if\s+!msEquation\]>[\s\S]*?<!\[endif\]-->|<!\[if\s+!msEquation\]>[\s\S]*?<!\[endif\]>)?/gi,
      (fullMatch, ommlXml) => {
        const convertedMath = convertOmmlXmlFragmentToText(ommlXml);
        if (!convertedMath) return fullMatch;
        hadConvertedWordEquations = true;
        return convertedMath;
      }
    );

    const parser = new DOMParser();
    const doc = parser.parseFromString(htmlWithConvertedEquations, 'text/html');
    const tables = doc.querySelectorAll('table');
    const imgs = doc.querySelectorAll('img');
    const scriptsOrMath = doc.querySelectorAll('sup, sub');
    if (!tables.length && !imgs.length && !scriptsOrMath.length && !hadConvertedWordEquations) return;

    event.preventDefault();

    const cleanInline = (str) => String(str || '').replace(/[\u00A0\u200E\u200F\uFEFF]/g, ' ').replace(/\s+/g, ' ').trim();
    const outputLines = [];
    const imageJobs = [];
    let localBlockedCount = 0;
    const pasteBatchId = Date.now();

    const registerImgNode = (imgEl) => {
      const w = parseInt(imgEl.getAttribute('width') || '0', 10);
      const h = parseInt(imgEl.getAttribute('height') || '0', 10);
      if (w > 0 && w <= 2 && h > 0 && h <= 2) return '';
      const src = String(imgEl.getAttribute('src') || '').trim();
      if (!src) return '';
      if (src.startsWith('data:image/') || src.startsWith('https://')) {
        const token = `[[IMG_JOB_${pasteBatchId}_${imageJobs.length}]]`;
        imageJobs.push({
          token,
          kind: src.startsWith('data:image/') ? 'data' : 'https',
          src,
        });
        return token;
      }
      localBlockedCount++;
      return '[IMG_PENDING]';
    };

    const extractInlineLines = (rootEl, treatBlockBreaks = false) => {
      let buf = '';
      const walkInline = (n, inPre = false) => {
        if (!n) return;
        if (n.nodeType === Node.TEXT_NODE) {
          const rawTxt = n.textContent || '';
          buf += inPre ? rawTxt : rawTxt.replace(/[\r\n]+/g, ' ');
          return;
        }
        if (n.nodeType !== Node.ELEMENT_NODE) return;
        const t = n.tagName.toLowerCase();
        if (t === 'style' || t === 'script' || t === 'meta' || t === 'link') return;
        if (t === 'br') {
          buf += '\n';
          return;
        }
        if (t === 'sup' || t === 'sub') {
          const innerTxt = String(n.textContent || '').replace(/[\r\n]+/g, '');
          const converted = toScriptChars(innerTxt, t === 'sup' ? SUP_MAP : SUB_MAP);
          buf += converted !== null ? converted : innerTxt;
          return;
        }
        if (t === 'm:omath' || t === 'm:omathpara' || t === 'omath' || t === 'omathpara') {
          const mathTxt = ommlNodeToText(n);
          if (mathTxt) buf += mathTxt;
          return;
        }
        if (t === 'img') {
          const tok = registerImgNode(n);
          if (tok) buf += ` ${tok} `;
          return;
        }
        if (treatBlockBreaks && /^(p|div|h[1-6])$/.test(t)) {
          buf += '\n';
          Array.from(n.childNodes).forEach((ch) => walkInline(ch, inPre));
          buf += '\n';
          return;
        }
        const childInPre = inPre || t === 'pre';
        Array.from(n.childNodes).forEach((ch) => walkInline(ch, childInPre));
      };
      Array.from(rootEl.childNodes).forEach((ch) => walkInline(ch, false));
      return buf
        .split('\n')
        .map((s) => cleanInline(s))
        .filter(Boolean);
    };

    const walkNode = (node) => {
      if (!node) return;
      if (node.nodeType === Node.TEXT_NODE) {
        const t = cleanInline(node.textContent);
        if (t) outputLines.push(t);
        return;
      }
      if (node.nodeType !== Node.ELEMENT_NODE) return;
      const tag = node.tagName.toLowerCase();
      if (tag === 'style' || tag === 'script' || tag === 'meta' || tag === 'link') return;

      if (tag === 'img') {
        const tok = registerImgNode(node);
        if (tok) outputLines.push(tok);
        return;
      }

      if (tag === 'table') {
        const rows = node.querySelectorAll('tr');
        rows.forEach((tr) => {
          const cells = Array.from(tr.querySelectorAll('th, td')).map((cell) => {
            const lines = extractInlineLines(cell, true);
            return cleanInline(lines.join(' ')).replace(/\|/g, '/');
          });
          if (cells.some((c) => c !== '')) {
            outputLines.push(`| ${cells.join(' | ')} |`);
          }
        });
        return;
      }

      if (tag === 'ol' || tag === 'ul') {
        let idx = parseInt(node.getAttribute('start') || '1', 10) || 1;
        Array.from(node.children).forEach((li) => {
          if (!li.tagName || li.tagName.toLowerCase() !== 'li') return;
          const hasNestedBlock = Array.from(li.querySelectorAll('table, ol, ul')).length > 0;
          if (!hasNestedBlock) {
            const lines = extractInlineLines(li, true);
            if (lines.length > 0) {
              const firstPrefix = tag === 'ol' && !/^\d+[\.\)]\s/.test(lines[0]) ? `${idx}. ` : '';
              outputLines.push(`${firstPrefix}${lines[0]}`);
              for (let k = 1; k < lines.length; k++) {
                outputLines.push(lines[k]);
              }
              idx++;
            }
            return;
          }

          // Preserve nested <table>, <ol>, <ul> inside <li> (e.g. numbered question wrapping a matching table or PG options)
          let emittedFirst = false;
          Array.from(li.childNodes).forEach((ch) => {
            if (ch.nodeType === Node.TEXT_NODE) {
              const t = cleanInline(ch.textContent);
              if (t) {
                const prefix = !emittedFirst && tag === 'ol' && !/^\d+[\.\)]\s/.test(t) ? `${idx}. ` : '';
                outputLines.push(`${prefix}${t}`);
                emittedFirst = true;
              }
            } else if (ch.nodeType === Node.ELEMENT_NODE) {
              const beforeLen = outputLines.length;
              walkNode(ch);
              if (!emittedFirst && tag === 'ol' && outputLines.length > beforeLen) {
                const firstLine = outputLines[beforeLen];
                if (firstLine && !firstLine.startsWith('|') && !/^\d+[\.\)]\s/.test(firstLine)) {
                  outputLines[beforeLen] = `${idx}. ${firstLine}`;
                }
                emittedFirst = true;
              }
            }
          });
          if (tag === 'ol') idx++;
        });
        return;
      }

      if (/^(p|h[1-6]|div|section|article|blockquote|li)$/.test(tag)) {
        const hasBlockChild = Array.from(node.children).some((ch) =>
          /^(table|ol|ul|p|h[1-6]|div|section|article)$/.test(ch.tagName.toLowerCase())
        );
        if (hasBlockChild) {
          Array.from(node.childNodes).forEach(walkNode);
        } else {
          const lines = extractInlineLines(node, false);
          lines.forEach((l) => outputLines.push(l));
        }
        return;
      }

      Array.from(node.childNodes).forEach(walkNode);
    };

    Array.from(doc.body.childNodes).forEach(walkNode);
    let converted = normalizeMathShorthand(outputLines.join('\n').trim());
    if (!converted) return;

    // If mixed text + 1 image paste carries the image file in clipboard.files/items, auto-upload it too
    if (localBlockedCount === 1 && imageJobs.length === 0 && pkgId) {
      const mixedClipboardFile = extractClipboardImageFile(clipboard);
      if (mixedClipboardFile) {
        const token = `[[IMG_JOB_${pasteBatchId}_0]]`;
        converted = converted.replace('[IMG_PENDING]', token);
        imageJobs.push({ token, kind: 'file', file: mixedClipboardFile });
        localBlockedCount = 0;
      }
    }

    insertTextAtCursor(el, converted);
    if (localBlockedCount > 0) {
      bulkPastePendingLocalCount.value += localBlockedCount;
    }
    if (imageJobs.length > 0 && pkgId) {
      processBulkImageJobs(imageJobs, pkgId);
    }
  } catch (_) {
    // Fallback to browser default plain-text paste
  }
};

const previewBulkPasteImport = async () => {
  if (!bulkPasteText.value.trim() || !targetImportPackage.value) return;
  parsingImport.value = true;
  try {
    const res = await api.post(`/teacher/exam-bank/${targetImportPackage.value.id}/import-docx-preview`, {
      raw_text: bulkPasteText.value
    });
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      const payload = d.data || d;
      importPreviewQuestions.value = payload.questions || [];
      importPreviewWarnings.value = payload.warnings || [];
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memproses teks soal.');
  } finally {
    parsingImport.value = false;
  }
};

const commitDocxOrTextImport = async () => {
  if (!importPreviewQuestions.value.length || !targetImportPackage.value) return;
  importing.value = true;
  try {
    const pkgSubjectName = targetImportPackage.value?.subject?.name || '';
    const enrichedQuestions = [];
    for (let idx = 0; idx < importPreviewQuestions.value.length; idx++) {
      const q = { ...importPreviewQuestions.value[idx] };
      if (!q.image_position) {
        q.image_position = 'below';
      }
      if (!q.material || !q.indicator || !q.basic_competency) {
        const prevQ = idx > 0 ? enrichedQuestions[idx - 1] : null;
        const autoKisi = analyzeQuestionContent(q, prevQ, pkgSubjectName);
        if (!q.material) q.material = autoKisi.material;
        if (!q.indicator) q.indicator = autoKisi.indicator;
        if (!q.basic_competency) q.basic_competency = autoKisi.basic_competency;
        if (!q.cognitive_level || q.cognitive_level === 'L1') {
          q.cognitive_level = autoKisi.cognitive_level;
          q.difficulty_level = autoKisi.difficulty_level;
        }
      }
      enrichedQuestions.push(q);
    }

    const res = await api.post(`/teacher/exam-bank/${targetImportPackage.value.id}/import-questions-batch`, {
      mode: importCommitMode.value,
      questions: enrichedQuestions
    });
    const d = res.data || res;
    if (res.status === 'success' || d.status === 'success') {
      toast.success(d.message || 'Butir soal berhasil dimasukkan ke paket!');
      showImportModal.value = false;
      const savedPkgId = targetImportPackage.value.id;
      await fetchPackages();
      if (activePackage.value && activePackage.value.id === savedPkgId) {
        await openEditor(savedPkgId);
      }
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyimpan soal hasil import.');
  } finally {
    importing.value = false;
  }
};

const submitImportExcel = async () => {
  if (!selectedExcelFile.value || !targetImportPackage.value) return;
  importing.value = true;
  const formData = new FormData();
  formData.append('file', selectedExcelFile.value);

  try {
    const res = await api.postForm(`/teacher/exam-bank/${targetImportPackage.value.id}/import-excel`, formData);
    if (res.status === 'success' || res.data?.status === 'success') {
      toast.success(res.message || res.data?.message || 'File Excel butir soal berhasil diimpor!');
      showImportModal.value = false;
      const savedPkgId = targetImportPackage.value.id;
      await fetchPackages();
      if (activePackage.value && activePackage.value.id === savedPkgId) {
        await openEditor(savedPkgId);
      }
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal mengimpor file Excel.');
  } finally {
    importing.value = false;
  }
};

// Status Helpers
const getStatusLabel = (status) => {
  switch (status) {
    case 'submitted': return 'Menunggu Telaah';
    case 'revision_needed': return 'Perlu Revisi';
    case 'approved': return 'Disetujui Kurikulum';
    default: return 'Draft';
  }
};

const getStatusBadgeClass = (status) => {
  switch (status) {
    case 'submitted': return 'bg-amber-100 text-amber-800';
    case 'revision_needed': return 'bg-rose-100 text-rose-800';
    case 'approved': return 'bg-emerald-100 text-emerald-800';
    default: return 'bg-slate-100 text-slate-700';
  }
};

const handleKeyDown = (e) => {
  if (e.key === 'Escape' && openPrintMenuId.value) {
    closePrintMenu();
  }
  if (!activePackage.value) return;
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
    e.preventDefault();
    saveAllQuestions();
  }
};

const openPrintMenuId = ref(null);
const printMenuStyle = ref({});

const activePrintPackage = computed(() =>
  packages.value.find((p) => p.id === openPrintMenuId.value) || null
);

const closePrintMenu = () => {
  openPrintMenuId.value = null;
};

const togglePrintMenu = (pkg, event) => {
  if (openPrintMenuId.value === pkg.id) {
    closePrintMenu();
    return;
  }
  const rect = event.currentTarget.getBoundingClientRect();
  const spaceBelow = window.innerHeight - rect.bottom;
  const openUpward = spaceBelow < 290 && rect.top > spaceBelow;
  const leftPos = Math.min(Math.max(8, rect.left), window.innerWidth - 232);

  printMenuStyle.value = openUpward
    ? { left: `${leftPos}px`, bottom: `${window.innerHeight - rect.top + 6}px` }
    : { left: `${leftPos}px`, top: `${rect.bottom + 6}px` };

  openPrintMenuId.value = pkg.id;
};

const handleDocumentClick = (e) => {
  if (!openPrintMenuId.value) return;
  if (e.target?.closest?.('[data-print-menu-trigger], [data-print-menu-panel]')) return;
  closePrintMenu();
};

onMounted(async () => {
  document.addEventListener('click', handleDocumentClick);
  window.addEventListener('keydown', handleKeyDown);
  window.addEventListener('scroll', closePrintMenu, true);
  window.addEventListener('resize', closePrintMenu);
  await fetchOptions();
  await fetchPackages();
});

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick);
  window.removeEventListener('keydown', handleKeyDown);
  window.removeEventListener('scroll', closePrintMenu, true);
  window.removeEventListener('resize', closePrintMenu);
});
</script>

<style scoped>
.form-input, .form-select, .form-textarea {
  width: 100%;
  border-radius: 0.75rem;
  border: 1px solid #e2e8f0;
  padding: 0.5rem 0.75rem;
  font-size: 0.875rem;
  transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}
.form-input:focus, .form-select:focus, .form-textarea:focus {
  outline: none;
  border-color: #10b981;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
}
</style>
